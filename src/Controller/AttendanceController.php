<?php
declare(strict_types=1);

/**
 * AttendanceController (customer-facing — dành cho nhân viên đăng nhập).
 *
 * Spec §7-13:
 *   1. Nhân viên đăng nhập, mở /attendance/check-in
 *   2. Browser xin GPS + webcam permission.
 *   3. Nhân viên scan QR (html5-qrcode) hoặc nhập token.
 *   4. Frontend POST { token, latitude, longitude, snapshot (base64) }.
 *   5. Backend validate ĐỒNG THỜI:
 *        - login session (required by AppController auth).
 *        - token tồn tại + chưa hết hạn + chưa used.
 *        - GPS trong bán kính chi nhánh.
 *        - snapshot có tồn tại (chiều dài > 0).
 *   6. Nếu pass: lưu attendance + mark token used + lưu attendance_log.
 *      Nếu fail: lưu attendance_log với result=rejected_*.
 *
 * Tách 2 mode UI:
 *   - GET (không token) → render trang scanner đa năng (JS scan QR + GPS + webcam).
 *   - POST (có token + GPS + snapshot) → validate + save.
 *
 * Edge cases:
 *   - User chưa link với Employee → reject (gốc đã có).
 *   - User không có ca làm phù hợp QR → reject (gốc đã có).
 *   - Snapshot quá lớn (>5MB) → reject sớm, không decode để tiết kiệm RAM.
 *   - GPS không lấy được (user deny) → reject với message "vui lòng bật GPS".
 *   - Token đã used: ai đó scan trước → reject "QR đã được dùng".
 *   - Replay attack (post lại y hệt cũ): token used_at != null → reject.
 *
 * Suggested improvements:
 *   - Lưu snapshot dưới dạng WebP để tiết kiệm disk.
 *   - Compress ảnh client-side trước khi gửi (canvas toBlob 'image/jpeg', 0.7).
 *   - Watermark timestamp + GPS lên ảnh server-side (intervention/image).
 *   - Webhook lưu Cloud (S3/R2) thay vì disk local.
 */

namespace App\Controller;

use Cake\Core\Configure;
use Cake\Database\Exception\DatabaseException;
use Cake\I18n\Date;
use Cake\I18n\DateTime;

class AttendanceController extends AppController
{
    /** Snapshot tối đa 5 MB sau khi decode base64. */
    private const MAX_SNAPSHOT_BYTES = 5 * 1024 * 1024;

    /** Thư mục lưu snapshot (relative webroot). */
    private const SNAPSHOT_SUBDIR = 'img' . DIRECTORY_SEPARATOR . 'attendance';

    /**
     * GET /attendance
     *
     * Hub nhanh cho nhân viên chọn check-in / check-out.
     *
     * Vì sidebar có link "/attendance" nhưng controller không có action `index`
     * → trước đây ném MissingActionException. Giờ default tới trang check-in
     * (use case phổ biến nhất khi vào ca) + nút chuyển sang check-out.
     *
     * Edge cases:
     *   - URL có ?token=… (admin gửi link kèm sẵn QR): tự chuyển tới checkIn với token.
     *   - Chưa login: AppController::beforeFilter sẽ redirect tới /login.
     */
    public function index()
    {
        $token = (string)$this->request->getQuery('token');
        if ($token !== '') {
            return $this->redirect(['action' => 'checkIn', '?' => ['token' => $token]]);
        }
        // Set $token = '' để template scanner render đúng (sẽ scan QR từ camera).
        $this->set('token', '');
    }

    public function checkIn()
    {
        $token = (string)($this->request->getQuery('token') ?: $this->request->getData('token'));

        // GET: chỉ render trang scanner. Token (nếu có) sẽ được JS điền vào hidden input.
        if (!$this->request->is('post')) {
            $this->set('token', $token);
            return;
        }

        // Rate limit để tránh spam POST liên tục (chống brute-force token).
        if (!$this->rateLimit('attendance_checkin', 10, 60)) {
            $this->Flash->error('Bạn thao tác quá nhanh. Vui lòng đợi 1 phút.');
            return $this->redirect(['action' => 'checkIn']);
        }

        $this->handleScan($token, 'checkin');
    }

    public function checkOut()
    {
        $token = (string)($this->request->getQuery('token') ?: $this->request->getData('token'));

        if (!$this->request->is('post')) {
            $this->set('token', $token);
            return;
        }

        if (!$this->rateLimit('attendance_checkout', 10, 60)) {
            $this->Flash->error('Bạn thao tác quá nhanh. Vui lòng đợi 1 phút.');
            return $this->redirect(['action' => 'checkOut']);
        }

        $this->handleScan($token, 'checkout');
    }

    /**
     * Core verification pipeline — chạy 5 lớp validation theo spec §11.
     *
     * @param string $token raw token client gửi
     * @param string $action 'checkin' | 'checkout'
     */
    private function handleScan(string $token, string $action)
    {
        $data = $this->request->getData();
        $rawLat = $data['latitude'] ?? null;
        $rawLng = $data['longitude'] ?? null;
        $snapshotB64 = (string)($data['snapshot'] ?? '');

        // ============ Lớp 1: Login session ============
        $identity = $this->request->getAttribute('identity');
        if (!$identity) {
            $this->Flash->error('Vui lòng đăng nhập trước khi chấm công.');
            return $this->redirect(['controller' => 'Users', 'action' => 'login']);
        }

        $employee = $this->fetchTable('Employees')->find()
            ->where(['user_id' => $identity->get('user_id')])
            ->first();

        if (!$employee) {
            return $this->rejectAndLog(
                $action,
                0,
                $token,
                $rawLat,
                $rawLng,
                null,
                'rejected_other',
                'Tài khoản chưa được gắn với nhân viên.'
            );
        }

        // ============ Lớp 2: QR token hợp lệ + chưa hết hạn ============
        $qrToken = $this->fetchTable('AttendanceQrTokens')->find()
            ->contain(['Shifts'])
            ->where(['token' => $token])
            ->first();

        if (!$qrToken) {
            return $this->rejectAndLog(
                $action,
                $employee->employee_id,
                $token,
                $rawLat,
                $rawLng,
                null,
                'rejected_other',
                'QR token không tồn tại.'
            );
        }

        if ($qrToken->expires_at < DateTime::now()) {
            return $this->rejectAndLog(
                $action,
                $employee->employee_id,
                $token,
                $rawLat,
                $rawLng,
                null,
                'rejected_expired',
                'QR token đã hết hạn.'
            );
        }

        // ============ Lớp 3: One-time-use ============
        if ($qrToken->used_at !== null) {
            return $this->rejectAndLog(
                $action,
                $employee->employee_id,
                $token,
                $rawLat,
                $rawLng,
                null,
                'rejected_used',
                'QR token đã được dùng.'
            );
        }

        // ============ Lớp 4: GPS ============
        if ($rawLat === null || $rawLng === null || $rawLat === '' || $rawLng === '') {
            return $this->rejectAndLog(
                $action,
                $employee->employee_id,
                $token,
                $rawLat,
                $rawLng,
                null,
                'rejected_geo',
                'Không lấy được vị trí GPS. Hãy cho phép truy cập vị trí.'
            );
        }

        $lat = (float)$rawLat;
        $lng = (float)$rawLng;
        $branchLat = (float)Configure::read('Branch.lat');
        $branchLng = (float)Configure::read('Branch.lng');
        $maxRadius = (int)Configure::read('Branch.allowed_radius', 50);
        $distance = (int)round(self::haversineDistance($lat, $lng, $branchLat, $branchLng));

        if ($distance > $maxRadius) {
            return $this->rejectAndLog(
                $action,
                $employee->employee_id,
                $token,
                $lat,
                $lng,
                null,
                'rejected_geo',
                "Bạn cách quán {$distance}m (vượt giới hạn {$maxRadius}m).",
                $distance
            );
        }

        // ============ Lớp 5: Snapshot webcam ============
        $snapshotPath = $this->storeSnapshot($snapshotB64, $employee->employee_id);
        if ($snapshotPath === false) {
            return $this->rejectAndLog(
                $action,
                $employee->employee_id,
                $token,
                $lat,
                $lng,
                null,
                'rejected_no_snapshot',
                'Không có ảnh webcam hợp lệ. Vui lòng chụp lại.',
                $distance
            );
        }

        // ============ Schedule check ============
        $schedule = $this->fetchTable('Schedules')->find()
            ->contain(['Shifts'])
            ->where([
                'employee_id' => $employee->employee_id,
                'shift_id' => $qrToken->shift_id,
                'work_date' => $this->formatDate($qrToken->work_date),
            ])
            ->first();

        if (!$schedule) {
            return $this->rejectAndLog(
                $action,
                $employee->employee_id,
                $token,
                $lat,
                $lng,
                $snapshotPath,
                'rejected_other',
                'Bạn không có ca làm phù hợp với QR token này.',
                $distance
            );
        }

        // ============ All validations passed — persist ============
        // Bao bọc trong transaction để: attendance + token.used_at + log
        // hoặc cùng thành công, hoặc cùng rollback.
        $attendanceTable = $this->fetchTable('Attendance');
        $tokensTable = $this->fetchTable('AttendanceQrTokens');
        $logsTable = $this->fetchTable('AttendanceLogs');
        $connection = $attendanceTable->getConnection();

        $savedAttendance = null;
        $errorMessage = null;

        $ok = $connection->transactional(function () use (
            $action,
            $attendanceTable,
            $tokensTable,
            $logsTable,
            $employee,
            $schedule,
            $qrToken,
            $token,
            $lat,
            $lng,
            $distance,
            $snapshotPath,
            &$savedAttendance,
            &$errorMessage
        ) {
            $now = DateTime::now();
            $existing = $attendanceTable->find()
                ->where(['schedule_id' => $schedule->schedule_id])
                ->first();

            if ($action === 'checkin') {
                if ($existing) {
                    $errorMessage = 'Ca này đã được check-in trước đó.';
                    return false;
                }
                $status = self::computeCheckInStatus($now, $schedule);
                $attendance = $attendanceTable->newEntity([
                    'employee_id' => $employee->employee_id,
                    'schedule_id' => $schedule->schedule_id,
                    'check_in' => $now,
                    'status' => $status,
                ]);
                if (!$attendanceTable->save($attendance)) {
                    $errorMessage = 'Không lưu được check-in.';
                    return false;
                }
                $savedAttendance = $attendance;
            } else { // checkout
                if (!$existing || !$existing->check_in) {
                    $errorMessage = 'Bạn chưa check-in ca này.';
                    return false;
                }
                if ($existing->check_out) {
                    $errorMessage = 'Ca này đã được check-out.';
                    return false;
                }
                $existing->check_out = $now;
                $existing->status = self::computeCheckOutStatus($now, $schedule, (string)$existing->status);
                if (!$attendanceTable->save($existing)) {
                    $errorMessage = 'Không lưu được check-out.';
                    return false;
                }
                $savedAttendance = $existing;
            }

            // Mark QR token used (one-time-use).
            $qrToken->used_at = $now;
            if (!$tokensTable->save($qrToken)) {
                $errorMessage = 'Không thể đánh dấu QR đã dùng.';
                return false;
            }

            // Audit log.
            $log = $logsTable->newEntity([
                'employee_id' => $employee->employee_id,
                'attendance_id' => $savedAttendance->attendance_id ?? null,
                'qr_token' => $token,
                'action' => $action,
                'gps_lat' => $lat,
                'gps_lng' => $lng,
                'distance_m' => $distance,
                'snapshot_path' => $snapshotPath,
                'ip_address' => $this->getClientIp(),
                'user_agent' => substr((string)$this->request->getEnv('HTTP_USER_AGENT'), 0, 255),
                'result' => 'success',
                'reject_reason' => null,
            ]);
            return (bool)$logsTable->save($log);
        });

        if (!$ok) {
            // Xóa snapshot nếu rollback để khỏi tích rác.
            $this->removeSnapshot($snapshotPath);
            $this->Flash->error($errorMessage ?? 'Không thể chấm công. Vui lòng thử lại.');
            return $this->redirect(['action' => $action === 'checkin' ? 'checkIn' : 'checkOut']);
        }

        $this->Flash->success(
            $action === 'checkin'
                ? 'Check-in thành công lúc ' . date('H:i d/m/Y') . '.'
                : 'Check-out thành công lúc ' . date('H:i d/m/Y') . '.'
        );
        return $this->redirect(['controller' => 'Employees', 'action' => 'index']);
    }

    /**
     * Lưu attendance_log row reject + flash error + redirect lại trang scan.
     *
     * @param string $action 'checkin' | 'checkout'
     * @param int $employeeId 0 nếu chưa xác định.
     * @param string $token raw token
     * @param mixed $lat
     * @param mixed $lng
     * @param string|null $snapshotPath
     * @param string $result 'rejected_*'
     * @param string $reason human-readable
     * @param int|null $distanceM
     */
    private function rejectAndLog(
        string $action,
        int $employeeId,
        string $token,
        $lat,
        $lng,
        ?string $snapshotPath,
        string $result,
        string $reason,
        ?int $distanceM = null
    ) {
        try {
            $this->fetchTable('AttendanceLogs')->save(
                $this->fetchTable('AttendanceLogs')->newEntity([
                    'employee_id' => $employeeId,
                    'attendance_id' => null,
                    'qr_token' => $token !== '' ? $token : 'NONE',
                    'action' => $action,
                    'gps_lat' => is_numeric($lat) ? (float)$lat : null,
                    'gps_lng' => is_numeric($lng) ? (float)$lng : null,
                    'distance_m' => $distanceM,
                    'snapshot_path' => $snapshotPath,
                    'ip_address' => $this->getClientIp(),
                    'user_agent' => substr((string)$this->request->getEnv('HTTP_USER_AGENT'), 0, 255),
                    'result' => $result,
                    'reject_reason' => $reason,
                ])
            );
        } catch (DatabaseException) {
            // Log table fail không được phép block UX — chỉ ghi server log (chưa có).
        }

        $this->Flash->error($reason);
        return $this->redirect(['action' => $action === 'checkin' ? 'checkIn' : 'checkOut']);
    }

    /**
     * Decode + lưu snapshot base64 ra file.
     *
     * @return string|false   Web path "/img/attendance/xxx.jpg" hoặc false nếu invalid.
     */
    private function storeSnapshot(string $b64, int $employeeId): string|false
    {
        if ($b64 === '') {
            return false;
        }
        // Strip data URI prefix nếu có ("data:image/jpeg;base64,..." → "...").
        $b64 = preg_replace('#^data:image/[a-zA-Z]+;base64,#', '', $b64) ?? $b64;
        $b64 = trim($b64);
        if ($b64 === '') {
            return false;
        }

        // Chống snapshot quá lớn (DoS disk + memory).
        // Base64 độ dài ≈ 4/3 bytes thực → check trước khi decode.
        $approxBytes = (int)(strlen($b64) * 3 / 4);
        if ($approxBytes > self::MAX_SNAPSHOT_BYTES) {
            return false;
        }

        $binary = base64_decode($b64, true);
        if ($binary === false || strlen($binary) === 0) {
            return false;
        }

        // Detect MIME bằng finfo từ buffer (an toàn hơn tin client).
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($binary);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            return false;
        }

        $dir = WWW_ROOT . self::SNAPSHOT_SUBDIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $name = sprintf('att_%d_%s.%s', $employeeId, uniqid('', true), $allowed[$mime]);
        $fullPath = $dir . DIRECTORY_SEPARATOR . $name;
        if (file_put_contents($fullPath, $binary) === false) {
            return false;
        }

        return '/img/attendance/' . $name;
    }

    /**
     * Xóa snapshot khi transaction rollback (tránh file mồ côi).
     */
    private function removeSnapshot(?string $webPath): void
    {
        if ($webPath === null || $webPath === '') {
            return;
        }
        $rel = ltrim($webPath, '/');
        $full = WWW_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Lấy IP client. Ưu tiên X-Forwarded-For nếu chạy sau reverse proxy.
     * Trong dev MAMP local → giá trị thường là 127.0.0.1.
     */
    private function getClientIp(): ?string
    {
        $forwarded = (string)$this->request->getEnv('HTTP_X_FORWARDED_FOR');
        if ($forwarded !== '') {
            $first = trim(explode(',', $forwarded)[0]);
            if ($first !== '') {
                return substr($first, 0, 45);
            }
        }
        $remote = (string)$this->request->getEnv('REMOTE_ADDR');
        return $remote !== '' ? substr($remote, 0, 45) : null;
    }

    /**
     * Khoảng cách Haversine (mét) giữa 2 điểm GPS.
     * Đơn vị: WGS84, mean Earth radius = 6 371 000m.
     *
     * Đủ chính xác trong khoảng <100km — quá đủ cho check-in cafe.
     */
    public static function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000.0;
        $rlat1 = deg2rad($lat1);
        $rlat2 = deg2rad($lat2);
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos($rlat1) * cos($rlat2) * sin($dLng / 2) ** 2;
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Sớm/trễ check-in: trong 15 phút đầu = on_time, sau đó = late.
     *
     * @param \Cake\I18n\DateTime $now
     * @param \App\Model\Entity\Schedule $schedule entity với association `shift`
     */
    public static function computeCheckInStatus(DateTime $now, \App\Model\Entity\Schedule $schedule): string
    {
        $start = new DateTime(
            self::dateStr($schedule->work_date) . ' ' . self::timeStr($schedule->shift->start_time)
        );
        return $now > $start->addMinutes(15) ? 'late' : 'on_time';
    }

    /**
     * @param \Cake\I18n\DateTime $now
     * @param \App\Model\Entity\Schedule $schedule
     */
    public static function computeCheckOutStatus(DateTime $now, \App\Model\Entity\Schedule $schedule, string $currentStatus): string
    {
        $end = new DateTime(
            self::dateStr($schedule->work_date) . ' ' . self::timeStr($schedule->shift->end_time)
        );
        if ($now < $end) {
            return $currentStatus . '|early_leave';
        }
        return $currentStatus;
    }

    /**
     * Format date helper an toàn cho cả Date / DateTime / string.
     *
     * @param \Cake\I18n\Date|\Cake\I18n\DateTime|string|null $value
     */
    private function formatDate(\Cake\I18n\Date|DateTime|string|null $value): string
    {
        return self::dateStr($value);
    }

    /**
     * @param \Cake\I18n\Date|\Cake\I18n\DateTime|string|null $value
     */
    private static function dateStr(\Cake\I18n\Date|DateTime|string|null $value): string
    {
        if ($value instanceof Date || $value instanceof DateTime) {
            return $value->format('Y-m-d');
        }
        return date('Y-m-d', strtotime((string)$value));
    }

    /**
     * @param \Cake\I18n\DateTime|string|null $value
     */
    private static function timeStr(DateTime|string|null $value): string
    {
        if ($value instanceof DateTime) {
            return $value->format('H:i:s');
        }
        return date('H:i:s', strtotime((string)$value));
    }
}

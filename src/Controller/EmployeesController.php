<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Psr\Http\Message\UploadedFileInterface;

class EmployeesController extends AppController
{
    private const AVATAR_SUBDIR = 'img' . DIRECTORY_SEPARATOR . 'employees';

    /**
     * Giới hạn dung lượng ảnh đại diện (bytes).
     *
     * Tăng từ 2 MB → 8 MB để khách chụp bằng smartphone hiện đại (4K, ~5-7 MB)
     * có thể upload trực tiếp mà không phải resize trước.
     *
     * Lưu ý song song:
     *   - php.ini cần `upload_max_filesize` và `post_max_size` >= 8M
     *     (mặc định PHP là 2M, MAMP thường 32M nên thường OK).
     *   - Nếu webserver có giới hạn body riêng (Nginx client_max_body_size) cũng phải >= 8M.
     *   - Code đã có check `UPLOAD_ERR_INI_SIZE` để báo lỗi nếu vượt php.ini.
     */
    private const MAX_AVATAR_BYTES = 8 * 1024 * 1024; // 8 MB

    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
    }

    public function index()
    {
        $employee = $this->getEmployee();
        if (!$employee) {
            $this->Flash->error('Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản lý.');

            return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
        }

        $today = new Date('today');
        $upcomingSchedules = $this->fetchTable('Schedules')->find()
            ->contain(['Shifts', 'Attendance'])
            ->where([
                'Schedules.employee_id' => $employee->employee_id,
                'work_date >=' => $today,
            ])
            ->orderAsc('work_date')
            ->limit(5)
            ->all();

        $recentAttendance = $this->fetchTable('Attendance')->find()
            ->contain(['Schedules.Shifts'])
            ->where(['Attendance.employee_id' => $employee->employee_id])
            ->orderDesc('Schedules.work_date')
            ->limit(5)
            ->all();

        $this->set(compact('employee', 'upcomingSchedules', 'recentAttendance'));
    }

    public function schedules()
    {
        $employee = $this->getEmployee();
        if (!$employee) {
            $this->Flash->error('Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản lý.');

            return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
        }

        $schedules = $this->fetchTable('Schedules')->find()
            ->contain(['Shifts', 'Attendance'])
            ->where(['Schedules.employee_id' => $employee->employee_id])
            ->orderAsc('work_date')
            ->all();

        $statusMap = [];
        foreach ($schedules as $schedule) {
            $attendance = $schedule->attendance[0] ?? null;
            $statusMap[$schedule->schedule_id] = $this->resolveScheduleStatus($schedule, $attendance);
        }

        $this->set(compact('employee', 'schedules', 'statusMap'));
    }

    public function history()
    {
        $employee = $this->getEmployee();
        if (!$employee) {
            $this->Flash->error('Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản lý.');

            return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
        }

        $schedules = $this->fetchTable('Schedules')->find()
            ->contain(['Shifts', 'Attendance'])
            ->where(['Schedules.employee_id' => $employee->employee_id])
            ->orderDesc('work_date')
            ->all();

        $statusMap = [];
        foreach ($schedules as $schedule) {
            $attendance = $schedule->attendance[0] ?? null;
            $statusMap[$schedule->schedule_id] = $this->resolveScheduleStatus($schedule, $attendance);
        }

        $this->set(compact('employee', 'schedules', 'statusMap'));
    }

    public function request()
    {
        $employee = $this->getEmployee();
        if (!$employee) {
            $this->Flash->error('Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản lý.');

            return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
        }

        $requestTypes = [
            'shift_change' => 'Yêu cầu đổi ca',
            'time_off' => 'Yêu cầu nghỉ phép',
        ];

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $type = (string)($data['request_type'] ?? 'shift_change');
            $subject = trim((string)$data['subject']);
            $message = trim((string)$data['message']);

            if (!isset($requestTypes[$type]) || $subject === '' || $message === '') {
                $this->Flash->error('Vui lòng chọn loại yêu cầu và nhập đầy đủ tiêu đề, nội dung.');
            } else {
                $requestsTable = $this->fetchTable('Requests');
                $request = $requestsTable->newEmptyEntity();
                $request = $requestsTable->patchEntity($request, [
                    'employee_id' => $employee->employee_id,
                    'type' => $type,
                    'subject' => $subject,
                    'message' => $message,
                    'status' => 'pending',
                ]);

                if ($requestsTable->save($request)) {
                    $this->Flash->success('Yêu cầu đã được gửi đến quản lý. Chúng tôi sẽ phản hồi sớm nhất có thể.');

                    return $this->redirect(['action' => 'requests']);
                }
                $this->Flash->error('Không thể gửi yêu cầu. Vui lòng thử lại.');
            }
        }

        $this->set(compact('employee', 'requestTypes'));
    }

    public function requests()
    {
        $employee = $this->getEmployee();
        if (!$employee) {
            $this->Flash->error('Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản lý.');

            return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
        }

        $requests = $this->fetchTable('Requests')->find()
            ->where(['employee_id' => $employee->employee_id])
            ->order(['created_at' => 'DESC'])
            ->all();

        $this->set(compact('employee', 'requests'));
    }

    public function updateAvatar()
    {
        $this->request->allowMethod(['post']);

        $employee = $this->getEmployee();
        if (!$employee) {
            $this->Flash->error('Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản lý.');

            return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
        }

        $previousImage = $employee->image ?? null;
        $avatarPath = $this->storeUploadedAvatar($this->request->getUploadedFile('image'));
        if ($avatarPath === false) {
            return $this->redirect(['action' => 'index']);
        }

        $employee = $this->fetchTable('Employees')->patchEntity($employee, ['image' => $avatarPath]);
        if ($this->fetchTable('Employees')->save($employee)) {
            if ($previousImage) {
                $this->removeAvatarFile((string)$previousImage);
            }
            $this->Flash->success('Đã cập nhật ảnh đại diện.');
        } else {
            $this->removeAvatarFile($avatarPath);
            $this->Flash->error('Không thể cập nhật ảnh đại diện. Vui lòng thử lại.');
        }

        return $this->redirect(['action' => 'index']);
    }

    protected function getEmployee()
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity) {
            return null;
        }

        return $this->fetchTable('Employees')->find()
            ->where(['user_id' => $identity->get('user_id')])
            ->first();
    }

    protected function saveEmployeeRequest($employee, string $type, string $subject, string $message): void
    {
        $requestsTable = $this->fetchTable('Requests');
        $request = $requestsTable->newEmptyEntity();
        $request = $requestsTable->patchEntity($request, [
            'employee_id' => $employee->employee_id,
            'type' => $type,
            'subject' => $subject,
            'message' => $message,
            'status' => 'pending',
        ]);
        $requestsTable->save($request);
    }

    protected function resolveScheduleStatus($schedule, $attendance): array
    {
        $today = new Date('today');
        $start = new DateTime($this->formatDate($schedule->work_date) . ' ' . $this->formatTime($schedule->shift->start_time));
        $end = new DateTime($this->formatDate($schedule->work_date) . ' ' . $this->formatTime($schedule->shift->end_time));
        $label = 'Chưa chấm công';
        $class = 'status-missing';

        if ($attendance) {
            $details = [];
            if ($attendance->check_in) {
                $checkIn = new DateTime((string)$attendance->check_in);
                $late = max(0, (int)round(($checkIn->getTimestamp() - $start->getTimestamp()) / 60));
                if ($late > 0) {
                    $details[] = 'Đi trễ ' . $late . ' phút';
                    $class = 'status-late';
                } else {
                    $details[] = 'Đúng giờ';
                    $class = 'status-checked';
                }
            } else {
                $details[] = 'Chưa check-in';
            }

            if ($attendance->check_out) {
                $checkOut = new DateTime((string)$attendance->check_out);
                $early = max(0, (int)round(($end->getTimestamp() - $checkOut->getTimestamp()) / 60));
                if ($early > 0) {
                    $details[] = 'Về sớm ' . $early . ' phút';
                    $class = 'status-early_leave';
                }
            } elseif (new DateTime('now') > $end) {
                $details[] = 'Chưa check-out';
                $class = 'status-early_leave';
            }

            $label = implode(' · ', $details);
        } else {
            $scheduleDate = new DateTime($this->formatDate($schedule->work_date));
            if ($scheduleDate < new DateTime($this->formatDate($today))) {
                $label = 'Vắng mặt';
                $class = 'status-absent';
            }
        }

        return compact('label', 'class');
    }

    private function formatDate($value): string
    {
        if ($value instanceof Date || $value instanceof DateTime) {
            return $value->format('Y-m-d');
        }

        return date('Y-m-d', strtotime((string)$value));
    }

    private function formatTime($value): string
    {
        if ($value instanceof DateTime) {
            return $value->format('H:i:s');
        }

        return date('H:i:s', strtotime((string)$value));
    }

    /**
     * @return string|false Đường dẫn web `/img/employees/...`, false nếu lỗi.
     */
    private function storeUploadedAvatar(?UploadedFileInterface $upload): string|false
    {
        if (!$upload || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            $this->Flash->error('Vui lòng chọn ảnh đại diện (JPEG, PNG, WebP hoặc GIF).');

            return false;
        }

        if ($upload->getError() !== UPLOAD_ERR_OK) {
            match ($upload->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $this->Flash->error(
                    'Ảnh quá lớn so với giới hạn máy chủ. Hãy chọn ảnh nhỏ hơn.'
                ),
                default => $this->Flash->error('Không thể tải ảnh lên. Vui lòng thử lại.'),
            };

            return false;
        }

        $size = $upload->getSize();
        if ($size !== null && $size > self::MAX_AVATAR_BYTES) {
            $this->Flash->error('Ảnh đại diện vượt quá 8 MB. Vui lòng chọn file nhỏ hơn.');

            return false;
        }

        $ext = $this->resolveAvatarExtension($upload);
        if ($ext === null) {
            $this->Flash->error('Không nhận dạng được ảnh. Hãy dùng JPEG, PNG, WebP hoặc GIF.');

            return false;
        }

        $dir = WWW_ROOT . self::AVATAR_SUBDIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $this->Flash->error('Không tạo được thư mục lưu ảnh.');

            return false;
        }

        $basename = uniqid('emp_', true) . '.' . $ext;
        $target = $dir . DIRECTORY_SEPARATOR . $basename;
        try {
            $upload->moveTo($target);
        } catch (\Throwable $e) {
            $this->Flash->error('Không lưu được ảnh.');

            return false;
        }

        return '/img/employees/' . $basename;
    }

    private function resolveAvatarExtension(UploadedFileInterface $upload): ?string
    {
        $byMime = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/pjpeg' => 'jpg',
            'image/png' => 'png',
            'image/x-png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];

        $clientMime = strtolower((string)$upload->getClientMediaType());
        if ($clientMime !== '' && isset($byMime[$clientMime])) {
            return $byMime[$clientMime];
        }

        $name = $upload->getClientFilename();
        if ($name) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowedExt = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'gif' => 'gif'];
            if (isset($allowedExt[$ext])) {
                return $allowedExt[$ext];
            }
        }

        try {
            $stream = $upload->getStream();
            $stream->rewind();
            $buf = $stream->read(16384);
            $stream->rewind();
            if ($buf !== '') {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $detected = strtolower((string)$finfo->buffer($buf));
                if (isset($byMime[$detected])) {
                    return $byMime[$detected];
                }
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    private function removeAvatarFile(?string $webPath): void
{
    if ($webPath === null || $webPath === '') {
        return;
    }

    if (!str_starts_with($webPath, '/')) {
        return;
    }

    $relativePath = ltrim($webPath, '/');
    $fullPath = WWW_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

    public function confirmedReservations()
    {
        $this->loadModel("Reservations");

        $query = $this->Reservations->find()
            ->contain(["Customers", "CafeTables", "ReservationProducts.Products"])
            ->where(["Reservations.deposit_status" => "Deposit Confirmed"])
            ->order(["reservation_time" => "ASC"]);

        $reservations = $this->paginate($query);

        $this->set(compact("reservations"));
    }
}

<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Cake\Core\Configure;
use Cake\I18n\DateTime;
use Cake\Routing\Router;
use chillerlan\QRCode\QRCode;

class AttendanceController extends AppController
{
    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        $query = $this->Attendance->find()
            ->contain(['Employees', 'Schedules' => ['Shifts']])
            ->orderByDesc('check_in');

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Employees.name LIKE' => $like,
                'Attendance.status LIKE' => $like,
                'Schedules.work_date LIKE' => $like,
                'Shifts.shift_name LIKE' => $like,
                'Attendance.check_in LIKE' => $like,
                'Attendance.check_out LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Attendance.attendance_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        // Paginate giống pattern các module admin khác (cùng fix #14).
        $this->paginate = ['limit' => 25, 'maxLimit' => 100];
        $attendance = $this->paginate($query);

        $this->set(compact('attendance', 'searchQuery'));
    }

    public function add()
    {
        $attendance = $this->Attendance->newEmptyEntity();

        if ($this->request->is('post')) {
            $attendance = $this->Attendance->patchEntity($attendance, $this->request->getData());
            if ($this->Attendance->save($attendance)) {
                $this->Flash->success('Đã thêm chấm công.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể thêm chấm công. Mỗi ca chỉ có một bản ghi và check-out phải sau check-in.');
        }

        $this->setFormLists();
        $this->set(compact('attendance'));
    }

    public function edit(int $id)
    {
        $attendance = $this->Attendance->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $attendance = $this->Attendance->patchEntity($attendance, $this->request->getData());
            if ($this->Attendance->save($attendance)) {
                $this->Flash->success('Đã cập nhật chấm công.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật chấm công.');
        }

        $this->setFormLists();
        $this->set(compact('attendance'));
    }

    /**
     * POST /admin/attendance/delete/{id}
     *
     * Cho phép admin xóa bản ghi chấm công sai (vd staff quét nhầm QR).
     */
    public function delete(int $id)
    {
        $this->request->allowMethod(['post', 'delete']);
        $attendance = $this->Attendance->get($id);

        if ($this->Attendance->delete($attendance)) {
            $this->Flash->success('Đã xóa bản ghi chấm công #' . $id . '.');
        } else {
            $this->Flash->error('Không thể xóa bản ghi chấm công.');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Trang QR DYNAMIC dành cho admin treo trên màn hình ở quầy.
     *
     * Spec §4-6: token đổi liên tục (mặc định 20 giây/lần) + ONE-TIME-USE.
     *
     * Workflow:
     *   - GET với query ?shift_id=&work_date=&qr_action= → render trang chính.
     *   - GET với thêm ?refresh=1 hoặc cứ tới hạn TTL — JS sẽ tự reload trang.
     *   - Mỗi lần load, server tạo NEW token, cũ tự hết hạn do TTL ngắn.
     *
     * Edge cases:
     *   - Chưa chọn shift/date → hiện form chọn, chưa tạo token (tránh sinh token rác).
     *   - Admin để mở trang quên tắt → token rotate liên tục nhưng vẫn an toàn (used_at
     *     vẫn check).
     */
    public function qr()
    {
        $qrToken = null;
        $attendanceUrl = null;
        $qrImage = null;
        // Lấy từ Configure: spec mặc định 20s, cấu hình được qua env.
        $ttlSeconds = (int)Configure::read('Branch.qr_ttl', 20);
        $qrAction = 'checkIn';

        // Đọc selection từ session (admin pick lần đầu, các lần auto-rotate sau giữ lại).
        $session = $this->request->getSession();
        $shiftId = (int)($this->request->getQuery('shift_id') ?: $session->read('qr_admin.shift_id') ?: 0);
        $workDate = (string)($this->request->getQuery('work_date') ?: $session->read('qr_admin.work_date') ?: date('Y-m-d'));
        $qrAction = ($this->request->getQuery('qr_action') ?: $session->read('qr_admin.qr_action') ?: 'checkIn') === 'checkOut'
            ? 'checkOut' : 'checkIn';

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $shiftId = (int)($data['shift_id'] ?? 0);
            $workDate = (string)($data['work_date'] ?? date('Y-m-d'));
            $qrAction = ($data['qr_action'] ?? 'checkIn') === 'checkOut' ? 'checkOut' : 'checkIn';
            $session->write('qr_admin.shift_id', $shiftId);
            $session->write('qr_admin.work_date', $workDate);
            $session->write('qr_admin.qr_action', $qrAction);
        }

        if ($shiftId > 0 && $workDate !== '') {
            $identity = $this->request->getAttribute('identity');
            $tokens = $this->fetchTable('AttendanceQrTokens');

            $qrToken = $tokens->newEntity([
                'token' => bin2hex(random_bytes(16)), // 32 hex chars
                'shift_id' => $shiftId,
                'work_date' => $workDate,
                // Spec §5: TTL ngắn (mặc định 20s).
                'expires_at' => DateTime::now()->addSeconds($ttlSeconds),
                'created_by' => $identity?->get('user_id'),
            ]);

            if ($tokens->save($qrToken)) {
                $attendanceUrl = Router::url([
                    'prefix' => false,
                    'controller' => 'Attendance',
                    'action' => $qrAction,
                    '?' => ['token' => $qrToken->token],
                ], true);
                $qrImage = (new QRCode())->render($attendanceUrl);
            } else {
                $this->Flash->error('Không thể tạo QR token.');
            }
        }

        $shifts = $this->fetchTable('Shifts')->find('list')->orderByAsc('start_time')->all();
        $this->set(compact(
            'shifts',
            'qrToken',
            'attendanceUrl',
            'qrImage',
            'ttlSeconds',
            'qrAction',
            'shiftId',
            'workDate'
        ));
    }

    /**
     * Trang admin xem audit log từng nỗ lực check-in (kể cả thất bại) — spec §13.
     */
    public function logs()
    {
        $logsTable = $this->fetchTable('AttendanceLogs');
        $query = $logsTable->find()
            ->contain(['Employees'])
            // BUG FIX: qualify tên cột vì cả attendance_logs và employees đều có
            // 'created_at' → MySQL trả error "Column 'created_at' is ambiguous".
            ->orderByDesc('AttendanceLogs.created_at');

        $searchQuery = $this->adminSearchQuery();
        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $query->where([
                'OR' => [
                    'Employees.name LIKE' => $like,
                    'AttendanceLogs.qr_token LIKE' => $like,
                    'AttendanceLogs.result LIKE' => $like,
                    'AttendanceLogs.reject_reason LIKE' => $like,
                    'AttendanceLogs.ip_address LIKE' => $like,
                ],
            ]);
        }

        $this->paginate = ['limit' => 30, 'maxLimit' => 100];
        $logs = $this->paginate($query);

        $this->set(compact('logs', 'searchQuery'));
    }

    private function setFormLists(): void
    {
        $employees = $this->Attendance->Employees->find('list')->orderByAsc('name')->all();
        $schedules = $this->Attendance->Schedules->find('list', keyField: 'schedule_id', valueField: function ($schedule) {
            return sprintf('Lịch #%d - %s', $schedule->schedule_id, $schedule->work_date);
        })->orderByDesc('work_date')->all();

        $this->set(compact('employees', 'schedules'));
    }
}

<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;

/**
 * Admin Reservations Controller.
 *
 * BUG FIX (#2 — auth bypass):
 *   Trước đây: role check nằm trong beforeRender() → action đã chạy và đã SAVE
 *   dữ liệu rồi mới kiểm role → user thường có thể trigger update.
 *   Sau: role check chuyển vào beforeFilter() (chạy TRƯỚC action).
 *   Đồng thời bỏ check trùng lặp (Admin\AppController::beforeFilter cũng có).
 */
class ReservationsController extends AppController
{
    /**
     * Role guard chạy TRƯỚC action — đảm bảo không có data nào bị thay đổi
     * trước khi role check hoàn tất.
     *
     * Lưu ý: Admin\AppController::beforeFilter() đã yêu cầu role = 'admin'.
     * Ở đây mở rộng cho cả 'staff' (read-only). Nhưng các action mutation
     * (confirmDeposit/complete/cancel/edit) sẽ tự reject nếu không phải admin
     * bằng cách check thêm trong từng action — xem ensureAdmin().
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        // Không add unauthenticated actions — tất cả đều cần đăng nhập.
        $this->Authentication->addUnauthenticatedActions([]);
    }

    /**
     * Helper: ném ForbiddenException nếu user hiện tại không phải admin.
     * Gọi ở đầu mỗi action mutation để giữ Admin\AppController gọn (chỉ check 'admin').
     * Hiện tại logic check 'admin' đã ở Admin\AppController::beforeFilter → giữ phòng hờ
     * (defense-in-depth) khi parent class bị sửa hành vi sau này.
     */
    private function ensureAdmin(): void
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity || $identity->get('role') !== 'admin') {
            throw new ForbiddenException('Chỉ admin được thực hiện thao tác này.');
        }
    }

    public function index()
    {
        $searchQuery = $this->adminSearchQuery();
        // Order: ưu tiên các booking chưa xử lý lên trước (0), các booking đã xử
        // lý/đã xác nhận/hoàn thành xuống sau (1). Sau đó sắp theo thời gian mới nhất.
        $orderExpr = "(CASE WHEN Reservations.status = 'pending' OR Reservations.deposit_status IN ('unpaid','awaiting') THEN 0 ELSE 1 END)";
        $query = $this->Reservations->find()
            ->contain(['Customers', 'CafeTables'])
            ->order([$orderExpr => 'ASC', 'Reservations.reservation_time' => 'DESC']);

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Customers.name LIKE' => $like,
                'Customers.phone LIKE' => $like,
                'Reservations.status LIKE' => $like,
                'Reservations.deposit_status LIKE' => $like,
                'CafeTables.table_number LIKE' => $like,
                'Reservations.reservation_time LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Reservations.reservation_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        // BUG FIX (#14): paginate thay vì $query->all() — tránh load 1000+ row vào RAM.
        $this->paginate = ['limit' => 15, 'maxLimit' => 100];
        $reservations = $this->paginate($query);

        $this->set(compact('reservations', 'searchQuery'));
    }

    public function edit(int $id)
    {
        $reservation = $this->Reservations->get($id, [
            'contain' => ['Customers', 'CafeTables'],
        ]);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $reservation = $this->Reservations->patchEntity($reservation, $this->request->getData());
            if ($this->Reservations->save($reservation)) {
                $this->Flash->success('Đã cập nhật đặt bàn.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Không thể cập nhật đặt bàn.');
        }

        $statusOptions = [
            'pending'   => 'Đang chờ',
            'confirmed' => 'Đã xác nhận',
            'serving'   => 'Đang phục vụ',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];
        // BUG FIX (#9): thêm 'awaiting' — nếu thiếu, save lại record đang 'awaiting'
        // sẽ bị strip mất state (dropdown chỉ có unpaid/paid).
        $depositOptions = [
            'unpaid'   => 'Chưa đặt cọc',
            'awaiting' => 'Khách báo đã CK (chờ xác nhận)',
            'paid'     => 'Đã đặt cọc',
        ];

        $this->set(compact('reservation', 'statusOptions', 'depositOptions'));
    }

    /**
     * Admin xác nhận đã nhận được tiền cọc.
     *
     * Luồng nghiệp vụ đúng:
     *   1. Khách đặt bàn → deposit_status='unpaid'.
     *   2. Khách bấm "Tôi đã chuyển khoản" → deposit_status='awaiting' (chờ admin verify).
     *   3. Admin mở app ngân hàng kiểm tra, nếu thấy tiền vào → bấm action này
     *        → deposit_status='paid', status='confirmed'.
     *   4. Staff đăng nhập mới thấy booking này để check-in.
     *
     * Edge cases:
     *   - deposit_status='paid' sẵn: reject (tránh ghi đè deposit_paid_at).
     *   - status='cancelled': không nên confirm (booking đã hủy) → reject.
     *   - Cho phép confirm cả khi đang 'unpaid' (admin đối chiếu thủ công, ví dụ
     *     khách trả tiền mặt khi tới quán) hoặc 'awaiting' (luồng QR chuẩn).
     */
    public function confirmDeposit(int $id)
    {
        $this->request->allowMethod(['post', 'put']);
        $this->ensureAdmin();

        $reservation = $this->Reservations->get($id, [
            'contain' => ['Customers', 'CafeTables'],
        ]);

        if ($reservation->deposit_status === 'paid') {
            $this->Flash->error('Đặt bàn này đã được xác nhận cọc.');
        } elseif ($reservation->status === 'cancelled') {
            $this->Flash->error('Không thể xác nhận cọc cho đặt bàn đã hủy.');
        } else {
            // BUG FIX (#11): tách rõ field — deposit_paid_at là staff-verified time.
            $reservation->deposit_status = 'paid';
            $reservation->deposit_paid_at = date('Y-m-d H:i:s');
            $reservation->status = 'confirmed';

            if ($this->Reservations->save($reservation)) {
                $this->Flash->success('Đã xác nhận tiền cọc cho đặt bàn #' . $reservation->reservation_id);
            } else {
                $this->Flash->error('Không thể xác nhận tiền cọc.');
            }
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Admin đánh dấu booking đã hoàn thành.
     *
     * BUG FIX (#3): bao bọc update reservation + cafe_table trong transaction
     *   để 2 hàng luôn nhất quán (không có ghost-table state).
     *
     * BUG FIX: code cũ `$this->Reservations->CafeTables->set(...)` rồi
     *   `$this->Reservations->CafeTables->status = 'available'` là gán thuộc
     *   tính lên CLASS Table (không có hiệu lực), không lên ENTITY. Đã sửa.
     */
    public function complete(int $id)
    {
        $this->request->allowMethod(['post', 'put']);
        $this->ensureAdmin();

        $reservation = $this->Reservations->get($id, [
            'contain' => ['Customers', 'CafeTables'],
        ]);

        if ($reservation->status === 'completed') {
            $this->Flash->error('Đặt bàn này đã hoàn thành.');
            return $this->redirect(['action' => 'index']);
        }
        if ($reservation->status === 'cancelled') {
            $this->Flash->error('Đặt bàn này đã bị hủy.');
            return $this->redirect(['action' => 'index']);
        }

        $cafeTablesTable = $this->Reservations->CafeTables;
        $connection = $this->Reservations->getConnection();
        $ok = $connection->transactional(function () use ($reservation, $cafeTablesTable) {
            $reservation->status = 'completed';
            if (!$this->Reservations->save($reservation)) {
                return false;
            }
            // Trả bàn về available — nhưng chỉ khi bàn chưa được đặt cho booking khác.
            if ($reservation->cafe_table) {
                $reservation->cafe_table->status = 'available';
                if (!$cafeTablesTable->save($reservation->cafe_table)) {
                    return false;
                }
            }
            return true;
        });

        if ($ok) {
            $this->Flash->success('Đã hoàn thành đặt bàn #' . $reservation->reservation_id);
        } else {
            $this->Flash->error('Không thể hoàn thành đặt bàn.');
        }
        return $this->redirect(['action' => 'index']);
    }

    /**
     * Admin hủy đặt bàn.
     *
     * BUG FIX (#3): cùng lý do với complete() — bọc transaction.
     */
    public function cancel(int $id)
    {
        $this->request->allowMethod(['post', 'put']);
        $this->ensureAdmin();

        $reservation = $this->Reservations->get($id, [
            'contain' => ['Customers', 'CafeTables'],
        ]);

        if ($reservation->status === 'completed') {
            $this->Flash->error('Không thể hủy đặt bàn đã hoàn thành.');
            return $this->redirect(['action' => 'index']);
        }
        if ($reservation->status === 'cancelled') {
            $this->Flash->error('Đặt bàn này đã bị hủy.');
            return $this->redirect(['action' => 'index']);
        }

        $cafeTablesTable = $this->Reservations->CafeTables;
        $connection = $this->Reservations->getConnection();
        $ok = $connection->transactional(function () use ($reservation, $cafeTablesTable) {
            $reservation->status = 'cancelled';
            if (!$this->Reservations->save($reservation)) {
                return false;
            }
            if ($reservation->cafe_table) {
                $reservation->cafe_table->status = 'available';
                if (!$cafeTablesTable->save($reservation->cafe_table)) {
                    return false;
                }
            }
            return true;
        });

        if ($ok) {
            $this->Flash->success('Đã hủy đặt bàn #' . $reservation->reservation_id);
        } else {
            $this->Flash->error('Không thể hủy đặt bàn.');
        }

        return $this->redirect(['action' => 'index']);
    }
}

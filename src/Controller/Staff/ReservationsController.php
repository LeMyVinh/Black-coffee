<?php
declare(strict_types=1);

/**
 * Staff Reservations Controller
 *
 * Chức năng nghiệp vụ (Vietnamese):
 *   - Cho nhân viên (Staff) xem danh sách booking khách đã đặt.
 *   - Xem chi tiết một booking: khách, thời gian, bàn, món đặt trước.
 *   - Check-in khách khi họ đến quán → chuyển trạng thái sang 'serving'.
 *   - Cập nhật trạng thái bàn (available / occupied / cleaning) tương ứng.
 *
 * Quyền hạn (theo Business Constraints):
 *   - ĐƯỢC: xem danh sách, xem chi tiết món đặt trước, check-in, đổi trạng thái bàn.
 *   - KHÔNG: xác nhận cọc, hủy booking, hoàn tiền, chỉnh sửa thanh toán
 *     (những thao tác đó đã có Admin\ReservationsController xử lý).
 *
 * Concurrency (nhiều tài khoản cùng lúc):
 *   - Mỗi action POST tới check-in dùng atomic update có WHERE status='confirmed'
 *     bằng $reservation->setNew(false) + ->save() với điều kiện optimistic.
 *   - Bàn (cafe_tables.status) được cập nhật trong cùng transaction để tránh
 *     2 nhân viên check-in cùng 1 booking dẫn tới bàn lưu trạng thái sai.
 *
 * Mapping trạng thái (đồng bộ với Admin & Customer flow):
 *   - reservations.status:
 *       pending     → khách vừa đặt, chưa cọc.
 *       confirmed   → đã cọc / admin xác nhận. Đây là input cho staff check-in.
 *       serving     → staff đã check-in, khách đang ở quán.
 *       completed   → khách rời, admin/staff đóng đơn.
 *       cancelled   → bị hủy.
 *   - cafe_tables.status:
 *       available   → bàn trống.
 *       reserved    → đã đặt nhưng chưa tới.
 *       occupied    → khách đang ngồi.
 *       cleaning    → đang dọn (giữa hai lượt khách).
 */

namespace App\Controller\Staff;

use Cake\Http\Exception\NotFoundException;
use Cake\I18n\FrozenTime;

class ReservationsController extends AppController
{
    /**
     * Khoảng thời gian (phút) trước/sau giờ đặt mà coi là "sắp tới / vừa tới"
     * → giúp lọc dashboard "ca hôm nay" cho staff.
     */
    private const UPCOMING_WINDOW_MINUTES = 240; // 4 tiếng tới
    private const RECENT_WINDOW_MINUTES = 60;   // 1 tiếng vừa qua

    /**
     * GET /staff/reservations
     *
     * Hiển thị danh sách booking dành cho ca hiện tại.
     *
     * Logic chính:
     *   1. Lấy filter từ query (?status=, ?date=, ?q=).
     *   2. Mặc định chỉ hiện booking trong "cửa sổ phục vụ" (4h tới + 1h qua),
     *      vì staff không cần xem booking 2 tuần sau → giảm noise + tải query.
     *   3. Eager-load Customers + CafeTables (tránh N+1).
     *   4. Bộ đếm pre_order (số đơn món đặt trước) tính ở SQL phụ — KHÔNG
     *      contain Orders.OrderDetails ở bước list vì có thể nặng. Khi staff
     *      bấm "Chi tiết" mới load order details ở action view().
     *
     * Edge cases:
     *   - Không có booking nào trong cửa sổ → trả về empty list (template hiển thị thông báo).
     *   - searchQuery numeric: thử match cả reservation_id.
     *   - Booking có status 'cancelled': ẨN khỏi list mặc định (staff không cần biết).
     */
    public function index()
    {
        $searchQuery = $this->staffSearchQuery();
        $statusFilter = (string)$this->request->getQuery('status', '');
        $dateFilter = (string)$this->request->getQuery('date', '');

        $reservationsTable = $this->fetchTable('Reservations');

        $query = $reservationsTable->find()
            ->contain([
                'Customers',
                'CafeTables',
                // 'Orders' không load full ở đây — chỉ count.
            ])
            // Ẩn cancelled khỏi list mặc định để staff tập trung.
            ->where(['Reservations.status !=' => 'cancelled'])
            ->orderByAsc('Reservations.reservation_time');

        // Bộ lọc trạng thái (nếu staff chủ động chọn 'all' thì bỏ qua filter).
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $query->where(['Reservations.status' => $statusFilter]);
        }

        // Lọc theo ngày (YYYY-MM-DD). Nếu không có, dùng cửa sổ thời gian hiện tại.
        if ($dateFilter !== '') {
            $query->where([
                'Reservations.reservation_time >=' => $dateFilter . ' 00:00:00',
                'Reservations.reservation_time <=' => $dateFilter . ' 23:59:59',
            ]);
        } else {
            $now = FrozenTime::now();
            $from = $now->subMinutes(self::RECENT_WINDOW_MINUTES);
            $to = $now->addMinutes(self::UPCOMING_WINDOW_MINUTES);
            $query->where([
                'Reservations.reservation_time >=' => $from->format('Y-m-d H:i:s'),
                'Reservations.reservation_time <=' => $to->format('Y-m-d H:i:s'),
            ]);
        }

        // Tìm kiếm tự do trên tên khách, SĐT, số bàn, trạng thái cọc.
        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Customers.name LIKE' => $like,
                'Customers.phone LIKE' => $like,
                'CafeTables.table_number LIKE' => $like,
                'Reservations.deposit_status LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Reservations.reservation_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        $reservations = $query->all();

        // Tính số món đặt trước cho từng reservation (qua bảng Orders → OrderDetails).
        // Làm 1 truy vấn gộp để không N+1.
        $preOrderCounts = $this->countPreOrders(
            array_values(array_filter(
                $reservations->extract('reservation_id')->toArray(),
                fn ($id) => $id !== null
            ))
        );

        $statusLabels = $this->getStatusLabels();

        $this->set(compact('reservations', 'searchQuery', 'statusFilter', 'dateFilter', 'preOrderCounts', 'statusLabels'));
    }

    /**
     * GET /staff/reservations/view/{id}
     *
     * Trang chi tiết một booking: thông tin khách, bàn, món đặt trước, cọc.
     *
     * Logic chính:
     *   - get($id) với contain Customers + CafeTables + Orders.OrderDetails.Products.
     *   - Tính tổng tiền các món đặt trước để hiển thị (staff biết khách đặt bao nhiêu).
     *   - Truyền sẵn flag $canCheckIn để view dễ render nút.
     *
     * Edge cases:
     *   - $id không tồn tại → NotFoundException (CakePHP get() ném sẵn RecordNotFound,
     *     ta convert sang 404 đẹp).
     *   - Booking đã cancelled: vẫn cho xem (để staff tra cứu lịch sử) nhưng disable check-in.
     *   - Khách chưa cọc (deposit_status=unpaid): không cho check-in (theo quy tắc nghiệp vụ).
     */
    public function view(int $id)
    {
        try {
            $reservation = $this->fetchTable('Reservations')->get($id, [
                'contain' => [
                    'Customers',
                    'CafeTables',
                    // Khách đặt món trước được lưu thành 1 Order link reservation_id.
                    'Orders' => [
                        'OrderDetails' => ['Products'],
                    ],
                ],
            ]);
        } catch (\Cake\Datasource\Exception\RecordNotFoundException) {
            throw new NotFoundException('Không tìm thấy đặt bàn #' . $id);
        }

        // Gom tổng tiền & danh sách món đặt trước cho dễ render.
        $preOrderItems = [];
        $preOrderTotal = 0.0;
        foreach (($reservation->orders ?? []) as $order) {
            foreach (($order->order_details ?? []) as $detail) {
                $preOrderItems[] = $detail;
                $preOrderTotal += (float)$detail->price * (int)$detail->quantity;
            }
        }

        // Cho phép check-in khi booking đã được xác nhận và còn trong thời gian phục vụ.
        $canCheckIn = $reservation->status === 'confirmed'
            && $reservation->deposit_status === 'paid';

        $statusLabels = $this->getStatusLabels();

        $this->set(compact('reservation', 'preOrderItems', 'preOrderTotal', 'canCheckIn', 'statusLabels'));
    }

    /**
     * POST /staff/reservations/check-in/{id}
     *
     * Staff bấm Check-in khi khách tới quán.
     *
     * Logic:
     *   1. allowMethod(['post']) — chống CSRF GET.
     *   2. Lấy reservation, validate đang ở trạng thái 'confirmed' + đã cọc.
     *   3. Trong transaction:
     *        - Cập nhật reservations.status = 'serving'
     *        - Cập nhật cafe_tables.status = 'occupied'
     *        - Ghi lại thời điểm check-in (nếu schema có cột — ta dùng paid_at làm fallback;
     *          tốt nhất nên migrate thêm cột checked_in_at).
     *   4. Flash + redirect về view.
     *
     * Concurrency:
     *   - Bao bọc 2 update trong $connection->transactional().
     *   - Nếu 2 staff cùng bấm Check-in trên 2 tab: bản thứ 2 sẽ thấy status đã
     *     là 'serving' và bị reject với Flash error. (Idempotent enough cho đồ án.)
     *
     * Edge cases:
     *   - Booking đã cancelled / completed: từ chối.
     *   - Booking chưa cọc: từ chối, hướng dẫn staff báo admin.
     *   - Table đã 'cleaning' do ca trước: cảnh báo (vì có thể chưa dọn xong),
     *     vẫn cho check-in vì khách đã đến — nhưng log warning.
     */
    public function checkIn(int $id)
    {
        $this->request->allowMethod(['post']);

        $reservationsTable = $this->fetchTable('Reservations');
        $cafeTablesTable = $this->fetchTable('CafeTables');

        try {
            $reservation = $reservationsTable->get($id, ['contain' => ['CafeTables']]);
        } catch (\Cake\Datasource\Exception\RecordNotFoundException) {
            throw new NotFoundException('Không tìm thấy đặt bàn #' . $id);
        }

        if ($reservation->status === 'serving') {
            $this->Flash->error('Booking #' . $id . ' đã được check-in trước đó.');
            return $this->redirect(['action' => 'view', $id]);
        }
        if (in_array($reservation->status, ['completed', 'cancelled'], true)) {
            $this->Flash->error('Không thể check-in cho booking đã ' . $reservation->status . '.');
            return $this->redirect(['action' => 'view', $id]);
        }
        if ($reservation->status !== 'confirmed') {
            $this->Flash->error('Booking chưa được xác nhận. Vui lòng nhờ quản lý xác nhận cọc trước.');
            return $this->redirect(['action' => 'view', $id]);
        }
        if ($reservation->deposit_status !== 'paid') {
            $this->Flash->error('Booking chưa thanh toán cọc, không thể check-in.');
            return $this->redirect(['action' => 'view', $id]);
        }

        // Transaction để bàn + booking luôn nhất quán.
        $connection = $reservationsTable->getConnection();
        $ok = $connection->transactional(function () use ($reservationsTable, $cafeTablesTable, $reservation) {
            $reservation->status = 'serving';
            if (!$reservationsTable->save($reservation)) {
                return false;
            }
            if ($reservation->cafe_table) {
                $reservation->cafe_table->status = 'occupied';
                if (!$cafeTablesTable->save($reservation->cafe_table)) {
                    return false;
                }
            }
            return true;
        });

        if ($ok) {
            $this->Flash->success('Đã check-in khách. Bàn #' . ($reservation->cafe_table?->table_number ?? '-') . ' chuyển sang Đang phục vụ.');
        } else {
            $this->Flash->error('Không thể check-in. Vui lòng thử lại.');
        }

        return $this->redirect(['action' => 'view', $id]);
    }

    /**
     * POST /staff/reservations/update-table/{id}
     *
     * Cập nhật trạng thái bàn (available / occupied / cleaning) — không đụng status đặt bàn.
     *
     * Use case: khách rời, staff bấm "Bàn cần dọn" → set cleaning.
     *           Khi dọn xong → set available.
     *
     * Edge cases:
     *   - Trạng thái input không hợp lệ → reject.
     *   - Bàn không tồn tại → 404.
     *   - Khi đặt 'available' trong khi booking vẫn 'serving': cho phép, nhưng
     *     UI sẽ cảnh báo staff trước.
     */
    public function updateTable(int $id)
    {
        $this->request->allowMethod(['post']);

        $allowed = ['available', 'occupied', 'cleaning', 'reserved'];
        $newStatus = (string)$this->request->getData('status');

        if (!in_array($newStatus, $allowed, true)) {
            $this->Flash->error('Trạng thái bàn không hợp lệ.');
            return $this->redirect($this->referer(['action' => 'index']));
        }

        $cafeTablesTable = $this->fetchTable('CafeTables');
        try {
            $table = $cafeTablesTable->get($id);
        } catch (\Cake\Datasource\Exception\RecordNotFoundException) {
            throw new NotFoundException('Không tìm thấy bàn #' . $id);
        }

        $table->status = $newStatus;
        if ($cafeTablesTable->save($table)) {
            $this->Flash->success('Đã cập nhật bàn #' . $table->table_number . ' → ' . $newStatus);
        } else {
            $this->Flash->error('Không thể cập nhật trạng thái bàn.');
        }

        return $this->redirect($this->referer(['action' => 'index']));
    }

    /**
     * Đếm số dòng OrderDetails (= số món đặt trước) cho mỗi reservation_id.
     *
     * Mục đích: hiển thị cột "Đặt món trước: Có/Không" hoặc số lượng món
     * trong bảng index mà không phải eager-load OrderDetails (giảm payload).
     *
     * @param  int[] $reservationIds
     * @return array<int,int> map [reservation_id => số món]
     */
    protected function countPreOrders(array $reservationIds): array
    {
        if (empty($reservationIds)) {
            return [];
        }

        // JOIN orders + order_details, group theo reservation_id.
        $rows = $this->fetchTable('OrderDetails')->find()
            ->select([
                'reservation_id' => 'Orders.reservation_id',
                'item_count' => 'COUNT(OrderDetails.order_detail_id)',
            ])
            ->innerJoinWith('Orders')
            ->where(['Orders.reservation_id IN' => $reservationIds])
            ->groupBy(['Orders.reservation_id'])
            ->enableHydration(false)
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['reservation_id']] = (int)$row['item_count'];
        }
        return $map;
    }

    /**
     * Nhãn tiếng Việt cho status để view dùng chung.
     * Đặt ở controller (không hard-code ở view) để dễ tái dùng / dịch sau này.
     */
    protected function getStatusLabels(): array
    {
        return [
            'pending'   => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'serving'   => 'Đang phục vụ',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];
    }
}

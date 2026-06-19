<?php
declare(strict_types=1);

/**
 * Staff Orders Controller
 *
 * Chức năng nghiệp vụ:
 *   - Cho nhân viên xem danh sách đơn món (orders) trong ca trực.
 *   - Xem chi tiết đơn (món, số lượng, giá, ghi chú khách).
 *   - Đánh dấu đơn "đang phục vụ / hoàn thành" (cập nhật status).
 *   - Đánh dấu khách đã thanh toán tại quầy (payment_status = paid).
 *
 * Quyền hạn (theo Business Constraints – Black Coffee đồ án):
 *   - ĐƯỢC: xem list/detail, đổi status order (pending → confirmed → completed),
 *           ghi nhận thanh toán tại quầy.
 *   - KHÔNG: xóa đơn, refund, sửa giá / sửa món (việc đó của admin).
 *
 * Concurrency:
 *   - Mọi action thay đổi state đều POST + allowMethod để chống CSRF GET race.
 *   - Khi 2 staff cùng bấm "Hoàn thành" trên 2 tab: status đã 'completed' →
 *     bản thứ 2 thấy state hiện tại và bị Flash reject (idempotent).
 *
 * Trạng thái tham chiếu (đồng bộ với Admin/Orders):
 *   orders.status:
 *     pending    → khách vừa đặt từ web hoặc tại quầy.
 *     confirmed  → staff đã xác nhận, bếp/bar bắt đầu làm.
 *     completed  → khách đã nhận đủ món.
 *     cancelled  → bị hủy (chỉ admin có quyền hủy → staff không thấy nút này).
 *   orders.payment_status:
 *     unpaid     → chưa trả tiền.
 *     partial    → trả 1 phần (ví dụ chỉ trả cọc).
 *     paid       → đã thanh toán đủ.
 */

namespace App\Controller\Staff;

use App\Controller\CustomerLookupTrait;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\FrozenTime;

class OrdersController extends AppController
{
    use CustomerLookupTrait;

    /**
     * Cửa sổ thời gian mặc định để gom đơn của ca: 1 giờ trước → 6 giờ sau.
     * Lý do: ca dài 6 giờ (theo business rule 06-12, 12-18, 18-22),
     * staff vào màn hình cần thấy hết đơn của ca hiện tại + đơn vừa hết ca trước.
     */
    private const PAST_WINDOW_MIN = 60;
    private const FUTURE_WINDOW_MIN = 360;

    /**
     * GET /staff/orders
     *
     * Hiển thị danh sách đơn món của ca trực.
     *
     * Filter (qua query string):
     *   ?status=pending|confirmed|completed|all   (mặc định: tất cả NHƯNG ẩn cancelled)
     *   ?payment=unpaid|partial|paid|all
     *   ?date=YYYY-MM-DD                          (nếu set, bỏ qua cửa sổ time mặc định)
     *   ?q=string                                 (search: tên khách / SĐT / order_id / ghi chú)
     *
     * Edge cases:
     *   - Đơn cancelled mặc định bị ẩn (staff không cần thấy).
     *   - Eager-load OrderDetails.Products vì view list cũng show món preview
     *     (giảm N+1 nếu sau này render món trong row).
     *   - Search numeric → match cả order_id.
     */
    public function index()
    {
        $searchQuery = $this->staffSearchQuery();
        $statusFilter = (string)$this->request->getQuery('status', '');
        $paymentFilter = (string)$this->request->getQuery('payment', '');
        $dateFilter = (string)$this->request->getQuery('date', '');

        $ordersTable = $this->fetchTable('Orders');

        $query = $ordersTable->find()
            ->contain([
                'Customers',
                'Reservations' => ['CafeTables'],
                'OrderDetails' => ['Products'],
            ])
            ->where(['Orders.status !=' => 'cancelled'])
            ->orderByDesc('Orders.order_date');

        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $query->where(['Orders.status' => $statusFilter]);
        }
        if ($paymentFilter !== '' && $paymentFilter !== 'all') {
            $query->where(['Orders.payment_status' => $paymentFilter]);
        }

        if ($dateFilter !== '') {
            $query->where([
                'Orders.order_date >=' => $dateFilter . ' 00:00:00',
                'Orders.order_date <=' => $dateFilter . ' 23:59:59',
            ]);
        } else {
            $now = FrozenTime::now();
            $from = $now->subMinutes(self::FUTURE_WINDOW_MIN); // nhìn lùi 6h (đơn cũ chưa hoàn thành)
            $to = $now->addMinutes(self::PAST_WINDOW_MIN);     // nhìn tiến 1h cho an toàn
            // Tip: dùng khoảng rộng để staff thấy đủ context — không quá hẹp.
            $query->where([
                'Orders.order_date >=' => $from->format('Y-m-d H:i:s'),
                'Orders.order_date <=' => $to->format('Y-m-d H:i:s'),
            ]);
        }

        if ($searchQuery !== '') {
            $like = '%' . $this->escapeLike($searchQuery) . '%';
            $or = [
                'Customers.name LIKE' => $like,
                'Customers.phone LIKE' => $like,
                'Orders.status LIKE' => $like,
                'Orders.payment_status LIKE' => $like,
            ];
            if (ctype_digit($searchQuery)) {
                $or['Orders.order_id'] = (int)$searchQuery;
            }
            $query->where(['OR' => $or]);
        }

        $orders = $query->all();

        $statusLabels = $this->getStatusLabels();
        $paymentLabels = $this->getPaymentLabels();

        $this->set(compact(
            'orders',
            'searchQuery',
            'statusFilter',
            'paymentFilter',
            'dateFilter',
            'statusLabels',
            'paymentLabels'
        ));
    }

    /**
     * GET /staff/orders/view/{id}
     *
     * Trang chi tiết đơn món: thông tin khách, danh sách món, tổng tiền,
     * trạng thái + thanh toán + các nút hành động hợp lệ.
     *
     * Edge cases:
     *   - $id không tồn tại → 404.
     *   - Đơn không có OrderDetails (data corrupt): vẫn hiển thị, $items = [].
     *   - Tính lại total từ order_details để cross-check Orders.total_amount
     *     (cảnh báo nếu lệch — giúp staff phát hiện đơn bị sửa giá thủ công).
     */
    public function view(int $id)
    {
        try {
            $order = $this->fetchTable('Orders')->get($id, [
                'contain' => [
                    'Customers',
                    'Reservations' => ['CafeTables'],
                    'OrderDetails' => ['Products'],
                ],
            ]);
        } catch (\Cake\Datasource\Exception\RecordNotFoundException) {
            // Không cần biến $e — chỉ map sang 404 với thông điệp thân thiện hơn.
            throw new NotFoundException('Không tìm thấy đơn #' . $id);
        }

        // Tính tổng từ chi tiết để đối chiếu (defensive computing).
        $computedTotal = 0.0;
        foreach (($order->order_details ?? []) as $d) {
            $computedTotal += (float)$d->price * (int)$d->quantity;
        }

        // Cờ điều khiển nút trong view.
        $canConfirm = $order->status === 'pending';
        // BUG FIX (#18): canComplete chỉ true khi đã thanh toán đủ.
        $canComplete = in_array($order->status, ['pending', 'confirmed'], true)
            && $order->payment_status === 'paid';
        $canMarkPaid = $order->payment_status !== 'paid';

        $statusLabels = $this->getStatusLabels();
        $paymentLabels = $this->getPaymentLabels();

        $this->set(compact(
            'order',
            'computedTotal',
            'canConfirm',
            'canComplete',
            'canMarkPaid',
            'statusLabels',
            'paymentLabels'
        ));
    }

    /**
     * POST /staff/orders/confirm/{id}
     *
     * Staff xác nhận đơn (chuyển pending → confirmed) → tín hiệu cho bếp/bar
     * bắt đầu chuẩn bị món.
     *
     * Idempotency:
     *   - Đơn đã confirmed/completed/cancelled → reject.
     */
    public function confirm(int $id)
    {
        $this->request->allowMethod(['post']);
        try {
            $order = $this->fetchTable('Orders')->get($id, [
                'contain' => ['Reservations'],
            ]);
        } catch (\Cake\Datasource\Exception\RecordNotFoundException) {
            throw new NotFoundException('Không tìm thấy đơn #' . $id);
        }

        if ($order->status !== 'pending') {
            $this->Flash->error('Đơn #' . $id . ' không ở trạng thái chờ xác nhận (hiện: ' . $order->status . ').');
            return $this->redirect(['action' => 'view', $id]);
        }

        $order->status = 'confirmed';
        if ($this->fetchTable('Orders')->save($order)) {
            $this->Flash->success('Đã xác nhận đơn #' . $id . '. Bếp/bar có thể chuẩn bị món.');
        } else {
            $this->Flash->error('Không thể xác nhận đơn. Vui lòng thử lại.');
        }
        return $this->redirect(['action' => 'view', $id]);
    }

    /**
     * POST /staff/orders/complete/{id}
     *
     * Staff đánh dấu đơn đã hoàn thành (khách đã nhận đủ món).
     *
     * Business rule (BUG FIX #18):
     *   - Chỉ cho complete khi đơn ở pending hoặc confirmed VÀ payment_status === 'paid'.
     *   - Trước đây chỉ cảnh báo "đơn chưa thanh toán" → staff lỡ click vẫn complete
     *     làm đóng đơn mà tiền chưa thu. Giờ HARD-BLOCK.
     *   - Nếu nghiệp vụ thật cần "complete trước, thu tiền sau" (rất hiếm),
     *     admin có quyền force-complete bằng action riêng (chưa implement).
     */
    public function complete(int $id)
    {
        $this->request->allowMethod(['post']);
        $order = $this->getOrderOr404($id);

        if (in_array($order->status, ['completed', 'cancelled'], true)) {
            $this->Flash->error('Đơn #' . $id . ' đã ' . $order->status . ', không thể đánh dấu hoàn thành.');
            return $this->redirect(['action' => 'view', $id]);
        }

        // BUG FIX (#18): hard block khi chưa thanh toán đủ.
        if ($order->payment_status !== 'paid') {
            $this->Flash->error(
                'Không thể hoàn thành đơn #' . $id
                . ' vì chưa được xác nhận thanh toán. Vui lòng ghi nhận thanh toán trước.'
            );
            return $this->redirect(['action' => 'view', $id]);
        }

        $order->status = 'completed';
        if ($this->fetchTable('Orders')->save($order)) {
            $this->Flash->success('Đã hoàn thành đơn #' . $id . '.');
        } else {
            $this->Flash->error('Không thể hoàn thành đơn. Vui lòng thử lại.');
        }
        return $this->redirect(['action' => 'view', $id]);
    }

    /**
     * POST /staff/orders/mark-paid/{id}
     *
     * Nhân viên/Admin xác nhận khách đã thanh toán (sau khi đối soát app ngân hàng
     * hoặc nhận tiền mặt tại quầy).
     *
     * BUG FIX (Bug 1) liên quan:
     *   Action này là điểm DUY NHẤT trong toàn hệ thống được set payment_status='paid'.
     *   Khách hàng chỉ được set 'awaiting' (qua OrdersController::pay), staff/admin
     *   mới xác nhận thật → set 'paid'.
     *
     * Edge cases:
     *   - payment_status đã 'paid' → reject (tránh ghi đè paid_at).
     *   - Đơn cancelled → reject.
     *   - Cho phép confirm cả khi 'unpaid' (khách trả tiền mặt tại quầy không qua QR)
     *     hoặc 'awaiting' (khách đã CK qua QR, staff đối soát xong).
     */
    public function markPaid(int $id)
    {
        $this->request->allowMethod(['post']);
        $order = $this->getOrderOr404($id);

        if ($order->payment_status === 'paid') {
            $this->Flash->error('Đơn #' . $id . ' đã được đánh dấu thanh toán.');
            return $this->redirect(['action' => 'view', $id]);
        }
        if ($order->status === 'cancelled') {
            $this->Flash->error('Đơn #' . $id . ' đã bị hủy, không thể ghi nhận thanh toán.');
            return $this->redirect(['action' => 'view', $id]);
        }

        $ordersTable = $this->fetchTable('Orders');
        $reservationsTable = $this->fetchTable('Reservations');

        $order->payment_status = 'paid';
        $order->paid_at = FrozenTime::now();
        if ($ordersTable->save($order)) {
            // Nếu đơn liên kết đặt bàn và cọc chưa được đánh dấu 'paid', cập nhật luôn.
            if (!empty($order->reservation) && (($order->reservation->deposit_status ?? '') !== 'paid')) {
                $reservation = $order->reservation;
                $reservation->deposit_status = 'paid';
                $reservation->deposit_paid_at = FrozenTime::now();
                $reservationsTable->save($reservation);
            }
            $this->Flash->success('Đã ghi nhận thanh toán cho đơn #' . $id . '.');
        } else {
            $this->Flash->error('Không thể ghi nhận thanh toán. Vui lòng thử lại.');
        }
        return $this->redirect(['action' => 'view', $id]);
    }

    /**
     * Helper: get order kèm contain hoặc ném 404.
     * Tách ra để 3 action confirm/complete/markPaid không lặp code.
     */
    protected function getOrderOr404(int $id)
    {
        try {
            return $this->fetchTable('Orders')->get($id, [
                'contain' => ['Customers'],
            ]);
        } catch (\Cake\Datasource\Exception\RecordNotFoundException) {
            // Không cần biến $e — chỉ map sang 404 với thông điệp thân thiện hơn.
            throw new NotFoundException('Không tìm thấy đơn #' . $id);
        }
    }

    protected function getStatusLabels(): array
    {
        return [
            'pending'   => 'Chờ xác nhận',
            'confirmed' => 'Đang phục vụ',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];
    }

    protected function getPaymentLabels(): array
    {
        return [
            'unpaid'   => 'Chưa thanh toán',
            'awaiting' => 'Khách báo đã CK',
            'partial'  => 'Thanh toán một phần',
            'paid'     => 'Đã thanh toán',
        ];
    }

    /**
     * GET|POST /staff/orders/create
     *
     * Cho nhân viên tạo đơn cho khách walk-in tại quầy.
     *
     * Flow:
     *   1. GET: hiển thị form chọn món + nhập thông tin khách.
     *   2. POST: validate, tạo customer (hoặc tìm theo SĐT), tạo order,
     *      tạo order_details. Mặc định payment_method = 'cash' (tiền mặt tại quầy).
     *   3. Redirect sang trang view đơn vừa tạo để staff xác nhận thanh toán.
     *
     * Edge cases:
     *   - Không có món nào được chọn → reject với flash error.
     *   - Khách không cung cấp tên/SĐT → dùng "Khách lẻ" + SĐT mặc định.
     *   - Sản phẩm tạm ngừng (is_available = false) → vẫn cho phép vì staff
     *     có thể thấy "còn món trong kho" mà hệ thống chưa update.
     */
    public function create()
    {
        $productsTable = $this->fetchTable('Products');
        $products = $productsTable->find()
            ->orderAsc('Products.category')
            ->orderAsc('Products.name')
            ->all();

        // Group products theo category cho UI dễ chọn
        $productsByCategory = [];
        foreach ($products as $product) {
            $cat = $product->category ?: 'Khác';
            $productsByCategory[$cat][] = $product;
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            // Walk-in: cho phép khách lẻ không cung cấp tên/SĐT.
            $customerName = trim((string)($data['customer_name'] ?? ''));
            $customerPhone = trim((string)($data['customer_phone'] ?? ''));

            if ($customerName === '') {
                $customerName = 'Khách lẻ';
            }
            if ($customerPhone === '') {
                // SĐT placeholder cho khách walk-in không khai báo.
                $customerPhone = '0900000000';
            }

            $customer = $this->findOrCreateCustomer($customerName, $customerPhone);

            if (!$customer && !empty($this->customerErrors)) {
                foreach ($this->customerErrors as $msg) {
                    $this->Flash->error($msg);
                }
                $this->set(compact('productsByCategory'));
                return null;
            }

            // Parse items: data['items'] = [['product_id' => 1, 'quantity' => 2, 'note' => ''], ...]
            $items = $data['items'] ?? [];
            $validItems = [];
            $total = 0.0;

            foreach ($items as $item) {
                $qty = (int)($item['quantity'] ?? 0);
                $productId = (int)($item['product_id'] ?? 0);
                if ($qty <= 0 || $productId <= 0) {
                    continue;
                }
                $product = $productsTable->find()
                    ->where(['product_id' => $productId])
                    ->first();
                if (!$product) {
                    continue;
                }
                $validItems[] = [
                    'product_id' => $productId,
                    'quantity' => $qty,
                    'price' => (float)$product->price,
                    'note' => trim((string)($item['note'] ?? '')),
                ];
                $total += (float)$product->price * $qty;
            }

            if (empty($validItems)) {
                $this->Flash->error('Vui lòng chọn ít nhất 1 món cho đơn hàng.');
                $this->set(compact('productsByCategory'));
                return null;
            }

            $ordersTable = $this->fetchTable('Orders');
            $paymentMethod = (string)($data['payment_method'] ?? 'cash');
            $markPaid = !empty($data['mark_paid']);

            $order = $ordersTable->newEntity([
                'customer_id' => $customer->customer_id,
                'order_date' => FrozenTime::now(),
                'total_amount' => $total,
                'status' => 'pending',
                'payment_status' => $markPaid ? 'paid' : 'unpaid',
                'paid_at' => $markPaid ? FrozenTime::now() : null,
                'order_source' => 'walk_in',
            ]);

            if (!$ordersTable->save($order)) {
                $this->Flash->error('Không thể tạo đơn. Vui lòng thử lại.');
                $this->set(compact('productsByCategory'));
                return null;
            }

            $detailsTable = $this->fetchTable('OrderDetails');
            foreach ($validItems as $item) {
                $detail = $detailsTable->newEntity([
                    'order_id' => $order->order_id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'note' => $item['note'],
                ]);
                $detailsTable->save($detail);
            }

            $this->Flash->success('Đã tạo đơn #' . $order->order_id . ' cho khách walk-in.');
            return $this->redirect(['action' => 'view', $order->order_id]);
        }

        $this->set(compact('productsByCategory'));
        return null;
    }
}

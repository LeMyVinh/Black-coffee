<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\CustomersTable;
use Cake\Event\EventInterface;
use Cake\I18n\FrozenTime;

class OrdersController extends AppController
{
    use CustomerLookupTrait;

    /**
     * Allows guests and logged-in customers to build and submit a pre-order.
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['cart', 'add', 'remove', 'checkout', 'confirm', 'pay']);
    }

    /**
     * Thêm 1 món vào giỏ session.
     *
     * BUG FIX (Bug 2):
     *   Trước đây dùng key cart[$product_id] → 2 lần đặt cùng món với 2 note khác
     *   nhau (ví dụ "Cà phê sữa - ít đường" và "Cà phê sữa - thêm sữa") bị merge
     *   thành 1 dòng và note sau ghi đè note trước.
     *
     *   Fix: dùng key tổ hợp "{product_id}|{md5(note)}" để mỗi (product, note)
     *   là một line item riêng. Khi note giống hệt nhau (kể cả rỗng), 2 lần thêm
     *   sẽ cộng quantity (đúng kỳ vọng UX).
     *
     *   Trong record `cart[$key]` vẫn giữ field `note` nguyên gốc để render.
     *
     * Edge cases:
     *   - Note có ký tự đặc biệt / multi-byte → mb_substr cắt 255 ký tự, md5 hash
     *     ASCII nên key luôn hợp lệ.
     *   - Note bị trim → md5('') ổn định: khách thêm 2 lần không note → cộng quantity.
     */
    public function add(int $id)
    {
        $quantity = max(1, (int)$this->request->getData('quantity', 1));
        $note = mb_substr(trim((string)$this->request->getData('note')), 0, 255);
        $product = $this->fetchTable('Products')->get($id);

        if ($product->is_available === false) {
            $this->Flash->error('Sản phẩm này tạm thời không thể đặt.');
            return $this->redirect(['controller' => 'Products', 'action' => 'view', $id]);
        }

        $cart = $this->getCart();
        $key = $this->buildCartKey($id, $note);
        $item = $cart[$key] ?? ['product_id' => $id, 'quantity' => 0, 'note' => $note];
        $item['quantity'] += $quantity;
        $item['note'] = $note; // luôn refresh đề phòng key trùng do migration cũ.
        $cart[$key] = $item;
        $this->saveCart($cart);

        $this->Flash->success('Đã thêm vào giỏ hàng.');
        return $this->redirect(['action' => 'cart']);
    }

    /**
     * Xóa 1 line item khỏi giỏ.
     *
     * BUG FIX: nhận tham số $key (chuỗi tổ hợp) thay vì $id (int) — nếu vẫn dùng
     * $id thì xóa "Cà phê sữa" sẽ xóa luôn dòng "Cà phê sữa - ít đường".
     *
     * Edge case: tham số đến từ URL — phải decode (CakePHP đã decode sẵn) +
     * verify key tồn tại trong cart trước khi unset.
     */
    public function remove(string $key)
    {
        $cart = $this->getCart();
        if (isset($cart[$key])) {
            unset($cart[$key]);
            $this->saveCart($cart);
            $this->Flash->success('Đã xóa sản phẩm khỏi giỏ hàng.');
        }

        return $this->redirect(['action' => 'cart']);
    }

    /**
     * Shows the session cart and calculates totals from current product prices.
     *
     * BUG FIX (#22): nếu cart có item mà product đã bị xoá khỏi DB,
     * thông báo khách + tự prune để khách không bị "stuck" giỏ ma.
     */
    public function cart()
    {
        $cart = $this->getCart();
        $products = [];
        $total = 0.0;

        if (!empty($cart)) {
            $products = $this->findCartProducts($cart);

            // Detect orphan items (product đã bị xoá / disable) và prune.
            $pruned = false;
            foreach ($cart as $key => $item) {
                $pid = (int)($item['product_id'] ?? 0);
                $product = $products[$pid] ?? null;
                if (!$product) {
                    unset($cart[$key]);
                    $pruned = true;
                    continue;
                }
                $total += (float)$product->price * $item['quantity'];
            }
            if ($pruned) {
                $this->saveCart($cart);
                $this->Flash->error('Một số sản phẩm trong giỏ không còn khả dụng và đã được gỡ.');
            }
        }

        $this->set(compact('cart', 'products', 'total'));
    }

    /**
     * Customer checkout: biến giỏ session thành Order chính thức.
     *
     * BUG FIX (Bug 1):
     *   Trước đây có checkbox "Thanh toán ngay" → khách tự tick là payment_status='paid'.
     *   Đó là sai: khách không thể tự xác nhận đã thanh toán. Phải:
     *     1. Order luôn tạo ở payment_status='unpaid'.
     *     2. Sau khi tạo, redirect khách sang trang xem QR ngân hàng.
     *     3. Khách quét QR + chuyển khoản (ngoài hệ thống).
     *     4. Khách bấm "Tôi đã chuyển khoản" → payment_status='awaiting'.
     *     5. Admin/Staff đối soát app ngân hàng → xác nhận → payment_status='paid'.
     *
     *   Đồng nhất với luồng đặt cọc reservation.
     *
     * BUG FIX (#12 + #22): kiểm lại availability của từng item TẠI THỜI ĐIỂM
     *   checkout (không tin cache cart). Nếu có món bị disable/xóa giữa lúc cart
     *   và checkout, prune khỏi cart + flash WARNING cho khách thay vì silently
     *   tính lại total. Khách phải xác nhận giỏ mới rồi mới submit lần nữa.
     */
    public function checkout()
    {
        $order = $this->fetchTable('Orders')->newEmptyEntity();
        $cart = $this->getCart();
        $customerProfile = $this->loggedCustomerProfile();

        if (empty($cart)) {
            $this->Flash->error('Giỏ hàng của bạn đang trống.');
            return $this->redirect(['action' => 'cart']);
        }

        // BUG FIX (#12, #22): Prune sản phẩm không còn hợp lệ TRƯỚC khi vào logic POST.
        // Cart key dạng "{product_id}|{md5(note)}". Item có product không tồn tại
        // hoặc is_available=false → xoá khỏi cart + báo khách.
        $products = $this->findCartProducts($cart);
        $invalidKeys = [];
        foreach ($cart as $key => $item) {
            $pid = (int)($item['product_id'] ?? 0);
            $product = $products[$pid] ?? null;
            if (!$product) {
                $invalidKeys[$key] = 'không còn tồn tại';
            } elseif ($product->is_available === false) {
                $invalidKeys[$key] = 'tạm hết hàng (' . h($product->name) . ')';
            }
        }
        if (!empty($invalidKeys)) {
            foreach ($invalidKeys as $key => $reason) {
                unset($cart[$key]);
            }
            $this->saveCart($cart);
            $this->Flash->error(
                'Một số món đã bị bỏ khỏi giỏ vì ' . implode(', ', array_unique(array_values($invalidKeys)))
                . '. Vui lòng kiểm tra lại giỏ trước khi đặt món.'
            );
            return $this->redirect(['action' => 'cart']);
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            if ($customerProfile) {
                $customer = $this->fetchTable('Customers')->get($customerProfile['customer_id']);
            } else {
                $customer = $this->findOrCreateCustomer(
                    (string)($data['name'] ?? ''),
                    (string)($data['phone'] ?? '')
                );
            }

            // Hiển thị error chi tiết (sai tên hay sai SĐT) thay vì 1 message chung.
            if (!$customer && !empty($this->customerErrors)) {
                foreach ($this->customerErrors as $msg) {
                    $this->Flash->error($msg);
                }
            } elseif ($customer && $customer->customer_id) {
                $orderDetails = [];
                $total = 0.0;
                $products = $this->findCartProducts($cart);

                foreach ($cart as $item) {
                    $product = $products[$item['product_id']] ?? null;
                    if (!$product || $product->is_available === false) {
                        continue;
                    }
                    $orderDetails[] = [
                        'product_id' => $product->product_id,
                        'quantity' => $item['quantity'],
                        'price' => $product->price,
                        'note' => $item['note'] ?? '',
                    ];
                    $total += (float)$product->price * $item['quantity'];
                }

                if (empty($orderDetails)) {
                    $this->Flash->error('Giỏ hàng không còn sản phẩm hợp lệ để đặt.');
                } else {
                    // BUG FIX: Gắn reservation_id khi khách có đặt bàn đã xác nhận cọc.
                    // Trước đây order tạo ra không link booking → trang pay không trừ được tiền cọc.
                    $linkableReservation = $this->findLinkableReservation((int)$customer->customer_id);

                    $order = $this->fetchTable('Orders')->patchEntity($order, [
                        'customer_id' => $customer->customer_id,
                        'reservation_id' => $linkableReservation?->reservation_id,
                        'order_date' => FrozenTime::now(),
                        'total_amount' => $total,
                        'status' => 'pending',
                        // BUG FIX: luôn 'unpaid' khi mới tạo. Tuyệt đối không cho khách
                        // tự gán 'paid'. Admin/Staff verify sau khi đối soát ngân hàng.
                        'payment_status' => 'unpaid',
                        'paid_at' => null,
                        'order_details' => $orderDetails,
                    ], ['associated' => ['OrderDetails']]);

                    if ($this->fetchTable('Orders')->save($order)) {
                        $this->clearCart();
                        $this->Flash->success('Đặt món thành công. Vui lòng thanh toán qua QR để hoàn tất.');

                        return $this->redirect(['action' => 'pay', $order->order_id]);
                    }
                    $this->Flash->error('Không thể hoàn tất đơn hàng. Vui lòng thử lại.');
                }
            } else {
                $this->Flash->error('Vui lòng nhập đầy đủ thông tin liên hệ.');
            }
        }

        $products = $this->findCartProducts($cart);
        $total = 0.0;
        foreach ($cart as $item) {
            $product = $products[$item['product_id']] ?? null;
            if ($product) {
                $total += (float)$product->price * $item['quantity'];
            }
        }

        // Hiển thị preview tiền cọc sẽ được trừ (nếu khách có booking đã xác nhận).
        $paymentPreview = ['deposit' => 0.0, 'payable' => $total];
        if ($customerProfile) {
            $linkable = $this->findLinkableReservation((int)$customerProfile['customer_id']);
            if ($linkable && (float)$linkable->deposit_amount > 0) {
                $paymentPreview['deposit'] = (float)$linkable->deposit_amount;
                $paymentPreview['payable'] = max(0.0, $total - $paymentPreview['deposit']);
            }
        }

        $this->set(compact('order', 'cart', 'products', 'total', 'customerProfile', 'paymentPreview'));
    }

    /**
     * Displays the order receipt after checkout.
     */
    public function confirm(int $id)
    {
        $order = $this->fetchTable('Orders')->get($id, [
            'contain' => ['Customers', 'OrderDetails.Products'],
        ]);
        $this->set(compact('order'));
    }

    /**
     * BUG FIX (Bug 1): Trang thanh toán QR cho đơn món.
     *
     * Luồng nghiệp vụ đúng (đồng nhất với /reservations/pay):
     *   1. Khách checkout xong → tự redirect vào đây.
     *   2. Trang hiện QR VietQR với amount = order.total_amount, nội dung gồm
     *      mã đơn + SĐT để admin đối chiếu trong app bank.
     *   3. Khách quét QR + chuyển khoản (ngoài hệ thống).
     *   4. Khách bấm "Tôi đã chuyển khoản" → POST + xác thực SĐT
     *        → payment_status='awaiting' (chờ admin/staff verify).
     *   5. Admin/Staff mở app bank, đối soát → bấm "Đã nhận tiền"
     *        → payment_status='paid' (làm ở Staff\OrdersController::markPaid).
     *
     * Edge cases:
     *   - Đơn đã 'paid': reject (tránh ghi đè paid_at).
     *   - Đơn đã 'awaiting': reject (tránh khách spam click).
     *   - SĐT không khớp customer của đơn → reject để chống stranger thao tác hộ.
     *   - Đơn cancelled: reject (không thể trả tiền cho đơn đã hủy).
     */
    public function pay(int $id)
    {
        $order = $this->fetchTable('Orders')->get($id, [
            'contain' => ['Customers', 'OrderDetails.Products', 'Reservations'],
        ]);

        if ($this->request->is('post')) {
            // BUG FIX (#4): rate limit — chống spam click "Tôi đã chuyển khoản".
            if (!$this->rateLimit('pay_order_' . $id, 3, 60)) {
                $this->Flash->error('Bạn thao tác quá nhanh. Vui lòng đợi 1 phút rồi thử lại.');
                return $this->redirect(['action' => 'pay', $id]);
            }

            $data = $this->request->getData();
            $rawPhone = (string)($data['phone'] ?? '');

            // 1) Validate FORMAT trước (chống nhập "abc" / "0905xx").
            $phoneErrors = CustomersTable::validateContactInput(null, $rawPhone);
            // 2) Normalize để so khớp với customer.phone đã chuẩn hoá khi tạo order.
            $phone = CustomersTable::normalizePhone($rawPhone);

            if (!empty($phoneErrors['phone'])) {
                $this->Flash->error($phoneErrors['phone']);
            } elseif ($order->customer && $order->customer->phone !== $phone) {
                $this->Flash->error('Số điện thoại không khớp với thông tin đơn. Vui lòng thử lại.');
            } elseif ($order->status === 'cancelled') {
                $this->Flash->error('Đơn hàng đã bị hủy, không thể thanh toán.');
            } elseif ($order->payment_status === 'paid') {
                $this->Flash->error('Đơn này đã được nhân viên xác nhận thanh toán.');
            } elseif ($order->payment_status === 'awaiting') {
                $this->Flash->error('Hệ thống đã ghi nhận. Nhân viên đang đối soát ngân hàng (trong vòng 30 phút).');
            } else {
                // CHỈ ghi nhận khách báo. KHÔNG set 'paid' — đó là quyền staff/admin.
                $order->payment_status = 'awaiting';
                // paid_at ở đây mang nghĩa "khách báo đã CK lúc này".
                $order->paid_at = FrozenTime::now();

                if ($this->fetchTable('Orders')->save($order)) {
                    $this->Flash->success('Đã ghi nhận báo cáo chuyển khoản. Nhân viên sẽ xác nhận trong vòng 30 phút.');
                    return $this->redirect(['action' => 'pay', $order->order_id]);
                }
                $this->Flash->error('Không thể ghi nhận. Vui lòng thử lại.');
            }
        }

        // BUG FIX: Đơn cũ có thể thiếu reservation_id — tự tìm booking hợp lệ để trừ cọc.
        $order = $this->resolveOrderReservation($order);
        $paymentSummary = $this->buildPaymentSummary($order);

        $this->set(compact('order', 'paymentSummary'));
    }

    /**
     * Tìm booking đang active của khách để gắn vào order mới.
     *
     * Điều kiện nghiệp vụ:
     *   - deposit_status = 'paid' (admin đã xác nhận cọc — mới được offset vào bill).
     *   - status ∈ pending|confirmed|serving (booking còn hiệu lực).
     *   - reservation_time chưa quá 3 giờ (cho phép khách đến trễ nhẹ).
     *
     * Lấy booking gần nhất theo thời gian đặt.
     */
    protected function findLinkableReservation(int $customerId): ?\App\Model\Entity\Reservation
    {
        if ($customerId <= 0) {
            return null;
        }

        $cutoff = FrozenTime::now()->subHours(3);

        return $this->fetchTable('Reservations')->find()
            ->where([
                'Reservations.customer_id' => $customerId,
                'Reservations.deposit_status' => 'paid',
                'Reservations.status IN' => ['pending', 'confirmed', 'serving'],
                'Reservations.reservation_time >=' => $cutoff,
            ])
            ->orderByAsc('Reservations.reservation_time')
            ->first();
    }

    /**
     * Gắn reservation vào order nếu thiếu (retro-fix cho đơn tạo trước khi có logic link).
     *
     * Persist reservation_id về DB để staff/admin đối soát nhất quán.
     */
    protected function resolveOrderReservation(\App\Model\Entity\Order $order): \App\Model\Entity\Order
    {
        if (!empty($order->reservation)) {
            return $order;
        }

        $customerId = (int)($order->customer_id ?? 0);
        if ($customerId <= 0) {
            return $order;
        }

        $reservation = $this->findLinkableReservation($customerId);
        if (!$reservation) {
            return $order;
        }

        $order->reservation = $reservation;
        if (empty($order->reservation_id)) {
            $order->reservation_id = $reservation->reservation_id;
            $this->fetchTable('Orders')->save($order);
        }

        return $order;
    }

    /**
     * Tính số tiền khách thực sự phải CK sau khi trừ tiền cọc đặt bàn.
     *
     * @return array{raw_total: float, deposit: float, payable: float}
     */
    protected function buildPaymentSummary(\App\Model\Entity\Order $order): array
    {
        $rawTotal = (float)$order->total_amount;
        $deposit = 0.0;

        $reservation = $order->reservation ?? null;
        if (
            $reservation
            && (float)($reservation->deposit_amount ?? 0) > 0
            && ($reservation->deposit_status ?? '') === 'paid'
        ) {
            $deposit = (float)$reservation->deposit_amount;
        }

        return [
            'raw_total' => $rawTotal,
            'deposit' => $deposit,
            'payable' => max(0.0, $rawTotal - $deposit),
        ];
    }

    /**
     * Tạo cart key tổ hợp (product_id|md5(note)).
     *
     * Phương án thay thế đã cân nhắc & loại:
     *   - Random uuid mỗi lần add: vi phạm UX "thêm lần 2 cùng note → cộng quantity".
     *   - Auto-increment index: khó debug khi reload session, không idempotent.
     *
     * Ưu điểm md5(note):
     *   - Deterministic: cùng note → cùng key → cộng quantity.
     *   - Không bị conflict ký tự đặc biệt trong note khi nhét vào array key.
     *
     * Tradeoff:
     *   - Md5 collision lý thuyết tồn tại nhưng xác suất ~0 trong context note < 255 chars.
     */
    protected function buildCartKey(int $productId, string $note): string
    {
        return $productId . '|' . md5($note);
    }

    /**
     * Reads the isolated session cart for the current browser/account.
     */
    protected function getCart(): array
    {
        $session = $this->request->getSession();
        return $session->read('cart') ?? [];
    }

    /**
     * Persists the isolated cart back into the CakePHP session.
     */
    protected function saveCart(array $cart): void
    {
        $this->request->getSession()->write('cart', $cart);
    }

    /**
     * Clears only the current visitor's cart after successful checkout.
     */
    protected function clearCart(): void
    {
        $this->request->getSession()->delete('cart');
    }

    /**
     * Loads cart products and returns them keyed by product id.
     *
     * CakePHP 5 removed `indexBy()` from `SelectQuery`, so this method maps the
     * result set after execution while keeping template access as `$products[$id]`.
     *
     * BUG FIX:
     *   Trước đây dùng array_keys($cart) làm danh sách product_id để query.
     *   Sau khi đổi cart key thành "{product_id}|{md5(note)}" (Bug 2 fix),
     *   array_keys($cart) trả về string như "11|d41d8cd..." → MySQL IntegerType
     *   ném InvalidArgumentException khi cast về int.
     *
     *   Fix: lấy product_id từ field item['product_id'] trong VALUE của cart,
     *   không phải từ KEY. Dùng array_unique để gộp khi cùng product có nhiều note.
     */
    protected function findCartProducts(array $cart): array
    {
        if (empty($cart)) {
            return [];
        }

        // Lấy product_id từ value (đúng), không phải từ key (sai sau khi đổi key format).
        $productIds = [];
        foreach ($cart as $item) {
            if (isset($item['product_id'])) {
                $productIds[] = (int)$item['product_id'];
            }
        }
        $productIds = array_values(array_unique($productIds));

        if (empty($productIds)) {
            return [];
        }

        $products = [];
        $resultSet = $this->fetchTable('Products')->find()
            ->where(['product_id IN' => $productIds])
            ->all();

        foreach ($resultSet as $product) {
            $products[$product->product_id] = $product;
        }

        return $products;
    }
}

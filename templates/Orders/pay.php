<?php
/**
 * Customer · Orders · pay.php
 *
 * Trang thanh toán đơn món qua QR (BUG FIX Bug 1).
 *
 * Mục đích:
 *   - Hiển thị QR VietQR + nội dung CK + nút "Tôi đã chuyển khoản".
 *   - Cho khách báo cáo CK xong → payment_status='awaiting'.
 *   - Nhân viên/Admin mới được set 'paid' (qua Staff\OrdersController::markPaid).
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Order $order
 *
 * Edge cases UI:
 *   - payment_status='unpaid' → hiện QR + nút "Tôi đã chuyển khoản".
 *   - payment_status='awaiting' → ẩn QR, hiện banner vàng "Đang chờ xác nhận".
 *   - payment_status='paid' → ẩn QR, hiện banner xanh "Đã xác nhận".
 *   - status='cancelled' → ẩn QR, hiện banner đỏ "Đơn đã hủy".
 *
 * Suggestions:
 *   - Thay vì VietQR external image, tự sinh QR offline qua chillerlan/php-qrcode
 *     để không phụ thuộc bên thứ 3.
 *   - Auto refresh status sau 60s để khách thấy khi admin verify xong.
 */
$this->assign('title', 'Thanh toán đơn hàng');

// Controller đã resolve reservation + tính sẵn (tránh logic lặp ở view).
$paymentSummary = $paymentSummary ?? ['raw_total' => (float)$order->total_amount, 'deposit' => 0.0, 'payable' => (float)$order->total_amount];
$rawTotal = (float)$paymentSummary['raw_total'];
$deposit = (float)$paymentSummary['deposit'];
$payable = (float)$paymentSummary['payable'];

$amount = (int)$payable;
$phone = $order->customer->phone ?? '';
$orderCode = 'OD' . str_pad((string)$order->order_id, 3, '0', STR_PAD_LEFT);

// VietQR image: nội dung gồm cả mã đơn + SĐT để staff/admin dễ đối soát.
$qrUrl = '';
if ($order->payment_status === 'unpaid' && $payable > 0) {
    $qrUrl = 'https://img.vietqr.io/image/MB-0986418199-compact.png'
        . '?amount=' . $amount
        . '&addInfo=' . urlencode("TT $orderCode $phone")
        . '&accountName=BLACK%20COFFEE';
}
?>

<section class="admin-panel page-order-pay">
    <div class="page-header">
        <h1>Thanh toán đơn <?= h($orderCode) ?></h1>
        <p>Quét mã QR và xác nhận sau khi chuyển khoản.</p>
    </div>

    <div class="reservation-status-card" style="margin-top:16px;">
        <h2>📋 Thông tin đơn</h2>
        <ul>
            <li><strong>Mã đơn:</strong> <?= h($orderCode) ?></li>
            <li><strong>Khách hàng:</strong> <?= h($order->customer->name ?? '-') ?></li>
            <li><strong>SĐT:</strong> <?= h($phone) ?></li>
            <li><strong>Tổng tiền đơn:</strong>
                <span style="font-weight:600;">
                    <?= h(number_format($rawTotal, 0, '.', ',')) ?>₫
                </span>
            </li>
            <?php if ($deposit > 0): ?>
                <li><strong>💰 Tiền cọc đặt bàn:</strong>
                    <span style="color:#155724; font-weight:600;">
                        − <?= h(number_format($deposit, 0, '.', ',')) ?>₫
                    </span>
                </li>
                <li style="padding-top:8px; border-top:1px dashed #ddd; margin-top:8px;">
                    <strong>Còn phải trả:</strong>
                    <span style="color: var(--bc-gold); font-weight:700; font-size:1.15rem;">
                        <?= h(number_format($payable, 0, '.', ',')) ?>₫
                    </span>
                </li>
            <?php else: ?>
                <li><strong>Số tiền cần trả:</strong>
                    <span style="color: var(--bc-gold); font-weight:700; font-size:1.1rem;">
                        <?= h(number_format($payable, 0, '.', ',')) ?>₫
                    </span>
                </li>
            <?php endif; ?>
            <li><strong>Trạng thái đơn:</strong> <?= h($order->status) ?></li>
            <li><strong>Trạng thái thanh toán:</strong>
                <?php
                $pmLabel = [
                    'unpaid'   => 'Chưa thanh toán',
                    'awaiting' => 'Đang chờ nhân viên xác nhận',
                    'paid'     => 'Đã được nhân viên xác nhận',
                ][$order->payment_status] ?? $order->payment_status;
                ?>
                <span class="status-badge status-<?= h($order->payment_status) ?>"><?= h($pmLabel) ?></span>
            </li>
            <?php if (!empty($order->paid_at)): ?>
                <li><strong>🕐
                    <?= $order->payment_status === 'paid' ? 'Nhân viên xác nhận lúc' : 'Khách báo CK lúc' ?>:</strong>
                    <?= h(date('H:i d/m/Y', strtotime((string)$order->paid_at))) ?>
                </li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="order-items" style="margin-top:16px;">
        <h2>Sản phẩm trong đơn</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>SL</th>
                    <th>Ghi chú</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($order->order_details ?? []) as $d): ?>
                <tr>
                    <td><?= h($d->product->name ?? '-') ?></td>
                    <td><?= h($d->quantity) ?></td>
                    <td><?= h($d->note ?? '') ?></td>
                    <td><?= h(number_format((float)$d->price * (int)$d->quantity, 0, '.', ',')) ?>₫</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($order->status === 'cancelled'): ?>
        <div class="qr-payment-card" style="border-color:#721c24; background:#fdecea; margin-top:24px;">
            <h3 style="color:#721c24;">✖ Đơn đã hủy</h3>
            <p>Đơn hàng này đã bị hủy, không thể thanh toán nữa.</p>
        </div>
    <?php elseif ($order->payment_status === 'unpaid' && $payable <= 0): ?>
        <div class="qr-payment-card" style="border-color:#155724; background:#f1faf3; margin-top:24px;">
            <h3>✅ Đã đủ tiền cọc</h3>
            <p>Tiền cọc đặt bàn đã đủ chi trả đơn hàng này. Bạn không cần thanh toán thêm.</p>
            <p>Vui lòng đợi nhân viên xác nhận tại quầy.</p>
        </div>
    <?php elseif ($order->payment_status === 'unpaid' && $qrUrl !== ''): ?>
        <div class="qr-payment-card" style="margin-top:24px;">
            <h3>💳 Thanh toán qua QR</h3>
            <p>Quét mã QR bên dưới để chuyển khoản qua ngân hàng MB Bank:</p>

            <div class="qr-image-wrapper">
                <img src="<?= h($qrUrl) ?>" alt="QR Code thanh toán" class="qr-image">
            </div>

            <div class="qr-info">
                <?php if ($deposit > 0): ?>
                    <p><strong>Tổng đơn:</strong> <?= h(number_format($rawTotal, 0, '.', ',')) ?>₫</p>
                    <p><strong>Trừ cọc:</strong> − <?= h(number_format($deposit, 0, '.', ',')) ?>₫</p>
                    <p style="padding-top:6px; border-top:1px dashed #ccc;">
                        <strong>Số tiền cần chuyển:</strong>
                        <span style="color:var(--bc-gold); font-weight:700;">
                            <?= h(number_format($payable, 0, '.', ',')) ?>₫
                        </span>
                    </p>
                <?php else: ?>
                    <p><strong>Số tiền:</strong> <?= h(number_format($payable, 0, '.', ',')) ?>₫</p>
                <?php endif; ?>
                <p><strong>Nội dung CK:</strong> <code>TT <?= h($orderCode) ?> <?= h($phone) ?></code></p>
                <p><strong>Ngân hàng:</strong> MB Bank - BLACK COFFEE</p>
            </div>

            <div class="qr-notice">
                <p>⏱️ <strong>Lưu ý:</strong>
                    Sau khi chuyển khoản, hãy bấm nút bên dưới và nhập SĐT để xác thực.
                    Nhân viên sẽ đối soát giao dịch trong vòng 30 phút.
                </p>
            </div>

            <?= $this->Form->create(null, ['class' => 'admin-form', 'style' => 'margin-top:16px;']) ?>
                <?php /* Phone verify, format đồng nhất với các form khác. */ ?>
                <?= $this->Form->control('phone', [
                    'label' => '📞 Xác thực số điện thoại',
                    'required' => true,
                    'placeholder' => '0901234567',
                    'type' => 'tel',
                    'inputmode' => 'numeric',
                    'maxlength' => 15,
                    'pattern' => '0(3|5|7|8|9)[0-9]{8}',
                    'title' => 'SĐT 10 số, bắt đầu bằng 03/05/07/08/09.',
                    'autocomplete' => 'tel',
                ]) ?>
                <?= $this->Form->button('Tôi đã chuyển khoản', ['class' => 'auth-submit']) ?>
            <?= $this->Form->end() ?>
        </div>
    <?php elseif ($order->payment_status === 'awaiting'): ?>
        <div class="qr-payment-card" style="border-color:#856404; background:#fffbe6; margin-top:24px;">
            <h3>⏳ Đang chờ nhân viên xác nhận</h3>
            <p>
                Bạn đã báo chuyển khoản lúc
                <strong><?= $order->paid_at ? h(date('H:i d/m/Y', strtotime((string)$order->paid_at))) : '-' ?></strong>.
            </p>
            <div class="qr-notice">
                <p>
                    ⚠️ Vui lòng đợi tối đa 30 phút để nhân viên đối soát giao dịch trong app ngân hàng.
                    Khi tiền được xác nhận, đơn sẽ chuyển sang "Đã thanh toán" và bếp/bar bắt đầu chuẩn bị.
                </p>
            </div>
        </div>
    <?php elseif ($order->payment_status === 'paid'): ?>
        <div class="qr-payment-card" style="border-color:#155724; background:#f1faf3; margin-top:24px;">
            <h3>✅ Đã xác nhận thanh toán</h3>
            <p>Nhân viên đã xác nhận. Cảm ơn bạn đã đặt món tại Black Coffee.</p>
        </div>
    <?php endif; ?>

    <p style="margin-top:24px;">
        <?= $this->Html->link('← Quay lại menu', ['controller' => 'Products', 'action' => 'index'], ['class' => 'secondary-action']) ?>
    </p>
</section>

<style>
.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 600;
}
.status-unpaid   { background:#f8d7da; color:#721c24; }
.status-awaiting { background:#fff3cd; color:#856404; }
.status-paid     { background:#d4edda; color:#155724; }

.qr-payment-card {
    padding: 24px;
    border: 2px solid var(--bc-gold);
    border-radius: 12px;
    background: #fffef9;
    text-align: center;
}
.qr-payment-card h3 { margin:0 0 12px; color:var(--bc-coffee); font-size:1.3rem; }
.qr-payment-card > p { margin:0 0 20px; color:var(--bc-muted); }

.qr-image-wrapper {
    display:inline-block; padding:16px; background:#fff;
    border:2px solid var(--bc-line); border-radius:12px; margin:16px 0;
}
.qr-image { width:200px; height:200px; object-fit:contain; display:block; }

.qr-info {
    text-align:left; max-width:320px; margin:16px auto; padding:12px;
    background:rgba(255,255,255,0.7); border-radius:8px;
}
.qr-info p { margin:8px 0; font-size:0.9rem; }
.qr-info code { background:#f5f0e6; padding:2px 6px; border-radius:4px; font-family:monospace; }

.qr-notice {
    margin:16px 0; padding:12px 16px; border-radius:8px;
    background:#fff3cd; border-left:4px solid var(--bc-gold); text-align:left;
}
.qr-notice p { margin:0; font-size:0.85rem; color:#856404; }

.qr-payment-card .auth-submit { display:inline-block; width:auto; margin-top:8px; padding:10px 28px; }
</style>

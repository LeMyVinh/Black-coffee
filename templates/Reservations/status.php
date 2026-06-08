<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reservation|null $reservation
 * @var string $phone
 *
 * Trang khách hàng TRA CỨU trạng thái đặt bàn.
 *
 * Luồng nghiệp vụ đúng (hiển thị trong template):
 *   pending  + unpaid     → "Chờ thanh toán cọc"   (khách quét QR rồi bấm "Tôi đã CK")
 *   pending  + awaiting   → "Chờ quản lý xác nhận" (khách đã báo, admin chưa verify)
 *   confirmed+ paid       → "Đã xác nhận"          (admin verify xong → staff chuẩn bị)
 *   serving               → "Đang phục vụ"        (staff đã check-in)
 *   completed             → "Hoàn thành"
 *   cancelled             → "Đã hủy"
 *
 * Khách hàng KHÔNG được hiện QR thanh toán nếu deposit_status đã = awaiting/paid
 * (tránh khách CK 2 lần).
 */
$this->assign('title', 'Trạng thái đặt bàn');

// Chỉ hiển thị QR khi khách CHƯA báo chuyển khoản.
$qrUrl = '';
if ($reservation && $reservation->deposit_status === 'unpaid') {
    $depositAmount = (int)$reservation->deposit_amount;
    $phoneInQr = $reservation->customer->phone ?? '';
    $qrUrl = "https://img.vietqr.io/image/MB-0986418199-compact.png"
           . "?amount=" . $depositAmount
           . "&addInfo=Coc%20dat%20ban%20" . urlencode($phoneInQr)
           . "&accountName=BLACK%20COFFEE";
}

// Nhãn tiếng Việt cho status & deposit_status. Tách map ra để dễ đọc + dễ sửa.
$statusLabels = [
    'pending'   => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'serving'   => 'Đang phục vụ',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
$depositLabels = [
    'unpaid'   => 'Chưa thanh toán',
    'awaiting' => 'Đang chờ quản lý xác nhận',
    'paid'     => 'Đã được xác nhận',
];
?>

<section class="admin-panel page-reservation-status">
    <div class="page-header">
        <h1>Tra cứu đặt bàn</h1>
        <p>Nhập số điện thoại để kiểm tra trạng thái đặt bàn.</p>
    </div>

    <?= $this->Form->create(null, ['class' => 'admin-form']) ?>
        <?php /* Tra cứu chỉ cần SĐT — validate format giống các form khác. */ ?>
        <?= $this->Form->control('phone', [
            'label' => '📞 Số điện thoại',
            'required' => true,
            'value' => $phone,
            'placeholder' => '0901234567',
            'type' => 'tel',
            'inputmode' => 'numeric',
            'maxlength' => 15,
            'pattern' => '0(3|5|7|8|9)[0-9]{8}',
            'title' => 'SĐT 10 số, bắt đầu bằng 03/05/07/08/09.',
            'autocomplete' => 'tel',
        ]) ?>
        <?= $this->Form->button('Tra cứu', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>

    <?php if ($reservation): ?>
        <div class="reservation-status-card">
            <h2>📋 Thông tin đặt bàn</h2>
            <ul>
                <li><strong>🪑 Bàn:</strong> #<?= h($reservation->cafe_table->table_number ?? '-') ?></li>
                <li><strong>📅 Thời gian:</strong> <?= h($reservation->reservation_time) ?></li>
                <li><strong>👥 Số người:</strong> <?= h($reservation->number_of_people) ?> người</li>
                <li><strong>📊 Trạng thái:</strong>
                    <span class="status-badge status-<?= h($reservation->status) ?>">
                        <?= h($statusLabels[$reservation->status] ?? $reservation->status) ?>
                    </span>
                </li>
                <li><strong>💰 Tiền cọc:</strong>
                    <span style="color: var(--bc-gold); font-weight: 700;">
                        <?= h(number_format((float)$reservation->deposit_amount, 0, '.', ',')) ?>₫
                    </span>
                </li>
                <li><strong>✅ Trạng thái cọc:</strong>
                    <span class="status-badge status-<?= h($reservation->deposit_status) ?>">
                        <?= h($depositLabels[$reservation->deposit_status] ?? $reservation->deposit_status) ?>
                    </span>
                </li>
                <?php if ($reservation->paid_at): ?>
                    <li><strong>🕐 <?= $reservation->deposit_status === 'paid' ? 'Quản lý xác nhận lúc' : 'Khách báo chuyển khoản lúc' ?>:</strong>
                        <?= h(date('H:i d/m/Y', strtotime((string)$reservation->paid_at))) ?>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <?php /*
         * Hai trạng thái customer-facing sau khi đặt bàn:
         *   1. unpaid  → hiện QR + nút "Tôi đã chuyển khoản".
         *   2. awaiting→ hiện banner thông báo đang chờ admin verify.
         *   3. paid    → hiện banner "Đã xác nhận, vui lòng đến đúng giờ".
         */ ?>
        <?php if ($reservation->deposit_status === 'unpaid' && $qrUrl): ?>
            <div class="qr-payment-card">
                <h3>💳 Thanh toán tiền cọc qua QR</h3>
                <p>Quét mã QR dưới đây để chuyển tiền cọc qua ngân hàng MB:</p>

                <div class="qr-image-wrapper">
                    <img src="<?= h($qrUrl) ?>" alt="QR Code thanh toán" class="qr-image">
                </div>

                <div class="qr-info">
                    <p><strong>Số tiền:</strong> <?= h(number_format((int)$reservation->deposit_amount, 0, '.', ',')) ?>₫</p>
                    <p><strong>Nội dung CK:</strong> <code>Coc dat ban <?= h($reservation->customer->phone ?? '') ?></code></p>
                    <p><strong>Ngân hàng:</strong> MB Bank - BLACK COFFEE</p>
                </div>

                <div class="qr-notice">
                    <p>⏱️ <strong>Lưu ý:</strong> Sau khi chuyển khoản, hãy bấm nút bên dưới. Quản lý sẽ kiểm tra giao dịch và xác nhận trong vòng 30 phút.</p>
                </div>

                <?= $this->Html->link('Tôi đã chuyển khoản', ['action' => 'pay', $reservation->reservation_id], ['class' => 'auth-submit']) ?>
            </div>
        <?php elseif ($reservation->deposit_status === 'awaiting'): ?>
            <div class="qr-payment-card" style="border-color:#856404; background:#fffbe6;">
                <h3>⏳ Đang chờ quản lý xác nhận</h3>
                <p>
                    Bạn đã báo chuyển khoản lúc
                    <strong><?= $reservation->paid_at ? h(date('H:i d/m/Y', strtotime((string)$reservation->paid_at))) : '-' ?></strong>.
                </p>
                <div class="qr-notice">
                    <p>
                        ⚠️ Vui lòng đợi tối đa 30 phút để quản lý đối soát giao dịch trong app ngân hàng.
                        Khi tiền vào và được xác nhận, trạng thái sẽ chuyển sang "Đã xác nhận" và bàn của bạn được giữ chắc chắn.
                    </p>
                </div>
            </div>
        <?php elseif ($reservation->deposit_status === 'paid'): ?>
            <div class="qr-payment-card" style="border-color:#155724; background:#f1faf3;">
                <h3>✅ Đặt bàn đã được xác nhận</h3>
                <p>
                    Quản lý đã xác nhận tiền cọc. Vui lòng đến quán đúng giờ
                    <strong><?= h($reservation->reservation_time) ?></strong>.
                </p>
                <div class="qr-notice" style="background:#e8f5e9; border-left-color:#155724;">
                    <p style="color:#155724;">
                        💡 Khi đến quán, vui lòng cho nhân viên biết Mã đặt bàn hoặc số điện thoại để check-in.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<style>
.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-pending,
.status-unpaid {
    background: #fff3cd;
    color: #856404;
}

.status-awaiting {
    background: #d1ecf1;
    color: #0c5460;
}

.status-confirmed,
.status-paid {
    background: #d4edda;
    color: #155724;
}

.status-serving {
    background: #cfe2ff;
    color: #084298;
}

.status-completed {
    background: #e2e3e5;
    color: #383d41;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.qr-payment-card {
    padding: 24px;
    border: 2px solid var(--bc-gold);
    border-radius: 12px;
    background: #fffef9;
    margin-top: 24px;
    text-align: center;
}

.qr-payment-card h3 {
    margin: 0 0 12px;
    color: var(--bc-coffee);
    font-size: 1.3rem;
}

.qr-payment-card > p {
    margin: 0 0 20px;
    color: var(--bc-muted);
}

.qr-image-wrapper {
    display: inline-block;
    padding: 16px;
    background: #fff;
    border: 2px solid var(--bc-line);
    border-radius: 12px;
    margin: 16px 0;
}

.qr-image {
    width: 200px;
    height: 200px;
    object-fit: contain;
    display: block;
}

.qr-info {
    text-align: left;
    max-width: 300px;
    margin: 16px auto;
    padding: 12px;
    background: rgba(255,255,255,0.7);
    border-radius: 8px;
}

.qr-info p {
    margin: 8px 0;
    font-size: 0.9rem;
}

.qr-info code {
    background: #f5f0e6;
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
    color: var(--bc-espresso);
}

.qr-notice {
    margin: 16px 0;
    padding: 12px 16px;
    border-radius: 8px;
    background: #fff3cd;
    border-left: 4px solid var(--bc-gold);
    text-align: left;
}

.qr-notice p {
    margin: 0;
    font-size: 0.85rem;
    color: #856404;
}

.qr-payment-card .auth-submit {
    display: inline-block;
    width: auto;
    margin-top: 16px;
    padding: 12px 32px;
}
</style>

<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reservation $reservation
 *
 * Secure payment page with phone verification.
 */
$this->assign('title', 'Thanh toán đặt cọc');
?>

<section class="admin-panel page-reservation-pay">
    <div class="page-header">
        <h1>Thanh toán tiền cọc</h1>
        <p>Vui lòng xác thực số điện thoại để thanh toán.</p>
    </div>

    <div class="reservation-status-card">
        <h2>Thông tin đặt bàn</h2>
        <ul>
            <li><strong>Bàn:</strong> <?= h($reservation->cafe_table->table_number ?? '-') ?></li>
            <li><strong>Thời gian:</strong> <?= h($reservation->reservation_time) ?></li>
            <li><strong>Số người:</strong> <?= h($reservation->number_of_people) ?> người</li>
            <li><strong>Tiền cọc:</strong> <span style="color: var(--bc-gold); font-weight: 700; font-size: 1.1rem;"><?= h(number_format((float)$reservation->deposit_amount, 0, '.', ',')) ?>₫</span></li>
            <li><strong>Trạng thái:</strong> <?= h($reservation->status) ?></li>
        </ul>
    </div>

    <div class="payment-verification-card">
        <h3>🔒 Xác thực bảo mật</h3>
        <p>Để đảm bảo an toàn, vui lòng nhập số điện thoại đã dùng khi đặt bàn:</p>
        
        <?= $this->Form->create(null, ['class' => 'admin-form']) ?>
            <?php /* SĐT là yếu tố verify, phải đúng format và khớp với reservation. */ ?>
            <?= $this->Form->control('phone', [
                'label' => '📞 Số điện thoại',
                'required' => true,
                'placeholder' => '0901234567',
                'type' => 'tel',
                'inputmode' => 'numeric',
                'maxlength' => 15,
                'pattern' => '0(3|5|7|8|9)[0-9]{8}',
                'title' => 'SĐT 10 số, bắt đầu bằng 03/05/07/08/09.',
                'autocomplete' => 'tel',
            ]) ?>

            <div class="payment-notice">
                <p>⚠️ <strong>Lưu ý:</strong> Số điện thoại phải trùng với số đã đăng ký đặt bàn. Sau khi xác thực thành công, bạn mới có thể hoàn tất thanh toán.</p>
            </div>

            <?= $this->Form->button('Xác thực và thanh toán', ['class' => 'auth-submit']) ?>
        <?= $this->Form->end() ?>
    </div>
</section>

<style>
.payment-verification-card {
    padding: 24px;
    border: 2px solid var(--bc-gold);
    border-radius: 12px;
    background: #fffef9;
    margin-top: 24px;
}

.payment-verification-card h3 {
    margin: 0 0 12px;
    color: var(--bc-coffee);
    font-size: 1.2rem;
}

.payment-verification-card p {
    margin: 0 0 20px;
    color: var(--bc-muted);
    font-size: 0.95rem;
}

.payment-notice {
    margin: 16px 0;
    padding: 12px 16px;
    border-radius: 8px;
    background: #fff3cd;
    border-left: 4px solid var(--bc-gold);
}

.payment-notice p {
    margin: 0;
    font-size: 0.88rem;
    color: #856404;
    line-height: 1.5;
}
</style>

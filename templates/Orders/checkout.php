<?php
/**
 * Customer · Orders · checkout.php
 *
 * @var \App\View\AppView $this
 * @var array $cart
 * @var array $products
 * @var float $total
 * @var array|null $customerProfile
 * @var array $paymentPreview
 */
$this->assign('title', 'Thanh toán');
$paymentPreview = $paymentPreview ?? ['deposit' => 0.0, 'payable' => $total ?? 0.0];
?>

<section class="checkout-page">
    <div class="checkout-container">
        <div class="checkout-header">
            <h1>💳 Hoàn tất đặt món</h1>
            <p>Vui lòng nhập thông tin liên hệ để chúng tôi xác nhận đơn của bạn</p>
        </div>

        <?php if (empty($cart)): ?>
            <div class="checkout-empty">
                <p>🛒 Giỏ hàng của bạn đang trống</p>
                <?= $this->Html->link('Về menu', ['controller' => 'Products', 'action' => 'index'], ['class' => 'checkout-btn checkout-btn-primary']) ?>
            </div>
        <?php else: ?>
            <div class="checkout-grid">
                <div class="checkout-form-wrap">
                    <div class="checkout-card">
                        <h2>👤 Thông tin liên hệ</h2>

                        <?= $this->Form->create(null, ['class' => 'checkout-form']) ?>
                            <div class="form-row">
                                <label for="name">Họ và tên <span class="required">*</span></label>
                                <?= $this->Form->control('name', [
                                    'label' => false,
                                    'required' => true,
                                    'placeholder' => 'Nguyễn Văn A',
                                    'maxlength' => 80,
                                    'pattern' => '[A-Za-zÀ-ỹ\s\'\.\-]{2,80}',
                                    'title' => 'Họ tên chỉ gồm chữ cái và khoảng trắng (2–80 ký tự).',
                                    'autocomplete' => 'name',
                                    'id' => 'name',
                                    'value' => $customerProfile['name'] ?? null,
                                    'readonly' => !empty($customerProfile),
                                ]) ?>
                            </div>

                            <div class="form-row">
                                <label for="phone">Số điện thoại <span class="required">*</span></label>
                                <?= $this->Form->control('phone', [
                                    'label' => false,
                                    'required' => true,
                                    'placeholder' => '0901234567',
                                    'type' => 'tel',
                                    'inputmode' => 'numeric',
                                    'maxlength' => 15,
                                    'pattern' => '0(3|5|7|8|9)[0-9]{8}',
                                    'title' => 'SĐT 10 số, bắt đầu bằng 03/05/07/08/09.',
                                    'autocomplete' => 'tel',
                                    'id' => 'phone',
                                    'value' => $customerProfile['phone'] ?? null,
                                    'readonly' => !empty($customerProfile),
                                ]) ?>
                                <small>SĐT 10 số, bắt đầu bằng 03/05/07/08/09</small>
                                <?php if (!empty($customerProfile)): ?>
                                    <small>
                                        Thông tin lấy từ tài khoản.
                                        <?= $this->Html->link('Cập nhật hồ sơ', ['controller' => 'Users', 'action' => 'profile']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>

                            <div class="payment-notice">
                                <div class="notice-icon">💡</div>
                                <div>
                                    <strong>Hướng dẫn thanh toán</strong>
                                    <p>Sau khi xác nhận, hệ thống sẽ hiển thị mã QR chuyển khoản qua ngân hàng MB. Nhân viên sẽ kiểm tra giao dịch và xác nhận đơn của bạn.</p>
                                </div>
                            </div>

                            <div class="form-actions">
                                <?= $this->Html->link('← Quay lại giỏ', ['action' => 'cart'], ['class' => 'checkout-btn checkout-btn-ghost']) ?>
                                <?= $this->Form->button('Xác nhận đặt món →', ['class' => 'checkout-btn checkout-btn-primary']) ?>
                            </div>
                        <?= $this->Form->end() ?>
                    </div>
                </div>

                <aside class="checkout-summary">
                    <div class="checkout-card">
                        <h2>📋 Đơn hàng</h2>
                        <ul class="order-list">
                            <?php foreach ($cart as $item): ?>
                                <?php $product = $products[$item['product_id']] ?? null; ?>
                                <?php if (!$product) continue; ?>
                                <li class="order-item">
                                    <div class="order-item-info">
                                        <strong><?= h($product->name) ?></strong>
                                        <span class="order-item-qty">×<?= h($item['quantity']) ?></span>
                                        <?php if (!empty($item['note'])): ?>
                                            <em class="order-item-note">📝 <?= h($item['note']) ?></em>
                                        <?php endif; ?>
                                    </div>
                                    <span class="order-item-price">
                                        <?= h(number_format((float)$product->price * $item['quantity'], 0, '.', ',')) ?>₫
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="order-summary">
                            <div class="summary-row">
                                <span>Số món</span>
                                <strong><?= count($cart) ?> món</strong>
                            </div>
                            <div class="summary-row summary-total">
                                <span>Tổng tiền</span>
                                <strong><?= h(number_format($total, 0, '.', ',')) ?>₫</strong>
                            </div>
                            <?php if ($paymentPreview['deposit'] > 0): ?>
                                <div class="summary-row" style="color:#155724;">
                                    <span>Trừ tiền cọc đặt bàn</span>
                                    <strong>− <?= h(number_format($paymentPreview['deposit'], 0, '.', ',')) ?>₫</strong>
                                </div>
                                <div class="summary-row summary-total">
                                    <span>Dự kiến cần trả</span>
                                    <strong><?= h(number_format($paymentPreview['payable'], 0, '.', ',')) ?>₫</strong>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.checkout-page {
    background: #f6f3ef;
    min-height: 100vh;
    padding: 32px 0 60px;
}
.checkout-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}
.checkout-header {
    text-align: center;
    margin-bottom: 32px;
}
.checkout-header h1 {
    font-size: 32px;
    color: #2b2118;
    margin: 0 0 8px;
}
.checkout-header p { color: #7a6a5b; margin: 0; }

.checkout-empty {
    background: #fff;
    border-radius: 16px;
    padding: 60px 24px;
    text-align: center;
}
.checkout-empty p { font-size: 18px; color: #7a6a5b; margin: 0 0 20px; }

.checkout-grid {
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: 24px;
    align-items: start;
}
.checkout-card {
    background: #fff;
    border-radius: 12px;
    padding: 28px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
}
.checkout-card h2 {
    margin: 0 0 24px;
    font-size: 20px;
    color: #2b2118;
    padding-bottom: 16px;
    border-bottom: 1px solid #f0ebe4;
}

.checkout-form { display: flex; flex-direction: column; gap: 20px; }
.form-row { display: flex; flex-direction: column; gap: 6px; }
.form-row label {
    font-size: 14px;
    font-weight: 600;
    color: #2b2118;
}
.form-row label .required { color: #c0392b; }
.form-row small {
    font-size: 12px;
    color: #7a6a5b;
    margin-top: 4px;
}
.form-row input,
.checkout-form input[type="text"],
.checkout-form input[type="tel"] {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 15px;
    font-family: inherit;
    transition: border-color 0.2s;
    box-sizing: border-box;
}
.form-row input:focus,
.checkout-form input:focus {
    outline: none;
    border-color: #c8932e;
    box-shadow: 0 0 0 3px rgba(200, 147, 46, 0.1);
}

.payment-notice {
    background: #fff8e7;
    border-left: 4px solid #f5c97b;
    border-radius: 8px;
    padding: 14px 16px;
    display: flex;
    gap: 12px;
    align-items: flex-start;
}
.notice-icon { font-size: 24px; flex-shrink: 0; }
.payment-notice strong {
    display: block;
    color: #2b2118;
    margin-bottom: 4px;
    font-size: 14px;
}
.payment-notice p {
    margin: 0;
    font-size: 13px;
    color: #5a4d40;
    line-height: 1.5;
}

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 8px;
    flex-wrap: wrap;
}
.checkout-btn {
    flex: 1;
    min-width: 140px;
    padding: 14px 20px;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    text-align: center;
    cursor: pointer;
    border: none;
    font-size: 15px;
    transition: all 0.2s;
    display: inline-block;
}
.checkout-btn-primary { background: #2b2118; color: #f5c97b; }
.checkout-btn-primary:hover { background: #f5c97b; color: #2b2118; }
.checkout-btn-ghost {
    background: transparent;
    color: #2b2118;
    border: 1px solid #2b2118;
}
.checkout-btn-ghost:hover { background: #2b2118; color: #f5c97b; }

.checkout-summary {
    position: sticky;
    top: 24px;
}
.order-list { list-style: none; padding: 0; margin: 0 0 16px; }
.order-item {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px dashed #f0ebe4;
}
.order-item:last-child { border-bottom: none; }
.order-item-info { flex: 1; }
.order-item-info strong {
    display: block;
    color: #2b2118;
    font-size: 14px;
    margin-bottom: 2px;
}
.order-item-qty {
    font-size: 12px;
    color: #c8932e;
    font-weight: 600;
}
.order-item-note {
    display: block;
    margin-top: 4px;
    font-size: 12px;
    color: #7a6a5b;
    background: #fff8e7;
    padding: 4px 8px;
    border-radius: 4px;
    font-style: normal;
}
.order-item-price {
    color: #2b2118;
    font-weight: 600;
    font-size: 14px;
    white-space: nowrap;
}
.order-summary {
    border-top: 2px solid #f0ebe4;
    padding-top: 16px;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
    font-size: 14px;
    color: #5a4d40;
}
.summary-total {
    margin-top: 8px;
    padding-top: 12px;
    border-top: 1px solid #f0ebe4;
    font-size: 16px;
}
.summary-total strong {
    color: #c8932e;
    font-size: 22px;
    font-weight: 800;
}

@media (max-width: 768px) {
    .checkout-grid { grid-template-columns: 1fr; }
    .checkout-summary { position: static; }
    .checkout-card { padding: 20px; }
}
</style>

<?php
/**
 * Customer · Orders · cart.php
 *
 * @var \App\View\AppView $this
 * @var array<string, array{product_id:int, quantity:int, note:string}> $cart
 * @var array<int,\App\Model\Entity\Product> $products  keyed by product_id
 * @var float $total
 */
$this->assign('title', 'Giỏ hàng');
?>

<section class="cart-page">
    <div class="cart-container">
        <div class="cart-header">
            <h1>🛒 Giỏ hàng của bạn</h1>
            <p>Kiểm tra lại sản phẩm trước khi tiến hành thanh toán</p>
        </div>

        <?php if (empty($cart)): ?>
            <div class="cart-empty">
                <div class="cart-empty-icon">🛒</div>
                <h2>Giỏ hàng đang trống</h2>
                <p>Hãy khám phá thực đơn của chúng tôi và chọn món yêu thích nhé!</p>
                <?= $this->Html->link('Xem thực đơn →', ['controller' => 'Products', 'action' => 'index'], ['class' => 'cart-btn cart-btn-primary']) ?>
            </div>
        <?php else: ?>
            <div class="cart-grid">
                <div class="cart-items">
                    <?php foreach ($cart as $key => $item): ?>
                        <?php $product = $products[$item['product_id']] ?? null; ?>
                        <?php if (!$product) continue; ?>
                        <article class="cart-item">
                            <div class="cart-item-image" style="background-image:url('<?= h($product->image) ?>');"></div>
                            <div class="cart-item-body">
                                <div class="cart-item-main">
                                    <h3><?= h($product->name) ?></h3>
                                    <span class="cart-item-cat"><?= h($product->category ?: 'Thức uống') ?></span>
                                    <?php if (!empty($item['note'])): ?>
                                        <p class="cart-item-note">📝 <em><?= h($item['note']) ?></em></p>
                                    <?php endif; ?>
                                </div>
                                <div class="cart-item-meta">
                                    <div class="cart-item-qty">
                                        <span class="qty-label">Số lượng</span>
                                        <strong>×<?= h($item['quantity']) ?></strong>
                                    </div>
                                    <div class="cart-item-price">
                                        <span class="price-each"><?= h(number_format((float)$product->price, 0, '.', ',')) ?>₫/món</span>
                                        <strong><?= h(number_format((float)$product->price * $item['quantity'], 0, '.', ',')) ?>₫</strong>
                                    </div>
                                    <?= $this->Form->postLink(
                                        '🗑 Xóa',
                                        ['action' => 'remove', $key],
                                        ['class' => 'cart-item-remove', 'confirm' => 'Xóa món này khỏi giỏ?']
                                    ) ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <aside class="cart-sidebar">
                    <div class="cart-summary-card">
                        <h3>Tóm tắt đơn hàng</h3>
                        <div class="cart-summary-row">
                            <span>Số món</span>
                            <strong><?= count($cart) ?> món</strong>
                        </div>
                        <div class="cart-summary-row">
                            <span>Tạm tính</span>
                            <strong><?= h(number_format($total, 0, '.', ',')) ?>₫</strong>
                        </div>
                        <div class="cart-summary-row cart-summary-total">
                            <span>Tổng cộng</span>
                            <strong><?= h(number_format($total, 0, '.', ',')) ?>₫</strong>
                        </div>

                        <?= $this->Html->link('Thanh toán →', ['action' => 'checkout'], ['class' => 'cart-btn cart-btn-primary cart-btn-block']) ?>
                        <?= $this->Html->link('← Tiếp tục mua', ['controller' => 'Products', 'action' => 'index'], ['class' => 'cart-btn cart-btn-ghost cart-btn-block']) ?>
                    </div>

                    <div class="cart-info-card">
                        <p>💡 <strong>Lưu ý:</strong></p>
                        <ul>
                            <li>Thanh toán qua QR ngân hàng MB</li>
                            <li>Nhân viên sẽ xác nhận đơn sau khi nhận tiền</li>
                            <li>Có thể ghi chú yêu cầu pha chế</li>
                        </ul>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.cart-page {
    background: #f6f3ef;
    min-height: 100vh;
    padding: 32px 0 60px;
}
.cart-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}
.cart-header {
    text-align: center;
    margin-bottom: 32px;
}
.cart-header h1 {
    font-size: 32px;
    color: #2b2118;
    margin: 0 0 8px;
}
.cart-header p {
    color: #7a6a5b;
    margin: 0;
}
.cart-empty {
    background: #fff;
    border-radius: 16px;
    padding: 60px 24px;
    text-align: center;
    box-shadow: 0 4px 16px rgba(43, 33, 24, 0.06);
}
.cart-empty-icon { font-size: 64px; margin-bottom: 16px; }
.cart-empty h2 { color: #2b2118; margin: 0 0 8px; }
.cart-empty p { color: #7a6a5b; margin: 0 0 24px; }

.cart-grid {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 24px;
    align-items: start;
}
.cart-items { display: flex; flex-direction: column; gap: 12px; }

.cart-item {
    background: #fff;
    border-radius: 12px;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
    display: flex;
    gap: 16px;
    transition: transform 0.2s;
}
.cart-item:hover { transform: translateX(4px); }
.cart-item-image {
    width: 100px;
    height: 100px;
    border-radius: 8px;
    background-size: cover;
    background-position: center;
    background-color: #e8e2da;
    flex-shrink: 0;
}
.cart-item-body {
    flex: 1;
    display: flex;
    justify-content: space-between;
    gap: 16px;
}
.cart-item-main { flex: 1; min-width: 0; }
.cart-item-main h3 {
    margin: 0 0 4px;
    font-size: 16px;
    color: #2b2118;
}
.cart-item-cat {
    display: inline-block;
    font-size: 11px;
    color: #c8932e;
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 1px;
    margin-bottom: 8px;
}
.cart-item-note {
    margin: 8px 0 0;
    font-size: 13px;
    color: #7a6a5b;
    background: #fff8e7;
    padding: 6px 10px;
    border-radius: 6px;
    border-left: 3px solid #f5c97b;
}
.cart-item-meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 8px;
    text-align: right;
}
.cart-item-qty span { display: block; font-size: 11px; color: #7a6a5b; }
.cart-item-qty strong { font-size: 16px; color: #2b2118; }
.cart-item-price { margin-top: 4px; }
.cart-item-price .price-each {
    display: block;
    font-size: 11px;
    color: #7a6a5b;
}
.cart-item-price strong {
    font-size: 18px;
    color: #c8932e;
    font-weight: 700;
}
.cart-item-remove {
    color: #c0392b;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 4px;
    background: #ffe8e6;
    transition: all 0.2s;
}
.cart-item-remove:hover { background: #c0392b; color: #fff; }

.cart-sidebar {
    position: sticky;
    top: 24px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.cart-summary-card {
    background: #fff;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
}
.cart-summary-card h3 {
    margin: 0 0 16px;
    font-size: 18px;
    color: #2b2118;
    padding-bottom: 12px;
    border-bottom: 1px solid #f0ebe4;
}
.cart-summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    color: #5a4d40;
    font-size: 14px;
}
.cart-summary-row strong { color: #2b2118; }
.cart-summary-total {
    border-top: 2px solid #f0ebe4;
    margin-top: 8px;
    padding-top: 16px;
    font-size: 16px;
}
.cart-summary-total strong {
    color: #c8932e;
    font-size: 20px;
}

.cart-btn {
    display: inline-block;
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    text-align: center;
    transition: all 0.2s;
    border: none;
    cursor: pointer;
}
.cart-btn-block { display: block; width: 100%; box-sizing: border-box; margin-top: 8px; }
.cart-btn-primary { background: #2b2118; color: #f5c97b; }
.cart-btn-primary:hover { background: #f5c97b; color: #2b2118; }
.cart-btn-ghost {
    background: transparent;
    color: #2b2118;
    border: 1px solid #2b2118;
}
.cart-btn-ghost:hover { background: #2b2118; color: #f5c97b; }

.cart-info-card {
    background: #fff8e7;
    border: 1px solid #f5c97b;
    border-radius: 12px;
    padding: 16px;
    font-size: 13px;
    color: #5a4d40;
}
.cart-info-card p { margin: 0 0 8px; color: #2b2118; }
.cart-info-card ul { margin: 0; padding-left: 20px; }
.cart-info-card li { margin-bottom: 4px; line-height: 1.5; }

@media (max-width: 768px) {
    .cart-grid { grid-template-columns: 1fr; }
    .cart-sidebar { position: static; }
    .cart-item { flex-direction: column; }
    .cart-item-image { width: 100%; height: 160px; }
    .cart-item-body { flex-direction: column; }
    .cart-item-meta { align-items: flex-start; text-align: left; }
}
</style>

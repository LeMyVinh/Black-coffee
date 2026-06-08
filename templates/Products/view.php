<?php
/**
 * Product detail page with the customer add-to-cart form.
 *
 * Edge cases handled by the controller: unavailable products are rejected, empty
 * notes are allowed, and quantity is normalized to at least one.
 */
$this->assign('title', h($product->name));
?>

<section class="product-page">
    <div class="product-container">
        <nav class="product-breadcrumb">
            <?= $this->Html->link('🏠 Trang chủ', ['controller' => 'Pages', 'action' => 'display', 'home']) ?>
            <span class="sep">›</span>
            <?= $this->Html->link('Thực đơn', ['action' => 'index']) ?>
            <?php if ($product->category): ?>
                <span class="sep">›</span>
                <?= $this->Html->link(h($product->category), ['action' => 'index', '?' => ['category' => $product->category]]) ?>
            <?php endif; ?>
            <span class="sep">›</span>
            <span class="current"><?= h($product->name) ?></span>
        </nav>

        <div class="product-detail-grid">
            <div class="product-detail-image-wrap">
                <div class="product-detail-image" style="background-image:url('<?= h($product->image) ?>');">
                    <?php if ($product->is_available === false): ?>
                        <span class="product-detail-badge">Tạm ngừng</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="product-detail-info">
                <span class="product-detail-category"><?= h($product->category ?: 'Thức uống') ?></span>
                <h1 class="product-detail-name"><?= h($product->name) ?></h1>

                <div class="product-detail-price">
                    <strong><?= $product->price ? number_format($product->price, 0, '.', ',') : '0' ?>₫</strong>
                </div>

                <div class="product-detail-description">
                    <h3>Mô tả</h3>
                    <p><?= h($product->description) ?: 'Chưa có mô tả cho món này.' ?></p>
                </div>

                <?php if ($product->is_available === false): ?>
                    <div class="product-detail-unavailable">
                        <p>⚠️ Món này hiện đang tạm ngừng nhận đặt trước. Vui lòng quay lại sau!</p>
                        <?= $this->Html->link('← Quay lại menu', ['action' => 'index'], ['class' => 'product-btn product-btn-ghost']) ?>
                    </div>
                <?php else: ?>
                    <?= $this->Form->create(null, [
                        'url' => ['controller' => 'Orders', 'action' => 'add', $product->product_id],
                        'class' => 'product-order-form',
                    ]) ?>
                        <div class="product-form-row">
                            <label for="quantity">Số lượng</label>
                            <div class="quantity-input">
                                <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
                                <?= $this->Form->control('quantity', [
                                    'type' => 'number',
                                    'label' => false,
                                    'min' => 1,
                                    'max' => 99,
                                    'value' => 1,
                                    'required' => true,
                                    'id' => 'quantity',
                                    'class' => 'qty-value',
                                ]) ?>
                                <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
                            </div>
                        </div>

                        <div class="product-form-row">
                            <label for="note">Ghi chú pha chế (tùy chọn)</label>
                            <?= $this->Form->control('note', [
                                'type' => 'textarea',
                                'label' => false,
                                'maxlength' => 255,
                                'rows' => 2,
                                'placeholder' => 'Ví dụ: ít đá, ít ngọt, thêm sữa...',
                                'id' => 'note',
                                'class' => 'note-input',
                            ]) ?>
                        </div>

                        <div class="product-detail-actions">
                            <?= $this->Form->button('🛒 Thêm vào giỏ hàng', ['class' => 'product-btn product-btn-primary']) ?>
                            <?= $this->Html->link('← Quay lại menu', ['action' => 'index'], ['class' => 'product-btn product-btn-ghost']) ?>
                        </div>
                    <?= $this->Form->end() ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.product-page {
    background: #f6f3ef;
    min-height: 100vh;
    padding: 24px 0 60px;
}
.product-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}
.product-breadcrumb {
    font-size: 14px;
    color: #7a6a5b;
    margin-bottom: 24px;
}
.product-breadcrumb a {
    color: #7a6a5b;
    text-decoration: none;
}
.product-breadcrumb a:hover { color: #2b2118; }
.product-breadcrumb .sep { margin: 0 8px; color: #c8b8a8; }
.product-breadcrumb .current { color: #2b2118; font-weight: 600; }

.product-detail-grid {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(43, 33, 24, 0.08);
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
}
.product-detail-image-wrap { position: relative; }
.product-detail-image {
    width: 100%;
    height: 100%;
    min-height: 400px;
    background-size: cover;
    background-position: center;
    background-color: #e8e2da;
    position: relative;
}
.product-detail-badge {
    position: absolute;
    top: 16px;
    right: 16px;
    background: #c0392b;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 14px;
    text-transform: uppercase;
}
.product-detail-info { padding: 40px; }
.product-detail-category {
    display: inline-block;
    background: #fff3e0;
    color: #c8932e;
    font-size: 12px;
    font-weight: 600;
    padding: 4px 12px;
    border-radius: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 12px;
}
.product-detail-name {
    font-size: 32px;
    margin: 0 0 16px;
    color: #2b2118;
    font-weight: 700;
    line-height: 1.2;
}
.product-detail-price {
    font-size: 36px;
    font-weight: 800;
    color: #c8932e;
    margin-bottom: 24px;
    padding-bottom: 24px;
    border-bottom: 1px solid #f0ebe4;
}
.product-detail-description { margin-bottom: 28px; }
.product-detail-description h3 {
    font-size: 14px;
    color: #7a6a5b;
    margin: 0 0 8px;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
}
.product-detail-description p {
    color: #2b2118;
    line-height: 1.6;
    margin: 0;
    font-size: 15px;
}

.product-order-form { display: flex; flex-direction: column; gap: 20px; }
.product-form-row { display: flex; flex-direction: column; gap: 8px; }
.product-form-row label {
    font-size: 14px;
    font-weight: 600;
    color: #2b2118;
}
.quantity-input {
    display: flex;
    align-items: center;
    gap: 0;
    width: fit-content;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
}
.quantity-input .input.number,
.quantity-input .input { margin: 0; padding: 0; }
.qty-btn {
    background: #f9f6f1;
    border: none;
    width: 40px;
    height: 40px;
    font-size: 20px;
    font-weight: 600;
    cursor: pointer;
    color: #2b2118;
    transition: background 0.2s;
}
.qty-btn:hover { background: #f5c97b; }
.qty-value, .qty-value input {
    width: 60px !important;
    height: 40px;
    text-align: center;
    border: none !important;
    border-left: 1px solid #ddd !important;
    border-right: 1px solid #ddd !important;
    border-radius: 0 !important;
    font-size: 16px;
    font-weight: 600;
    margin: 0 !important;
    padding: 0 !important;
}
.note-input, .note-input textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    resize: vertical;
}
.note-input textarea:focus, .qty-value input:focus {
    outline: none;
    border-color: #c8932e !important;
}

.product-detail-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 8px;
}
.product-btn {
    padding: 14px 24px;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    font-size: 15px;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
    display: inline-block;
}
.product-btn-primary {
    background: #2b2118;
    color: #f5c97b;
    flex: 1;
    min-width: 200px;
}
.product-btn-primary:hover { background: #f5c97b; color: #2b2118; }
.product-btn-ghost {
    background: transparent;
    color: #2b2118;
    border: 1px solid #2b2118;
}
.product-btn-ghost:hover { background: #2b2118; color: #f5c97b; }

.product-detail-unavailable {
    background: #fff3e0;
    border: 1px solid #f5c97b;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
}
.product-detail-unavailable p {
    color: #856404;
    margin: 0 0 16px;
    font-weight: 500;
}

@media (max-width: 768px) {
    .product-detail-grid { grid-template-columns: 1fr; }
    .product-detail-image { min-height: 280px; }
    .product-detail-info { padding: 24px; }
    .product-detail-name { font-size: 24px; }
    .product-detail-price { font-size: 28px; }
}
</style>

<script>
function changeQty(delta) {
    var input = document.getElementById('quantity');
    if (!input) return;
    var val = parseInt(input.value, 10) || 1;
    val = Math.max(1, Math.min(99, val + delta));
    input.value = val;
}
</script>

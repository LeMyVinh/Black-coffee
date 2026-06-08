<?php
/**
 * Public menu listing grouped by category filter.
 *
 * Unavailable products can still be seen but are marked so customers do not
 * expect instant ordering for temporarily paused items.
 */
$this->assign('title', $category ? 'Danh mục: ' . h($category) : 'Thực đơn');
?>

<section class="menu-page">
    <div class="menu-hero">
        <div class="menu-hero-inner">
            <p class="menu-eyebrow">☕ Black Coffee</p>
            <h1><?= $category ? h($category) : 'Thực đơn quán' ?></h1>
            <p class="menu-subtitle">
                <?= $category
                    ? 'Khám phá những món ngon trong danh mục ' . h($category)
                    : 'Khám phá đầy đủ các món thức uống và bánh ngọt của chúng tôi' ?>
            </p>
        </div>
    </div>

    <div class="menu-container">
        <aside class="menu-sidebar">
            <div class="menu-categories-card">
                <h3>📂 Danh mục</h3>
                <ul class="menu-categories-list">
                    <li class="<?= !$category ? 'active' : '' ?>">
                        <?= $this->Html->link('Tất cả', ['action' => 'index']) ?>
                    </li>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <li class="<?= $cat === $category ? 'active' : '' ?>">
                                <?= $this->Html->link(h($cat), ['action' => 'index', '?' => ['category' => $cat]]) ?>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="menu-actions-card">
                <?= $this->Html->link('🏠 Về trang chủ', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'menu-action-btn']) ?>
                <?= $this->Html->link('🛒 Xem giỏ hàng', ['controller' => 'Orders', 'action' => 'cart'], ['class' => 'menu-action-btn menu-action-primary']) ?>
            </div>
        </aside>

        <div class="menu-products">
            <div class="menu-products-header">
                <h2>
                    <?= $category ? h($category) : 'Tất cả sản phẩm' ?>
                    <span class="menu-count"><?= $products->count() ?> món</span>
                </h2>
            </div>

            <div class="menu-product-grid">
                <?php if (!$products->isEmpty()): ?>
                    <?php foreach ($products as $product): ?>
                        <article class="menu-product-card <?= $product->is_available === false ? 'is-unavailable' : '' ?>">
                            <div class="menu-product-image" style="background-image:url('<?= h($product->image) ?>');">
                                <?php if ($product->is_available === false): ?>
                                    <span class="menu-product-badge">Tạm ngừng</span>
                                <?php endif; ?>
                            </div>
                            <div class="menu-product-body">
                                <span class="menu-product-category"><?= h($product->category ?: 'Thức uống') ?></span>
                                <h3><?= h($product->name) ?></h3>
                                <p class="menu-product-desc"><?= h($product->description) ?></p>
                                <div class="menu-product-footer">
                                    <strong class="menu-product-price">
                                        <?= $product->price ? number_format($product->price, 0, '.', ',') : '0' ?>₫
                                    </strong>
                                    <?= $this->Html->link(
                                        $product->is_available === false ? 'Xem' : 'Đặt món →',
                                        ['action' => 'view', $product->product_id],
                                        ['class' => 'menu-product-btn']
                                    ) ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="menu-empty">
                        <p>😔 Không tìm thấy sản phẩm trong danh mục này.</p>
                        <?= $this->Html->link('Xem tất cả menu', ['action' => 'index'], ['class' => 'menu-action-btn menu-action-primary']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.menu-page {
    background: #f6f3ef;
    min-height: 100vh;
    padding-bottom: 60px;
}
.menu-hero {
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f6f3ef;
    padding: 60px 24px;
    text-align: center;
    margin-bottom: 32px;
}
.menu-hero-inner { max-width: 720px; margin: 0 auto; }
.menu-eyebrow {
    color: #f5c97b;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 2px;
    margin: 0 0 8px;
    text-transform: uppercase;
}
.menu-hero h1 {
    font-size: 42px;
    margin: 0 0 12px;
    font-weight: 700;
}
.menu-subtitle {
    color: rgba(246, 243, 239, 0.85);
    font-size: 16px;
    margin: 0;
}
.menu-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 24px;
    align-items: start;
}
.menu-sidebar {
    position: sticky;
    top: 24px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.menu-categories-card,
.menu-actions-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
}
.menu-categories-card h3 {
    margin: 0 0 16px;
    font-size: 16px;
    color: #2b2118;
}
.menu-categories-list { list-style: none; padding: 0; margin: 0; }
.menu-categories-list li { margin-bottom: 4px; }
.menu-categories-list li a {
    display: block;
    padding: 10px 14px;
    border-radius: 8px;
    color: #5a4d40;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
}
.menu-categories-list li a:hover {
    background: #f9f6f1;
    color: #2b2118;
}
.menu-categories-list li.active a {
    background: #2b2118;
    color: #f5c97b;
}
.menu-actions-card { display: flex; flex-direction: column; gap: 8px; }
.menu-action-btn {
    display: block;
    padding: 12px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    text-align: center;
    border: 1px solid #2b2118;
    color: #2b2118;
    background: transparent;
    font-size: 14px;
    transition: all 0.2s;
}
.menu-action-btn:hover { background: #2b2118; color: #f5c97b; }
.menu-action-primary {
    background: #f5c97b;
    border-color: #f5c97b;
    color: #2b2118;
}
.menu-action-primary:hover { background: #e0b566; border-color: #e0b566; color: #2b2118; }

.menu-products-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.menu-products-header h2 {
    margin: 0;
    font-size: 24px;
    color: #2b2118;
    display: flex;
    align-items: center;
    gap: 12px;
}
.menu-count {
    background: #f5c97b;
    color: #2b2118;
    font-size: 13px;
    font-weight: 600;
    padding: 4px 12px;
    border-radius: 12px;
}

.menu-product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
}
.menu-product-card {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
}
.menu-product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(43, 33, 24, 0.12);
}
.menu-product-card.is-unavailable { opacity: 0.7; }
.menu-product-image {
    width: 100%;
    height: 180px;
    background-size: cover;
    background-position: center;
    background-color: #e8e2da;
    position: relative;
}
.menu-product-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    background: #c0392b;
    color: #fff;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 12px;
    text-transform: uppercase;
}
.menu-product-body {
    padding: 16px;
    display: flex;
    flex-direction: column;
    flex: 1;
}
.menu-product-category {
    font-size: 11px;
    color: #c8932e;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 6px;
}
.menu-product-body h3 {
    margin: 0 0 8px;
    font-size: 18px;
    color: #2b2118;
    line-height: 1.3;
}
.menu-product-desc {
    color: #7a6a5b;
    font-size: 13px;
    margin: 0 0 16px;
    flex: 1;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.menu-product-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.menu-product-price {
    font-size: 20px;
    font-weight: 700;
    color: #2b2118;
}
.menu-product-btn {
    background: #2b2118;
    color: #f5c97b;
    padding: 8px 16px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    font-size: 13px;
    transition: all 0.2s;
}
.menu-product-btn:hover { background: #f5c97b; color: #2b2118; }

.menu-empty {
    grid-column: 1 / -1;
    background: #fff;
    border-radius: 12px;
    padding: 60px 24px;
    text-align: center;
    color: #7a6a5b;
}
.menu-empty p { font-size: 18px; margin: 0 0 20px; }

@media (max-width: 768px) {
    .menu-container { grid-template-columns: 1fr; }
    .menu-sidebar { position: static; }
    .menu-hero h1 { font-size: 32px; }
    .menu-product-grid { grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); }
}
</style>

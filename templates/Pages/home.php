<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface $featuredProducts
 * @var \Cake\Datasource\ResultSetInterface $latestReviews
 *
 * Customer landing screen: menu discovery, cafe info, reviews, reservations,
 * pre-order cart, authentication links, and request entry points.
 */

$this->assign('title', 'Trang chủ');
$identity = $this->request->getAttribute('identity');
?>

<section class="home-hero home-hero--coffee">
    <div class="home-hero-copy">
        <p class="auth-eyebrow">Black Coffee</p>
        <h1>Hương vị cà phê đậm đà, không gian ấm cúng và dịch vụ trọn vẹn.</h1>
        <p>
            Khám phá thực đơn phong phú từ cà phê truyền thống đến đồ uống pha chế hiện đại.
            Đặt bàn dễ dàng, quét QR chấm công, và quản lý cửa hàng ngay trên cùng một hệ thống.
        </p>
        <div class="home-actions">
            <?= $this->Html->link('Xem Menu', ['controller' => 'Products', 'action' => 'index'], ['class' => 'auth-submit hero-primary']) ?>
            <?= $this->Html->link('Đặt bàn ngay', ['controller' => 'Reservations', 'action' => 'add'], ['class' => 'hero-secondary']) ?>
        </div>
    </div>
    <div class="home-hero-image">
        <img src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=1100&q=82" alt="Không gian cà phê Black Coffee">
    </div>
</section>

<section class="info-grid" id="about">
    <article class="info-panel">
        <p class="auth-eyebrow">Thông tin quán</p>
        <h2>Black Coffee</h2>
        <p>Một chi nhánh phục vụ cà phê, trà trái cây, trà sữa và đồ uống đá xay từ 06:00 đến 22:00 mỗi ngày.</p>
        <dl class="info-list">
            <div><dt>Đặt bàn</dt><dd>Chọn bàn, giờ đến và đặt cọc để giữ chỗ.</dd></div>
            <div><dt>Đặt món trước</dt><dd>Thêm món vào giỏ, gửi ghi chú pha chế và thanh toán tại quầy hoặc trước.</dd></div>
            <div><dt>Liên hệ</dt><dd><?= $this->Html->link('Gửi yêu cầu', ['controller' => 'Requests', 'action' => 'add']) ?></dd></div>
        </dl>
    </article>

    <article class="info-panel">
        <p class="auth-eyebrow">Đánh giá mới</p>
        <h2>Khách hàng nói gì</h2>
        <?php if (!empty($latestReviews) && !$latestReviews->isEmpty()): ?>
            <div class="review-list">
                <?php foreach ($latestReviews as $review): ?>
                    <blockquote>
                        <strong><?= str_repeat('★', (int)$review->rating) ?></strong>
                        <p><?= h($review->content) ?></p>
                        <cite><?= h($review->customer->name ?? 'Khách hàng') ?></cite>
                    </blockquote>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Chưa có đánh giá được duyệt.</p>
        <?php endif; ?>
        <?= $this->Html->link('Xem tất cả đánh giá', ['controller' => 'Reviews', 'action' => 'index'], ['class' => 'secondary-action']) ?>
    </article>
</section>

<section class="homepage-shop">
    <aside class="homepage-categories">
        <div class="category-panel">
            <h3>Danh mục</h3>
            <ul>
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                        <li>
                            <?= $this->Html->link(h($category), ['controller' => 'Products', 'action' => 'index', '?' => ['category' => $category]]) ?>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li>Cà phê</li>
                    <li>Trà sữa</li>
                    <li>Trà trái cây</li>
                    <li>Đá xay</li>
                <?php endif; ?>
            </ul>
        </div>
    </aside>

    <div class="homepage-products">
        <div class="homepage-products-header">
            <div>
                <p class="auth-eyebrow">THỰC ĐƠN ĐẶC SẮC</p>
                <h2>Sản phẩm nổi bật</h2>
            </div>
            <span>CHỌN MÓN THEO PHONG CÁCH CỦA BẠN</span>
        </div>

        <div class="product-grid">
            <?php if (!empty($featuredProducts)): ?>
                <?php foreach ($featuredProducts as $product): ?>
                    <article class="product-card">
                        <div class="product-card-image" style="background-image:url('<?= h($product->image) ?>');"></div>
                        <div class="product-card-body">
                            <span class="product-card-category"><?= h($product->category ?: 'Thức uống') ?></span>
                            <h3><?= h($product->name) ?></h3>
                            <p><?= h($product->description) ?></p>
                            <div class="product-card-footer">
                                <strong><?= $product->price ? number_format($product->price, 0, '.', ',') : '0' ?>₫</strong>
                                <?= $this->Html->link('Xem', ['controller' => 'Products', 'action' => 'view', $product->product_id], ['class' => 'secondary-action']) ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <article class="product-card empty-state">
                    <p>Hiện chưa có sản phẩm để hiển thị.</p>
                </article>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface $reviews
 */
$this->assign('title', 'Đánh giá khách hàng');

$reviewsArr = $reviews->toArray();
$total = count($reviewsArr);
$avgRating = 0.0;
$starCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

if ($total > 0) {
    $sum = 0;
    foreach ($reviewsArr as $r) {
        $rating = (int)$r->rating;
        $sum += $rating;
        if (isset($starCounts[$rating])) {
            $starCounts[$rating]++;
        }
    }
    $avgRating = round($sum / $total, 1);
}

$renderStars = function (int $rating): string {
    $html = '<span class="rv-list-stars" aria-label="' . $rating . ' sao">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= $rating
            ? '<span class="star-on">★</span>'
            : '<span class="star-off">★</span>';
    }
    $html .= '</span>';
    return $html;
};
?>

<section class="rv-list-page">
    <div class="rv-list-hero">
        <div class="rv-list-hero-inner">
            <span class="rv-list-eyebrow">⭐ Black Coffee</span>
            <h1>Đánh giá từ khách hàng</h1>
            <p>Những cảm nhận chân thật từ những người đã ghé quán</p>

            <?php if ($total > 0): ?>
                <div class="rv-list-summary">
                    <div class="rv-list-avg">
                        <strong><?= h($avgRating) ?></strong>
                        <div class="rv-list-avg-stars">
                            <?php
                            $rounded = (int)round($avgRating);
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $rounded ? '<span class="star-on">★</span>' : '<span class="star-off">★</span>';
                            }
                            ?>
                        </div>
                        <small><?= h($total) ?> đánh giá</small>
                    </div>

                    <div class="rv-list-bars">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <?php $pct = $total > 0 ? round(($starCounts[$i] / $total) * 100) : 0; ?>
                            <div class="rv-bar-row">
                                <span class="rv-bar-label"><?= $i ?>★</span>
                                <div class="rv-bar-track">
                                    <div class="rv-bar-fill" style="width: <?= h($pct) ?>%;"></div>
                                </div>
                                <span class="rv-bar-count"><?= h($starCounts[$i]) ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="rv-list-cta">
                <?= $this->Html->link('✍️ Viết đánh giá của bạn', ['action' => 'add'], ['class' => 'rv-list-btn rv-list-btn-primary']) ?>
                <?= $this->Html->link('← Về trang chủ', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'rv-list-btn rv-list-btn-ghost']) ?>
            </div>
        </div>
    </div>

    <div class="rv-list-container">
        <?php if ($total === 0): ?>
            <div class="rv-list-empty">
                <div class="rv-list-empty-icon">💬</div>
                <h2>Chưa có đánh giá nào</h2>
                <p>Hãy là người đầu tiên chia sẻ trải nghiệm của bạn!</p>
                <?= $this->Html->link('Gửi đánh giá đầu tiên →', ['action' => 'add'], ['class' => 'rv-list-btn rv-list-btn-primary']) ?>
            </div>
        <?php else: ?>
            <div class="rv-list-toolbar">
                <h2>Tất cả đánh giá <span class="rv-list-count"><?= h($total) ?></span></h2>
            </div>

            <div class="rv-list-grid">
                <?php foreach ($reviewsArr as $review): ?>
                    <?php
                    $name = $review->customer->name ?? 'Khách hàng';
                    $initial = function_exists('mb_substr')
                        ? mb_substr($name, 0, 1)
                        : substr($name, 0, 1);
                    $rating = (int)$review->rating;
                    ?>
                    <article class="rv-list-card">
                        <div class="rv-list-card-head">
                            <div class="rv-list-avatar"><?= h($initial) ?></div>
                            <div class="rv-list-meta">
                                <strong><?= h($name) ?></strong>
                                <small><?= h($review->created_at) ?></small>
                            </div>
                        </div>
                        <?php if (!empty($review->product)): ?>
                            <span class="rv-list-product">☕ <?= h($review->product->name) ?></span>
                        <?php endif; ?>
                        <?= $renderStars($rating) ?>
                        <p class="rv-list-content"><?= nl2br(h($review->content)) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.rv-list-page {
    background: #f6f3ef;
    min-height: 100vh;
    padding-bottom: 60px;
}

/* ===== HERO ===== */
.rv-list-hero {
    background:
        radial-gradient(circle at 0% 0%, rgba(245, 201, 123, 0.18) 0%, transparent 40%),
        linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f6f3ef;
    padding: 56px 24px 48px;
    margin-bottom: 32px;
}
.rv-list-hero-inner {
    max-width: 1100px;
    margin: 0 auto;
    text-align: center;
}
.rv-list-eyebrow {
    display: inline-block;
    color: #f5c97b;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    padding: 6px 14px;
    border: 1px solid #f5c97b;
    border-radius: 20px;
    margin-bottom: 16px;
}
.rv-list-hero h1 {
    font-size: 38px;
    margin: 0 0 8px;
    font-weight: 700;
}
.rv-list-hero > .rv-list-hero-inner > p {
    color: rgba(246, 243, 239, 0.8);
    font-size: 15px;
    margin: 0 0 32px;
}

/* ===== SUMMARY ===== */
.rv-list-summary {
    display: grid;
    grid-template-columns: 200px 1fr;
    gap: 32px;
    background: rgba(255, 255, 255, 0.06);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(245, 201, 123, 0.2);
    border-radius: 16px;
    padding: 24px;
    max-width: 720px;
    margin: 0 auto 28px;
    align-items: center;
}
.rv-list-avg {
    text-align: center;
    padding-right: 24px;
    border-right: 1px solid rgba(245, 201, 123, 0.2);
}
.rv-list-avg strong {
    display: block;
    font-size: 56px;
    color: #f5c97b;
    font-weight: 800;
    line-height: 1;
    margin-bottom: 8px;
}
.rv-list-avg-stars { font-size: 18px; letter-spacing: 2px; margin-bottom: 4px; }
.rv-list-avg small {
    color: rgba(246, 243, 239, 0.7);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.rv-list-bars { display: flex; flex-direction: column; gap: 6px; }
.rv-bar-row {
    display: grid;
    grid-template-columns: 32px 1fr 32px;
    gap: 10px;
    align-items: center;
    font-size: 12px;
    color: rgba(246, 243, 239, 0.85);
}
.rv-bar-label {
    color: #f5c97b;
    font-weight: 600;
    text-align: right;
}
.rv-bar-track {
    height: 8px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 4px;
    overflow: hidden;
}
.rv-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #c8932e 0%, #f5c97b 100%);
    border-radius: 4px;
    transition: width 0.6s ease;
}
.rv-bar-count {
    text-align: right;
    color: rgba(246, 243, 239, 0.7);
}

/* ===== CTA ===== */
.rv-list-cta {
    display: inline-flex;
    gap: 12px;
    flex-wrap: wrap;
    justify-content: center;
}
.rv-list-btn {
    padding: 12px 24px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.2s;
    display: inline-block;
}
.rv-list-btn-primary {
    background: linear-gradient(135deg, #f5c97b 0%, #c8932e 100%);
    color: #2b2118;
}
.rv-list-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(245, 201, 123, 0.4);
}
.rv-list-btn-ghost {
    background: transparent;
    color: #f6f3ef;
    border: 1px solid rgba(246, 243, 239, 0.4);
}
.rv-list-btn-ghost:hover {
    background: rgba(246, 243, 239, 0.1);
    border-color: #f5c97b;
}

/* ===== CONTAINER ===== */
.rv-list-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}
.rv-list-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.rv-list-toolbar h2 {
    margin: 0;
    color: #2b2118;
    font-size: 22px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.rv-list-count {
    background: #f5c97b;
    color: #2b2118;
    font-size: 13px;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 12px;
}

/* ===== GRID ===== */
.rv-list-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}
.rv-list-card {
    background: #fff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 2px 12px rgba(43, 33, 24, 0.06);
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}
.rv-list-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #f5c97b 0%, #c8932e 100%);
    opacity: 0;
    transition: opacity 0.3s;
}
.rv-list-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(43, 33, 24, 0.12);
}
.rv-list-card:hover::before { opacity: 1; }

.rv-list-card-head {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 12px;
}
.rv-list-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f5c97b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 18px;
    flex-shrink: 0;
    text-transform: uppercase;
}
.rv-list-meta { flex: 1; min-width: 0; }
.rv-list-meta strong {
    display: block;
    color: #2b2118;
    font-size: 15px;
    margin-bottom: 2px;
}
.rv-list-meta small {
    color: #7a6a5b;
    font-size: 12px;
}

.rv-list-stars {
    display: block;
    font-size: 18px;
    letter-spacing: 2px;
    margin-bottom: 12px;
}
.rv-list-product {
    display: inline-block;
    background: #fff8e7;
    color: #c8932e;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 10px;
}
.rv-list-stars .star-on { color: #f5c97b; }
.rv-list-stars .star-off { color: #e0d4c0; }
.rv-list-avg-stars .star-on { color: #f5c97b; }
.rv-list-avg-stars .star-off { color: rgba(245, 201, 123, 0.25); }

.rv-list-content {
    color: #2b2118;
    font-size: 14px;
    line-height: 1.6;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 5;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* ===== EMPTY ===== */
.rv-list-empty {
    background: #fff;
    border-radius: 16px;
    padding: 60px 24px;
    text-align: center;
    box-shadow: 0 2px 12px rgba(43, 33, 24, 0.06);
}
.rv-list-empty-icon { font-size: 56px; margin-bottom: 12px; }
.rv-list-empty h2 {
    color: #2b2118;
    margin: 0 0 8px;
    font-size: 22px;
}
.rv-list-empty p {
    color: #7a6a5b;
    margin: 0 0 20px;
}

@media (max-width: 700px) {
    .rv-list-hero h1 { font-size: 28px; }
    .rv-list-summary {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .rv-list-avg {
        padding-right: 0;
        padding-bottom: 16px;
        border-right: none;
        border-bottom: 1px solid rgba(245, 201, 123, 0.2);
    }
    .rv-list-avg strong { font-size: 44px; }
}
</style>

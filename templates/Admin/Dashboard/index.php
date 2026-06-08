<?php
/**
 * Admin Dashboard - Date Range + Pagination
 *
 * @var \App\View\AppView $this
 * @var array $stats
 * @var array<string,float> $revenuePaginated
 * @var array $rangeSummary
 * @var array $pagination
 * @var float $maxRevenue
 * @var iterable $bestSellers
 */
$this->assign('title', 'Dashboard');

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$last7 = date('Y-m-d', strtotime('-6 days'));
$last30 = date('Y-m-d', strtotime('-29 days'));
$last90 = date('Y-m-d', strtotime('-89 days'));
$thisMonthStart = date('Y-m-01');

$qFrom = $rangeSummary['from'];
$qTo = $rangeSummary['to'];
?>

<section class="admin-topbar">
    <div>
        <h1>📊 Dashboard</h1>
        <span>Tổng quan hoạt động kinh doanh quán cà phê</span>
    </div>
</section>

<section class="dashboard-cards">
    <article class="dashboard-card">
        <span>👥 Nhân viên</span>
        <strong><?= h($stats['employees']) ?></strong>
        <small>Tổng số nhân viên</small>
    </article>
    <article class="dashboard-card">
        <span>☕ Món trong menu</span>
        <strong><?= h($stats['products']) ?></strong>
        <small>Sản phẩm đang bán</small>
    </article>
    <article class="dashboard-card">
        <span>🛒 Đơn hàng</span>
        <strong><?= h($stats['orders']) ?></strong>
        <small>Tổng đơn hàng</small>
    </article>
    <article class="dashboard-card">
        <span>📅 Đặt bàn</span>
        <strong><?= h($stats['reservations']) ?></strong>
        <small>Tổng lượt đặt bàn</small>
    </article>
</section>

<article class="admin-panel dash-revenue-panel">
    <div class="panel-header">
        <div>
            <h2>💰 Báo cáo doanh thu</h2>
            <span>Chọn khoảng ngày tùy ý để xem doanh thu chi tiết</span>
        </div>
    </div>

    <form method="get" class="dash-filter-form">
        <div class="dash-filter-row">
            <div class="dash-filter-field">
                <label for="from">Từ ngày</label>
                <input type="date" id="from" name="from" value="<?= h($qFrom) ?>" required>
            </div>
            <div class="dash-filter-field">
                <label for="to">Đến ngày</label>
                <input type="date" id="to" name="to" value="<?= h($qTo) ?>" required>
            </div>
            <div class="dash-filter-actions">
                <button type="submit" class="dash-btn dash-btn-primary">🔍 Áp dụng</button>
                <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="dash-btn dash-btn-ghost">↻ Đặt lại</a>
            </div>
        </div>

        <div class="dash-quick-range">
            <span class="quick-label">Nhanh:</span>
            <a href="?from=<?= $today ?>&amp;to=<?= $today ?>" class="quick-chip">Hôm nay</a>
            <a href="?from=<?= $yesterday ?>&amp;to=<?= $yesterday ?>" class="quick-chip">Hôm qua</a>
            <a href="?from=<?= $last7 ?>&amp;to=<?= $today ?>" class="quick-chip">7 ngày</a>
            <a href="?from=<?= $last30 ?>&amp;to=<?= $today ?>" class="quick-chip">30 ngày</a>
            <a href="?from=<?= $last90 ?>&amp;to=<?= $today ?>" class="quick-chip">90 ngày</a>
            <a href="?from=<?= $thisMonthStart ?>&amp;to=<?= $today ?>" class="quick-chip">Tháng này</a>
        </div>
    </form>

    <div class="dash-summary-grid">
        <div class="dash-summary-item">
            <span>📅 Số ngày</span>
            <strong><?= h($rangeSummary['totalDays']) ?></strong>
        </div>
        <div class="dash-summary-item dash-summary-highlight">
            <span>💵 Tổng doanh thu</span>
            <strong><?= h(number_format($rangeSummary['totalRevenue'], 0, ',', '.')) ?>₫</strong>
        </div>
        <div class="dash-summary-item">
            <span>🛒 Tổng đơn</span>
            <strong><?= h($rangeSummary['totalOrders']) ?></strong>
        </div>
        <div class="dash-summary-item">
            <span>📈 TB/ngày</span>
            <strong><?= h(number_format($rangeSummary['avgPerDay'], 0, ',', '.')) ?>₫</strong>
        </div>
        <div class="dash-summary-item">
            <span>🧾 TB/đơn</span>
            <strong><?= h(number_format($rangeSummary['avgPerOrder'], 0, ',', '.')) ?>₫</strong>
        </div>
    </div>

    <div class="dash-table-wrap">
        <table class="admin-table dash-revenue-table">
            <thead>
                <tr>
                    <th style="width:140px;">Ngày</th>
                    <th>Doanh thu</th>
                    <th style="width:120px; text-align:right;">Số tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($revenuePaginated)): ?>
                    <tr><td colspan="3" class="dash-empty-row">Không có dữ liệu trong khoảng ngày này.</td></tr>
                <?php else: ?>
                    <?php foreach ($revenuePaginated as $date => $amount): ?>
                        <?php $pct = $maxRevenue > 0 ? ($amount / $maxRevenue) * 100 : 0; ?>
                        <tr>
                            <td><strong><?= h(date('d/m/Y', strtotime($date))) ?></strong></td>
                            <td>
                                <div class="dash-bar-track">
                                    <div class="dash-bar-fill" style="width: <?= h($pct) ?>%;"></div>
                                </div>
                            </td>
                            <td style="text-align:right; font-weight:600;">
                                <?= h(number_format($amount, 0, ',', '.')) ?>₫
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pagination['totalPages'] > 1): ?>
        <nav class="dash-pagination" aria-label="Phân trang">
            <span class="page-info">
                Trang <?= h($pagination['page']) ?> / <?= h($pagination['totalPages']) ?>
                · Tổng <?= h($pagination['totalRows']) ?> ngày
            </span>
            <div class="page-controls">
                <?php
                $buildPageUrl = function (int $p) use ($qFrom, $qTo) {
                    return '?from=' . urlencode($qFrom) . '&to=' . urlencode($qTo) . '&page=' . $p;
                };
                $current = (int)$pagination['page'];
                $totalPages = (int)$pagination['totalPages'];
                ?>
                <?php if ($current > 1): ?>
                    <a href="<?= $buildPageUrl(1) ?>" class="page-btn">« Đầu</a>
                    <a href="<?= $buildPageUrl($current - 1) ?>" class="page-btn">‹ Trước</a>
                <?php else: ?>
                    <span class="page-btn page-disabled">« Đầu</span>
                    <span class="page-btn page-disabled">‹ Trước</span>
                <?php endif; ?>

                <?php
                $start = max(1, $current - 2);
                $end = min($totalPages, $current + 2);
                for ($p = $start; $p <= $end; $p++):
                ?>
                    <?php if ($p === $current): ?>
                        <span class="page-btn page-active"><?= $p ?></span>
                    <?php else: ?>
                        <a href="<?= $buildPageUrl($p) ?>" class="page-btn"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($current < $totalPages): ?>
                    <a href="<?= $buildPageUrl($current + 1) ?>" class="page-btn">Sau ›</a>
                    <a href="<?= $buildPageUrl($totalPages) ?>" class="page-btn">Cuối »</a>
                <?php else: ?>
                    <span class="page-btn page-disabled">Sau ›</span>
                    <span class="page-btn page-disabled">Cuối »</span>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</article>

<section class="dashboard-main-grid">
    <article class="admin-panel">
        <div class="panel-header">
            <div>
                <h2>⏰ Tình hình hôm nay</h2>
                <span><?= h(date('d/m/Y')) ?></span>
            </div>
        </div>
        <ul class="dashboard-summary-list">
            <li><span>Ca làm hôm nay</span><strong><?= h($stats['schedulesToday']) ?></strong></li>
            <li><span>Check-in hôm nay</span><strong><?= h($stats['attendanceToday']) ?></strong></li>
            <li><span>Nhân viên đang làm</span><strong><?= h($stats['attendanceToday']) ?></strong></li>
        </ul>
    </article>

    <article class="admin-panel">
        <div class="panel-header">
            <div>
                <h2>🔥 Top 5 món bán chạy</h2>
                <span>Trong khoảng đã chọn</span>
            </div>
        </div>
        <?php if (count(iterator_to_array($bestSellers)) === 0): ?>
            <p class="dash-empty-row">Không có dữ liệu bán hàng trong khoảng này.</p>
        <?php else: ?>
            <ol class="dashboard-summary-list dash-bestseller-list">
                <?php foreach ($bestSellers as $idx => $item): ?>
                    <li>
                        <span><span class="dash-rank dash-rank-<?= $idx + 1 ?>"><?= $idx + 1 ?></span> <?= h($item->product_name) ?></span>
                        <strong><?= h($item->sold) ?> ly</strong>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </article>
</section>

<style>
.dash-revenue-panel { margin-bottom: 24px; }

/* ===== FILTER FORM ===== */
.dash-filter-form {
    background: linear-gradient(135deg, #faf6f0 0%, #fff8e7 100%);
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid #f0e5d0;
}
.dash-filter-row {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 12px;
    align-items: end;
    margin-bottom: 14px;
}
.dash-filter-field { display: flex; flex-direction: column; gap: 4px; }
.dash-filter-field label {
    font-size: 12px;
    font-weight: 600;
    color: #5a4d40;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.dash-filter-field input[type="date"] {
    padding: 10px 12px;
    border: 1.5px solid #e8e0d4;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    background: #fff;
    transition: all 0.2s;
}
.dash-filter-field input[type="date"]:focus {
    outline: none;
    border-color: #c8932e;
    box-shadow: 0 0 0 3px rgba(200, 147, 46, 0.12);
}
.dash-filter-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.dash-btn {
    padding: 10px 18px;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    font-size: 13px;
    cursor: pointer;
    border: none;
    transition: all 0.2s;
    display: inline-block;
    white-space: nowrap;
}
.dash-btn-primary {
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f5c97b;
}
.dash-btn-primary:hover {
    background: linear-gradient(135deg, #f5c97b 0%, #c8932e 100%);
    color: #2b2118;
}
.dash-btn-ghost {
    background: transparent;
    color: #2b2118;
    border: 1px solid #2b2118;
}
.dash-btn-ghost:hover { background: #2b2118; color: #f5c97b; }

/* ===== QUICK RANGE CHIPS ===== */
.dash-quick-range {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-items: center;
    padding-top: 12px;
    border-top: 1px dashed #e8e0d4;
}
.quick-label {
    font-size: 12px;
    color: #7a6a5b;
    font-weight: 600;
}
.quick-chip {
    background: #fff;
    border: 1px solid #e8e0d4;
    color: #5a4d40;
    padding: 5px 12px;
    border-radius: 16px;
    font-size: 12px;
    text-decoration: none;
    transition: all 0.2s;
}
.quick-chip:hover {
    background: #f5c97b;
    border-color: #f5c97b;
    color: #2b2118;
    transform: translateY(-1px);
}

/* ===== SUMMARY GRID ===== */
.dash-summary-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 10px;
    margin-bottom: 20px;
}
.dash-summary-item {
    background: #fff;
    border: 1px solid #f0ebe4;
    border-radius: 10px;
    padding: 14px 16px;
    text-align: center;
}
.dash-summary-item span {
    display: block;
    font-size: 11px;
    color: #7a6a5b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 6px;
}
.dash-summary-item strong {
    display: block;
    font-size: 18px;
    color: #2b2118;
    font-weight: 700;
    line-height: 1.2;
}
.dash-summary-highlight {
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    border-color: #2b2118;
}
.dash-summary-highlight span { color: rgba(245, 201, 123, 0.7); }
.dash-summary-highlight strong { color: #f5c97b; font-size: 20px; }

/* ===== TABLE WITH BARS ===== */
.dash-table-wrap {
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #f0ebe4;
}
.dash-revenue-table { width: 100%; }
.dash-bar-track {
    width: 100%;
    height: 22px;
    background: #faf6f0;
    border-radius: 4px;
    overflow: hidden;
    position: relative;
}
.dash-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #c8932e 0%, #f5c97b 100%);
    border-radius: 4px;
    transition: width 0.6s ease;
    min-width: 2px;
}
.dash-empty-row {
    text-align: center;
    color: #7a6a5b;
    padding: 24px !important;
    font-style: italic;
}

/* ===== PAGINATION ===== */
.dash-pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 16px;
    margin-top: 16px;
    border-top: 1px solid #f0ebe4;
    flex-wrap: wrap;
    gap: 12px;
}
.page-info { font-size: 13px; color: #7a6a5b; }
.page-controls { display: flex; gap: 4px; flex-wrap: wrap; }
.page-btn {
    padding: 6px 12px;
    border: 1px solid #e8e0d4;
    border-radius: 6px;
    background: #fff;
    color: #5a4d40;
    text-decoration: none;
    font-size: 13px;
    transition: all 0.2s;
    min-width: 36px;
    text-align: center;
    display: inline-block;
}
.page-btn:hover {
    background: #f5c97b;
    border-color: #f5c97b;
    color: #2b2118;
}
.page-active {
    background: #2b2118 !important;
    border-color: #2b2118 !important;
    color: #f5c97b !important;
    font-weight: 700;
}
.page-disabled {
    color: #c8b8a8;
    background: #faf6f0;
    cursor: not-allowed;
}
.page-disabled:hover {
    background: #faf6f0;
    border-color: #e8e0d4;
    color: #c8b8a8;
}

/* ===== BEST SELLER ===== */
.dash-bestseller-list li { display: flex; align-items: center; }
.dash-rank {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    margin-right: 8px;
}
.dash-rank-1 { background: #f5c97b; color: #2b2118; }
.dash-rank-2 { background: #c0c0c0; color: #2b2118; }
.dash-rank-3 { background: #cd7f32; color: #fff; }
.dash-rank-4, .dash-rank-5 { background: #7a6a5b; }

@media (max-width: 768px) {
    .dash-filter-row { grid-template-columns: 1fr; }
    .dash-summary-grid { grid-template-columns: repeat(2, 1fr); }
    .dash-summary-highlight { grid-column: 1 / -1; }
}
</style>

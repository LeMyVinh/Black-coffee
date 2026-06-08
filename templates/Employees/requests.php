<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 * @var \Cake\Orm\ResultSetInterface $requests
 */
$this->assign('title', 'Yêu cầu của tôi');

$reqArr = is_array($requests) ? $requests : $requests->toArray();
$total = count($reqArr);
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

foreach ($reqArr as $r) {
    $st = strtolower((string)($r->status ?? ''));
    if ($st === '' || $st === 'pending' || $st === 'chờ xử lý') {
        $pendingCount++;
    } elseif (in_array($st, ['approved', 'đã duyệt', 'duyệt'], true)) {
        $approvedCount++;
    } elseif (in_array($st, ['rejected', 'từ chối', 'reject'], true)) {
        $rejectedCount++;
    }
}

$statusBadge = function (?string $status): string {
    $st = strtolower((string)$status);
    if ($st === '' || $st === 'pending' || $st === 'chờ xử lý') {
        return '<span class="emp-req-badge badge-pending">⏳ Chờ xử lý</span>';
    }
    if (in_array($st, ['approved', 'đã duyệt', 'duyệt'], true)) {
        return '<span class="emp-req-badge badge-approved">✅ Đã duyệt</span>';
    }
    if (in_array($st, ['rejected', 'từ chối', 'reject'], true)) {
        return '<span class="emp-req-badge badge-rejected">❌ Từ chối</span>';
    }
    return '<span class="emp-req-badge badge-pending">' . h($status) . '</span>';
};
?>

<section class="emp-req-list-page">
    <div class="emp-req-list-container">
        <div class="emp-req-list-header">
            <div>
                <span class="emp-req-eyebrow">📋 Yêu cầu</span>
                <h1>Yêu cầu của <?= h($employee->name) ?></h1>
                <p>Theo dõi trạng thái những yêu cầu bạn đã gửi cho quản lý</p>
            </div>
            <div class="emp-req-list-actions">
                <?= $this->Html->link('← Trang hồ sơ', ['action' => 'index'], ['class' => 'emp-req-btn emp-req-btn-ghost']) ?>
                <?= $this->Html->link('+ Gửi yêu cầu mới', ['action' => 'request'], ['class' => 'emp-req-btn emp-req-btn-primary']) ?>
            </div>
        </div>

        <div class="emp-req-stats">
            <article class="stat-card stat-total">
                <span class="stat-icon">📊</span>
                <strong><?= h($total) ?></strong>
                <small>Tổng yêu cầu</small>
            </article>
            <article class="stat-card stat-pending">
                <span class="stat-icon">⏳</span>
                <strong><?= h($pendingCount) ?></strong>
                <small>Chờ xử lý</small>
            </article>
            <article class="stat-card stat-approved">
                <span class="stat-icon">✅</span>
                <strong><?= h($approvedCount) ?></strong>
                <small>Đã duyệt</small>
            </article>
            <article class="stat-card stat-rejected">
                <span class="stat-icon">❌</span>
                <strong><?= h($rejectedCount) ?></strong>
                <small>Từ chối</small>
            </article>
        </div>

        <?php if ($total === 0): ?>
            <div class="emp-req-empty">
                <div class="emp-req-empty-icon">📭</div>
                <h2>Chưa có yêu cầu nào</h2>
                <p>Bạn chưa gửi yêu cầu nào tới quản lý. Hãy bắt đầu khi cần thiết!</p>
                <?= $this->Html->link('+ Gửi yêu cầu đầu tiên', ['action' => 'request'], ['class' => 'emp-req-btn emp-req-btn-primary']) ?>
            </div>
        <?php else: ?>
            <div class="emp-req-list">
                <?php foreach ($reqArr as $req): ?>
                    <?php
                    $typeLabel = $req->type === 'time_off' ? 'Nghỉ phép' : 'Đổi ca';
                    $typeIcon = $req->type === 'time_off' ? '🏖' : '🔄';
                    ?>
                    <article class="emp-req-item">
                        <div class="emp-req-item-head">
                            <div class="emp-req-item-meta">
                                <span class="emp-req-type"><?= $typeIcon ?> <?= h($typeLabel) ?></span>
                                <span class="emp-req-date">📅 <?= h($req->created_at) ?></span>
                            </div>
                            <?= $statusBadge($req->status) ?>
                        </div>
                        <h3 class="emp-req-item-title"><?= h($req->subject) ?></h3>
                        <p class="emp-req-item-msg"><?= nl2br(h($req->message)) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.emp-req-list-page {
    background: linear-gradient(135deg, #f6f3ef 0%, #fff8e7 100%);
    min-height: 100vh;
    padding: 32px 0 60px;
}
.emp-req-list-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}
.emp-req-list-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 20px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}
.emp-req-eyebrow {
    display: inline-block;
    color: #c8932e;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 8px;
}
.emp-req-list-header h1 {
    font-size: 28px;
    color: #2b2118;
    margin: 0 0 6px;
    font-weight: 700;
}
.emp-req-list-header p {
    color: #7a6a5b;
    margin: 0;
    font-size: 14px;
}
.emp-req-list-actions { display: flex; gap: 8px; flex-wrap: wrap; }

.emp-req-btn {
    padding: 10px 18px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    font-size: 14px;
    text-align: center;
    cursor: pointer;
    border: none;
    transition: all 0.2s;
    display: inline-block;
}
.emp-req-btn-primary {
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f5c97b;
}
.emp-req-btn-primary:hover {
    background: linear-gradient(135deg, #f5c97b 0%, #c8932e 100%);
    color: #2b2118;
    transform: translateY(-2px);
}
.emp-req-btn-ghost {
    background: transparent;
    color: #2b2118;
    border: 1px solid #2b2118;
}
.emp-req-btn-ghost:hover { background: #2b2118; color: #f5c97b; }

/* ===== STATS ===== */
.emp-req-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 24px;
}
.stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 18px 16px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
    text-align: center;
    border-top: 3px solid transparent;
    transition: transform 0.2s;
}
.stat-card:hover { transform: translateY(-2px); }
.stat-card .stat-icon {
    font-size: 24px;
    display: block;
    margin-bottom: 4px;
}
.stat-card strong {
    display: block;
    font-size: 26px;
    font-weight: 800;
    color: #2b2118;
    line-height: 1;
    margin-bottom: 4px;
}
.stat-card small {
    font-size: 12px;
    color: #7a6a5b;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.stat-total { border-top-color: #c8932e; }
.stat-pending { border-top-color: #f5c97b; }
.stat-approved { border-top-color: #4caf50; }
.stat-rejected { border-top-color: #c0392b; }

/* ===== LIST ===== */
.emp-req-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.emp-req-item {
    background: #fff;
    border-radius: 12px;
    padding: 20px 22px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
    border-left: 4px solid #f5c97b;
    transition: all 0.2s;
}
.emp-req-item:hover {
    transform: translateX(4px);
    box-shadow: 0 4px 16px rgba(43, 33, 24, 0.1);
}
.emp-req-item-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
    flex-wrap: wrap;
}
.emp-req-item-meta { display: flex; gap: 12px; flex-wrap: wrap; }
.emp-req-type {
    background: #fff8e7;
    color: #c8932e;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}
.emp-req-date {
    font-size: 12px;
    color: #7a6a5b;
}
.emp-req-badge {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}
.badge-pending { background: #fff3cd; color: #856404; }
.badge-approved { background: #d4edda; color: #155724; }
.badge-rejected { background: #f8d7da; color: #721c24; }

.emp-req-item-title {
    margin: 0 0 8px;
    font-size: 16px;
    color: #2b2118;
    font-weight: 700;
}
.emp-req-item-msg {
    margin: 0;
    color: #5a4d40;
    font-size: 14px;
    line-height: 1.6;
}

/* ===== EMPTY ===== */
.emp-req-empty {
    background: #fff;
    border-radius: 16px;
    padding: 56px 24px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
}
.emp-req-empty-icon { font-size: 56px; margin-bottom: 12px; }
.emp-req-empty h2 {
    color: #2b2118;
    margin: 0 0 8px;
    font-size: 22px;
}
.emp-req-empty p {
    color: #7a6a5b;
    margin: 0 0 20px;
}

@media (max-width: 768px) {
    .emp-req-stats { grid-template-columns: repeat(2, 1fr); }
    .emp-req-list-header { flex-direction: column; align-items: flex-start; }
}
</style>

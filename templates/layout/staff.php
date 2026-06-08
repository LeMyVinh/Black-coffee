<?php
/**
 * Staff Layout
 *
 * Tác dụng:
 *   - Layout dùng chung cho mọi trang trong prefix /staff/...
 *   - Hiển thị sidebar gọn (chỉ những menu liên quan vận hành: Booking, Bàn, QR…)
 *   - Tách khỏi layout admin để UX cho ca trực mượt hơn (font lớn hơn, ít menu).
 *
 * Edge cases:
 *   - Chưa có $identity (vào trang khi session timeout): show username = '-'
 *     thay vì null error.
 *
 * Suggestions:
 *   - Thêm "đồng hồ ca" real-time (JS) để staff biết còn bao lâu hết ca.
 *   - Badge số booking sắp tới ngay trên menu (cần thêm AJAX endpoint).
 *
 * @var \App\View\AppView $this
 */

$identity = $this->request->getAttribute('identity');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title') ?: 'Staff') ?> | Black Coffee</title>
    <?= $this->Html->css(['normalize.min', 'fonts', 'auth']) ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
    <style>
        /* Inline tối thiểu: tách CSS riêng nếu file lớn lên.
           Mục đích: giữ template độc lập với hệ thống admin.css. */
        .staff-body { background:#f6f3ef; color:#2b2118; font-family:'Inter',sans-serif; margin:0; }
        .staff-shell { display:flex; min-height:100vh; }
        .staff-sidebar { width:220px; background:#2b2118; color:#f6f3ef; padding:24px 16px; }
        .staff-sidebar a { display:block; padding:8px 12px; color:#f6f3ef; text-decoration:none; border-radius:6px; margin-bottom:4px; font-size:14px; }
        .staff-sidebar a:hover, .staff-sidebar a.active { background:#3b2c20; }
        .staff-brand { font-weight:700; font-size:18px; margin-bottom:24px; display:block; color:#f5c97b; }
        .staff-main { flex:1; padding:24px 32px; }
        .staff-topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        .staff-card { background:#fff; border-radius:8px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-bottom:16px; }
        .staff-table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; }
        .staff-table th, .staff-table td { padding:12px 14px; text-align:left; border-bottom:1px solid #eee; font-size:14px; }
        .staff-table th { background:#2b2118; color:#f5c97b; font-weight:600; }
        .staff-table tr:hover { background:#fafafa; }
        .badge { display:inline-block; padding:2px 10px; border-radius:12px; font-size:12px; font-weight:600; }
        .badge-pending   { background:#fff3cd; color:#856404; }
        .badge-confirmed { background:#d1ecf1; color:#0c5460; }
        .badge-serving   { background:#d4edda; color:#155724; }
        .badge-completed { background:#e2e3e5; color:#383d41; }
        .badge-cancelled { background:#f8d7da; color:#721c24; }
        .btn-primary { background:#f5c97b; color:#2b2118; padding:8px 16px; border:none; border-radius:6px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block; }
        .btn-primary:hover { background:#e0b566; }
        .btn-ghost { background:transparent; color:#2b2118; padding:8px 16px; border:1px solid #2b2118; border-radius:6px; text-decoration:none; display:inline-block; font-weight:500; }
        .staff-filters { display:flex; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
        .staff-filters input, .staff-filters select { padding:8px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; }
    </style>
</head>
<body class="staff-body">
<div class="staff-shell">
    <aside class="staff-sidebar">
        <a class="staff-brand" href="<?= $this->Url->build(['prefix' => 'Staff', 'controller' => 'Reservations', 'action' => 'index']) ?>">
            Black Coffee · Staff
        </a>
        <nav>
            <?= $this->Html->link('📋 Đặt bàn', ['prefix' => 'Staff', 'controller' => 'Reservations', 'action' => 'index']) ?>
            <?= $this->Html->link('🍽 Đơn món', ['prefix' => 'Staff', 'controller' => 'Orders', 'action' => 'index']) ?>
            <?= $this->Html->link('➕ Đặt món tại quầy', ['prefix' => 'Staff', 'controller' => 'Orders', 'action' => 'create']) ?>
            <?= $this->Html->link('👤 Hồ sơ', ['prefix' => false, 'controller' => 'Employees', 'action' => 'index']) ?>
            <?= $this->Html->link('🕒 Lịch làm', ['prefix' => false, 'controller' => 'Employees', 'action' => 'schedules']) ?>
            <?= $this->Html->link('📷 Chấm công', ['prefix' => false, 'controller' => 'Attendance', 'action' => 'index']) ?>
        </nav>
    </aside>
    <main class="staff-main">
        <header class="staff-topbar">
            <div>
                <strong style="font-size:20px;"><?= h($this->fetch('title') ?: 'Staff') ?></strong>
                <span style="color:#7a6a5b; margin-left:8px;">· <?= h($identity?->get('username') ?? '-') ?></span>
            </div>
            <?= $this->Form->postLink('Đăng xuất', ['prefix' => false, 'controller' => 'Users', 'action' => 'logout'], ['class' => 'btn-ghost']) ?>
        </header>
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
</div>
</body>
</html>

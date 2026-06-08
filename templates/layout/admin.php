<?php
/**
 * @var \App\View\AppView $this
 */

$identity = $this->request->getAttribute('identity');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title') ?: 'Admin') ?> | Black Coffee</title>
    <?= $this->Html->css(['normalize.min', 'fonts', 'auth']) ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?= $this->Url->build(['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index']) ?>">
            <?= $this->Html->image('black-coffee-logo.svg', ['alt' => '', 'class' => 'site-logo']) ?>
            <span>Black Coffee Admin</span>
        </a>
        <nav class="admin-menu">
            <?= $this->Html->link('Dashboard', ['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index']) ?>
            <?= $this->Html->link('Nhân viên', ['prefix' => 'Admin', 'controller' => 'Employees', 'action' => 'index']) ?>
            <?= $this->Html->link('Ca làm', ['prefix' => 'Admin', 'controller' => 'Shifts', 'action' => 'index']) ?>
            <?= $this->Html->link('Phân ca', ['prefix' => 'Admin', 'controller' => 'Schedules', 'action' => 'index']) ?>
            <?= $this->Html->link('Chấm công', ['prefix' => 'Admin', 'controller' => 'Attendance', 'action' => 'index']) ?>
            <?= $this->Html->link('Tạo QR', ['prefix' => 'Admin', 'controller' => 'Attendance', 'action' => 'qr']) ?>
            <?= $this->Html->link('Log chấm công', ['prefix' => 'Admin', 'controller' => 'Attendance', 'action' => 'logs']) ?>
            <?= $this->Html->link('Menu', ['prefix' => 'Admin', 'controller' => 'Products', 'action' => 'index']) ?>
            <?= $this->Html->link('Đơn hàng', ['prefix' => 'Admin', 'controller' => 'Orders', 'action' => 'index']) ?>
            <?= $this->Html->link('Đặt bàn', ['prefix' => 'Admin', 'controller' => 'Reservations', 'action' => 'index']) ?>
            <?= $this->Html->link('Đánh giá', ['prefix' => 'Admin', 'controller' => 'Reviews', 'action' => 'index']) ?>
            <?= $this->Html->link('Yêu cầu', ['prefix' => 'Admin', 'controller' => 'Requests', 'action' => 'index']) ?>
        </nav>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div>
                <strong><?= h($this->fetch('title') ?: 'Admin') ?></strong>
                <span><?= h($identity?->get('username')) ?></span>
            </div>
            <?= $this->Form->postLink('Đăng xuất', ['prefix' => false, 'controller' => 'Users', 'action' => 'logout'], ['class' => 'nav-action']) ?>
        </header>
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
</body>
</html>

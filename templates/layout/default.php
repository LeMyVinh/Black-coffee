<?php
/**
 * Public layout for customer-facing pages.
 *
 * Navigation links stay stateless and every cart/action uses CakePHP sessions,
 * which lets multiple visitors or accounts use the site at the same time.
 */
$cakeDescription = 'Black Coffee';
$identity = $this->request->getAttribute('identity');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= h($this->fetch('title') ?: $cakeDescription) ?>
    </title>
    <?= $this->Html->meta('icon') ?>

    <?= $this->Html->css(['normalize.min', 'fonts', 'auth']) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body>
    <nav class="site-nav">
        <div class="site-nav-title">
            <a href="<?= $this->Url->build('/') ?>">
                <?= $this->Html->image('black-coffee-logo.svg', ['alt' => '', 'class' => 'site-logo']) ?>
                <span>Black Coffee</span>
            </a>
        </div>
        <div class="site-nav-links">
            <?= $this->Html->link('Menu', ['controller' => 'Products', 'action' => 'index']) ?>
            <?= $this->Html->link('Đặt bàn', ['controller' => 'Reservations', 'action' => 'add']) ?>
            <?= $this->Html->link('Giỏ hàng', ['controller' => 'Orders', 'action' => 'cart']) ?>
            <?= $this->Html->link('Đánh giá', ['controller' => 'Reviews', 'action' => 'index']) ?>
            <?= $this->Html->link('Yêu cầu', ['controller' => 'Requests', 'action' => 'add']) ?>
            <?php if ($identity): ?>
                <span><?= h($identity->get('username')) ?></span>
                <?php if ($identity->get('role') === 'admin'): ?>
                    <?= $this->Html->link('Admin', ['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index']) ?>
                <?php elseif ($identity->get('role') === 'staff'): ?>
                    <?= $this->Html->link('Trang nhân viên', ['controller' => 'Employees', 'action' => 'index']) ?>
                <?php elseif ($identity->get('role') === 'user'): ?>
                    <?= $this->Html->link('Tài khoản', ['controller' => 'Users', 'action' => 'account']) ?>
                <?php endif; ?>
                <?= $this->Form->postLink('Đăng xuất', ['controller' => 'Users', 'action' => 'logout'], ['class' => 'nav-action']) ?>
            <?php else: ?>
                <?= $this->Html->link('Đăng nhập', ['controller' => 'Users', 'action' => 'login']) ?>
                <?= $this->Html->link('Đăng ký', ['controller' => 'Users', 'action' => 'register'], ['class' => 'nav-action']) ?>
            <?php endif; ?>
        </div>
    </nav>
    <main class="main">
        <div class="container">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </div>
    </main>
    <footer>
    </footer>
</body>
</html>

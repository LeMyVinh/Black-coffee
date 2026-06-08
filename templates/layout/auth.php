<?php
/**
 * @var \App\View\AppView $this
 */

$this->assign('title', $this->fetch('title') ?: 'Black Coffee');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title')) ?> | Black Coffee</title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->css(['normalize.min', 'fonts', 'auth']) ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-brand" aria-label="Black Coffee">
            <?= $this->Html->image('black-coffee-logo.svg', [
                'alt' => 'Black Coffee',
                'class' => 'auth-logo',
            ]) ?>
            <div>
                <p class="auth-kicker">Roastery & More</p>
                <h1>Black Coffee</h1>
                <p class="auth-copy">
                    Không gian quản lý bán cà phê, đặt bàn và chấm công nhân viên trên cùng một hệ thống.
                </p>
            </div>
        </section>
        <section class="auth-panel">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </section>
    </main>
</body>
</html>

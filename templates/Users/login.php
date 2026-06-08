<?php
$this->assign('title', 'Đăng nhập');
?>

<div class="auth-card">
    <p class="auth-eyebrow">Khu vực tài khoản</p>
    <h2>Đăng nhập Black Coffee</h2>
    <p class="auth-muted">Sử dụng tài khoản trong bảng <strong>users</strong> để truy cập hệ thống.</p>

    <?= $this->Form->create(null, ['class' => 'auth-form']) ?>
    <?= $this->Form->control('username', [
        'label' => 'Tên đăng nhập',
        'required' => true,
        'placeholder' => 'Nhập username',
        'autocomplete' => 'username',
    ]) ?>
    <?= $this->Form->control('password', [
        'label' => 'Mật khẩu',
        'required' => true,
        'placeholder' => 'Nhập mật khẩu',
        'autocomplete' => 'current-password',
    ]) ?>
    <?= $this->Form->button('Đăng nhập', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>

    <p class="auth-switch">
        Chưa có tài khoản?
        <?= $this->Html->link('Đăng ký ngay', ['action' => 'register']) ?>
    </p>
    <?= $this->Html->link('Về trang chủ', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'secondary-action auth-link-button']) ?>
</div>

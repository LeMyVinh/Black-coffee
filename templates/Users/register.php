<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */

$this->assign('title', 'Đăng ký');
?>

<div class="auth-card">
    <p class="auth-eyebrow">Tạo tài khoản khách hàng</p>
    <h2>Đăng ký Black Coffee</h2>
    <p class="auth-muted">Tài khoản sẽ được lưu vào bảng <strong>users</strong> trong database <strong>black_coffee</strong>.</p>

    <?= $this->Form->create($user, ['class' => 'auth-form']) ?>
    <?= $this->Form->control('name', [
        'label' => 'Họ và tên',
        'required' => true,
        'placeholder' => 'Nguyễn Văn A',
        'maxlength' => 80,
        'pattern' => '[A-Za-zÀ-ỹ\s\'\.\-]{2,80}',
        'title' => 'Họ tên chỉ gồm chữ cái và khoảng trắng (2-80 ký tự).',
        'autocomplete' => 'name',
    ]) ?>
    <?= $this->Form->control('phone', [
        'label' => 'Số điện thoại',
        'required' => true,
        'placeholder' => '0901234567',
        'type' => 'tel',
        'inputmode' => 'numeric',
        'maxlength' => 15,
        'pattern' => '0(3|5|7|8|9)[0-9]{8}',
        'title' => 'SĐT 10 số, bắt đầu bằng 03/05/07/08/09.',
        'autocomplete' => 'tel',
    ]) ?>
    <?= $this->Form->control('username', [
        'label' => 'Tên đăng nhập',
        'required' => true,
        'placeholder' => 'Ví dụ: khachhang01',
        'autocomplete' => 'username',
    ]) ?>
    <?= $this->Form->control('password', [
        'label' => 'Mật khẩu',
        'required' => true,
        'placeholder' => 'Tối thiểu 6 ký tự',
        'autocomplete' => 'new-password',
    ]) ?>
    <?= $this->Form->control('confirm_password', [
        'type' => 'password',
        'label' => 'Xác nhận mật khẩu',
        'required' => true,
        'placeholder' => 'Nhập lại mật khẩu',
        'autocomplete' => 'new-password',
    ]) ?>
    <?= $this->Form->button('Tạo tài khoản', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>

    <p class="auth-switch">
        Đã có tài khoản?
        <?= $this->Html->link('Đăng nhập', ['action' => 'login']) ?>
    </p>
    <?= $this->Html->link('Về trang chủ', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'secondary-action auth-link-button']) ?>
</div>

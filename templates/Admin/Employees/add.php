<?php $this->assign('title', 'Thêm nhân viên'); ?>

<section class="admin-panel">
    <?= $this->Form->create($employee, ['class' => 'admin-form', 'type' => 'file']) ?>
    <p class="auth-muted">Tài khoản nhân viên mới dùng mật khẩu mặc định <strong>123456</strong> (nên đổi sau khi đăng nhập).</p>
    <?= $this->Form->control('username', ['label' => 'Username', 'required' => true]) ?>
    <?= $this->Form->control('image', [
        'label' => 'Ảnh đại diện',
        'type' => 'file',
        'required' => true,
        'accept' => 'image/jpeg,image/png,image/webp,image/gif',
    ]) ?>
    <p class="auth-muted">Ảnh tối đa khoảng 2 MB. Dùng JPEG/PNG/WebP/GIF (iPhone: đổi HEIC sang JPEG trong ứng dụng Ảnh nếu không lên được). Nếu trang treo, kiểm tra MySQL đang chạy.</p>
    <?= $this->Form->control('name', ['label' => 'Tên nhân viên', 'required' => true]) ?>
    <?= $this->Form->control('phone', ['label' => 'Số điện thoại']) ?>
    <?= $this->Form->control('position', ['label' => 'Vị trí']) ?>
    <?= $this->Form->button('Lưu nhân viên', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

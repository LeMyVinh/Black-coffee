<?php $this->assign('title', 'Sửa nhân viên'); ?>

<section class="admin-panel">
    <?= $this->Form->create($employee, ['class' => 'admin-form', 'type' => 'file']) ?>
    <?= $this->Form->control('username', ['label' => 'Username', 'required' => true, 'value' => $employee->user->username ?? '']) ?>
    <?= $this->Form->control('password', ['label' => 'Mật khẩu mới', 'type' => 'password', 'required' => false, 'value' => '']) ?>
    <?= $this->Form->control('role', [
        'label' => 'Role',
        'type' => 'select',
        'options' => ['staff' => 'staff', 'admin' => 'admin', 'user' => 'user'],
        'value' => $employee->user->role ?? 'staff',
    ]) ?>
    <?php if (!empty($employee->image)): ?>
        <div class="admin-current-avatar">
            <p class="auth-muted">Ảnh hiện tại:</p>
            <?= $this->Html->image($employee->image, ['alt' => h($employee->name), 'class' => 'employee-avatar-preview']) ?>
        </div>
    <?php endif; ?>
    <?= $this->Form->control('image', [
        'label' => 'Ảnh đại diện mới (để trống nếu giữ nguyên)',
        'type' => 'file',
        'required' => false,
        'accept' => 'image/jpeg,image/png,image/webp,image/gif',
    ]) ?>
    <p class="auth-muted">Ảnh tối đa khoảng 2 MB. Dùng JPEG/PNG/WebP/GIF.</p>
    <?= $this->Form->control('name', ['label' => 'Tên nhân viên', 'required' => true]) ?>
    <?= $this->Form->control('phone', ['label' => 'Số điện thoại']) ?>
    <?= $this->Form->control('position', ['label' => 'Vị trí']) ?>
    <?= $this->Form->button('Cập nhật', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Customer $customer
 */
$this->assign('title', 'Thông tin cá nhân');
?>

<section class="admin-panel">
    <div class="page-header">
        <h1>Thông tin cá nhân</h1>
        <p>Thông tin này sẽ được tự động điền khi bạn đặt món hoặc đặt bàn.</p>
    </div>

    <?= $this->Form->create($customer, ['class' => 'admin-form', 'type' => 'file']) ?>
        <div class="profile-hero">
            <div class="profile-avatar">
                <?php if (!empty($customer->image)): ?>
                    <?= $this->Html->image($customer->image, ['alt' => h($customer->name), 'class' => 'profile-avatar-img']) ?>
                <?php else: ?>
                    <span class="profile-avatar-fallback"><?= h(mb_strtoupper(mb_substr($customer->name ?: 'K', 0, 1))) ?></span>
                <?php endif; ?>
            </div>
            <div class="profile-hero-copy">
                <h2>Hồ sơ cá nhân</h2>
                <p>Thêm ảnh đại diện để tài khoản của bạn trông gần gũi và rõ ràng hơn.</p>
            </div>
        </div>

        <?= $this->Form->control('image', [
            'type' => 'file',
            'label' => 'Ảnh đại diện',
            'accept' => 'image/jpeg,image/png,image/webp,image/gif',
        ]) ?>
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

        <div class="form-actions">
            <?= $this->Html->link('Quay lại tài khoản', ['action' => 'account'], ['class' => 'secondary-action']) ?>
            <?= $this->Form->button('Lưu thông tin', ['class' => 'auth-submit']) ?>
        </div>
    <?= $this->Form->end() ?>
</section>

<style>
.profile-hero {
    display: grid;
    grid-template-columns: 96px 1fr;
    gap: 18px;
    align-items: center;
    margin-bottom: 24px;
}
.profile-avatar {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    background: #f5f1e9;
    display: grid;
    place-items: center;
    overflow: hidden;
}
.profile-avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.profile-avatar-fallback {
    font-size: 36px;
    color: #8b6b40;
    font-weight: 700;
}
.profile-hero-copy h2 {
    margin: 0 0 6px;
}
.profile-hero-copy p {
    margin: 0;
    color: #5f4f3d;
}
</style>

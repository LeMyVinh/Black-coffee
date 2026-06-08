<?php
/**
 * Admin product edit form.
 *
 * Turning off `is_available` keeps the product visible to admins while blocking
 * customer pre-orders for temporarily unavailable items.
 */
$this->assign('title', 'Sửa món');
$categoryOptions = [
    'Italian / Cà Phê Ý' => 'Italian / Cà Phê Ý',
    'Coffee / Cà Phê' => 'Coffee / Cà Phê',
    'Fruit Tea / Trà Trái Cây' => 'Fruit Tea / Trà Trái Cây',
    'Ice Blend / Đá Xay' => 'Ice Blend / Đá Xay',
    'Milk Tea / Trà Sữa' => 'Milk Tea / Trà Sữa',
];
?>

<section class="admin-panel">
    <?= $this->Form->create($product, ['class' => 'admin-form']) ?>
    <?= $this->Form->control('name', ['label' => 'Tên món', 'required' => true]) ?>
    <?= $this->Form->control('category', ['label' => 'Loại món', 'options' => $categoryOptions, 'empty' => 'Chọn loại', 'required' => true]) ?>
    <?= $this->Form->control('price', ['label' => 'Giá', 'type' => 'number', 'min' => 0, 'step' => 1000, 'required' => true]) ?>
    <?= $this->Form->control('description', ['label' => 'Mô tả']) ?>
    <?= $this->Form->control('image', ['label' => 'Tên file ảnh / URL']) ?>
    <?= $this->Form->control('is_available', ['type' => 'checkbox', 'label' => 'Cho phép khách đặt món']) ?>
    <?= $this->Form->button('Cập nhật', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

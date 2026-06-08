<?php
/**
 * Admin product create form.
 *
 * `is_available` controls whether customers can add the item to their cart.
 */
$this->assign('title', 'Thêm món');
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
    <?= $this->Form->control('is_available', ['type' => 'checkbox', 'label' => 'Cho phép khách đặt món', 'checked' => true]) ?>
    <?= $this->Form->button('Lưu món', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

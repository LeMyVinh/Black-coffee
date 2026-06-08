<?php $this->assign('title', 'Chỉnh sửa đặt bàn'); ?>

<div class="admin-panel">
    <h1>Đặt bàn #<?= h($reservation->reservation_id) ?></h1>
    <p>Cập nhật trạng thái đặt bàn và tiền đặt cọc.</p>
</div>

<div class="admin-panel">
    <h2>Thông tin khách hàng</h2>
    <ul>
        <li><strong>Khách hàng:</strong> <?= h($reservation->customer->name ?? 'Khách vãng lai') ?></li>
        <li><strong>Bàn:</strong> <?= h($reservation->cafe_table?->table_number ?: '-') ?></li>
        <li><strong>Thời gian:</strong> <?= h($reservation->reservation_time) ?></li>
        <li><strong>Số người:</strong> <?= h($reservation->number_of_people) ?></li>
    </ul>
</div>

<?= $this->Form->create($reservation) ?>
<fieldset>
    <?= $this->Form->control('status', ['options' => $statusOptions, 'label' => 'Trạng thái đặt bàn']) ?>
    <?= $this->Form->control('deposit_amount', ['label' => 'Tiền đặt cọc']) ?>
    <?= $this->Form->control('deposit_status', ['options' => $depositOptions, 'label' => 'Trạng thái đặt cọc']) ?>
</fieldset>
<?= $this->Form->button('Lưu lại', ['class' => 'auth-submit']) ?>
<?= $this->Form->end() ?>

<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface $tables
 * @var array<int, int> $availableTables
 * @var string|null $reservationTime
 *
 * Availability is calculated server-side so concurrent users see table status
 * from the database, not from a shared front-end variable.
 */
$this->assign('title', 'Đặt bàn');
?>

<section class="admin-panel page-reservation">
    <div class="page-header">
        <h1>Đặt bàn</h1>
        <p>Chọn ngày giờ, số người và bàn trống để đặt trước.</p>
    </div>

    <?= $this->Form->create(null, ['type' => 'get', 'class' => 'admin-form']) ?>
        <?= $this->Form->control('reservation_time', ['label' => 'Thời gian đặt', 'type' => 'datetime-local', 'value' => $reservationTime]) ?>
        <?= $this->Form->button('Tìm bàn trống', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>

    <?php if ($reservationTime): ?>
        <div class="table-availability">
            <h2>Bàn trống cho <?= h($reservationTime) ?></h2>
            <ul>
                <?php foreach ($tables as $tableId => $tableNumber): ?>
                    <li class="<?= in_array($tableId, $availableTables) ? 'available' : 'unavailable' ?>">
                        <?= h($tableNumber) ?> - <?= in_array($tableId, $availableTables) ? 'Còn trống' : 'Đã đặt' ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?= $this->Html->link('Tiếp tục đặt bàn', ['action' => 'add'], ['class' => 'auth-submit']) ?>
</section>

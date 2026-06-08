<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $reservations
 */
$this->assign('title', 'Lịch sử đặt bàn');

$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'serving' => 'Đang phục vụ',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
$depositLabels = [
    'unpaid' => 'Chưa thanh toán',
    'awaiting' => 'Chờ xác nhận',
    'paid' => 'Đã xác nhận',
];
?>

<section class="admin-panel">
    <div class="page-header">
        <h1>Lịch sử đặt bàn</h1>
        <p>Chỉ hiển thị các lượt đặt bàn thuộc tài khoản khách hàng hiện tại.</p>
    </div>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Mã</th>
                <th>Thời gian</th>
                <th>Bàn</th>
                <th>Số người</th>
                <th>Tiền cọc</th>
                <th>Trạng thái</th>
                <th>Cọc</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td>#<?= h($reservation->reservation_id) ?></td>
                    <td><?= h($reservation->reservation_time ? $reservation->reservation_time->format('H:i d/m/Y') : '-') ?></td>
                    <td>#<?= h($reservation->cafe_table->table_number ?? '-') ?></td>
                    <td><?= h($reservation->number_of_people) ?></td>
                    <td><?= h(number_format((float)$reservation->deposit_amount, 0, '.', ',')) ?>₫</td>
                    <td><?= h($statusLabels[$reservation->status] ?? $reservation->status) ?></td>
                    <td><?= h($depositLabels[$reservation->deposit_status] ?? $reservation->deposit_status) ?></td>
                    <td>
                        <?= $this->Html->link('Chi tiết', ['controller' => 'Reservations', 'action' => 'status', $reservation->reservation_id]) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (count($reservations) === 0): ?>
                <tr><td colspan="8">Bạn chưa có đặt bàn nào.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="paginator">
        <?= $this->Paginator->prev('Trước') ?>
        <?= $this->Paginator->numbers() ?>
        <?= $this->Paginator->next('Sau') ?>
    </div>

    <?= $this->Html->link('Quay lại tài khoản', ['action' => 'account'], ['class' => 'secondary-action']) ?>
</section>

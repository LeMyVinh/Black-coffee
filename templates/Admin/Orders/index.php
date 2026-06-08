<?php
$this->assign('title', 'Đơn hàng');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-panel">
    <h1>Danh sách đơn hàng</h1>
    <p>Quản lý trạng thái đơn, trạng thái thanh toán và xem chi tiết đơn hàng.</p>
</div>

<?= $this->element('Admin/search_bar', [
    'searchQuery' => $searchQuery,
    'placeholder' => 'ID đơn, tên/SĐT khách, trạng thái, thanh toán, giờ đặt bàn…',
]) ?>

<?php if ($orders->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có đơn hàng khớp tìm kiếm.' : 'Chưa có đơn hàng.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Khách hàng</th>
            <th>Đặt bàn</th>
            <th>Tổng tiền</th>
            <th>Trạng thái</th>
            <th>Thanh toán</th>
            <th>Ngày đặt</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($orders as $order): ?>
        <tr>
            <td><?= h($order->order_id) ?></td>
            <td><?= h($order->customer->name ?? 'Khách vãng lai') ?></td>
            <td><?= h($order->reservation?->reservation_time ?: '-') ?></td>
            <td><?= h(number_format((float)$order->total_amount, 2)) ?></td>
            <td><?= h($order->status) ?></td>
            <td><?= h($order->payment_status) ?></td>
            <td><?= h($order->order_date) ?></td>
            <td class="admin-row-actions">
                <?= $this->Html->link('Sửa', ['action' => 'edit', $order->order_id]) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

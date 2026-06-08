<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $orders
 */
$this->assign('title', 'Lịch sử đơn hàng');

$orderStatus = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đang phục vụ',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
$paymentStatus = [
    'unpaid' => 'Chưa thanh toán',
    'awaiting' => 'Chờ xác nhận',
    'partial' => 'Thanh toán một phần',
    'paid' => 'Đã thanh toán',
];
?>

<section class="admin-panel">
    <div class="page-header">
        <h1>Lịch sử đơn hàng</h1>
        <p>Chỉ hiển thị các đơn hàng thuộc tài khoản khách hàng hiện tại.</p>
    </div>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Mã đơn</th>
                <th>Ngày đặt</th>
                <th>Món</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
                <th>Thanh toán</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td>OD<?= str_pad((string)$order->order_id, 3, '0', STR_PAD_LEFT) ?></td>
                    <td><?= h($order->order_date ? $order->order_date->format('H:i d/m/Y') : '-') ?></td>
                    <td>
                        <?php foreach ($order->order_details as $detail): ?>
                            <div><?= h($detail->product->name ?? 'Món đã xóa') ?> x<?= h($detail->quantity) ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td><?= h(number_format((float)$order->total_amount, 0, '.', ',')) ?>₫</td>
                    <td><?= h($orderStatus[$order->status] ?? $order->status) ?></td>
                    <td><?= h($paymentStatus[$order->payment_status] ?? $order->payment_status) ?></td>
                    <td>
                        <?= $this->Html->link('Chi tiết', ['controller' => 'Orders', 'action' => 'confirm', $order->order_id]) ?>
                        <?php if ($order->payment_status !== 'paid' && $order->status !== 'cancelled'): ?>
                            · <?= $this->Html->link('Thanh toán', ['controller' => 'Orders', 'action' => 'pay', $order->order_id]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (count($orders) === 0): ?>
                <tr><td colspan="7">Bạn chưa có đơn hàng nào.</td></tr>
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

<?php $this->assign('title', 'Chỉnh sửa đơn hàng'); ?>

<div class="admin-panel">
    <h1>Đơn hàng #<?= h($order->order_id) ?></h1>
    <p>Chỉnh sửa trạng thái đơn và trạng thái thanh toán.</p>
</div>

<div class="admin-panel">
    <h2>Thông tin đơn hàng</h2>
    <ul>
        <li><strong>Khách hàng:</strong> <?= h($order->customer->name ?? 'Khách vãng lai') ?></li>
        <li><strong>Đặt bàn:</strong> <?= h($order->reservation?->reservation_time ?: '-') ?></li>
        <li><strong>Tổng tiền:</strong> <?= h(number_format((float)$order->total_amount, 2)) ?></li>
        <li><strong>Ngày đặt:</strong> <?= h($order->order_date) ?></li>
    </ul>
</div>

<div class="admin-panel">
    <h2>Chi tiết sản phẩm</h2>
    <table class="admin-table">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Số lượng</th>
                <th>Giá</th>
                <th>Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order->order_details as $detail): ?>
            <tr>
                <td><?= h($detail->product->name ?? '-') ?></td>
                <td><?= h($detail->quantity) ?></td>
                <td><?= h(number_format((float)$detail->price, 2)) ?></td>
                <td><?= h(number_format((float)$detail->quantity * (float)$detail->price, 2)) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->Form->create($order) ?>
<fieldset>
    <?= $this->Form->control('status', ['options' => $statusOptions, 'label' => 'Trạng thái đơn']) ?>
    <?= $this->Form->control('payment_status', ['options' => $paymentOptions, 'label' => 'Trạng thái thanh toán']) ?>
</fieldset>
<?= $this->Form->button('Lưu lại', ['class' => 'auth-submit']) ?>
<?= $this->Form->end() ?>

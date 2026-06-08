<?php
/**
 * Customer · Orders · confirm.php
 *
 * Trang receipt sau khi tạo đơn (action confirm).
 * Hiện tại flow chính là checkout → pay (trang QR). confirm() vẫn được giữ
 * cho việc tra cứu lại receipt sau này, kèm CTA quay lại trang thanh toán
 * nếu đơn chưa được nhân viên xác nhận.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Order $order
 */
$this->assign('title', 'Xác nhận đơn hàng');

$pmLabel = [
    'unpaid'   => 'Chưa thanh toán',
    'awaiting' => 'Đang chờ nhân viên xác nhận',
    'paid'     => 'Đã thanh toán',
][$order->payment_status] ?? $order->payment_status;
?>

<section class="admin-panel page-confirmation">
    <div class="page-header">
        <h1>Đơn hàng đã được ghi nhận</h1>
        <p>Đơn hàng của bạn đã được tạo. Hãy giữ lại mã đơn để tra cứu.</p>
    </div>

    <div class="order-summary">
        <ul>
            <li><strong>Mã đơn:</strong> OD<?= str_pad((string)$order->order_id, 3, '0', STR_PAD_LEFT) ?></li>
            <li><strong>Khách hàng:</strong> <?= h($order->customer->name ?? '') ?></li>
            <li><strong>Điện thoại:</strong> <?= h($order->customer->phone ?? '') ?></li>
            <li><strong>Trạng thái thanh toán:</strong> <?= h($pmLabel) ?></li>
            <li><strong>Tổng tiền:</strong> <?= h(number_format((float)$order->total_amount, 0, '.', ',')) ?>₫</li>
        </ul>
    </div>

    <div class="order-items">
        <h2>Chi tiết đơn hàng</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Số lượng</th>
                    <th>Ghi chú</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order->order_details as $detail): ?>
                <tr>
                    <td><?= h($detail->product->name ?? '') ?></td>
                    <td><?= h($detail->quantity) ?></td>
                    <td><?= h($detail->note ?? '') ?></td>
                    <td><?= h(number_format((float)$detail->price * $detail->quantity, 0, '.', ',')) ?>₫</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($order->payment_status !== 'paid'): ?>
        <?= $this->Html->link('Thanh toán qua QR', ['action' => 'pay', $order->order_id], ['class' => 'auth-submit']) ?>
    <?php endif; ?>
    <?= $this->Html->link('Quay lại menu', ['controller' => 'Products', 'action' => 'index'], ['class' => 'secondary-action']) ?>
</section>

<?php
/**
 * @var \App\View\AppView $this
 * @var array $profile
 * @var iterable $orders
 * @var iterable $reservations
 */
$this->assign('title', 'Tài khoản khách hàng');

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
$reservationStatus = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'serving' => 'Đang phục vụ',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
?>

<section class="admin-panel">
    <div class="page-header">
        <h1>Tài khoản khách hàng</h1>
        <p>Xin chào <?= h($profile['name']) ?>, đây là thông tin và lịch sử gần đây của bạn.</p>
    </div>

    <div class="account-actions">
        <?= $this->Html->link('Cập nhật thông tin cá nhân', ['action' => 'profile'], ['class' => 'auth-submit']) ?>
        <?= $this->Html->link('Lịch sử đơn hàng', ['action' => 'orders'], ['class' => 'secondary-action']) ?>
        <?= $this->Html->link('Lịch sử đặt bàn', ['action' => 'reservations'], ['class' => 'secondary-action']) ?>
    </div>

    <div class="account-hero">
        <div class="account-avatar">
            <?php if (!empty($profile['image'])): ?>
                <?= $this->Html->image($profile['image'], ['alt' => h($profile['name']), 'class' => 'account-avatar-img']) ?>
            <?php else: ?>
                <span class="account-avatar-fallback"><?= h(mb_strtoupper(mb_substr($profile['name'] ?? 'K', 0, 1))) ?></span>
            <?php endif; ?>
        </div>
        <div class="account-summary">
            <h2>Xin chào, <?= h($profile['name']) ?></h2>
            <p><strong>SĐT:</strong> <?= h($profile['phone']) ?></p>
            <p>Đây là trang quản lý hồ sơ khách hàng, đơn hàng và đặt bàn gần nhất của bạn.</p>
        </div>
    </div>

    <div class="account-card">
        <h2>Thông tin cá nhân</h2>
        <p><strong>Họ tên:</strong> <?= h($profile['name']) ?></p>
        <p><strong>Số điện thoại:</strong> <?= h($profile['phone']) ?></p>
    </div>

    <div class="account-card">
        <h2>Đơn hàng gần đây</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thanh toán</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?= $this->Html->link('OD' . str_pad((string)$order->order_id, 3, '0', STR_PAD_LEFT), ['controller' => 'Orders', 'action' => 'confirm', $order->order_id]) ?></td>
                        <td><?= h($order->order_date ? $order->order_date->format('H:i d/m/Y') : '-') ?></td>
                        <td><?= h(number_format((float)$order->total_amount, 0, '.', ',')) ?>₫</td>
                        <td><?= h($orderStatus[$order->status] ?? $order->status) ?></td>
                        <td><?= h($paymentStatus[$order->payment_status] ?? $order->payment_status) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($orders) === 0): ?>
                    <tr><td colspan="5">Bạn chưa có đơn hàng nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="account-card">
        <h2>Đặt bàn gần đây</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Thời gian</th>
                    <th>Bàn</th>
                    <th>Số người</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><?= $this->Html->link('#' . $reservation->reservation_id, ['controller' => 'Reservations', 'action' => 'status', $reservation->reservation_id]) ?></td>
                        <td><?= h($reservation->reservation_time ? $reservation->reservation_time->format('H:i d/m/Y') : '-') ?></td>
                        <td>#<?= h($reservation->cafe_table->table_number ?? '-') ?></td>
                        <td><?= h($reservation->number_of_people) ?></td>
                        <td><?= h($reservationStatus[$reservation->status] ?? $reservation->status) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($reservations) === 0): ?>
                    <tr><td colspan="5">Bạn chưa có đặt bàn nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<style>
.account-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.account-hero {
    display: grid;
    grid-template-columns: 96px 1fr;
    gap: 18px;
    align-items: center;
    padding: 22px;
    background: #fff8ef;
    border: 1px solid #f0e1d0;
    border-radius: 12px;
    margin-bottom: 20px;
}
.account-avatar {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    background: #f5f1e9;
    display: grid;
    place-items: center;
    overflow: hidden;
}
.account-avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.account-avatar-fallback {
    font-size: 36px;
    color: #8b6b40;
    font-weight: 700;
}
.account-summary h2 {
    margin: 0 0 8px;
}
.account-summary p {
    margin: 4px 0;
    color: #5f4f3d;
}
.account-card {
    background: #fff;
    border: 1px solid #eee4d9;
    border-radius: 8px;
    padding: 18px;
    margin-top: 18px;
}
.account-card h2 {
    margin-top: 0;
}
</style>

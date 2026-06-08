<?php
/**
 * Staff · Reservations · view.php
 *
 * Trang chi tiết booking cho nhân viên.
 *
 * Vai trò:
 *   - Hiển thị 3 khối: thông tin khách, thông tin đặt bàn, món đặt trước.
 *   - Nút check-in (chỉ enable khi $canCheckIn = true).
 *   - Nút cập nhật trạng thái bàn (available/occupied/cleaning).
 *
 * Edge cases:
 *   - $reservation->orders rỗng → khu vực món đặt trước hiện "Khách chưa đặt món trước".
 *   - Booking đã serving → ẩn nút check-in, hiện nút "Khách đã rời" (gợi ý đổi bàn).
 *   - Tổng tiền pre-order = 0 → vẫn hiển thị "0 ₫" để rõ ràng.
 *
 * Suggestions:
 *   - Bổ sung in QR/Số bàn trên màn hình lớn để bưng bàn dễ.
 *   - Cho phép staff thêm ghi chú nội bộ (note) ngay tại đây (cần migration).
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reservation $reservation
 * @var array $preOrderItems
 * @var float $preOrderTotal
 * @var bool $canCheckIn
 * @var array<string,string> $statusLabels
 */
$this->assign('title', 'Chi tiết đặt bàn BK' . str_pad((string)$reservation->reservation_id, 3, '0', STR_PAD_LEFT));

/** Format datetime an toàn (DateTimeInterface hoặc string). */
$fmt = function ($t, string $pattern = 'H:i · d/m/Y') {
    if (!$t) return '-';
    if ($t instanceof \DateTimeInterface) return $t->format($pattern);
    $ts = strtotime((string)$t);
    return $ts ? date($pattern, $ts) : (string)$t;
};
?>

<div style="display:flex; gap:16px; align-items:flex-start; margin-bottom:16px;">
    <?= $this->Html->link('← Quay lại danh sách', ['action' => 'index'], ['class' => 'btn-ghost']) ?>
    <div style="flex:1;"></div>
    <span class="badge badge-<?= h($reservation->status) ?>" style="font-size:14px; padding:6px 14px;">
        <?= h($statusLabels[$reservation->status] ?? $reservation->status) ?>
    </span>
</div>

<!-- Khối 1: Thông tin khách -->
<div class="staff-card">
    <h3 style="margin:0 0 12px;">Thông tin khách</h3>
    <table style="width:100%;">
        <tr>
            <td style="width:160px; color:#7a6a5b;">Họ tên</td>
            <td><strong><?= h($reservation->customer->name ?? 'Khách vãng lai') ?></strong></td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">Số điện thoại</td>
            <td><?= h($reservation->customer->phone ?? '-') ?></td>
        </tr>
    </table>
</div>

<!-- Khối 2: Thông tin đặt bàn -->
<div class="staff-card">
    <h3 style="margin:0 0 12px;">Thông tin đặt bàn</h3>
    <table style="width:100%;">
        <tr>
            <td style="width:160px; color:#7a6a5b;">Mã đặt bàn</td>
            <td><strong>BK<?= str_pad((string)$reservation->reservation_id, 3, '0', STR_PAD_LEFT) ?></strong></td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">Thời gian khách đến</td>
            <td><strong><?= h($fmt($reservation->reservation_time)) ?></strong></td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">Số người</td>
            <td><?= h($reservation->number_of_people) ?> người</td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">Bàn</td>
            <td>
                #<?= h($reservation->cafe_table->table_number ?? '-') ?>
                <?php if (isset($reservation->cafe_table->status)): ?>
                    <span class="badge badge-confirmed" style="margin-left:8px;">
                        <?= h($reservation->cafe_table->status) ?>
                    </span>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">Tiền cọc</td>
            <td>
                <strong style="color:#856404;">
                    <?= number_format((float)$reservation->deposit_amount, 0, '.', ',') ?> ₫
                </strong>
                <?php if ($reservation->deposit_status === 'paid'): ?>
                    <span class="badge badge-confirmed" style="margin-left:8px;">Đã cọc</span>
                <?php else: ?>
                    <span class="badge badge-pending" style="margin-left:8px;">Chưa cọc</span>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</div>

<!-- Khối 3: Món đặt trước -->
<div class="staff-card">
    <h3 style="margin:0 0 12px;">Món đặt trước</h3>
    <?php if (empty($preOrderItems)): ?>
        <p style="color:#7a6a5b; margin:0;">Khách chưa đặt món trước. Chỉ cần chuẩn bị bàn và menu trên bàn.</p>
    <?php else: ?>
        <table class="staff-table" style="margin-top:0;">
            <thead>
                <tr>
                    <th>Món</th>
                    <th style="width:80px;">SL</th>
                    <th style="width:120px;">Đơn giá</th>
                    <th style="width:140px;">Thành tiền</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($preOrderItems as $item): ?>
                    <tr>
                        <td><?= h($item->product->name ?? '—') ?></td>
                        <td><?= h($item->quantity) ?></td>
                        <td><?= number_format((float)$item->price, 0, '.', ',') ?> ₫</td>
                        <td>
                            <strong><?= number_format((float)$item->price * (int)$item->quantity, 0, '.', ',') ?> ₫</strong>
                        </td>
                        <td><?= h($item->note ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right; font-weight:600;">Tạm tính:</td>
                    <td colspan="2"><strong><?= number_format($preOrderTotal, 0, '.', ',') ?> ₫</strong></td>
                </tr>
            </tfoot>
        </table>
        <p style="margin:12px 0 0; color:#7a6a5b; font-size:13px;">
            💡 Hãy báo bếp/bar chuẩn bị danh sách món bên trên trước giờ khách đến.
        </p>
    <?php endif; ?>
</div>

<!-- Khối 4: Hành động -->
<div class="staff-card">
    <h3 style="margin:0 0 12px;">Hành động</h3>

    <?php if ($canCheckIn): ?>
        <?= $this->Form->postLink(
            '✅ Check-in khách',
            ['action' => 'checkIn', $reservation->reservation_id],
            [
                'class' => 'btn-primary',
                'confirm' => 'Xác nhận khách đã đến và check-in?',
            ]
        ) ?>
    <?php elseif ($reservation->status === 'serving'): ?>
        <span class="badge badge-serving" style="font-size:14px; padding:8px 16px;">
            Khách đang được phục vụ
        </span>
    <?php elseif ($reservation->status === 'pending'): ?>
        <p style="color:#856404; margin:0;">
            ⚠ Booking chưa được xác nhận cọc. Vui lòng nhờ quản lý xác nhận trước khi check-in.
        </p>
    <?php elseif (in_array($reservation->status, ['completed', 'cancelled'], true)): ?>
        <p style="color:#7a6a5b; margin:0;">Booking đã đóng — không còn thao tác.</p>
    <?php endif; ?>

    <?php if ($reservation->cafe_table && in_array($reservation->status, ['confirmed', 'serving'], true)): ?>
        <hr style="margin:16px 0; border:0; border-top:1px solid #eee;">
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <strong style="margin-right:8px;">Trạng thái bàn:</strong>
            <?php foreach (['available' => 'Trống', 'occupied' => 'Có khách', 'cleaning' => 'Đang dọn'] as $key => $label): ?>
                <?= $this->Form->postLink(
                    $label,
                    ['action' => 'updateTable', $reservation->cafe_table->table_id],
                    [
                        'data' => ['status' => $key],
                        'class' => 'btn-ghost',
                        'confirm' => 'Cập nhật bàn #' . h($reservation->cafe_table->table_number) . ' thành "' . $label . '"?',
                    ]
                ) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

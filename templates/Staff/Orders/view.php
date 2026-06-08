<?php
/**
 * Staff · Orders · view.php
 *
 * Chi tiết một đơn món cho nhân viên.
 *
 * Mục đích:
 *   - Hiển thị đủ thông tin để staff phục vụ + thanh toán: khách, bàn, danh sách
 *     món, tổng tiền, ghi chú từng món, trạng thái.
 *   - 3 nút hành động hợp lệ:
 *       Xác nhận đơn  (pending → confirmed)
 *       Hoàn thành    (pending/confirmed → completed)
 *       Đã thanh toán (payment unpaid/partial → paid)
 *
 * Edge cases UI:
 *   - $order->order_details rỗng (data corrupt): in cảnh báo cho staff.
 *   - $computedTotal lệch $order->total_amount: hiện badge cảnh báo.
 *   - Đơn cancelled (vào trực tiếp qua URL): không có nút thao tác, chỉ xem.
 *
 * Suggestion:
 *   - Thêm nút "In bill" với CSS @media print.
 *   - Thêm trường ghi chú nội bộ (staff_note) để ca sau xử lý tiếp.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Order $order
 * @var float $computedTotal
 * @var bool $canConfirm
 * @var bool $canComplete
 * @var bool $canMarkPaid
 * @var array<string,string> $statusLabels
 * @var array<string,string> $paymentLabels
 */
$this->assign('title', 'Chi tiết đơn OD' . str_pad((string)$order->order_id, 3, '0', STR_PAD_LEFT));

$fmt = function ($t, string $pattern = 'H:i · d/m/Y') {
    if (!$t) return '-';
    if ($t instanceof \DateTimeInterface) return $t->format($pattern);
    $ts = strtotime((string)$t);
    return $ts ? date($pattern, $ts) : (string)$t;
};

$tableNo = $order->reservation->cafe_table->table_number ?? null;
$totalMismatch = abs((float)$order->total_amount - $computedTotal) > 0.01;
?>

<div style="display:flex; gap:16px; align-items:flex-start; margin-bottom:16px;">
    <?= $this->Html->link('← Quay lại danh sách', ['action' => 'index'], ['class' => 'btn-ghost']) ?>
    <div style="flex:1;"></div>
    <span class="badge badge-<?= h($order->status) ?>" style="font-size:14px; padding:6px 14px;">
        <?= h($statusLabels[$order->status] ?? $order->status) ?>
    </span>
</div>

<!-- Khối 1: Thông tin khách + bàn -->
<div class="staff-card">
    <h3 style="margin:0 0 12px;">Thông tin khách</h3>
    <table style="width:100%;">
        <tr>
            <td style="width:160px; color:#7a6a5b;">Họ tên</td>
            <td><strong><?= h($order->customer->name ?? 'Khách vãng lai') ?></strong></td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">SĐT</td>
            <td><?= h($order->customer->phone ?? '-') ?></td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">Bàn / Hình thức</td>
            <td>
                <?php if ($tableNo): ?>
                    #<?= h($tableNo) ?>
                    <?php if (!empty($order->reservation)): ?>
                        <small style="color:#7a6a5b;">
                            · Booking BK<?= str_pad((string)$order->reservation->reservation_id, 3, '0', STR_PAD_LEFT) ?>
                        </small>
                    <?php endif; ?>
                <?php else: ?>
                    Mang đi / Tại quầy
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td style="color:#7a6a5b;">Thời gian đặt</td>
            <td><?= h($fmt($order->order_date)) ?></td>
        </tr>
    </table>
</div>

<!-- Khối 2: Danh sách món -->
<div class="staff-card">
    <h3 style="margin:0 0 12px;">Danh sách món</h3>
    <?php if (empty($order->order_details)): ?>
        <p style="color:#721c24; margin:0;">⚠ Đơn này không có món nào (dữ liệu bất thường, vui lòng báo quản lý).</p>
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
                <?php foreach ($order->order_details as $d): ?>
                    <tr>
                        <td><?= h($d->product->name ?? '—') ?></td>
                        <td><?= h($d->quantity) ?></td>
                        <td><?= number_format((float)$d->price, 0, '.', ',') ?> ₫</td>
                        <td>
                            <strong><?= number_format((float)$d->price * (int)$d->quantity, 0, '.', ',') ?> ₫</strong>
                        </td>
                        <td><?= h($d->note ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right; font-weight:600;">Tổng món (tính lại):</td>
                    <td colspan="2"><strong><?= number_format($computedTotal, 0, '.', ',') ?> ₫</strong></td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align:right; font-weight:600;">Tổng đơn (lưu trong DB):</td>
                    <td colspan="2">
                        <strong><?= number_format((float)$order->total_amount, 0, '.', ',') ?> ₫</strong>
                        <?php if ($totalMismatch): ?>
                            <span class="badge badge-cancelled" style="margin-left:8px;">Lệch tổng</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align:right; font-weight:600;">Thanh toán:</td>
                    <td colspan="2">
                        <?php $pmCls = match ($order->payment_status) {
                            'paid'     => 'badge-confirmed',
                            'awaiting' => 'badge-serving',
                            'partial'  => 'badge-pending',
                            default    => 'badge-cancelled',
                        }; ?>
                        <span class="badge <?= $pmCls ?>"><?= h($paymentLabels[$order->payment_status] ?? $order->payment_status) ?></span>
                        <?php if (!empty($order->paid_at)): ?>
                            <small style="color:#7a6a5b; margin-left:8px;">
                                · <?= $order->payment_status === 'paid' ? 'Xác nhận lúc' : 'Khách báo CK lúc' ?>:
                                <?= h($fmt($order->paid_at, 'H:i d/m/Y')) ?>
                            </small>
                        <?php endif; ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>
</div>

<!-- Khối 3: Hành động -->
<div class="staff-card">
    <h3 style="margin:0 0 12px;">Hành động</h3>

    <?php if ($order->status === 'cancelled'): ?>
        <p style="color:#7a6a5b; margin:0;">Đơn đã bị hủy — không còn thao tác.</p>
    <?php else: ?>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php if ($canConfirm): ?>
                <?= $this->Form->postLink(
                    '✓ Xác nhận đơn',
                    ['action' => 'confirm', $order->order_id],
                    [
                        'class' => 'btn-primary',
                        'confirm' => 'Xác nhận đơn này và báo bếp/bar chuẩn bị?',
                    ]
                ) ?>
            <?php endif; ?>

            <?php if ($canComplete): ?>
                <?= $this->Form->postLink(
                    '✔ Hoàn thành',
                    ['action' => 'complete', $order->order_id],
                    [
                        'class' => 'btn-primary',
                        'confirm' => 'Đánh dấu đơn đã hoàn thành (khách nhận đủ món)?',
                    ]
                ) ?>
            <?php endif; ?>

            <?php
            /*
             * Nút "Xác nhận đã nhận tiền" hiện khi:
             *   - payment_status='awaiting': khách đã CK qua QR, staff đối soát app bank.
             *   - payment_status='unpaid': khách trả tiền mặt tại quầy, staff thu xong.
             *   - payment_status='partial': khách trả thêm phần còn thiếu.
             * Ẩn khi đã 'paid'.
             *
             * Nhấn mạnh trên UI: dán emoji + label rõ "đã nhận" để phân biệt với
             * trạng thái "khách báo" (vẫn chưa chắc tiền đã vào).
             */
            ?>
            <?php if ($canMarkPaid): ?>
                <?php
                $btnLabel = $order->payment_status === 'awaiting'
                    ? '✅ Đã đối soát ngân hàng – Xác nhận thanh toán'
                    : '💵 Xác nhận đã nhận tiền';
                $btnConfirm = $order->payment_status === 'awaiting'
                    ? 'Đã kiểm tra app ngân hàng và thấy giao dịch của khách?'
                    : 'Ghi nhận khách đã thanh toán đủ?';
                ?>
                <?= $this->Form->postLink(
                    $btnLabel,
                    ['action' => 'markPaid', $order->order_id],
                    [
                        'class' => 'btn-primary',
                        'confirm' => $btnConfirm,
                    ]
                ) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

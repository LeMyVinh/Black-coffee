<?php
/**
 * Staff · Orders · index.php
 *
 * Trang danh sách đơn món cho nhân viên.
 *
 * Mục đích:
 *   - Bao quát đơn đang chờ xác nhận / đang phục vụ trong ca.
 *   - Cho phép lọc nhanh theo trạng thái, thanh toán, ngày, từ khóa.
 *   - Mỗi dòng có nút "Chi tiết" → trang view().
 *
 * Edge cases UI:
 *   - $orders rỗng → hiện block thông báo.
 *   - order_date null (rất hiếm) → format trả "-".
 *   - Reservation null (đơn lẻ tại quầy không kèm bàn): cột Bàn = "Mang đi".
 *
 * Suggestion:
 *   - Auto refresh 30-60s để đơn mới nhảy lên (meta refresh hoặc AJAX poll).
 *   - In bill button: trỏ tới print stylesheet (CSS @media print).
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Order> $orders
 * @var string $searchQuery
 * @var string $statusFilter
 * @var string $paymentFilter
 * @var string $dateFilter
 * @var array<string,string> $statusLabels
 * @var array<string,string> $paymentLabels
 */
$this->assign('title', 'Danh sách đơn món');

/** Format datetime an toàn cho cả FrozenTime hoặc string. */
$fmtTime = function ($t) {
    if (!$t) return '-';
    if ($t instanceof \DateTimeInterface) return $t->format('H:i · d/m/Y');
    $ts = strtotime((string)$t);
    return $ts ? date('H:i · d/m/Y', $ts) : (string)$t;
};

/** Kiểm tra rỗng an toàn cho ResultSet / Generator. */
$hasResults = false;
if (is_countable($orders)) {
    $hasResults = count($orders) > 0;
} else {
    foreach ($orders as $_o) { $hasResults = true; break; }
}
?>

<div class="staff-card">
    <h2 style="margin:0 0 8px;">Đơn món trong ca</h2>
    <p style="margin:0; color:#7a6a5b;">
        Mặc định hiển thị đơn trong ~7 giờ gần đây (1h tới + 6h vừa qua). Dùng lọc bên dưới để xem ngày/ trạng thái khác.
    </p>
</div>

<form method="get" class="staff-filters" action="">
    <input
        type="search"
        name="q"
        value="<?= h($searchQuery) ?>"
        placeholder="Mã đơn, tên khách, SĐT…"
        aria-label="Tìm kiếm đơn"
    >
    <select name="status" aria-label="Lọc theo trạng thái">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
        <?php foreach ($statusLabels as $key => $label): ?>
            <option value="<?= h($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="payment" aria-label="Lọc theo thanh toán">
        <option value="all" <?= $paymentFilter === 'all' ? 'selected' : '' ?>>Tất cả thanh toán</option>
        <?php foreach ($paymentLabels as $key => $label): ?>
            <option value="<?= h($key) ?>" <?= $paymentFilter === $key ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <input
        type="date"
        name="date"
        value="<?= h($dateFilter) ?>"
        aria-label="Lọc theo ngày"
    >
    <button type="submit" class="btn-primary">Lọc</button>
    <?php if ($searchQuery !== '' || $statusFilter !== '' || $paymentFilter !== '' || $dateFilter !== ''): ?>
        <?= $this->Html->link('Xoá lọc', ['action' => 'index'], ['class' => 'btn-ghost']) ?>
    <?php endif; ?>
</form>

<?php if (!$hasResults): ?>
    <div class="staff-card" style="text-align:center; color:#7a6a5b;">
        Không có đơn món phù hợp với bộ lọc hiện tại.
    </div>
<?php else: ?>
<table class="staff-table">
    <thead>
        <tr>
            <th>Mã</th>
            <th>Khách</th>
            <th>Bàn</th>
            <th>Số món</th>
            <th>Tổng tiền</th>
            <th>Thời gian</th>
            <th>Thanh toán</th>
            <th>Trạng thái</th>
            <th>Hành động</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($orders as $o): ?>
            <?php
                $itemCount = is_array($o->order_details) ? count($o->order_details) : 0;
                $tableNo = $o->reservation->cafe_table->table_number ?? null;
            ?>
            <tr>
                <td><strong>OD<?= str_pad((string)$o->order_id, 3, '0', STR_PAD_LEFT) ?></strong></td>
                <td>
                    <?= h($o->customer->name ?? 'Khách vãng lai') ?><br>
                    <small style="color:#7a6a5b;"><?= h($o->customer->phone ?? '-') ?></small>
                </td>
                <td>
                    <?php if ($tableNo): ?>
                        #<?= h($tableNo) ?>
                    <?php else: ?>
                        <span style="color:#7a6a5b;">Mang đi</span>
                    <?php endif; ?>
                </td>
                <td><?= h($itemCount) ?> món</td>
                <td><strong><?= number_format((float)$o->total_amount, 0, '.', ',') ?> ₫</strong></td>
                <td><?= h($fmtTime($o->order_date)) ?></td>
                <td>
                    <?php
                    /*
                     * Map payment_status → CSS badge class.
                     *   paid     → xanh (đã verify)
                     *   awaiting → xanh nhạt (khách báo, đợi staff verify) — đây là dòng staff cần CLICK
                     *   partial  → vàng
                     *   unpaid   → đỏ (khách chưa thanh toán gì cả)
                     */
                    $pmCls = match ($o->payment_status) {
                        'paid'     => 'badge-confirmed',
                        'awaiting' => 'badge-serving',
                        'partial'  => 'badge-pending',
                        default    => 'badge-cancelled',
                    };
                    ?>
                    <span class="badge <?= $pmCls ?>">
                        <?= h($paymentLabels[$o->payment_status] ?? $o->payment_status) ?>
                    </span>
                </td>
                <td>
                    <span class="badge badge-<?= h($o->status) ?>">
                        <?= h($statusLabels[$o->status] ?? $o->status) ?>
                    </span>
                </td>
                <td>
                    <?= $this->Html->link('Chi tiết', ['action' => 'view', $o->order_id], ['class' => 'btn-ghost']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

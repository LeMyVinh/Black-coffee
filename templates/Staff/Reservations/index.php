<?php
/**
 * Staff · Reservations · index.php
 *
 * Trang danh sách booking cho nhân viên.
 *
 * Vai trò:
 *   - Đọc dữ liệu set() từ Staff\ReservationsController::index().
 *   - Hiển thị bộ lọc (status, date, search).
 *   - Render bảng booking với badge trạng thái, cờ "Đặt món trước", nút Chi tiết.
 *
 * Edge cases UI:
 *   - $reservations rỗng → hiển thị thông báo thay vì bảng trống xấu.
 *   - cafe_table null (do bị xóa): hiển thị "-".
 *   - customer null: hiển thị "Khách vãng lai".
 *   - reservation_time là FrozenTime hoặc string: thử format an toàn.
 *
 * Suggestions:
 *   - Có thể thêm auto-refresh (meta refresh 60s) để bảng cập nhật trong ca trực.
 *   - Thêm cột "Còn lại X phút" tới giờ khách đến để staff chuẩn bị sớm.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Reservation> $reservations
 * @var string $searchQuery
 * @var string $statusFilter
 * @var string $dateFilter
 * @var array<int,int> $preOrderCounts
 * @var array<string,string> $statusLabels
 */
$this->assign('title', 'Danh sách đặt bàn');

/**
 * Helper local: format thời gian an toàn cho cả FrozenTime hoặc string.
 */
$fmtTime = function ($t): string {
    if (!$t) {
        return '-';
    }
    if ($t instanceof \DateTimeInterface) {
        return $t->format('H:i · d/m/Y');
    }
    $ts = strtotime((string)$t);
    return $ts ? date('H:i · d/m/Y', $ts) : (string)$t;
};
?>

<div class="staff-card">
    <h2 style="margin:0 0 8px;">Booking trong ca</h2>
    <p style="margin:0; color:#7a6a5b;">
        Mặc định hiển thị booking trong khoảng 4 giờ tới và 1 giờ vừa qua. Dùng bộ lọc bên dưới để xem ngày khác.
    </p>
</div>

<form method="get" class="staff-filters" action="">
    <input
        type="search"
        name="q"
        value="<?= h($searchQuery) ?>"
        placeholder="Tên khách, SĐT, số bàn, mã đặt bàn…"
        aria-label="Tìm kiếm booking"
    >
    <select name="status" aria-label="Lọc theo trạng thái">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
        <?php foreach ($statusLabels as $key => $label): ?>
            <option value="<?= h($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <input
        type="date"
        name="date"
        value="<?= h($dateFilter) ?>"
        aria-label="Lọc theo ngày"
    >
    <button type="submit" class="btn-primary">Lọc</button>
    <?php if ($searchQuery !== '' || $statusFilter !== '' || $dateFilter !== ''): ?>
        <?= $this->Html->link('Xoá lọc', ['action' => 'index'], ['class' => 'btn-ghost']) ?>
    <?php endif; ?>
</form>

<?php
/**
 * Đếm số bản ghi an toàn cho cả ResultSet (Cake) và iterator/array.
 * Edge case: nếu $reservations là Generator (đã exhausted) thì count() có thể fail
 * — ta đổi sang ->toArray() khi count > 0 hoặc dùng cờ has_results.
 */
$hasResults = false;
if (is_countable($reservations)) {
    $hasResults = count($reservations) > 0;
} else {
    foreach ($reservations as $_r) { $hasResults = true; break; }
}
?>

<?php if (!$hasResults): ?>
    <div class="staff-card" style="text-align:center; color:#7a6a5b;">
        Không có booking phù hợp với bộ lọc hiện tại.
    </div>
<?php else: ?>
<table class="staff-table">
    <thead>
        <tr>
            <th>Mã</th>
            <th>Khách</th>
            <th>SĐT</th>
            <th>Thời gian</th>
            <th>Bàn</th>
            <th>Số người</th>
            <th>Đặt món trước</th>
            <th>Cọc</th>
            <th>Trạng thái</th>
            <th>Hành động</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($reservations as $r): ?>
            <?php $preCount = $preOrderCounts[(int)$r->reservation_id] ?? 0; ?>
            <tr>
                <td><strong>BK<?= str_pad((string)$r->reservation_id, 3, '0', STR_PAD_LEFT) ?></strong></td>
                <td><?= h($r->customer->name ?? 'Khách vãng lai') ?></td>
                <td><?= h($r->customer->phone ?? '-') ?></td>
                <td><?= h($fmtTime($r->reservation_time)) ?></td>
                <td>#<?= h($r->cafe_table->table_number ?? '-') ?></td>
                <td><?= h($r->number_of_people) ?></td>
                <td>
                    <?php if ($preCount > 0): ?>
                        <span style="color:#155724;">✓ <?= $preCount ?> món</span>
                    <?php else: ?>
                        <span style="color:#7a6a5b;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($r->deposit_status === 'paid'): ?>
                        <span class="badge badge-confirmed">Đã cọc</span>
                    <?php else: ?>
                        <span class="badge badge-pending">Chưa cọc</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-<?= h($r->status) ?>">
                        <?= h($statusLabels[$r->status] ?? $r->status) ?>
                    </span>
                </td>
                <td>
                    <?= $this->Html->link('Chi tiết', ['action' => 'view', $r->reservation_id], ['class' => 'btn-ghost']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

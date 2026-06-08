<?php
/**
 * Admin · Attendance · logs.php
 *
 * Audit log mọi nỗ lực check-in/out qua QR (kể cả thất bại) — spec §13.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\AttendanceLog> $logs
 * @var string $searchQuery
 */
$this->assign('title', 'Log chấm công');
$searchQuery = $searchQuery ?? '';

$resultLabels = [
    'success'              => ['Thành công', 'badge-confirmed'],
    'rejected_geo'         => ['GPS không hợp lệ', 'badge-cancelled'],
    'rejected_expired'     => ['Token hết hạn', 'badge-cancelled'],
    'rejected_used'        => ['Token đã dùng', 'badge-cancelled'],
    'rejected_no_snapshot' => ['Thiếu ảnh webcam', 'badge-cancelled'],
    'rejected_other'       => ['Reject khác', 'badge-pending'],
];
?>

<div class="admin-panel">
    <h1>Log chấm công (audit)</h1>
    <p>Mọi nỗ lực chấm công (kể cả thất bại) đều được ghi lại để truy vết gian lận.</p>
</div>

<?= $this->element('Admin/search_bar', [
    'searchQuery' => $searchQuery,
    'placeholder' => 'Tên nhân viên, token, kết quả, lý do, IP…',
]) ?>

<?php
/**
 * Check empty an toàn cho cả ResultSet, PaginatedInterface và iterator.
 * (Cake 5 paginate trả PaginatedInterface — count() có thể không tồn tại.)
 */
$hasLogs = false;
foreach ($logs as $_) { $hasLogs = true; break; }
?>

<?php if (!$hasLogs): ?>
    <p class="admin-empty-results">
        <?= $searchQuery !== '' ? 'Không có log khớp tìm kiếm.' : 'Chưa có log chấm công nào.' ?>
    </p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr>
            <th>Thời gian</th>
            <th>Nhân viên</th>
            <th>Action</th>
            <th>Token</th>
            <th>GPS / Khoảng cách</th>
            <th>Ảnh</th>
            <th>IP</th>
            <th>Kết quả</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($logs as $log): ?>
            <?php [$label, $cls] = $resultLabels[$log->result] ?? [$log->result, 'badge-pending']; ?>
            <tr>
                <td><?= h(date('H:i:s d/m/Y', strtotime((string)$log->created_at))) ?></td>
                <td>
                    <?php if ($log->employee): ?>
                        <strong><?= h($log->employee->name) ?></strong>
                    <?php else: ?>
                        <em style="color:#999;">(chưa xác định)</em>
                    <?php endif; ?>
                </td>
                <td><?= $log->action === 'checkin' ? '🔓 Check-in' : '🔒 Check-out' ?></td>
                <td>
                    <code style="font-size:0.78rem;">
                        <?= h(mb_substr((string)$log->qr_token, 0, 12)) ?>…
                    </code>
                </td>
                <td>
                    <?php if ($log->gps_lat !== null && $log->gps_lng !== null): ?>
                        <?= h(number_format((float)$log->gps_lat, 5)) ?>,
                        <?= h(number_format((float)$log->gps_lng, 5)) ?>
                        <?php if ($log->distance_m !== null): ?>
                            <br><small><?= h($log->distance_m) ?> m từ quán</small>
                        <?php endif; ?>
                    <?php else: ?>
                        <em style="color:#999;">—</em>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($log->snapshot_path): ?>
                        <a href="<?= h($log->snapshot_path) ?>" target="_blank" rel="noopener">
                            <img src="<?= h($log->snapshot_path) ?>" alt="snapshot"
                                 style="width:48px; height:48px; object-fit:cover; border-radius:6px;">
                        </a>
                    <?php else: ?>
                        <em style="color:#999;">—</em>
                    <?php endif; ?>
                </td>
                <td><small><?= h($log->ip_address ?? '-') ?></small></td>
                <td>
                    <span class="status-badge <?= $cls ?>"><?= h($label) ?></span>
                    <?php if ($log->reject_reason): ?>
                        <br><small style="color:var(--bc-muted);"><?= h($log->reject_reason) ?></small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
/*
 * Pagination inline (vì Cake 5 không bundle element mặc định).
 * Hiển thị Prev | trang hiện tại / tổng trang | Next.
 */
?>
<nav class="admin-pagination" style="display:flex; gap:8px; align-items:center; justify-content:center; margin-top:16px;">
    <?= $this->Paginator->prev('« Trang trước') ?>
    <span><?= $this->Paginator->counter('Trang {{page}}/{{pages}} · Tổng {{count}}') ?></span>
    <?= $this->Paginator->next('Trang sau »') ?>
</nav>
<?php endif; ?>

<?php
$this->assign('title', 'Chấm công');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-toolbar">
    <?= $this->element('Admin/search_bar', [
        'searchQuery' => $searchQuery,
        'placeholder' => 'ID, tên NV, ngày lịch, ca, trạng thái, giờ…',
    ]) ?>
    <div class="admin-actions">
        <?= $this->Html->link('Tạo QR chấm công', ['action' => 'qr'], ['class' => 'secondary-action']) ?>
        <?= $this->Html->link('Thêm chấm công', ['action' => 'add'], ['class' => 'auth-submit']) ?>
    </div>
</div>

<?php if ($attendance->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có bản ghi chấm công khớp tìm kiếm.' : 'Chưa có dữ liệu chấm công.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr><th>ID</th><th>Nhân viên</th><th>Lịch</th><th>Check-in</th><th>Check-out</th><th>Trạng thái</th><th></th></tr>
    </thead>
    <tbody>
        <?php foreach ($attendance as $row): ?>
        <tr>
            <td><?= h($row->attendance_id) ?></td>
            <td><?= h($row->employee->name ?? '') ?></td>
            <td><?= h($row->schedule->work_date ?? '') ?> <?= h($row->schedule->shift->shift_name ?? '') ?></td>
            <td><?= h($row->check_in) ?></td>
            <td><?= h($row->check_out) ?></td>
            <td><?= h($row->status) ?></td>
            <td class="admin-row-actions">
                <?= $this->Html->link('✏️ Sửa', ['action' => 'edit', $row->attendance_id], ['class' => 'btn-edit']) ?>
                <?= $this->Form->postLink(
                    '🗑 Xóa',
                    ['action' => 'delete', $row->attendance_id],
                    ['class' => 'btn-delete', 'confirm' => 'Xóa bản ghi chấm công #' . $row->attendance_id . '?']
                ) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

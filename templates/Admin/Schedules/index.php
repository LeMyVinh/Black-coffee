<?php
$this->assign('title', 'Phân ca');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-toolbar">
    <?= $this->element('Admin/search_bar', [
        'searchQuery' => $searchQuery,
        'placeholder' => 'ID lịch, tên NV, ngày, tên ca, giờ…',
    ]) ?>
    <div class="admin-actions">
        <?= $this->Html->link('Phân ca mới', ['action' => 'add'], ['class' => 'auth-submit']) ?>
    </div>
</div>

<?php if ($schedules->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có lịch khớp tìm kiếm.' : 'Chưa có lịch phân ca.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr><th>ID</th><th>Ngày</th><th>Nhân viên</th><th>Ca</th><th>Giờ</th><th></th></tr>
    </thead>
    <tbody>
        <?php foreach ($schedules as $schedule): ?>
        <tr>
            <td><?= h($schedule->schedule_id) ?></td>
            <td><?= h($schedule->work_date) ?></td>
            <td><?= h($schedule->employee->name ?? '') ?></td>
            <td><?= h($schedule->shift->shift_name ?? '') ?></td>
            <td><?= h(($schedule->shift->start_time ?? '') . ' - ' . ($schedule->shift->end_time ?? '')) ?></td>
            <td class="admin-row-actions">
                <?= $this->Html->link('Sửa', ['action' => 'edit', $schedule->schedule_id]) ?>
                <?= $this->Form->postLink('Xóa', ['action' => 'delete', $schedule->schedule_id], ['confirm' => 'Xóa lịch này?']) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

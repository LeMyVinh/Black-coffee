<?php
$this->assign('title', 'Ca làm');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-toolbar">
    <?= $this->element('Admin/search_bar', [
        'searchQuery' => $searchQuery,
        'placeholder' => 'ID, tên ca, giờ bắt đầu/kết thúc…',
    ]) ?>
    <div class="admin-actions">
        <?= $this->Html->link('Tạo ca', ['action' => 'add'], ['class' => 'auth-submit']) ?>
    </div>
</div>

<?php if ($shifts->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có ca khớp tìm kiếm.' : 'Chưa có ca làm.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr><th>ID</th><th>Tên ca</th><th>Bắt đầu</th><th>Kết thúc</th><th></th></tr>
    </thead>
    <tbody>
        <?php foreach ($shifts as $shift): ?>
        <tr>
            <td><?= h($shift->shift_id) ?></td>
            <td><?= h($shift->shift_name) ?></td>
            <td><?= h($shift->start_time) ?></td>
            <td><?= h($shift->end_time) ?></td>
            <td class="admin-row-actions">
                <?= $this->Html->link('Sửa', ['action' => 'edit', $shift->shift_id]) ?>
                <?= $this->Form->postLink('Xóa', ['action' => 'delete', $shift->shift_id], ['confirm' => 'Xóa ca này?']) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

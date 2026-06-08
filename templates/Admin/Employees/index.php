<?php
$this->assign('title', 'Nhân viên');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-toolbar">
    <?= $this->element('Admin/search_bar', [
        'searchQuery' => $searchQuery,
        'placeholder' => 'Tên, SĐT, vị trí, username, role…',
    ]) ?>
    <div class="admin-actions">
        <?= $this->Html->link('Thêm nhân viên', ['action' => 'add'], ['class' => 'auth-submit']) ?>
    </div>
</div>

<?php if ($employees->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có nhân viên khớp tìm kiếm.' : 'Chưa có nhân viên.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Ảnh</th>
            <th>Tên</th>
            <th>Username</th>
            <th>Role</th>
            <th>SĐT</th>
            <th>Vị trí</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($employees as $employee): ?>
        <tr>
            <td><?= h($employee->employee_id) ?></td>
            <td class="employee-avatar-cell">
                <?php if (!empty($employee->image)): ?>
                    <?= $this->Html->image($employee->image, ['alt' => '', 'class' => 'employee-avatar-thumb']) ?>
                <?php else: ?>
                    <span class="employee-avatar-missing">—</span>
                <?php endif; ?>
            </td>
            <td><?= h($employee->name) ?></td>
            <td><?= h($employee->user->username ?? '') ?></td>
            <td><?= h($employee->user->role ?? '') ?></td>
            <td><?= h($employee->phone) ?></td>
            <td><?= h($employee->position) ?></td>
            <td class="admin-row-actions">
                <?= $this->Html->link('Sửa', ['action' => 'edit', $employee->employee_id]) ?>
                <?= $this->Form->postLink('Xóa/khóa', ['action' => 'delete', $employee->employee_id], ['confirm' => 'Xóa hoặc khóa nhân viên này?']) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

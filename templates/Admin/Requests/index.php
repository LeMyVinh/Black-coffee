<?php
/**
 * Admin request queue.
 *
 * The requester column supports both employee workflow requests and public
 * customer contact requests.
 */
$this->assign('title', 'Yêu cầu nhân viên');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-panel">
    <h1>Danh sách yêu cầu</h1>
    <p>Quản lý yêu cầu đổi ca và nghỉ phép từ nhân viên.</p>
</div>

<?= $this->element('Admin/search_bar', [
    'searchQuery' => $searchQuery,
    'placeholder' => 'ID, nhân viên, tiêu đề, nội dung, loại, trạng thái…',
]) ?>

<?php if ($requests->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có yêu cầu khớp tìm kiếm.' : 'Chưa có yêu cầu.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Người gửi</th>
            <th>Loại</th>
            <th>Tiêu đề</th>
            <th>Ngày gửi</th>
            <th>Trạng thái</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($requests as $request): ?>
        <tr>
            <td><?= h($request->request_id) ?></td>
            <td>
                <?php if ($request->employee): ?>
                    <?= h($request->employee->name) ?>
                <?php elseif ($request->customer): ?>
                    <?= h($request->customer->name) ?> · <?= h($request->customer->phone) ?>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
            <td><?= h($request->type === 'time_off' ? 'Nghỉ phép' : ($request->type === 'customer_contact' ? 'Khách hàng' : 'Đổi ca')) ?></td>
            <td><?= h($request->subject) ?></td>
            <td><?= h($request->created_at) ?></td>
            <td><?= h($request->status ?: 'Chờ xử lý') ?></td>
            <td class="admin-row-actions">
                <?= $this->Html->link('Chi tiết', ['action' => 'edit', $request->request_id]) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

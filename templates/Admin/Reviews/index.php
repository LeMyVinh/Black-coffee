<?php
$this->assign('title', 'Đánh giá');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-panel">
    <h1>Đánh giá khách hàng</h1>
    <p>Xem và quản lý đánh giá, phản hồi từ khách hàng.</p>
</div>

<?= $this->element('Admin/search_bar', [
    'searchQuery' => $searchQuery,
    'placeholder' => 'ID, tên/SĐT khách, nội dung, điểm (số)…',
]) ?>

<?php if ($reviews->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có đánh giá khớp tìm kiếm.' : 'Chưa có đánh giá.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Khách hàng</th>
            <th>Nội dung</th>
            <th>Đánh giá</th>
            <th>Ngày gửi</th>
            <th>Hiển thị</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($reviews as $review): ?>
        <tr>
            <td><?= h($review->review_id) ?></td>
            <td><?= h($review->customer->name ?? 'Khách vãng lai') ?></td>
            <td><?= h($review->content) ?></td>
            <td><?= h($review->rating) ?></td>
            <td><?= h($review->created_at) ?></td>
            <td><?= h($review->is_visible ? 'Đang hiển thị' : 'Ẩn') ?></td>
            <td class="admin-row-actions">
                <?= $this->Html->link('Sửa', ['action' => 'edit', $review->review_id]) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

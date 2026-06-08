<?php
/**
 * @var \App\Model\Entity\Product[] $products
 *
 * Admin product table with availability status used by customer pre-orders.
 */
$this->assign('title', 'Menu');
$searchQuery = $searchQuery ?? '';
?>
<?= $this->Html->css('admin-products') ?>

<div class="admin-toolbar">
    <?= $this->element('Admin/search_bar', [
        'searchQuery' => $searchQuery,
        'placeholder' => 'Tên món, loại, mô tả…',
    ]) ?>
    <div class="admin-actions">
        <?= $this->Html->link('Thêm món', ['action' => 'add'], ['class' => 'auth-submit']) ?>
    </div>
</div>

<div class="admin-products-note">Các món được phân theo loại để bạn dễ quản lý và tìm nhanh hơn.</div>

<?php if (count($products) === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có món nào khớp tìm kiếm.' : 'Chưa có món nào trong menu.' ?></p>
<?php else: ?>
<?php foreach ($categories as $category): ?>
    <?php if (!empty($groupedProducts[$category])): ?>
        <section class="admin-category-panel">
            <h2 class="category-title"><?= h($category) ?></h2>
            <table class="admin-category-table">
                <thead>
                    <tr>
                        <th>Ảnh</th>
                        <th>Món</th>
                        <th>Giá</th>
                        <th>Trạng thái</th>
                        <th>Mô tả</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groupedProducts[$category] as $product): ?>
                    <tr>
                        <td class="product-image-cell">
                            <?php if ($product->image): ?>
                                <?= $this->Html->image(h($product->image), ['alt' => h($product->name), 'class' => 'product-thumbnail']) ?>
                            <?php else: ?>
                                <span class="product-no-image">Không có ảnh</span>
                            <?php endif; ?>
                        </td>
                        <td><?= h($product->name) ?></td>
                        <td><?= number_format((float)$product->price) ?> đ</td>
                        <td><?= $product->is_available ? 'Đang bán' : 'Tạm ngừng' ?></td>
                        <td><?= h($product->description) ?></td>
                        <td class="admin-row-actions">
                            <?= $this->Html->link('Sửa', ['action' => 'edit', $product->product_id]) ?>
                            <?= $this->Form->postLink('Xóa', ['action' => 'delete', $product->product_id], ['confirm' => 'Xóa món này?']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
<?php endforeach; ?>

<?php if (!empty($groupedProducts['Chưa phân loại'])): ?>
    <section class="admin-category-panel">
        <h2 class="category-title">Chưa phân loại</h2>
        <table class="admin-category-table">
            <thead>
                <tr>
                    <th>Ảnh</th>
                    <th>Món</th>
                    <th>Giá</th>
                    <th>Trạng thái</th>
                    <th>Mô tả</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($groupedProducts['Chưa phân loại'] as $product): ?>
                <tr>
                    <td class="product-image-cell">
                        <?php if ($product->image): ?>
                            <?= $this->Html->image(h($product->image), ['alt' => h($product->name), 'class' => 'product-thumbnail']) ?>
                        <?php else: ?>
                            <span class="product-no-image">Không có ảnh</span>
                        <?php endif; ?>
                    </td>
                    <td><?= h($product->name) ?></td>
                    <td><?= number_format((float)$product->price) ?> đ</td>
                    <td><?= $product->is_available ? 'Đang bán' : 'Tạm ngừng' ?></td>
                    <td><?= h($product->description) ?></td>
                    <td class="admin-row-actions">
                        <?= $this->Html->link('Sửa', ['action' => 'edit', $product->product_id]) ?>
                        <?= $this->Form->postLink('Xóa', ['action' => 'delete', $product->product_id], ['confirm' => 'Xóa món này?']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
<?php endif; ?>

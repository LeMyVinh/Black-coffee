<?php
/**
 * Admin: Edit review
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Review $review
 */
$this->assign('title', 'Chỉnh sửa đánh giá');
?>

<section class="admin-panel">
    <div class="page-header">
        <h1>Chỉnh sửa đánh giá</h1>
        <p>Sửa nội dung hoặc điều chỉnh số sao nếu cần.</p>
    </div>

    <div class="admin-grid">
        <div class="admin-card admin-card--info">
            <h2>Thông tin đánh giá</h2>
            <p><strong>Người gửi:</strong> <?= h($review->customer->name ?? 'Khách hàng') ?></p>
            <p><strong>Ngày gửi:</strong> <?= h($review->created_at) ?></p>
            <p><strong>Hiện tại:</strong>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="rv-mini-star <?= $i <= (int)$review->rating ? 'on' : 'off' ?>">★</span>
                <?php endfor; ?>
            </p>
        </div>

        <div class="admin-card admin-card--form">
            <?= $this->Form->create($review, ['class' => 'admin-form']) ?>
                <div class="field">
                    <label class="label">Số sao</label>
                    <div class="star-picker">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="rv-star-<?= $i ?>" name="rating" value="<?= $i ?>" <?= (int)$review->rating === $i ? 'checked' : '' ?> />
                            <label for="rv-star-<?= $i ?>" title="<?= $i ?> sao">★</label>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="field">
                    <label class="label">Nội dung</label>
                    <?= $this->Form->control('content', ['type' => 'textarea', 'label' => false, 'class' => 'admin-textarea', 'rows' => 6]) ?>
                </div>

                <div class="form-actions">
                    <?= $this->Form->button('Lưu thay đổi', ['class' => 'auth-submit']) ?>
                    <?= $this->Html->link('Hủy', ['action' => 'index'], ['class' => 'secondary-action']) ?>
                </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</section>

<style>
.admin-grid { display: grid; grid-template-columns: 360px 1fr; gap: 18px; align-items: start; }
.admin-card { background: #fff; border: 1px solid #eee4d9; border-radius: 10px; padding: 18px; }
.admin-card--info h2 { margin-top: 0; }
.rv-mini-star { font-size: 18px; color: #ddd; margin-right: 2px; }
.rv-mini-star.on { color: #f5c97b; }
.star-picker { display: inline-flex; flex-direction: row-reverse; gap: 6px; }
.star-picker input { display: none; }
.star-picker label { font-size: 28px; cursor: pointer; color: #ddd; transition: color 0.15s; }
.star-picker label:hover, .star-picker input:checked + label { color: #f5c97b; }
.admin-textarea { width: 100%; font-size: 14px; padding: 10px; border: 1px solid #e6dccf; border-radius: 8px; }
.form-actions { display: flex; gap: 12px; margin-top: 12px; }
</style>
<?php $this->assign('title', 'Chỉnh sửa đánh giá'); ?>

<div class="admin-panel">
    <h1>Đánh giá #<?= h($review->review_id) ?></h1>
    <p>Cập nhật trạng thái hiển thị của đánh giá.</p>
</div>

<div class="admin-panel">
    <h2>Thông tin đánh giá</h2>
    <ul>
        <li><strong>Khách hàng:</strong> <?= h($review->customer->name ?? 'Khách vãng lai') ?></li>
        <li><strong>Đánh giá:</strong> <?= h($review->rating) ?></li>
        <li><strong>Nội dung:</strong> <?= h($review->content) ?></li>
        <li><strong>Ngày gửi:</strong> <?= h($review->created_at) ?></li>
    </ul>
</div>

<?= $this->Form->create($review) ?>
<fieldset>
    <?= $this->Form->control('is_visible', ['type' => 'checkbox', 'label' => 'Hiển thị đánh giá']) ?>
</fieldset>
<?= $this->Form->button('Lưu lại', ['class' => 'auth-submit']) ?>
<?= $this->Form->end() ?>

<?php
/**
 * Thanh tìm kiếm dùng chung cho admin (GET ?q=).
 *
 * @var \App\View\AppView $this
 * @var string $searchQuery
 * @var string|null $placeholder
 */
$placeholder = $placeholder ?? 'Tìm kiếm…';
?>
<form method="get" class="admin-search-bar" action="">
    <input
        type="search"
        name="q"
        value="<?= h($searchQuery ?? '') ?>"
        placeholder="<?= h($placeholder) ?>"
        class="admin-search-input"
        autocomplete="off"
        aria-label="<?= h($placeholder) ?>"
    >
    <button type="submit" class="auth-submit admin-search-btn">Tìm</button>
    <?php if (($searchQuery ?? '') !== ''): ?>
        <?= $this->Html->link('Xóa lọc', ['action' => $this->request->getParam('action'), '?' => []], ['class' => 'admin-search-clear']) ?>
    <?php endif; ?>
</form>

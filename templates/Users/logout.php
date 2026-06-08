<?php
$this->assign('title', 'Đăng xuất');
?>

<div class="auth-card">
    <p class="auth-eyebrow">Phiên đăng nhập</p>
    <h2>Bạn đã đăng xuất</h2>
    <p class="auth-muted">Phiên làm việc đã kết thúc. Bạn có thể đăng nhập lại để tiếp tục dùng hệ thống.</p>
    <?= $this->Html->link('Đăng nhập lại', ['action' => 'login'], ['class' => 'auth-submit auth-link-button']) ?>
    <?= $this->Html->link('Về trang chủ', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'secondary-action auth-link-button']) ?>
</div>

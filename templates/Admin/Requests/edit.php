<?php
/**
 * Admin request detail page.
 *
 * Shows employee or customer source information before the admin changes status.
 */
$this->assign('title', 'Chỉnh sửa yêu cầu');
?>

<div class="admin-panel">
    <h1>Yêu cầu #<?= h($request->request_id) ?></h1>
    <p>Cập nhật trạng thái yêu cầu của nhân viên.</p>
</div>
<div class="admin-panel request-detail">
    <div class="request-grid">
        <div class="request-meta">
            <h2>Chi tiết yêu cầu</h2>
            <div class="request-sender">
                <div class="sender-avatar"><?= $request->employee ? '👷' : '👤' ?></div>
                <div class="sender-info">
                    <strong><?= $request->employee ? h($request->employee->name) : ($request->customer ? h($request->customer->name) : '-') ?></strong>
                    <?php if ($request->customer && $request->customer->phone): ?>
                        <div class="muted"><?= h($request->customer->phone) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <dl class="request-attrs">
                <dt>Loại</dt>
                <dd><?= h($request->type) ?></dd>
                <dt>Tiêu đề</dt>
                <dd><?= h($request->subject) ?></dd>
                <dt>Ngày gửi</dt>
                <dd><?= h($request->created_at) ?></dd>
            </dl>
        </div>

        <div class="request-body">
            <h2>Nội dung</h2>
            <div class="request-message"><?= nl2br(h($request->message)) ?></div>

            <div class="request-actions">
                <?= $this->Form->create($request) ?>
                    <?= $this->Form->control('status', ['options' => $statusOptions, 'label' => 'Trạng thái', 'class' => 'status-select']) ?>
                    <div class="form-actions">
                        <?= $this->Form->button('Lưu thay đổi', ['class' => 'auth-submit']) ?>
                        <?= $this->Html->link('Quay lại danh sách', ['controller' => 'Requests', 'action' => 'index'], ['class' => 'secondary-action']) ?>
                    </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>
</div>

<style>
.request-grid { display: grid; grid-template-columns: 320px 1fr; gap: 18px; align-items: start; }
.request-meta { background: #fff; border: 1px solid #eee4d9; border-radius: 10px; padding: 16px; }
.request-sender { display: flex; gap: 12px; align-items: center; margin-bottom: 12px; }
.sender-avatar { width: 56px; height: 56px; border-radius: 50%; background: #f5f1e9; display:grid; place-items:center; font-size:24px; }
.sender-info .muted { color: #6b5b4a; font-size:13px; }
.request-attrs { margin: 8px 0 0 0; }
.request-attrs dt { font-weight:700; margin-top:8px; }
.request-body { background:#fff; border:1px solid #eee4d9; border-radius:10px; padding:16px; }
.request-message { white-space:pre-wrap; padding:12px; background:#fff8ef; border-radius:8px; border:1px solid #f0e1d0; }
.status-select { max-width: 240px; }
.form-actions { display:flex; gap:12px; margin-top:12px; }
</style>

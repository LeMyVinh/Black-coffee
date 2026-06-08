<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 * @var array<string, string> $requestTypes
 */
$this->assign('title', 'Gửi yêu cầu');
?>

<section class="emp-req-page">
    <div class="emp-req-container">
        <div class="emp-req-header">
            <div class="emp-req-header-text">
                <span class="emp-req-eyebrow">📩 Yêu cầu</span>
                <h1>Gửi yêu cầu đổi ca / nghỉ phép</h1>
                <p>Ghi rõ nội dung và lý do để quản lý xử lý yêu cầu của bạn nhanh chóng</p>
            </div>
            <div class="emp-req-header-actions">
                <?= $this->Html->link('📜 Yêu cầu đã gửi', ['action' => 'requests'], ['class' => 'emp-req-btn emp-req-btn-ghost']) ?>
                <?= $this->Html->link('← Trang hồ sơ', ['action' => 'index'], ['class' => 'emp-req-btn emp-req-btn-ghost']) ?>
            </div>
        </div>

        <div class="emp-req-grid">
            <div class="emp-req-form-card">
                <h2>📝 Nội dung yêu cầu</h2>

                <?= $this->Form->create(null, ['class' => 'emp-req-form']) ?>
                    <div class="emp-req-field">
                        <label>📋 Loại yêu cầu <span class="required">*</span></label>
                        <div class="emp-req-radio-group">
                            <?php $first = true; ?>
                            <?php foreach ($requestTypes as $value => $label): ?>
                                <?php
                                $icon = $value === 'time_off' ? '🏖' : '🔄';
                                $desc = $value === 'time_off'
                                    ? 'Xin nghỉ một ngày hoặc nhiều ngày'
                                    : 'Đổi ca với đồng nghiệp khác';
                                ?>
                                <label class="emp-req-radio">
                                    <input type="radio" name="request_type" value="<?= h($value) ?>" <?= $first ? 'checked' : '' ?> required>
                                    <div class="emp-req-radio-card">
                                        <span class="emp-req-radio-icon"><?= $icon ?></span>
                                        <strong><?= h($label) ?></strong>
                                        <small><?= h($desc) ?></small>
                                    </div>
                                </label>
                                <?php $first = false; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="emp-req-field">
                        <label>📌 Tiêu đề <span class="required">*</span></label>
                        <?= $this->Form->control('subject', [
                            'label' => false,
                            'required' => true,
                            'placeholder' => 'Ví dụ: Xin nghỉ phép ngày 15/06',
                            'maxlength' => 200,
                            'class' => 'emp-req-input',
                        ]) ?>
                    </div>

                    <div class="emp-req-field">
                        <label>💬 Nội dung chi tiết <span class="required">*</span></label>
                        <?= $this->Form->control('message', [
                            'type' => 'textarea',
                            'label' => false,
                            'required' => true,
                            'placeholder' => 'Mô tả lý do, ngày tháng cụ thể, người đổi ca (nếu có)...',
                            'rows' => 6,
                            'class' => 'emp-req-textarea',
                        ]) ?>
                        <small>Càng chi tiết, quản lý càng dễ phê duyệt nhanh</small>
                    </div>

                    <div class="emp-req-actions">
                        <?= $this->Form->button('🚀 Gửi yêu cầu', ['class' => 'emp-req-btn emp-req-btn-primary']) ?>
                        <?= $this->Html->link('Hủy', ['action' => 'index'], ['class' => 'emp-req-btn emp-req-btn-ghost']) ?>
                    </div>
                <?= $this->Form->end() ?>
            </div>

            <aside class="emp-req-sidebar">
                <div class="emp-req-tip-card">
                    <h3>💡 Lưu ý khi gửi</h3>
                    <ul>
                        <li>Gửi yêu cầu trước ít nhất <strong>3 ngày</strong> với nghỉ phép</li>
                        <li>Đổi ca cần ghi rõ <strong>tên người đổi</strong> + ca tương ứng</li>
                        <li>Quản lý phản hồi trong vòng <strong>24 giờ</strong></li>
                        <li>Có thể xem lại trạng thái tại <em>"Yêu cầu đã gửi"</em></li>
                    </ul>
                </div>

                <div class="emp-req-status-card">
                    <h3>📊 Trạng thái xử lý</h3>
                    <div class="status-row">
                        <span class="status-dot status-pending"></span>
                        <div>
                            <strong>Chờ xử lý</strong>
                            <small>Quản lý chưa xem</small>
                        </div>
                    </div>
                    <div class="status-row">
                        <span class="status-dot status-approved"></span>
                        <div>
                            <strong>Đã duyệt</strong>
                            <small>Yêu cầu được chấp thuận</small>
                        </div>
                    </div>
                    <div class="status-row">
                        <span class="status-dot status-rejected"></span>
                        <div>
                            <strong>Từ chối</strong>
                            <small>Xem lý do trong nội dung</small>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

<style>
.emp-req-page {
    background: linear-gradient(135deg, #f6f3ef 0%, #fff8e7 100%);
    min-height: 100vh;
    padding: 32px 0 60px;
}
.emp-req-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}
.emp-req-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 20px;
    margin-bottom: 32px;
    flex-wrap: wrap;
}
.emp-req-eyebrow {
    display: inline-block;
    color: #c8932e;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 8px;
}
.emp-req-header h1 {
    font-size: 28px;
    color: #2b2118;
    margin: 0 0 6px;
    font-weight: 700;
}
.emp-req-header p {
    color: #7a6a5b;
    margin: 0;
    font-size: 14px;
}
.emp-req-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }

.emp-req-grid {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 24px;
    align-items: start;
}
.emp-req-form-card {
    background: #fff;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 4px 16px rgba(43, 33, 24, 0.06);
}
.emp-req-form-card h2 {
    margin: 0 0 24px;
    font-size: 18px;
    color: #2b2118;
    padding-bottom: 16px;
    border-bottom: 1px solid #f0ebe4;
}

.emp-req-form { display: flex; flex-direction: column; gap: 20px; }
.emp-req-field { display: flex; flex-direction: column; gap: 8px; }
.emp-req-field label {
    font-size: 14px;
    font-weight: 600;
    color: #2b2118;
}
.emp-req-field label .required { color: #c0392b; }
.emp-req-field small { font-size: 12px; color: #7a6a5b; }

/* ===== RADIO TYPE PICKER ===== */
.emp-req-radio-group {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.emp-req-radio { cursor: pointer; }
.emp-req-radio input { display: none; }
.emp-req-radio-card {
    padding: 16px;
    border: 2px solid #e8e0d4;
    border-radius: 12px;
    background: #faf6f0;
    transition: all 0.2s;
    text-align: center;
}
.emp-req-radio-card:hover {
    border-color: #f5c97b;
    background: #fff8e7;
}
.emp-req-radio input:checked + .emp-req-radio-card {
    border-color: #c8932e;
    background: linear-gradient(135deg, #fff8e7 0%, #ffeec8 100%);
    box-shadow: 0 4px 12px rgba(200, 147, 46, 0.2);
}
.emp-req-radio-icon {
    display: block;
    font-size: 28px;
    margin-bottom: 6px;
}
.emp-req-radio-card strong {
    display: block;
    font-size: 14px;
    color: #2b2118;
    margin-bottom: 2px;
}
.emp-req-radio-card small {
    font-size: 11px;
    color: #7a6a5b;
    line-height: 1.4;
}

/* ===== INPUTS ===== */
.emp-req-input,
.emp-req-form input[type="text"] {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid #e8e0d4;
    border-radius: 10px;
    font-size: 14px;
    font-family: inherit;
    background: #faf6f0;
    box-sizing: border-box;
    transition: all 0.2s;
}
.emp-req-input:focus,
.emp-req-form input:focus {
    outline: none;
    border-color: #c8932e;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(200, 147, 46, 0.12);
}
.emp-req-textarea,
.emp-req-form textarea {
    width: 100%;
    padding: 14px;
    border: 1.5px solid #e8e0d4;
    border-radius: 10px;
    font-size: 14px;
    font-family: inherit;
    background: #faf6f0;
    box-sizing: border-box;
    resize: vertical;
    min-height: 140px;
    line-height: 1.5;
    transition: all 0.2s;
}
.emp-req-textarea:focus,
.emp-req-form textarea:focus {
    outline: none;
    border-color: #c8932e;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(200, 147, 46, 0.12);
}

/* ===== ACTIONS ===== */
.emp-req-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 8px;
}
.emp-req-btn {
    padding: 12px 22px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    font-size: 14px;
    text-align: center;
    cursor: pointer;
    border: none;
    transition: all 0.2s;
    display: inline-block;
}
.emp-req-btn-primary {
    flex: 1;
    min-width: 180px;
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f5c97b;
    box-shadow: 0 4px 12px rgba(43, 33, 24, 0.2);
}
.emp-req-btn-primary:hover {
    background: linear-gradient(135deg, #f5c97b 0%, #c8932e 100%);
    color: #2b2118;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(245, 201, 123, 0.4);
}
.emp-req-btn-ghost {
    background: transparent;
    color: #2b2118;
    border: 1px solid #2b2118;
}
.emp-req-btn-ghost:hover { background: #2b2118; color: #f5c97b; }

/* ===== SIDEBAR ===== */
.emp-req-sidebar {
    position: sticky;
    top: 24px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.emp-req-tip-card,
.emp-req-status-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 16px rgba(43, 33, 24, 0.06);
}
.emp-req-tip-card h3,
.emp-req-status-card h3 {
    margin: 0 0 14px;
    font-size: 14px;
    color: #2b2118;
    padding-bottom: 10px;
    border-bottom: 1px solid #f0ebe4;
}
.emp-req-tip-card ul {
    margin: 0;
    padding-left: 20px;
    font-size: 13px;
    color: #5a4d40;
    line-height: 1.7;
}
.emp-req-tip-card li { margin-bottom: 4px; }
.emp-req-tip-card strong { color: #2b2118; }
.emp-req-tip-card em { color: #c8932e; font-style: normal; }

.status-row {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding: 8px 0;
}
.status-row strong {
    display: block;
    font-size: 13px;
    color: #2b2118;
}
.status-row small {
    font-size: 11px;
    color: #7a6a5b;
}
.status-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    flex-shrink: 0;
    margin-top: 4px;
}
.status-pending { background: #f5c97b; }
.status-approved { background: #4caf50; }
.status-rejected { background: #c0392b; }

@media (max-width: 768px) {
    .emp-req-grid { grid-template-columns: 1fr; }
    .emp-req-sidebar { position: static; }
    .emp-req-form-card { padding: 24px; }
    .emp-req-radio-group { grid-template-columns: 1fr; }
    .emp-req-header { flex-direction: column; align-items: flex-start; }
}
</style>

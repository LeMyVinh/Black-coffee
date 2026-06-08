<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Request $request
 */
$this->assign('title', 'Gửi yêu cầu');
?>

<section class="request-page">
    <div class="request-container">
        <div class="request-header">
            <div class="request-header-icon">📩</div>
            <h1>Gửi yêu cầu hỗ trợ</h1>
            <p>Chúng tôi sẽ phản hồi trong vòng 24 giờ làm việc</p>
        </div>

        <div class="request-grid">
            <div class="request-card">
                <h2>📝 Thông tin yêu cầu</h2>

                <?= $this->Form->create($request, ['class' => 'request-form']) ?>
                    <div class="request-form-grid">
                        <div class="form-row">
                            <label>👤 Họ và tên <span class="required">*</span></label>
                            <?= $this->Form->control('name', [
                                'label' => false,
                                'required' => true,
                                'placeholder' => 'Nguyễn Văn A',
                                'maxlength' => 80,
                                'pattern' => '[A-Za-zÀ-ỹ\s\'\.\-]{2,80}',
                                'autocomplete' => 'name',
                            ]) ?>
                        </div>

                        <div class="form-row">
                            <label>📞 Số điện thoại <span class="required">*</span></label>
                            <?= $this->Form->control('phone', [
                                'label' => false,
                                'required' => true,
                                'placeholder' => '0901234567',
                                'type' => 'tel',
                                'inputmode' => 'numeric',
                                'maxlength' => 15,
                                'pattern' => '0(3|5|7|8|9)[0-9]{8}',
                                'autocomplete' => 'tel',
                            ]) ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <label>📌 Tiêu đề <span class="required">*</span></label>
                        <?= $this->Form->control('subject', [
                            'label' => false,
                            'required' => true,
                            'placeholder' => 'Vấn đề cần hỗ trợ...',
                            'maxlength' => 200,
                        ]) ?>
                    </div>

                    <div class="form-row">
                        <label>💬 Nội dung <span class="required">*</span></label>
                        <?= $this->Form->control('message', [
                            'type' => 'textarea',
                            'label' => false,
                            'required' => true,
                            'placeholder' => 'Mô tả chi tiết yêu cầu của bạn...',
                            'rows' => 6,
                        ]) ?>
                        <small>Càng chi tiết, chúng tôi càng dễ hỗ trợ bạn nhanh chóng</small>
                    </div>

                    <div class="request-actions">
                        <?= $this->Form->button('🚀 Gửi yêu cầu', ['class' => 'request-btn request-btn-primary']) ?>
                        <?= $this->Html->link('← Quay lại', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'request-btn request-btn-ghost']) ?>
                    </div>
                <?= $this->Form->end() ?>
            </div>

            <aside class="request-sidebar">
                <div class="contact-card">
                    <h3>📍 Liên hệ trực tiếp</h3>

                    <div class="contact-item">
                        <span class="contact-icon">🏠</span>
                        <div>
                            <strong>Địa chỉ</strong>
                            <span>103 Phó Đức Chính, Ba Làng, Bắc Nha Trang, Khánh Hòa 650000</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <span class="contact-icon">📞</span>
                        <div>
                            <strong>Hotline</strong>
                            <span>1900 1234</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <span class="contact-icon">📧</span>
                        <div>
                            <strong>Email</strong>
                            <span>hello@blackcoffee.vn</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <span class="contact-icon">🕐</span>
                        <div>
                            <strong>Giờ làm việc</strong>
                            <span>06:00 - 22:00 hàng ngày</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <span class="contact-icon">💬</span>
                        <div>
                            <strong>Zalo OA</strong>
                            <span>Black Coffee Official</span>
                        </div>
                    </div>
                </div>

                <div class="contact-tip">
                    <p>💡 <strong>Mẹo:</strong></p>
                    <ul>
                        <li>Cung cấp đủ thông tin liên hệ</li>
                        <li>Mô tả rõ vấn đề bạn gặp phải</li>
                        <li>Đính kèm mã đơn nếu có</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>

<style>
.request-page {
    background: linear-gradient(135deg, #f6f3ef 0%, #fff8e7 100%);
    min-height: 100vh;
    padding: 40px 0 60px;
}
.request-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}
.request-header {
    text-align: center;
    margin-bottom: 32px;
}
.request-header-icon { font-size: 56px; margin-bottom: 12px; }
.request-header h1 {
    font-size: 30px;
    color: #2b2118;
    margin: 0 0 8px;
    font-weight: 700;
}
.request-header p {
    color: #7a6a5b;
    margin: 0;
    font-size: 15px;
}

.request-grid {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 24px;
    align-items: start;
}
.request-card {
    background: #fff;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 4px 24px rgba(43, 33, 24, 0.08);
}
.request-card h2 {
    margin: 0 0 24px;
    font-size: 20px;
    color: #2b2118;
    padding-bottom: 16px;
    border-bottom: 1px solid #f0ebe4;
}

.request-form { display: flex; flex-direction: column; gap: 18px; }
.request-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.form-row { display: flex; flex-direction: column; gap: 6px; }
.form-row label {
    font-size: 14px;
    font-weight: 600;
    color: #2b2118;
}
.form-row label .required { color: #c0392b; }
.form-row small {
    font-size: 12px;
    color: #7a6a5b;
}
.request-form input[type="text"],
.request-form input[type="tel"],
.request-form textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 15px;
    font-family: inherit;
    box-sizing: border-box;
    transition: all 0.2s;
}
.request-form input:focus,
.request-form textarea:focus {
    outline: none;
    border-color: #c8932e;
    box-shadow: 0 0 0 3px rgba(200, 147, 46, 0.1);
}
.request-form textarea { resize: vertical; min-height: 140px; }

.request-actions {
    display: flex;
    gap: 12px;
    margin-top: 8px;
    flex-wrap: wrap;
}
.request-btn {
    flex: 1;
    min-width: 140px;
    padding: 14px 24px;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    text-align: center;
    cursor: pointer;
    border: none;
    font-size: 15px;
    transition: all 0.2s;
    display: inline-block;
}
.request-btn-primary { background: #2b2118; color: #f5c97b; }
.request-btn-primary:hover {
    background: #f5c97b;
    color: #2b2118;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(245, 201, 123, 0.4);
}
.request-btn-ghost {
    background: transparent;
    color: #2b2118;
    border: 1px solid #2b2118;
}
.request-btn-ghost:hover { background: #2b2118; color: #f5c97b; }

.request-sidebar {
    position: sticky;
    top: 24px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.contact-card {
    background: #fff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 24px rgba(43, 33, 24, 0.08);
}
.contact-card h3 {
    margin: 0 0 20px;
    font-size: 16px;
    color: #2b2118;
    padding-bottom: 12px;
    border-bottom: 1px solid #f0ebe4;
}
.contact-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 10px 0;
    border-bottom: 1px dashed #f0ebe4;
}
.contact-item:last-child { border-bottom: none; }
.contact-icon {
    font-size: 22px;
    flex-shrink: 0;
}
.contact-item strong {
    display: block;
    font-size: 13px;
    color: #2b2118;
    margin-bottom: 2px;
}
.contact-item span {
    font-size: 13px;
    color: #5a4d40;
    line-height: 1.4;
}

.contact-tip {
    background: #fff8e7;
    border: 1px solid #f5c97b;
    border-radius: 12px;
    padding: 16px;
    font-size: 13px;
    color: #5a4d40;
}
.contact-tip p { margin: 0 0 8px; color: #2b2118; }
.contact-tip ul { margin: 0; padding-left: 20px; }
.contact-tip li { margin-bottom: 4px; line-height: 1.5; }

@media (max-width: 768px) {
    .request-grid { grid-template-columns: 1fr; }
    .request-sidebar { position: static; }
    .request-form-grid { grid-template-columns: 1fr; }
    .request-card { padding: 24px; }
    .request-header h1 { font-size: 24px; }
}
</style>

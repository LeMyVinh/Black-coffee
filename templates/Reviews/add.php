<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Review $review
 * @var array|null $customerProfile
 * @var array $formDefaults
 */
$this->assign('title', 'Gửi đánh giá');
$formDefaults = $formDefaults ?? ['name' => '', 'phone' => ''];
?>

<section class="rv-page">
    <div class="rv-bg-decoration" aria-hidden="true">
        <span class="rv-coffee-bean rv-bean-1">☕</span>
        <span class="rv-coffee-bean rv-bean-2">⭐</span>
        <span class="rv-coffee-bean rv-bean-3">☕</span>
        <span class="rv-coffee-bean rv-bean-4">⭐</span>
    </div>

    <div class="rv-container">
        <div class="rv-grid">
            <aside class="rv-info-panel">
                <div class="rv-info-content">
                    <span class="rv-eyebrow">Black Coffee</span>
                    <h1>Trải nghiệm của bạn<br>là động lực của chúng tôi</h1>
                    <p class="rv-intro">
                        Mỗi đánh giá là một tách cà phê tiếp thêm năng lượng cho đội ngũ Black Coffee.
                        Hãy chia sẻ cảm nhận thật để chúng tôi phục vụ bạn tốt hơn mỗi ngày.
                    </p>

                    <div class="rv-stats">
                        <div class="rv-stat">
                            <strong>4.8</strong>
                            <div class="rv-stat-stars">★★★★★</div>
                            <span>Điểm trung bình</span>
                        </div>
                        <div class="rv-stat">
                            <strong>2.4K+</strong>
                            <span>Đánh giá tích cực</span>
                        </div>
                    </div>

                    <div class="rv-quote">
                        <span class="rv-quote-mark">"</span>
                        <p>Cà phê ngon, không gian ấm cúng. Chắc chắn sẽ quay lại!</p>
                        <small>— Khách hàng thân thiết</small>
                    </div>
                </div>
            </aside>

            <div class="rv-form-panel">
                <div class="rv-form-header">
                    <span class="rv-icon-circle">⭐</span>
                    <h2>Chia sẻ đánh giá</h2>
                    <p>Chỉ mất 1 phút để giúp chúng tôi tốt hơn</p>
                </div>

                <?php
                // BUG FIX: Dùng create(null) vì name/phone không thuộc entity Review.
                // Nếu bind $review, CakePHP bỏ qua default → field trống dù đã đăng nhập.
                ?>
                <?= $this->Form->create(null, ['class' => 'rv-form']) ?>

                    <?php if (!empty($customerProfile)): ?>
                        <div class="rv-login-notice">
                            <span>👤</span>
                            <div>
                                <strong>Đang đăng nhập:</strong> <?= h($customerProfile['name']) ?>
                                <small>Đánh giá sẽ được gắn với tài khoản của bạn</small>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="rv-rating-block">
                        <label class="rv-label">Bạn cho chúng tôi mấy sao?</label>
                        <div class="rv-star-picker">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating" value="<?= $i ?>" id="rv-star-<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>>
                                <label for="rv-star-<?= $i ?>" data-value="<?= $i ?>" title="<?= $i ?> sao">★</label>
                            <?php endfor; ?>
                        </div>
                        <div class="rv-rating-text" id="rv-rating-text">Tuyệt vời!</div>
                    </div>

                    <div class="rv-row-grid">
                        <div class="rv-field">
                            <label class="rv-label">Họ và tên <span>*</span></label>
                            <div class="rv-input-wrap">
                                <span class="rv-input-icon">👤</span>
                                <?= $this->Form->control('name', [
                                    'label' => false,
                                    'required' => true,
                                    'placeholder' => 'Nguyễn Văn A',
                                    'maxlength' => 80,
                                    'pattern' => '[A-Za-zÀ-ỹ\s\'\.\-]{2,80}',
                                    'title' => 'Họ tên chỉ gồm chữ cái và khoảng trắng (2–80 ký tự).',
                                    'autocomplete' => 'name',
                                    'class' => 'rv-input',
                                    'default' => $formDefaults['name'],
                                    'readonly' => !empty($customerProfile),
                                ]) ?>
                            </div>
                        </div>

                        <div class="rv-field">
                            <label class="rv-label">Số điện thoại <span>*</span></label>
                            <div class="rv-input-wrap">
                                <span class="rv-input-icon">📞</span>
                                <?= $this->Form->control('phone', [
                                    'label' => false,
                                    'required' => true,
                                    'placeholder' => '0901234567',
                                    'type' => 'tel',
                                    'inputmode' => 'numeric',
                                    'maxlength' => 15,
                                    'pattern' => '0(3|5|7|8|9)[0-9]{8}',
                                    'title' => 'SĐT 10 số, bắt đầu bằng 03/05/07/08/09.',
                                    'autocomplete' => 'tel',
                                    'class' => 'rv-input',
                                    'default' => $formDefaults['phone'],
                                    'readonly' => !empty($customerProfile),
                                ]) ?>
                            </div>
                        </div>
                    </div>

                    <div class="rv-field">
                        <label class="rv-label">Cảm nhận của bạn <span>*</span></label>
                        <?= $this->Form->control('content', [
                            'type' => 'textarea',
                            'label' => false,
                            'required' => true,
                            'placeholder' => 'Cà phê thơm, không gian ấm cúng, nhân viên thân thiện...',
                            'rows' => 5,
                            'class' => 'rv-textarea',
                        ]) ?>
                    </div>

                    <div class="rv-tags">
                        <span class="rv-tag-label">Gợi ý nhanh:</span>
                        <button type="button" class="rv-tag" data-tag="Cà phê thơm ngon">☕ Cà phê thơm ngon</button>
                        <button type="button" class="rv-tag" data-tag="Không gian đẹp">✨ Không gian đẹp</button>
                        <button type="button" class="rv-tag" data-tag="Phục vụ tốt">😊 Phục vụ tốt</button>
                        <button type="button" class="rv-tag" data-tag="Sẽ quay lại">💖 Sẽ quay lại</button>
                    </div>

                    <div class="rv-actions">
                        <?= $this->Form->button('Gửi đánh giá ngay', ['class' => 'rv-submit']) ?>
                        <?= $this->Html->link('← Quay lại trang chủ', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'rv-cancel']) ?>
                    </div>

                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>
</section>

<style>
.rv-page {
    background:
        radial-gradient(circle at 0% 0%, rgba(245, 201, 123, 0.25) 0%, transparent 40%),
        radial-gradient(circle at 100% 100%, rgba(200, 147, 46, 0.15) 0%, transparent 40%),
        linear-gradient(135deg, #faf6f0 0%, #f5ede0 100%);
    min-height: 100vh;
    padding: 40px 0 60px;
    position: relative;
    overflow: hidden;
}
.rv-bg-decoration { position: absolute; inset: 0; pointer-events: none; }
.rv-coffee-bean {
    position: absolute;
    font-size: 120px;
    opacity: 0.06;
    user-select: none;
}
.rv-bean-1 { top: 10%; left: 5%; transform: rotate(-15deg); }
.rv-bean-2 { top: 20%; right: 8%; transform: rotate(20deg); font-size: 80px; }
.rv-bean-3 { bottom: 15%; left: 10%; transform: rotate(30deg); font-size: 100px; }
.rv-bean-4 { bottom: 8%; right: 12%; transform: rotate(-10deg); font-size: 90px; }

.rv-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
    position: relative;
    z-index: 1;
}
.rv-grid {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 0;
    background: #fff;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(43, 33, 24, 0.15);
}

/* ===== LEFT INFO PANEL ===== */
.rv-info-panel {
    background:
        linear-gradient(135deg, rgba(43, 33, 24, 0.92) 0%, rgba(59, 44, 32, 0.92) 100%),
        url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 60 60"><circle cx="30" cy="30" r="2" fill="%23f5c97b" opacity="0.3"/></svg>');
    color: #f6f3ef;
    padding: 48px 36px;
    display: flex;
    align-items: center;
    position: relative;
}
.rv-info-content { width: 100%; }
.rv-eyebrow {
    display: inline-block;
    color: #f5c97b;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 16px;
    padding: 6px 14px;
    border: 1px solid #f5c97b;
    border-radius: 20px;
}
.rv-info-panel h1 {
    font-size: 32px;
    line-height: 1.25;
    margin: 0 0 16px;
    font-weight: 700;
}
.rv-intro {
    color: rgba(246, 243, 239, 0.8);
    font-size: 14px;
    line-height: 1.6;
    margin: 0 0 28px;
}

.rv-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 28px;
    padding: 20px 0;
    border-top: 1px solid rgba(245, 201, 123, 0.2);
    border-bottom: 1px solid rgba(245, 201, 123, 0.2);
}
.rv-stat strong {
    display: block;
    font-size: 28px;
    color: #f5c97b;
    font-weight: 800;
    line-height: 1;
    margin-bottom: 4px;
}
.rv-stat-stars { color: #f5c97b; font-size: 12px; letter-spacing: 2px; margin: 4px 0; }
.rv-stat span {
    font-size: 12px;
    color: rgba(246, 243, 239, 0.7);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.rv-quote {
    position: relative;
    padding: 16px 20px;
    background: rgba(245, 201, 123, 0.08);
    border-left: 3px solid #f5c97b;
    border-radius: 0 12px 12px 0;
}
.rv-quote-mark {
    position: absolute;
    top: -10px;
    left: 12px;
    font-size: 60px;
    color: #f5c97b;
    line-height: 1;
    font-family: Georgia, serif;
    opacity: 0.6;
}
.rv-quote p {
    margin: 0 0 8px;
    font-style: italic;
    font-size: 14px;
    color: #f6f3ef;
    line-height: 1.5;
    padding-left: 16px;
}
.rv-quote small {
    color: #f5c97b;
    font-size: 12px;
    padding-left: 16px;
    font-weight: 600;
}

/* ===== RIGHT FORM PANEL ===== */
.rv-form-panel { padding: 48px 40px; }
.rv-form-header { text-align: center; margin-bottom: 28px; }
.rv-icon-circle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: linear-gradient(135deg, #f5c97b 0%, #c8932e 100%);
    font-size: 32px;
    margin-bottom: 12px;
    box-shadow: 0 8px 20px rgba(245, 201, 123, 0.4);
}
.rv-form-header h2 {
    font-size: 24px;
    color: #2b2118;
    margin: 0 0 4px;
    font-weight: 700;
}
.rv-form-header p { color: #7a6a5b; margin: 0; font-size: 14px; }

.rv-form { display: flex; flex-direction: column; gap: 20px; }

.rv-product-banner {
    display: flex;
    gap: 12px;
    align-items: center;
    padding: 12px 14px;
    background: linear-gradient(135deg, #fff8e7 0%, #ffeec8 100%);
    border-radius: 12px;
    border: 1px solid rgba(245, 201, 123, 0.5);
}
.rv-product-img {
    width: 52px;
    height: 52px;
    border-radius: 8px;
    background-size: cover;
    background-position: center;
    background-color: #e8e2da;
    flex-shrink: 0;
}
.rv-product-banner small {
    display: block;
    font-size: 11px;
    color: #7a6a5b;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 2px;
}
.rv-product-banner strong {
    color: #2b2118;
    font-size: 15px;
}

.rv-login-notice {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 10px 14px;
    background: #f1faf3;
    border-left: 3px solid #155724;
    border-radius: 8px;
    font-size: 13px;
}
.rv-login-notice > span {
    font-size: 20px;
}
.rv-login-notice strong { color: #155724; }
.rv-login-notice small {
    display: block;
    color: #5a4d40;
    font-size: 11px;
    margin-top: 2px;
}
.rv-input[readonly] {
    background: #f5f0e6 !important;
    color: #2b2118;
    cursor: not-allowed;
}

.rv-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #2b2118;
    margin-bottom: 8px;
}
.rv-label span { color: #c0392b; }

/* ===== STAR PICKER ===== */
.rv-rating-block {
    background: linear-gradient(135deg, #fff8e7 0%, #ffeec8 100%);
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    border: 1px solid rgba(245, 201, 123, 0.4);
}
.rv-rating-block .rv-label {
    margin-bottom: 12px;
    font-size: 14px;
}
.rv-star-picker {
    display: inline-flex;
    flex-direction: row-reverse;
    justify-content: center;
    gap: 6px;
}
.rv-star-picker input { display: none; }
.rv-star-picker label {
    font-size: 44px;
    cursor: pointer;
    color: #e0d4c0;
    transition: all 0.2s;
    line-height: 1;
}
.rv-star-picker label:hover,
.rv-star-picker label:hover ~ label,
.rv-star-picker input:checked ~ label {
    color: #f5c97b;
    text-shadow: 0 2px 8px rgba(245, 201, 123, 0.5);
}
.rv-star-picker label:hover { transform: scale(1.2); }
.rv-rating-text {
    margin-top: 8px;
    font-weight: 700;
    color: #c8932e;
    font-size: 14px;
    letter-spacing: 0.5px;
}

/* ===== INPUTS ===== */
.rv-row-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}
.rv-field { display: flex; flex-direction: column; }
.rv-input-wrap { position: relative; }
.rv-input-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 16px;
    pointer-events: none;
    z-index: 1;
}
.rv-input,
.rv-form input[type="text"],
.rv-form input[type="tel"] {
    width: 100%;
    padding: 12px 14px 12px 42px;
    border: 1.5px solid #e8e0d4;
    border-radius: 10px;
    font-size: 14px;
    font-family: inherit;
    background: #faf6f0;
    box-sizing: border-box;
    transition: all 0.2s;
}
.rv-input:focus,
.rv-form input:focus {
    outline: none;
    border-color: #c8932e;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(200, 147, 46, 0.12);
}
.rv-textarea,
.rv-form textarea {
    width: 100%;
    padding: 14px;
    border: 1.5px solid #e8e0d4;
    border-radius: 10px;
    font-size: 14px;
    font-family: inherit;
    background: #faf6f0;
    box-sizing: border-box;
    resize: vertical;
    min-height: 120px;
    transition: all 0.2s;
    line-height: 1.5;
}
.rv-textarea:focus,
.rv-form textarea:focus {
    outline: none;
    border-color: #c8932e;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(200, 147, 46, 0.12);
}

/* ===== TAGS ===== */
.rv-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    padding: 12px;
    background: #faf6f0;
    border-radius: 10px;
}
.rv-tag-label {
    font-size: 12px;
    color: #7a6a5b;
    font-weight: 600;
    margin-right: 4px;
}
.rv-tag {
    background: #fff;
    border: 1px solid #e8e0d4;
    color: #5a4d40;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    cursor: pointer;
    font-family: inherit;
    transition: all 0.2s;
}
.rv-tag:hover {
    background: #f5c97b;
    border-color: #f5c97b;
    color: #2b2118;
    transform: translateY(-2px);
}
.rv-tag.active {
    background: #2b2118;
    border-color: #2b2118;
    color: #f5c97b;
}

/* ===== ACTIONS ===== */
.rv-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 8px;
}
.rv-submit {
    width: 100%;
    padding: 16px 24px;
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f5c97b;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    letter-spacing: 0.5px;
    transition: all 0.3s;
    box-shadow: 0 4px 16px rgba(43, 33, 24, 0.2);
}
.rv-submit:hover {
    background: linear-gradient(135deg, #f5c97b 0%, #c8932e 100%);
    color: #2b2118;
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(245, 201, 123, 0.4);
}
.rv-cancel {
    text-align: center;
    color: #7a6a5b;
    text-decoration: none;
    font-size: 13px;
    padding: 8px;
    transition: color 0.2s;
}
.rv-cancel:hover { color: #2b2118; }

@media (max-width: 900px) {
    .rv-grid { grid-template-columns: 1fr; }
    .rv-info-panel { padding: 32px 24px; }
    .rv-info-panel h1 { font-size: 24px; }
    .rv-form-panel { padding: 32px 24px; }
    .rv-row-grid { grid-template-columns: 1fr; }
    .rv-star-picker label { font-size: 36px; }
}
</style>

<script>
(function() {
    var ratingTexts = {
        1: '😞 Cần cải thiện nhiều',
        2: '😐 Tạm ổn',
        3: '🙂 Khá ổn',
        4: '😊 Rất tốt!',
        5: 'Tuyệt vời!'
    };
    var radios = document.querySelectorAll('input[name="rating"]');
    var textEl = document.getElementById('rv-rating-text');

    radios.forEach(function(r) {
        r.addEventListener('change', function() {
            if (textEl) textEl.textContent = ratingTexts[this.value] || '';
        });
    });

    var tags = document.querySelectorAll('.rv-tag');
    var textarea = document.querySelector('.rv-textarea, textarea[name="content"]');

    tags.forEach(function(tag) {
        tag.addEventListener('click', function() {
            if (!textarea) return;
            var val = this.getAttribute('data-tag');
            var current = textarea.value.trim();
            textarea.value = current ? current + ', ' + val : val;
            this.classList.add('active');
            setTimeout(function() { tag.classList.remove('active'); }, 600);
            textarea.focus();
        });
    });
})();
</script>

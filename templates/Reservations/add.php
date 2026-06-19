<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reservation $reservation
 * @var \Cake\Datasource\ResultSetInterface $tables
 * @var array|null $customerProfile
 *
 * Improved reservation form with:
 * - Centered layout (max 580px)
 * - Icon header with description
 * - Two-column layout for name/phone
 * - Icons in labels for better UX
 * - Full-width submit button
 */
$this->assign('title', 'Đặt bàn mới');
?>

<section class="page-reservation-add">
    <div class="form-header">
        <span class="form-header-icon">☕</span>
        <h1>Đặt bàn tại Black Coffee</h1>
        <p>Điền thông tin bên dưới, chúng tôi sẽ xác nhận trong vòng 30 phút</p>
    </div>

    <?= $this->Form->create($reservation, ['class' => 'admin-form']) ?>
        <div class="form-row-two-col">
            <?php
            /*
             * Validation client-side (HTML5):
             *   - pattern: regex giới hạn chữ cái (Latin + tiếng Việt có dấu) + khoảng trắng.
             *     Lưu ý: HTML5 pattern không hỗ trợ flag /u, nên dùng class char range
             *     liệt kê các block chữ thường dùng cho VN/Latin (A-Za-zÀ-ỹ).
             *   - maxlength: chặn input >80 ký tự ngay tại trình duyệt.
             *   - title: hiện tooltip khi pattern fail.
             *   - autocomplete=name: trợ giúp autofill.
             * Validation server-side trong CustomersTable vẫn là source of truth.
             */
            ?>
            <?= $this->Form->control('name', [
                'label'        => '<span class="label-icon">👤</span> Họ và tên',
                'escape'       => false,
                'required'     => true,
                'placeholder'  => 'Nguyễn Văn A',
                'maxlength'    => 80,
                'pattern'      => '[A-Za-zÀ-ỹ\s\'\.\-]{2,80}',
                'title'        => 'Họ tên chỉ gồm chữ cái và khoảng trắng (2–80 ký tự).',
                'autocomplete' => 'name',
                'value'        => $customerProfile['name'] ?? null,
                'readonly'     => !empty($customerProfile),
            ]) ?>
            <?php
            /*
             * SĐT:
             *   - type=tel để mobile bật bàn phím số.
             *   - inputmode=numeric: gợi ý bàn phím số ngay cả khi type=tel.
             *   - pattern: format VN 10 số bắt đầu 0(3|5|7|8|9). Server vẫn validate lại sau khi normalize.
             *   - maxlength=15 đủ chỗ cho khách lỡ nhập "+84..." (server sẽ normalize).
             */
            ?>
            <?= $this->Form->control('phone', [
                'label'        => '<span class="label-icon">📞</span> Số điện thoại',
                'escape'       => false,
                'required'     => true,
                'placeholder'  => '0901234567',
                'type'         => 'tel',
                'inputmode'    => 'numeric',
                'maxlength'    => 15,
                'pattern'      => '0(3|5|7|8|9)[0-9]{8}',
                'title'        => 'SĐT 10 số, bắt đầu bằng 03/05/07/08/09.',
                'autocomplete' => 'tel',
                'value'        => $customerProfile['phone'] ?? null,
                'readonly'     => !empty($customerProfile),
            ]) ?>
        </div>

        <?php if (!empty($customerProfile)): ?>
            <p class="profile-note">
                Thông tin liên hệ đang lấy từ tài khoản.
                <?= $this->Html->link('Cập nhật hồ sơ', ['controller' => 'Users', 'action' => 'profile']) ?>
            </p>
        <?php endif; ?>

        <?= $this->Form->control('reservation_time', [
            'type'     => 'datetime-local',
            'label'    => '<span class="label-icon">📅</span> Thời gian đặt',
            'escape'   => false,
            'required' => true,
        ]) ?>

        <?= $this->Form->control('table_id', [
            'type'     => 'select',
            'options'  => $tables,
            'label'    => '<span class="label-icon">🪑</span> Chọn bàn',
            'escape'   => false,
            'empty'    => '-- Chọn bàn --',
            'required' => true,
        ]) ?>

        <?= $this->Form->control('number_of_people', [
            'type'     => 'number',
            'label'    => '<span class="label-icon">👥</span> Số lượng người',
            'escape'   => false,
            'min'      => 1,
            'max'      => 50,
            'required' => true,
            'value'    => 2,
            'id'       => 'number-of-people',
        ]) ?>

        <div class="deposit-display">
            <label><span class="label-icon">💰</span> Tiền cọc dự kiến</label>
            <div class="deposit-amount" id="deposit-display">20.000₫</div>
            <small class="deposit-note">* Tiền cọc sẽ được trừ vào hóa đơn cuối cùng</small>
        </div>

        <?= $this->Form->hidden('deposit_amount', ['value' => 20000, 'id' => 'deposit-amount-hidden']) ?>

        <?= $this->Form->button('Đặt bàn ngay', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

<section class="form-footer">
    <p>
        <strong>Black Coffee</strong> — 103 Phó Đức Chính, Ba Làng, Bắc Nha Trang, Khánh Hoà 650000<br>
        Hotline: <strong>1900 1234</strong> — Mở cửa: <strong>06:00 - 22:00</strong> hàng ngày
    </p>
</section>

<script>
function calculateDeposit(people) {
    if (people <= 2) return 20000;
    if (people <= 4) return 30000;
    return 50000;
}

function formatCurrency(amount) {
    return amount.toLocaleString('vi-VN') + '₫';
}

function updateDepositAmount() {
    const peopleInput   = document.getElementById('number-of-people');
    const depositDisplay = document.getElementById('deposit-display');
    const depositHidden  = document.getElementById('deposit-amount-hidden');

    const people  = parseInt(peopleInput.value) || 1;
    const deposit = calculateDeposit(people);

    depositDisplay.textContent = formatCurrency(deposit);
    depositHidden.value        = deposit;
}

document.addEventListener('DOMContentLoaded', function () {
    const peopleInput = document.getElementById('number-of-people');
    if (peopleInput) {
        peopleInput.addEventListener('input',  updateDepositAmount);
        peopleInput.addEventListener('change', updateDepositAmount);
        updateDepositAmount(); // khởi tạo giá trị ban đầu
    }
});
</script>

<style>
.deposit-display {
    padding: 16px;
    border: 2px solid var(--bc-gold);
    border-radius: 8px;
    background: #fffef9;
    margin-top: 8px;
}

.deposit-display label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    color: var(--bc-coffee);
    font-weight: 600;
    font-size: 0.95rem;
}

.deposit-amount {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--bc-gold);
    margin-bottom: 8px;
}

.deposit-note {
    color: var(--bc-muted);
    font-size: 0.85rem;
    font-style: italic;
}

.profile-note {
    margin: -6px 0 12px;
    color: var(--bc-muted);
    font-size: 0.9rem;
}
</style>
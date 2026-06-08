<?php
/**
 * Admin · Attendance · qr.php
 *
 * Trang DYNAMIC QR đặt ở quầy/màn hình lớn — spec §4-5.
 * QR đổi mỗi $ttlSeconds giây để chống lưu QR cũ + chống replay.
 *
 * UX flow:
 *   1. Admin chọn shift + work_date + check-in/out → submit.
 *   2. Server lưu lựa chọn vào session.
 *   3. Trang hiện QR mới + countdown.
 *   4. Khi countdown hết, JS reload trang → server cấp QR mới.
 *
 * Edge cases:
 *   - Admin tắt JS → vẫn dùng meta refresh fallback.
 *   - Token vẫn còn nhưng admin chuyển ca → POST mới ghi đè session.
 *   - Multiple admin tab → mỗi tab sinh token độc lập, không vấn đề.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\AttendanceQrToken|null $qrToken
 * @var string|null $attendanceUrl
 * @var string|null $qrImage  data URI hoặc HTML SVG
 * @var int $ttlSeconds
 * @var string $qrAction  'checkIn' | 'checkOut'
 * @var int $shiftId
 * @var string $workDate
 * @var \Cake\Datasource\ResultSetInterface $shifts
 */
$this->assign('title', 'QR chấm công (động)');

// Khi đang hiển thị QR, thêm meta refresh + JS countdown để tự rotate.
if ($qrToken && $attendanceUrl):
    // Padding nhỏ (+2s) để tránh client clock skew → server đã hết hạn mà client vẫn show.
    $refreshSeconds = max(5, $ttlSeconds + 2);
    $this->append('meta', '<meta http-equiv="refresh" content="' . (int)$refreshSeconds . '">');
endif;
?>

<section class="admin-panel">
    <h2>Cấu hình QR động</h2>
    <p class="auth-muted">
        QR đổi mỗi <strong><?= h($ttlSeconds) ?>s</strong> để chống lưu lại / dùng lại.
        Token còn được kiểm tra <strong>one-time-use</strong> ở server.
    </p>

    <?= $this->Form->create(null, ['class' => 'admin-form']) ?>
        <?= $this->Form->control('shift_id', [
            'label' => 'Ca làm',
            'type' => 'select',
            'options' => $shifts,
            'empty' => 'Chọn ca',
            'required' => true,
            'value' => $shiftId ?: null,
        ]) ?>
        <?= $this->Form->control('work_date', [
            'label' => 'Ngày làm',
            'type' => 'date',
            'required' => true,
            'value' => $workDate ?: date('Y-m-d'),
        ]) ?>
        <?= $this->Form->control('qr_action', [
            'label' => 'Loại QR',
            'type' => 'select',
            'options' => ['checkIn' => 'Check-in', 'checkOut' => 'Check-out'],
            'value' => $qrAction,
        ]) ?>
        <?= $this->Form->button('Bắt đầu phát QR', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

<?php if ($qrToken && $attendanceUrl): ?>
    <section class="admin-panel qr-result" style="text-align:center;">
        <h2>QR <?= $qrAction === 'checkOut' ? 'check-out' : 'check-in' ?> đang phát</h2>

        <div class="qr-card" aria-label="QR attendance" style="display:flex; justify-content:center; align-items:center; margin:24px auto;">
            <?php /*
                QRCode lib trả về SVG inline (<svg…/>) hoặc base64 data URI tùy config.
                Nếu là data URI (string bắt đầu "data:") → <img>. Còn lại render thẳng.
            */ ?>
            <?php if (is_string($qrImage) && str_starts_with($qrImage, 'data:')): ?>
                <img src="<?= h($qrImage) ?>" alt="QR attendance" class="qr-image" style="display:block; margin:0 auto;">
            <?php else: ?>
                <div style="display:inline-block;"><?= $qrImage /* an toàn vì lib tự sinh, không lẫn input user */ ?></div>
            <?php endif; ?>
        </div>

        <p style="font-size:1.2rem; font-weight:700; color:var(--bc-coffee, #2b2118);">
            QR sẽ làm mới sau
            <span id="qr-countdown" style="color:var(--bc-gold, #c8932e);"><?= h($ttlSeconds) ?></span>
            giây
        </p>

        <details style="margin-top:16px; text-align:left;">
            <summary style="cursor:pointer;">Chi tiết kỹ thuật</summary>
            <dl class="qr-meta">
                <dt>Link</dt>
                <dd><code style="word-break:break-all;"><?= h($attendanceUrl) ?></code></dd>
                <dt>Token</dt>
                <dd><code><?= h($qrToken->token) ?></code></dd>
                <dt>Hết hạn</dt>
                <dd><?= h($qrToken->expires_at) ?></dd>
            </dl>
        </details>
    </section>

    <script>
    /*
     * Countdown + auto-reload.
     *
     * Lý do KHÔNG dùng JS để fetch token mới mà reload nguyên trang:
     *   - Reload đơn giản hơn, browser tự lấy cache CSS/JS.
     *   - Token mới mỗi load nhờ server-side render trong qr() action.
     *
     * Edge case: nếu admin đang thao tác form khác trên trang, reload sẽ mất state.
     *   → giữ lại lựa chọn qua session (xem qr() action) nên không sao.
     */
    (function () {
        var ttl = <?= (int)$ttlSeconds ?>;
        var el = document.getElementById('qr-countdown');
        if (!el) return;
        var remaining = ttl;
        var iv = setInterval(function () {
            remaining -= 1;
            if (remaining < 0) {
                clearInterval(iv);
                window.location.reload();
                return;
            }
            el.textContent = remaining;
        }, 1000);
    })();
    </script>
<?php endif; ?>

<p style="margin-top:24px;">
    <?= $this->Html->link(
        '📜 Xem log chấm công',
        ['action' => 'logs'],
        ['class' => 'btn-edit']
    ) ?>
</p>

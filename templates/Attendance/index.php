<?php
/**
 * Customer-facing Attendance · index.php
 *
 * Trang HUB nhân viên chọn check-in / check-out khi vào /attendance.
 *
 * Vì sao có file này:
 *   - Sidebar có link "/attendance" trỏ action `index`. Trước đây controller
 *     không có action này nên ném MissingActionException.
 *   - Giờ index() set $token và render trang hub: 2 nút chuyển sang check-in
 *     hoặc check-out.
 *
 * @var \App\View\AppView $this
 * @var string $token  (nếu URL có ?token=… thì controller đã redirect sang checkIn,
 *                      nên ở đây luôn rỗng)
 */
$this->assign('title', 'Chấm công');
?>

<section class="att-shell">
    <header class="att-hero">
        <h1>🕒 Chấm công ca làm</h1>
        <p class="att-muted">
            Chọn thao tác phía dưới. Hệ thống sẽ yêu cầu
            <strong>GPS</strong>, <strong>camera</strong> và <strong>QR đang phát ở quầy</strong>
            để xác minh.
        </p>
    </header>

    <div style="display:grid; gap:16px; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));">
        <?= $this->Html->link(
            '<span style="font-size:2rem;">🔓</span><br><strong>Bắt đầu ca (Check-in)</strong>',
            ['action' => 'checkIn'],
            ['class' => 'att-btn att-btn-primary att-btn-block', 'escape' => false, 'style' => 'padding:24px; flex-direction:column;']
        ) ?>
        <?= $this->Html->link(
            '<span style="font-size:2rem;">🔒</span><br><strong>Kết thúc ca (Check-out)</strong>',
            ['action' => 'checkOut'],
            ['class' => 'att-btn att-btn-ghost att-btn-block', 'escape' => false, 'style' => 'padding:24px; flex-direction:column;']
        ) ?>
    </div>
</section>

<style>
.att-shell { max-width: 720px; margin: 24px auto; padding: 0 16px; font-family: 'Inter',sans-serif; color:#2b2118; }
.att-hero  { text-align:center; margin-bottom:20px; }
.att-hero h1 { margin: 0 0 8px; font-size: 1.6rem; }
.att-muted { color:#7a6a5b; font-size: 0.92rem; line-height:1.55; margin: 4px 0; }

.att-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:10px 18px; border-radius:12px; font-weight:700; font-size:1rem; cursor:pointer; border:1px solid transparent; text-decoration:none; box-shadow:0 2px 6px rgba(0,0,0,0.06); transition:transform 0.15s ease, box-shadow 0.15s ease; }
.att-btn:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(0,0,0,0.12); }
.att-btn-primary { background:#2b2118; color:#fff; }
.att-btn-ghost   { background:#fff; color:#2b2118; border-color:#2b2118; }
.att-btn-block   { width:100%; }
</style>

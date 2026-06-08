<?php
/**
 * Customer-facing Attendance Check-in / Check-out UI.
 *
 * Mục đích: tích hợp đầy đủ 3 lớp client-side cho spec §7-10:
 *   1. QR Scanner (thư viện html5-qrcode CDN).
 *   2. GPS  (navigator.geolocation).
 *   3. Webcam snapshot (getUserMedia → canvas.toDataURL).
 *
 * Cả 3 phải có dữ liệu trước khi submit. Nút "Chấm công" được disable cho đến
 * khi cả ba sẵn sàng (UX rõ ràng + giảm load server với request invalid).
 *
 * Lý do dùng thư viện ngoài (html5-qrcode CDN) thay vì tự code QR decoder:
 *   - jsQR/qr-scanner đều require WebAssembly hoặc worker.
 *   - html5-qrcode đóng gói sẵn, dùng MediaDevices API tương thích đa device.
 *   - Có fallback nhập tay nếu camera không hoạt động.
 *
 * Edge cases:
 *   - Browser cũ không support getUserMedia → hiện fallback "nhập token thủ công".
 *   - User deny camera/GPS → hiện hướng dẫn bật permission.
 *   - HTTPS required cho getUserMedia → MAMP dev mặc định http://localhost vẫn OK.
 *
 * @var \App\View\AppView $this
 * @var string $token  (có thể rỗng — nếu vào URL không có token, người dùng phải scan)
 */
$isCheckIn = $this->request->getParam('action') === 'checkIn';
$this->assign('title', $isCheckIn ? 'Check-in chấm công' : 'Check-out chấm công');
$formAction = $isCheckIn
    ? ['controller' => 'Attendance', 'action' => 'checkIn']
    : ['controller' => 'Attendance', 'action' => 'checkOut'];
?>

<section class="att-shell">
    <header class="att-hero">
        <h1><?= $isCheckIn ? '🔓 Check-in ca làm' : '🔒 Check-out ca làm' ?></h1>
        <p class="att-muted">
            Quét QR đang hiển thị tại quầy. Hệ thống cần
            <strong>GPS</strong> + <strong>Ảnh webcam</strong> + <strong>QR hợp lệ</strong>
            đồng thời để chống gian lận.
        </p>
    </header>

    <ol class="att-steps">
        <li id="step-token" class="att-step">
            <span class="att-step-num">1</span>
            <div>
                <strong>Quét QR (hoặc nhập token)</strong>
                <p class="att-status" data-state="pending">Chưa quét</p>
            </div>
        </li>
        <li id="step-gps" class="att-step">
            <span class="att-step-num">2</span>
            <div>
                <strong>Vị trí GPS</strong>
                <p class="att-status" data-state="pending">Chưa lấy</p>
            </div>
        </li>
        <li id="step-cam" class="att-step">
            <span class="att-step-num">3</span>
            <div>
                <strong>Ảnh webcam</strong>
                <p class="att-status" data-state="pending">Chưa chụp</p>
            </div>
        </li>
    </ol>

    <!-- ============ QR SCANNER ============ -->
    <section class="att-card">
        <h2>📷 Camera quét QR</h2>
        <div id="qr-reader" style="width:100%; max-width:480px; margin:0 auto;"></div>
        <p class="att-muted" style="text-align:center; margin-top:8px;">
            Nếu camera không hoạt động, bạn có thể nhập token thủ công bên dưới.
        </p>
        <div class="att-manual">
            <label for="manual-token" class="att-label">Nhập token thủ công</label>
            <input
                type="text"
                id="manual-token"
                placeholder="vd: 1a2b3c4d..."
                value="<?= h($token ?? '') ?>"
                autocomplete="off"
            >
            <button type="button" id="use-manual-token" class="att-btn att-btn-ghost">Dùng token này</button>
        </div>
    </section>

    <!-- ============ WEBCAM SNAPSHOT ============ -->
    <section class="att-card">
        <h2>📸 Ảnh webcam (bằng chứng)</h2>
        <video id="cam-preview" autoplay playsinline muted
               style="width:100%; max-width:480px; border-radius:12px; background:#000;"></video>
        <div style="margin-top:12px; display:flex; gap:8px; justify-content:center;">
            <button type="button" id="cam-snap" class="att-btn att-btn-primary" disabled>
                📸 Chụp ảnh
            </button>
            <button type="button" id="cam-reset" class="att-btn att-btn-ghost" style="display:none;">
                🔄 Chụp lại
            </button>
        </div>
        <canvas id="cam-canvas" style="display:none;"></canvas>
        <img id="cam-snapshot-preview" alt="Ảnh đã chụp"
             style="display:none; width:100%; max-width:480px; margin:12px auto 0; border-radius:12px;">
    </section>

    <!-- ============ FORM SUBMIT ============ -->
    <?= $this->Form->create(null, ['url' => $formAction, 'id' => 'att-form', 'class' => 'att-card']) ?>
        <?= $this->Form->hidden('token', ['id' => 'f-token']) ?>
        <?= $this->Form->hidden('latitude', ['id' => 'f-lat']) ?>
        <?= $this->Form->hidden('longitude', ['id' => 'f-lng']) ?>
        <?= $this->Form->hidden('snapshot', ['id' => 'f-snapshot']) ?>

        <button type="submit" id="submit-btn" class="att-btn att-btn-primary att-btn-block" disabled>
            ✅ Gửi chấm công
        </button>

        <p id="submit-help" class="att-muted" style="text-align:center; margin-top:8px;">
            Hoàn tất 3 bước phía trên để bật nút gửi.
        </p>
    <?= $this->Form->end() ?>
</section>

<!-- html5-qrcode (≈80KB gzipped). Pin minor version để không bị break do upstream major bump. -->
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.10/html5-qrcode.min.js"
        integrity="sha384-rrFQGyo3JtR0WlYz+jKAOZQT1KsxgWXZjOcMV4MnZ8mxJ7VnHlqq6PCJYwt3UFiI"
        crossorigin="anonymous"></script>

<script>
/*
 * Quy trình client:
 *   - tokenReady  : từ QR scanner hoặc input thủ công.
 *   - gpsReady    : từ navigator.geolocation.getCurrentPosition.
 *   - snapshotReady: từ canvas.toDataURL.
 *
 * Cả 3 set xong → enable nút Submit.
 *
 * Tradeoff khi viết vanilla JS:
 *   - Dễ đọc, không phụ thuộc build tool.
 *   - Không có type-safety; cần test thủ công 2 path (deny / allow permission).
 */
(function () {
    'use strict';

    var state = { token: '', gps: null, snap: null };

    var elToken = document.getElementById('f-token');
    var elLat   = document.getElementById('f-lat');
    var elLng   = document.getElementById('f-lng');
    var elSnap  = document.getElementById('f-snapshot');
    var btn     = document.getElementById('submit-btn');
    var btnHelp = document.getElementById('submit-help');

    function setStepStatus(id, ok, msg) {
        var s = document.querySelector('#' + id + ' .att-status');
        if (!s) return;
        s.dataset.state = ok ? 'ok' : 'pending';
        s.textContent = msg;
    }

    function refreshSubmit() {
        var ready = state.token && state.gps && state.snap;
        btn.disabled = !ready;
        btnHelp.textContent = ready
            ? 'Sẵn sàng. Hãy bấm nút gửi.'
            : 'Hoàn tất 3 bước phía trên để bật nút gửi.';
    }

    // ========== 1) QR scanner ==========
    function setToken(t) {
        t = String(t || '').trim();
        if (!t) return;
        state.token = t;
        elToken.value = t;
        setStepStatus('step-token', true, 'Đã có token: ' + t.substring(0, 12) + '…');
        refreshSubmit();
    }

    // Init html5-qrcode nếu camera khả dụng.
    if (window.Html5Qrcode) {
        var qrReader = new Html5Qrcode('qr-reader');
        Html5Qrcode.getCameras().then(function (cams) {
            if (!cams.length) throw new Error('No cameras');
            // Ưu tiên camera sau (environment) trên mobile.
            var pick = cams.find(function (c) { return /back|rear|environment/i.test(c.label); }) || cams[0];
            return qrReader.start(
                pick.id,
                { fps: 10, qrbox: { width: 260, height: 260 } },
                function (decoded) {
                    // Nếu QR là URL có ?token=..., extract param. Ngược lại dùng raw.
                    try {
                        var u = new URL(decoded);
                        var t = u.searchParams.get('token');
                        if (t) { setToken(t); return; }
                    } catch (e) { /* not URL → use raw */ }
                    setToken(decoded);
                },
                function () { /* failure callback noisy — ignore */ }
            );
        }).catch(function (err) {
            setStepStatus('step-token', false, 'Camera không khả dụng — dùng nhập tay.');
            console.warn('QR scanner unavailable:', err);
        });
    } else {
        setStepStatus('step-token', false, 'Trình duyệt không hỗ trợ camera — dùng nhập tay.');
    }

    // Manual token fallback.
    document.getElementById('use-manual-token').addEventListener('click', function () {
        setToken(document.getElementById('manual-token').value);
    });
    // Nếu URL đã có token sẵn (admin scan giúp), tự dùng.
    var initial = document.getElementById('manual-token').value;
    if (initial) setToken(initial);

    // ========== 2) GPS ==========
    function captureGPS() {
        if (!navigator.geolocation) {
            setStepStatus('step-gps', false, 'Trình duyệt không hỗ trợ GPS.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                state.gps = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                elLat.value = pos.coords.latitude;
                elLng.value = pos.coords.longitude;
                setStepStatus('step-gps', true,
                    'OK — ' + pos.coords.latitude.toFixed(5) + ', ' + pos.coords.longitude.toFixed(5)
                    + ' (±' + Math.round(pos.coords.accuracy) + 'm)');
                refreshSubmit();
            },
            function (err) {
                setStepStatus('step-gps', false, 'Bật quyền vị trí: ' + err.message);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    }
    captureGPS();

    // ========== 3) Webcam ==========
    var video = document.getElementById('cam-preview');
    var canvas = document.getElementById('cam-canvas');
    var snapBtn = document.getElementById('cam-snap');
    var resetBtn = document.getElementById('cam-reset');
    var preview = document.getElementById('cam-snapshot-preview');
    var mediaStream = null;

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: 640, height: 480 },
            audio: false
        }).then(function (stream) {
            mediaStream = stream;
            video.srcObject = stream;
            snapBtn.disabled = false;
        }).catch(function (err) {
            setStepStatus('step-cam', false, 'Không truy cập được webcam: ' + err.message);
        });
    } else {
        setStepStatus('step-cam', false, 'Trình duyệt không hỗ trợ webcam.');
    }

    snapBtn.addEventListener('click', function () {
        if (!mediaStream) return;
        var w = video.videoWidth || 640;
        var h = video.videoHeight || 480;
        canvas.width = w;
        canvas.height = h;
        canvas.getContext('2d').drawImage(video, 0, 0, w, h);
        // Quality 0.7 đủ rõ + nhẹ (~50-100KB).
        var dataUrl = canvas.toDataURL('image/jpeg', 0.7);
        state.snap = dataUrl;
        elSnap.value = dataUrl;

        preview.src = dataUrl;
        preview.style.display = 'block';
        video.style.display = 'none';
        snapBtn.style.display = 'none';
        resetBtn.style.display = 'inline-block';

        setStepStatus('step-cam', true, 'Đã chụp (' + Math.round(dataUrl.length / 1024) + ' KB)');
        refreshSubmit();
    });

    resetBtn.addEventListener('click', function () {
        state.snap = null;
        elSnap.value = '';
        preview.style.display = 'none';
        video.style.display = 'block';
        snapBtn.style.display = 'inline-block';
        resetBtn.style.display = 'none';
        setStepStatus('step-cam', false, 'Chưa chụp');
        refreshSubmit();
    });

    // Dừng camera khi rời trang (giải phóng đèn LED + tiết kiệm pin mobile).
    window.addEventListener('beforeunload', function () {
        if (mediaStream) mediaStream.getTracks().forEach(function (t) { t.stop(); });
    });
})();
</script>

<style>
.att-shell { max-width: 720px; margin: 24px auto; padding: 0 16px; font-family: 'Inter',sans-serif; color:#2b2118; }
.att-hero  { text-align:center; margin-bottom:20px; }
.att-hero h1 { margin: 0 0 8px; font-size: 1.6rem; }
.att-muted { color:#7a6a5b; font-size: 0.92rem; line-height:1.55; margin: 4px 0; }

.att-steps { list-style:none; padding:0; margin:0 0 20px; display:grid; gap:8px; }
.att-step { background:#fff; padding:12px 16px; border-radius:10px; display:flex; align-items:center; gap:12px; box-shadow:0 1px 3px rgba(0,0,0,0.05); }
.att-step-num { width:32px; height:32px; border-radius:50%; background:#fbf7f2; color:#2b2118; display:flex; align-items:center; justify-content:center; font-weight:800; }
.att-status { margin: 4px 0 0; font-size: 0.85rem; }
.att-status[data-state="pending"] { color:#d17f2f; }
.att-status[data-state="ok"]      { color:#2f8456; }

.att-card { background:#fff; padding:20px; border-radius:12px; margin-bottom:16px; box-shadow:0 1px 4px rgba(0,0,0,0.05); }
.att-card h2 { margin:0 0 12px; font-size:1.05rem; color:#2b2118; }

.att-manual { margin-top:12px; display:flex; gap:8px; flex-wrap:wrap; }
.att-label { display:block; width:100%; font-size:0.85rem; color:#7a6a5b; margin-bottom:4px; }
.att-manual input { flex:1; min-width:200px; padding:10px 12px; border:1px solid #e6dfd6; border-radius:6px; font-family:monospace; }

.att-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:10px 18px; border-radius:8px; font-weight:700; font-size:0.95rem; cursor:pointer; border:1px solid transparent; text-decoration:none; }
.att-btn:disabled { opacity:0.5; cursor:not-allowed; }
.att-btn-primary  { background:#2b2118; color:#fff; }
.att-btn-primary:hover:not(:disabled) { background:#3b2c20; }
.att-btn-ghost    { background:#fff; color:#2b2118; border-color:#2b2118; }
.att-btn-block    { display:flex; width:100%; padding:14px 18px; font-size:1.05rem; }
</style>

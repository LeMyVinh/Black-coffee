<?php
/**
 * Trang Hồ sơ nhân viên (Employee Profile / Dashboard)
 *
 * Đã refactor toàn bộ layout:
 *   - Hero card: avatar tròn lớn + tên + role + 1 dòng intro, gọn ngọt.
 *   - Quick action chips: 4 nút điều hướng (lịch / chấm công / yêu cầu / đặt bàn / đặt món).
 *   - Stat cards: 3 KPI (ca tiếp theo, ca sắp tới, bản ghi chấm công).
 *   - 2-column section: bên trái danh sách "Ca sắp tới" + "Lịch sử chấm công",
 *     bên phải card "Đổi ảnh đại diện" + "Gửi yêu cầu nhanh".
 *
 * Kế thừa CSS từ employee-profile.css (mới tạo) — tách khỏi auth.css để
 * không đụng đến layout admin/login.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 * @var \Cake\ORM\ResultSetInterface|array $upcomingSchedules
 * @var \Cake\ORM\ResultSetInterface|array $recentAttendance
 */
$this->assign('title', 'Hồ sơ nhân viên');

/*
 * Nạp stylesheet chuyên dụng cho trang profile. Đặt ở $this->Html->css() để
 * CakePHP fingerprint cache + scope vào layout default (không chèn ở layout admin).
 */
$this->Html->css('employee-profile', ['block' => 'css']);

/*
 * Cast về array để vừa count() vừa lặp lại không tốn 2 lần ResultSet rewind.
 */
$upcomingSchedules = is_array($upcomingSchedules) ? $upcomingSchedules : $upcomingSchedules->toArray();
$recentAttendance = is_array($recentAttendance) ? $recentAttendance : $recentAttendance->toArray();
$upcomingCount = count($upcomingSchedules);
$recentCount = count($recentAttendance);

/*
 * Helper local: lấy chữ cái đầu để fallback avatar khi chưa có ảnh.
 * Dùng mb_substr cho an toàn unicode (tên tiếng Việt có dấu).
 */
$initial = function_exists('mb_substr')
    ? mb_substr((string)$employee->name, 0, 1)
    : substr((string)$employee->name, 0, 1);

/*
 * Role-aware: chỉ admin/staff mới thấy 2 link điều hướng vào prefix Staff.
 * User role 'user' (khách hàng) nếu có rơi vào trang này (thường không),
 * sẽ KHÔNG thấy link để tránh ForbiddenException.
 */
$identity = $this->request->getAttribute('identity');
$role = $identity?->get('role');
$canOpenStaff = in_array($role, ['admin', 'staff'], true);
?>

<section class="ep-shell">
    <!-- ============ HERO ============ -->
    <header class="ep-hero">
        <div class="ep-hero-bg" aria-hidden="true"></div>
        <div class="ep-hero-inner">
            <div class="ep-avatar-wrap">
                <?php if (!empty($employee->image)): ?>
                    <?= $this->Html->image(
                        $employee->image,
                        ['alt' => h($employee->name), 'class' => 'ep-avatar']
                    ) ?>
                <?php else: ?>
                    <span class="ep-avatar ep-avatar-fallback"><?= h($initial) ?></span>
                <?php endif; ?>
            </div>
            <div class="ep-hero-text">
                <p class="ep-eyebrow">Hồ sơ nhân viên</p>
                <h1 class="ep-name"><?= h($employee->name) ?></h1>
                <p class="ep-meta">
                    <?php if (!empty($employee->position)): ?>
                        <span><?= h($employee->position) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($employee->phone)): ?>
                        <span aria-hidden="true">·</span>
                        <span><?= h($employee->phone) ?></span>
                    <?php endif; ?>
                    <?php if ($role): ?>
                        <span aria-hidden="true">·</span>
                        <span class="ep-role-chip"><?= h(strtoupper($role)) ?></span>
                    <?php endif; ?>
                </p>
                <p class="ep-intro">
                    Xem nhanh ca làm, theo dõi chấm công và truy cập các công cụ vận hành quán ngay tại đây.
                </p>
            </div>
        </div>

        <!-- Quick action chips (responsive, scroll horizontal trên mobile) -->
        <nav class="ep-quick-actions" aria-label="Hành động nhanh">
            <?= $this->Html->link('🕒 Lịch làm', ['action' => 'schedules'], ['class' => 'ep-chip']) ?>
            <?= $this->Html->link('📷 Chấm công', ['prefix' => false, 'controller' => 'Attendance', 'action' => 'index'], ['class' => 'ep-chip']) ?>
            <?= $this->Html->link('📜 Lịch sử chấm công', ['action' => 'history'], ['class' => 'ep-chip']) ?>
            <?= $this->Html->link('✉️ Gửi yêu cầu', ['action' => 'request'], ['class' => 'ep-chip ep-chip-primary']) ?>
            <?php if ($canOpenStaff): ?>
                <?= $this->Html->link(
                    '📋 Đặt bàn',
                    ['prefix' => 'Staff', 'controller' => 'Reservations', 'action' => 'index'],
                    ['class' => 'ep-chip']
                ) ?>
                <?= $this->Html->link(
                    '🍽 Đặt món',
                    ['prefix' => 'Staff', 'controller' => 'Orders', 'action' => 'index'],
                    ['class' => 'ep-chip']
                ) ?>
            <?php endif; ?>
        </nav>
    </header>

    <!-- ============ STAT CARDS ============ -->
    <section class="ep-stats" aria-label="Thống kê nhanh">
        <article class="ep-stat">
            <span class="ep-stat-label">Ca tiếp theo</span>
            <?php if (empty($upcomingSchedules)): ?>
                <p class="ep-stat-value ep-stat-muted">—</p>
                <p class="ep-stat-note">Chưa có ca trong lịch.</p>
            <?php else: ?>
                <?php $nextShift = $upcomingSchedules[0]; ?>
                <p class="ep-stat-value"><?= h($nextShift->shift->shift_name) ?></p>
                <p class="ep-stat-note">
                    <?= h($nextShift->work_date) ?> · <?= h($nextShift->shift->start_time) ?> – <?= h($nextShift->shift->end_time) ?>
                </p>
            <?php endif; ?>
        </article>
        <article class="ep-stat">
            <span class="ep-stat-label">Ca sắp tới</span>
            <p class="ep-stat-value"><?= h($upcomingCount) ?></p>
            <p class="ep-stat-note">Tổng ca đã lên lịch.</p>
        </article>
        <article class="ep-stat">
            <span class="ep-stat-label">Bản ghi chấm công</span>
            <p class="ep-stat-value"><?= h($recentCount) ?></p>
            <p class="ep-stat-note">Bản ghi gần đây.</p>
        </article>
    </section>

    <!-- ============ 2-COLUMN BODY ============ -->
    <div class="ep-grid">
        <!-- ============ MAIN ============ -->
        <main class="ep-main">
            <!-- Ca sắp tới -->
            <section class="ep-card">
                <div class="ep-card-head">
                    <h2 class="ep-card-title">Ca sắp tới</h2>
                    <?= $this->Html->link('Xem tất cả →', ['action' => 'schedules'], ['class' => 'ep-link']) ?>
                </div>
                <?php if (empty($upcomingSchedules)): ?>
                    <p class="ep-empty">Hiện tại bạn chưa có ca làm nào trong thời gian tới.</p>
                <?php else: ?>
                    <div class="ep-table-wrap">
                        <table class="ep-table">
                            <thead>
                                <tr>
                                    <th>Ngày</th>
                                    <th>Ca</th>
                                    <th>Thời gian</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingSchedules as $schedule): ?>
                                    <?php $att = $schedule->attendance[0] ?? null; ?>
                                    <tr>
                                        <td><?= h($schedule->work_date) ?></td>
                                        <td><strong><?= h($schedule->shift->shift_name) ?></strong></td>
                                        <td><?= h($schedule->shift->start_time) ?> – <?= h($schedule->shift->end_time) ?></td>
                                        <td>
                                            <span class="ep-badge <?= $att ? 'ep-badge-ok' : 'ep-badge-wait' ?>">
                                                <?= $att ? h($att->status ?: 'Đã ghi nhận') : 'Chưa check-in' ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Lịch sử chấm công -->
            <section class="ep-card">
                <div class="ep-card-head">
                    <h2 class="ep-card-title">Lịch sử chấm công</h2>
                    <?= $this->Html->link('Xem tất cả →', ['action' => 'history'], ['class' => 'ep-link']) ?>
                </div>
                <?php if (empty($recentAttendance)): ?>
                    <p class="ep-empty">Chưa có dữ liệu chấm công gần đây.</p>
                <?php else: ?>
                    <div class="ep-table-wrap">
                        <table class="ep-table">
                            <thead>
                                <tr>
                                    <th>Ngày</th>
                                    <th>Ca</th>
                                    <th>Check-in</th>
                                    <th>Check-out</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentAttendance as $record): ?>
                                    <?php
                                    /*
                                     * Map trạng thái sang class CSS:
                                     *   late          → màu cam   (đi trễ)
                                     *   early_leave   → màu đỏ    (về sớm)
                                     *   on_time/null  → màu xanh  (OK / chưa hoàn thành)
                                     */
                                    $status = $record->status;
                                    if ($status === 'late') {
                                        $cls = 'ep-badge-warn';
                                    } elseif ($status && str_contains($status, 'early_leave')) {
                                        $cls = 'ep-badge-err';
                                    } else {
                                        $cls = 'ep-badge-ok';
                                    }
                                    $label = $status ? str_replace('_', ' ', $status) : 'Chưa hoàn thành';
                                    ?>
                                    <tr>
                                        <td><?= h($record->schedule->work_date) ?></td>
                                        <td><strong><?= h($record->schedule->shift->shift_name) ?></strong></td>
                                        <td><?= h($record->check_in ?: '—') ?></td>
                                        <td><?= h($record->check_out ?: '—') ?></td>
                                        <td><span class="ep-badge <?= $cls ?>"><?= h($label) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>

        <!-- ============ SIDE ============ -->
        <aside class="ep-side">
            <!-- Card: Đổi ảnh đại diện -->
            <section class="ep-card">
                <h2 class="ep-card-title">Đổi ảnh đại diện</h2>
                <p class="ep-muted">Cập nhật ảnh chuyên nghiệp để khách dễ nhận biết bạn trong ca.</p>

                <?= $this->Form->create(null, [
                    'url' => ['action' => 'updateAvatar'],
                    'type' => 'file',
                    'class' => 'ep-avatar-form',
                ]) ?>

                <label class="ep-file-drop" for="employee-avatar-input">
                    <span class="ep-file-icon" aria-hidden="true">⬆</span>
                    <span class="ep-file-text">
                        Kéo ảnh vào đây hoặc <strong>chọn file</strong>
                    </span>
                    <span class="ep-file-hint">Tối đa <strong>8 MB</strong> · JPEG / PNG / WebP / GIF</span>
                    <?php
                    /*
                     * Dùng raw input thay vì Form->control để dễ custom label.
                     * 'accept' giới hạn picker chỉ thấy ảnh đúng MIME.
                     * id 'employee-avatar-input' ăn vào <label for=…>.
                     */
                    ?>
                    <input
                        type="file"
                        name="image"
                        id="employee-avatar-input"
                        accept="image/jpeg,image/png,image/webp,image/gif"
                        required
                        class="ep-file-input"
                    >
                </label>

                <p class="ep-file-selected" id="ep-file-selected" hidden></p>

                <button type="submit" class="ep-btn ep-btn-primary">Cập nhật ảnh</button>
                <?= $this->Form->end() ?>
            </section>

            <!-- Card: Quick request shortcut -->
            <section class="ep-card ep-card-cta">
                <h2 class="ep-card-title">Cần đổi ca?</h2>
                <p class="ep-muted">Gửi yêu cầu đổi ca hoặc nghỉ phép cho quản lý — phản hồi trong vòng 1 ngày.</p>
                <?= $this->Html->link('Gửi yêu cầu ngay', ['action' => 'request'], ['class' => 'ep-btn ep-btn-ghost']) ?>
            </section>
        </aside>
    </div>
</section>

<?php
/*
 * Mini JS: hiện tên file đã chọn cho UX upload (không phụ thuộc framework).
 * Edge cases:
 *   - File > 8 MB sẽ bị server reject với Flash, nên UI vẫn show tên rồi server
 *     mới trả error — chấp nhận tradeoff cho đơn giản. Có thể thêm client check
 *     `file.size > 8*1024*1024` để cảnh báo sớm.
 */
?>
<script>
(function () {
    var input = document.getElementById('employee-avatar-input');
    var label = document.getElementById('ep-file-selected');
    if (!input || !label) return;
    input.addEventListener('change', function () {
        if (input.files && input.files[0]) {
            var f = input.files[0];
            var mb = (f.size / (1024 * 1024)).toFixed(2);
            label.hidden = false;
            label.textContent = '📎 ' + f.name + ' (' + mb + ' MB)';
            if (f.size > 8 * 1024 * 1024) {
                label.textContent += ' — Quá 8 MB, sẽ bị từ chối.';
                label.style.color = '#b62d2d';
            } else {
                label.style.color = '';
            }
        } else {
            label.hidden = true;
            label.textContent = '';
        }
    });
})();
</script>

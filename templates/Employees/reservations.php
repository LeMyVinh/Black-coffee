<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\ORM\ResultSet $reservations
 * @var string $searchQuery
 * @var \App\Model\Entity\Employee $employee
 */
$this->assign('title', 'Quản lý đặt bàn');
?>

<div class="page-reservation-add">
    <div class="form-header">
        <span class="form-header-icon">📋</span>
        <h1>Danh sách đặt bàn</h1>
        <p>Quản lý đặt bàn và tiền đặt cọc cho nhân viên</p>
    </div>

    <?php if ($this->Authentication->getIdentity()): ?>
        <p style="text-align: center; color: var(--bc-muted); margin-bottom: 20px;">
            Xin chào, <strong><?= h($this->Authentication->getIdentity()->username) ?></strong>
        </p>
    <?php endif; ?>

    <!-- Search bar -->
    <form method="get" style="margin-bottom: 24px;">
        <div style="display: flex; gap: 10px;">
            <input 
                type="text" 
                name="search" 
                value="<?= h($searchQuery) ?>" 
                placeholder="Tìm theo ID, tên, SĐT, bàn, trạng thái..." 
                style="flex: 1; min-height: 48px; padding: 12px 16px; border: 1.5px solid #D4C5A9; border-radius: 8px; font: inherit; font-size: 1rem;"
            >
            <button 
                type="submit" 
                style="min-height: 48px; padding: 0 20px; border: none; border-radius: 8px; background: var(--bc-plum); color: #fff; font-weight: 700; cursor: pointer;"
            >
                🔍 Tìm
            </button>
        </div>
    </form>

    <?php if ($reservations->count() === 0): ?>
        <p style="text-align: center; color: var(--bc-muted); padding: 40px 0;">
            <?= $searchQuery !== '' ? 'Không có đặt bàn nào khớp tìm kiếm.' : 'Chưa có đặt bàn nào.' ?>
        </p>
    <?php else: ?>
        <!-- Reservations list -->
        <div style="display: grid; gap: 16px;">
            <?php foreach ($reservations as $reservation): ?>
                <div class="reservation-status-card" style="margin-bottom: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: start; gap: 16px;">
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                                <strong style="font-size: 1.1rem;">#<?= h($reservation->reservation_id) ?></strong>
                                <span class="status-badge status-<?= h($reservation->status) ?>" style="padding: 4px 12px; border-radius: 999px; font-size: 0.85rem;">
                                    <?php
                                    $statusLabels = [
                                        'pending' => '⏳ Chờ xử lý',
                                        'confirmed' => '✅ Đã xác nhận',
                                        'completed' => '✔ Hoàn thành',
                                        'cancelled' => '✖ Đã hủy',
                                    ];
                                    echo h($statusLabels[$reservation->status] ?? $reservation->status);
                                    ?>
                                </span>
                                <span class="status-badge status-deposit-<?= h($reservation->deposit_status) ?>" style="padding: 4px 12px; border-radius: 999px; font-size: 0.85rem;">
                                    <?= h($reservation->deposit_status === 'unpaid' ? '💰 Chưa cọc' : '💰 Đã cọc') ?>
                                </span>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;">
                                <div>
                                    <span style="color: var(--bc-muted); font-size: 0.9rem;">👤 Khách:</span>
                                    <strong><?= h($reservation->customer->name ?? 'Khách vãng lai') ?></strong>
                                </div>
                                <div>
                                    <span style="color: var(--bc-muted); font-size: 0.9rem;">📞 SĐT:</span>
                                    <strong><?= h($reservation->customer->phone ?? '-') ?></strong>
                                </div>
                                <div>
                                    <span style="color: var(--bc-muted); font-size: 0.9rem;">🪑 Bàn:</span>
                                    <strong>#<?= h($reservation->cafe_table?->table_number ?: '-') ?></strong>
                                </div>
                                <div>
                                    <span style="color: var(--bc-muted); font-size: 0.9rem;">👥 Số người:</span>
                                    <strong><?= h($reservation->number_of_people) ?></strong>
                                </div>
                                <div>
                                    <span style="color: var(--bc-muted); font-size: 0.9rem;">📅 Thời gian:</span>
                                    <strong><?= h($reservation->reservation_time) ?></strong>
                                </div>
                                <div>
                                    <span style="color: var(--bc-muted); font-size: 0.9rem;">💰 Tiền cọc:</span>
                                    <strong style="color: var(--bc-gold);"><?= h(number_format((float)$reservation->deposit_amount, 0, '.', ',')) ?>₫</strong>
                                </div>
                            </div>

                            <?php if ($reservation->paid_at): ?>
                                <small style="color: var(--bc-muted);">
                                    🕐 Thanh toán lúc: <?= date('H:i d/m/Y', strtotime($reservation->paid_at)) ?>
                                </small>
                            <?php endif; ?>
                        </div>

                        <!-- Actions -->
                        <div style="display: flex; flex-direction: column; gap: 8px; flex-shrink: 0;">
                            <?php if ($reservation->status === 'pending' && $reservation->deposit_status === 'unpaid'): ?>
                                <?= $this->Form->postLink('✅ Xác nhận cọc',
                                    ['action' => 'confirmDeposit', $reservation->reservation_id],
                                    ['confirm' => 'Xác nhận đã nhận tiền cọc?', 'class' => 'btn-confirm', 'style' => 'display: inline-block; padding: 8px 16px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; text-decoration: none; background: #d4edda; color: #155724; border: none; cursor: pointer;']) ?>
                            <?php endif; ?>

                            <?php if ($reservation->status === 'confirmed' || $reservation->status === 'pending'): ?>
                                <?= $this->Form->postLink('✔ Hoàn thành',
                                    ['action' => 'completeReservation', $reservation->reservation_id], // Note: action name changed to completeReservation
                                    ['confirm' => 'Đánh dấu đơn này đã hoàn thành?', 'class' => 'btn-complete', 'style' => 'display: inline-block; padding: 8px 16px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; text-decoration: none; background: #cce5ff; color: #004085; border: none; cursor: pointer;']) ?>
                            <?php endif; ?>

                            <?php if ($reservation->status !== 'completed' && $reservation->status !== 'cancelled'): ?>
                                <?= $this->Form->postLink('✖ Hủy',
                                    ['action' => 'cancelReservation', $reservation->reservation_id], // Note: action name changed to cancelReservation
                                    ['confirm' => 'Bạn có chắc muốn hủy đặt bàn này?', 'class' => 'btn-cancel', 'style' => 'display: inline-block; padding: 8px 16px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; text-decoration: none; background: #f8d7da; color: #721c24; border: none; cursor: pointer;']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div style="text-align: center; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--bc-line);">
        <a href="/" style="color: var(--bc-plum); font-weight: 600; text-decoration: none;">← Về trang chủ</a>
    </div>
</div>
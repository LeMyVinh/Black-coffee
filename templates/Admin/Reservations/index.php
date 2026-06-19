<?php
/**
 * Admin · Reservations · index.php
 *
 * Danh sách đặt bàn cho admin. Variables được set() từ
 * App\Controller\Admin\ReservationsController::index().
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Reservation> $reservations
 * @var string $searchQuery
 */
$this->assign('title', 'Đặt bàn');
$searchQuery = $searchQuery ?? '';
?>

<div class="admin-panel">
    <h1>Danh sách đặt bàn</h1>
    <p>Xem danh sách đặt bàn và quản lý tiền đặt cọc, trạng thái.</p>
</div>

<?= $this->element('Admin/search_bar', [
    'searchQuery' => $searchQuery,
    'placeholder' => 'ID, tên/SĐT khách, bàn, trạng thái, thời gian…',
]) ?>

<?php if ($reservations->count() === 0): ?>
    <p class="admin-empty-results"><?= $searchQuery !== '' ? 'Không có đặt bàn khớp tìm kiếm.' : 'Chưa có đặt bàn.' ?></p>
<?php else: ?>
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Khách hàng</th>
            <th>Bàn</th>
            <th>Thời gian</th>
            <th>Số người</th>
            <th>Trạng thái</th>
            <th>Tiền đặt cọc</th>
            <th>Thanh toán</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($reservations as $reservation): ?>
        <tr>
            <td><strong>#<?= h($reservation->reservation_id) ?></strong></td>
            <td>
                <?= h($reservation->customer->name ?? 'Khách vãng lai') ?><br>
                <small style="color: var(--bc-muted);"><?= h($reservation->customer->phone ?? '-') ?></small>
            </td>
            <td><strong>#<?= h($reservation->cafe_table?->table_number ?: '-') ?></strong></td>
            <td><?= h($reservation->reservation_time) ?></td>
            <td><?= h($reservation->number_of_people) ?> người</td>
            <td>
                <span class="status-badge status-<?= h($reservation->status) ?>">
                    <?php
                    $statusLabels = [
                        'pending' => 'Chờ xử lý',
                        'confirmed' => 'Đã xác nhận',
                        'completed' => 'Hoàn thành',
                        'cancelled' => 'Đã hủy',
                    ];
                    echo h($statusLabels[$reservation->status] ?? $reservation->status);
                    ?>
                </span>
            </td>
            <td>
                <strong style="color: var(--bc-gold);"><?= h(number_format((float)$reservation->deposit_amount, 0, '.', ',')) ?>₫</strong>
                <?php if ($reservation->paid_at): ?>
                    <br><small style="color: var(--bc-muted);">
                        <?= $reservation->deposit_status === 'paid' ? 'Đã xác nhận' : 'Khách báo CK' ?>:
                        <?= date('H:i d/m', strtotime((string)$reservation->paid_at)) ?>
                    </small>
                <?php endif; ?>
            </td>
            <td>
                <?php
                /*
                 * Hiển thị 3 trạng thái deposit cho admin:
                 *   unpaid   → khách chưa thanh toán  (nền đỏ — cần đôn đốc)
                 *   awaiting → khách báo đã CK, chờ admin verify  (nền xanh nhạt — cần thao tác)
                 *   paid     → admin đã xác nhận
                 *
                 * Đây là điểm khác biệt quan trọng: admin nhìn cột này biết booking nào
                 * cần kiểm tra app ngân hàng để xác nhận.
                 */
                $depositLabels = [
                    'unpaid'   => 'Chưa cọc',
                    'awaiting' => 'Khách báo đã CK',
                    'paid'     => 'Đã cọc',
                ];
                ?>
                <span class="status-badge status-deposit-<?= h($reservation->deposit_status) ?>">
                    <?= h($depositLabels[$reservation->deposit_status] ?? $reservation->deposit_status) ?>
                </span>
            </td>
            <td class="admin-row-actions">
                <?php
                /*
                 * Nút "Xác nhận cọc" hiện khi deposit chưa được admin verify:
                 *   - 'unpaid'   : khách CK ngoài luồng (ví dụ tiền mặt), admin xác nhận thủ công.
                 *   - 'awaiting' : khách đã bấm "Tôi đã chuyển khoản" → admin cần đối chiếu app bank.
                 * Chỉ ẩn khi đã 'paid' (đã xác nhận trước đó).
                 */
                ?>
                <?php if ($reservation->status !== 'cancelled' && $reservation->deposit_status !== 'paid'): ?>
                    <?= $this->Form->postLink('✅ Xác nhận cọc',
                        ['action' => 'confirmDeposit', $reservation->reservation_id],
                        ['confirm' => 'Đã kiểm tra app ngân hàng và xác nhận đã nhận tiền cọc?', 'class' => 'btn-confirm']) ?>
                <?php endif; ?>

                <?php if ($reservation->status === 'confirmed' || $reservation->status === 'pending'): ?>
                    <?= $this->Form->postLink('✔ Hoàn thành',
                        ['action' => 'complete', $reservation->reservation_id],
                        ['confirm' => 'Đánh dấu đơn này đã hoàn thành?', 'class' => 'btn-complete']) ?>
                <?php endif; ?>

                <?php if ($reservation->status !== 'completed' && $reservation->status !== 'cancelled'): ?>
                    <?= $this->Form->postLink('✖ Hủy',
                        ['action' => 'cancel', $reservation->reservation_id],
                        ['confirm' => 'Bạn có chắc muốn hủy đặt bàn này?', 'class' => 'btn-cancel']) ?>
                <?php endif; ?>

                <?= $this->Html->link('📝 Sửa', ['action' => 'edit', $reservation->reservation_id], ['class' => 'btn-edit']) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

    <?php if ($this->Paginator->total() > 1): ?>
    <nav class="admin-pagination" aria-label="Phân trang đặt bàn">
        <ul class="pagination">
            <?= $this->Paginator->first('« Đầu') ?>
            <?= $this->Paginator->prev('‹ Trước') ?>
            <?= $this->Paginator->numbers(['modulus' => 5]) ?>
            <?= $this->Paginator->next('Sau ›') ?>
            <?= $this->Paginator->last('Cuối »') ?>
        </ul>
    </nav>
    <?php endif; ?>
    <p class="admin-pagination-counter">
        <?= $this->Paginator->counter('Trang {{page}}/{{pages}} · tổng {{count}} đặt bàn') ?>
    </p>
<?php endif; ?>

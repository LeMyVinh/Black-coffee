<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 * @var \Cake\Orm\ResultSetInterface $schedules
 * @var array<int, array{label:string,class:string}> $statusMap
 */
$this->assign('title', 'Lịch sử chấm công');
?>

<section class="admin-panel employee-page">
    <div class="employee-page-header">
        <div>
            <p class="auth-eyebrow">Lịch sử</p>
            <h1>Lịch sử chấm công của <?= h($employee->name) ?></h1>
            <p>Xem lại thời gian check-in/out và trạng thái của từng ca bạn đã làm.</p>
        </div>
        <div class="page-actions">
            <?= $this->Html->link('Quay về trang nhân viên', ['action' => 'index'], ['class' => 'secondary-action']) ?>
        </div>
    </div>

    <?php if ($schedules->isEmpty()): ?>
        <p>Hiện chưa có bản ghi chấm công nào.</p>
    <?php else: ?>
        <table class="admin-table">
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
                <?php foreach ($schedules as $schedule): ?>
                    <?php $attendance = $schedule->attendance[0] ?? null; ?>
                    <?php $status = $statusMap[$schedule->schedule_id] ?? ['label' => 'Chưa chấm công', 'class' => 'status-missing']; ?>
                    <tr>
                        <td><?= h($schedule->work_date) ?></td>
                        <td><?= h($schedule->shift->shift_name) ?></td>
                        <td><?= h($attendance->check_in ?? 'Chưa') ?></td>
                        <td><?= h($attendance->check_out ?? 'Chưa') ?></td>
                        <td>
                            <span class="status-badge <?= h($status['class']) ?>">
                                <?= h($status['label']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

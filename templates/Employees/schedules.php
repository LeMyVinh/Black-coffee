<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 * @var \Cake\Orm\ResultSetInterface $schedules
 * @var array<int, array{label:string,class:string}> $statusMap
 */
$this->assign('title', 'Lịch làm của tôi');
?>

<section class="admin-panel employee-page">
    <div class="employee-page-header">
        <div>
            <p class="auth-eyebrow">Lịch làm</p>
            <h1>Lịch làm của <?= h($employee->name) ?></h1>
            <p>Kiểm tra ca làm đã được phân và trạng thái chấm công cho mỗi ca.</p>
        </div>
        <div class="page-actions">
            <?= $this->Html->link('Quay về trang nhân viên', ['action' => 'index'], ['class' => 'secondary-action']) ?>
        </div>
    </div>

    <?php if ($schedules->isEmpty()): ?>
        <p>Bạn chưa có ca nào được phân trong thời gian này.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ngày</th>
                    <th>Ca</th>
                    <th>Giờ</th>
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
                        <td><?= h($schedule->shift->start_time) ?> - <?= h($schedule->shift->end_time) ?></td>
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

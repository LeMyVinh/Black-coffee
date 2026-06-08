<?php $this->assign('title', 'Thêm chấm công'); ?>

<section class="admin-panel">
    <?= $this->Form->create($attendance, ['class' => 'admin-form']) ?>
    <?= $this->Form->control('employee_id', ['label' => 'Nhân viên', 'type' => 'select', 'options' => $employees, 'empty' => 'Chọn nhân viên']) ?>
    <?= $this->Form->control('schedule_id', ['label' => 'Lịch', 'type' => 'select', 'options' => $schedules, 'empty' => 'Chọn lịch']) ?>
    <?= $this->Form->control('check_in', ['label' => 'Check-in', 'type' => 'datetime']) ?>
    <?= $this->Form->control('check_out', ['label' => 'Check-out', 'type' => 'datetime']) ?>
    <?= $this->Form->control('status', ['label' => 'Trạng thái', 'type' => 'select', 'options' => ['present' => 'present', 'late' => 'late', 'absent' => 'absent'], 'empty' => 'Chọn trạng thái']) ?>
    <?= $this->Form->button('Lưu chấm công', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

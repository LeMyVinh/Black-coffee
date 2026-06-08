<?php $this->assign('title', 'Sửa phân ca'); ?>

<section class="admin-panel">
    <?= $this->Form->create($schedule, ['class' => 'admin-form']) ?>
    <?= $this->Form->control('employee_id', ['label' => 'Nhân viên', 'type' => 'select', 'options' => $employees, 'empty' => 'Chọn nhân viên', 'required' => true]) ?>
    <?= $this->Form->control('shift_id', ['label' => 'Ca', 'type' => 'select', 'options' => $shifts, 'empty' => 'Chọn ca', 'required' => true]) ?>
    <?= $this->Form->control('work_date', ['label' => 'Ngày làm', 'type' => 'date', 'required' => true]) ?>
    <?= $this->Form->button('Cập nhật', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

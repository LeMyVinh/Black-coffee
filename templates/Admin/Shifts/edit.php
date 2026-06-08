<?php
/**
 * Admin form for editing fixed shifts.
 *
 * Server-side rules reject custom shift names/times so QR attendance stays
 * aligned with the cafe's 06:00-22:00 operating model.
 */
$this->assign('title', 'Sửa ca');
$shiftOptions = array_combine(array_keys($fixedShifts), array_keys($fixedShifts));
?>

<section class="admin-panel">
    <?= $this->Form->create($shift, ['class' => 'admin-form']) ?>
    <?= $this->Form->control('shift_name', ['label' => 'Tên ca', 'type' => 'select', 'options' => $shiftOptions, 'required' => true]) ?>
    <?= $this->Form->control('start_time', ['label' => 'Giờ bắt đầu', 'type' => 'time', 'required' => true]) ?>
    <?= $this->Form->control('end_time', ['label' => 'Giờ kết thúc', 'type' => 'time', 'required' => true]) ?>
    <?= $this->Form->button('Cập nhật', ['class' => 'auth-submit']) ?>
    <?= $this->Form->end() ?>
</section>

<script>
const fixedShifts = <?= json_encode($fixedShifts) ?>;
const shiftName = document.querySelector('[name="shift_name"]');
const startTime = document.querySelector('[name="start_time"]');
const endTime = document.querySelector('[name="end_time"]');

shiftName?.addEventListener('change', () => {
    const shift = fixedShifts[shiftName.value];
    if (!shift) {
        return;
    }
    startTime.value = shift[0];
    endTime.value = shift[1];
});
</script>

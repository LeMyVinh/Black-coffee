<?php
/**
 * Admin form for creating one of Black Coffee's fixed shifts.
 *
 * The model still enforces the fixed times server-side; the small data map here
 * only helps admins fill the matching start/end values faster.
 */
$this->assign('title', 'Tạo ca');
$shiftOptions = array_combine(array_keys($fixedShifts), array_keys($fixedShifts));
?>

<section class="admin-panel">
    <?= $this->Form->create($shift, ['class' => 'admin-form']) ?>
    <?= $this->Form->control('shift_name', ['label' => 'Tên ca', 'type' => 'select', 'options' => $shiftOptions, 'empty' => 'Chọn ca', 'required' => true]) ?>
    <?= $this->Form->control('start_time', ['label' => 'Giờ bắt đầu', 'type' => 'time', 'required' => true]) ?>
    <?= $this->Form->control('end_time', ['label' => 'Giờ kết thúc', 'type' => 'time', 'required' => true]) ?>
    <?= $this->Form->button('Lưu ca', ['class' => 'auth-submit']) ?>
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

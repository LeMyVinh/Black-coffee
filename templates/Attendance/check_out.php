<?php
/**
 * Customer-facing Attendance Check-OUT UI.
 *
 * Re-use template check_in.php nguyên xi: cả 2 action render cùng UI scanner,
 * Form->create() lấy URL dựa vào $formAction set theo $isCheckIn.
 *
 * Tradeoff: include file thay vì tạo element giúp giữ DRY mà không phải refactor
 * thêm 1 file element trung gian. CakePHP cho phép include qua $this->element()
 * nhưng template-include cũng OK trong scope đồ án.
 *
 * @var \App\View\AppView $this
 * @var string $token
 */

include __DIR__ . DIRECTORY_SEPARATOR . 'check_in.php';

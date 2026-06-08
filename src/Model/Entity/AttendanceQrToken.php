<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * AttendanceQrToken
 *
 * Thêm field used_at (spec §6 — one-time-use).
 *   NULL  → chưa dùng. Token còn hiệu lực nếu chưa hết expires_at.
 *   != NULL → đã dùng. Mọi nỗ lực check-in tiếp theo bị reject.
 */
class AttendanceQrToken extends Entity
{
    protected array $_accessible = [
        'token' => true,
        'shift_id' => true,
        'work_date' => true,
        'expires_at' => true,
        'used_at' => true,
        'created_by' => true,
        'created_at' => true,
        'shift' => true,
        'creator' => true,
    ];
}

<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Attendance extends Entity
{
    protected array $_accessible = [
        'employee_id' => true,
        'schedule_id' => true,
        'check_in' => true,
        'check_out' => true,
        'status' => true,
        'employee' => true,
        'schedule' => true,
    ];
}

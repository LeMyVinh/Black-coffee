<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Schedule extends Entity
{
    protected array $_accessible = [
        'employee_id' => true,
        'shift_id' => true,
        'work_date' => true,
        'employee' => true,
        'shift' => true,
    ];
}

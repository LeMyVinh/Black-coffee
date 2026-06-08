<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Shift extends Entity
{
    protected array $_accessible = [
        'shift_name' => true,
        'start_time' => true,
        'end_time' => true,
    ];
}

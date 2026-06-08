<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class CafeTable extends Entity
{
    protected array $_accessible = [
        'table_number' => true,
        'capacity' => true,
        'status' => true,
    ];
}

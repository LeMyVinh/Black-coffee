<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Employee extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'name' => true,
        'phone' => true,
        'position' => true,
        'image' => true,
        'created_at' => true,
        'user' => true,
    ];
}

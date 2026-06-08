<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Customer extends Entity
{
    protected array $_accessible = [
        'name' => true,
        'phone' => true,
        'image' => true,
        'created_at' => true,
    ];
}

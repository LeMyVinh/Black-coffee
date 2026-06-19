<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Review extends Entity
{
    protected array $_accessible = [
        'customer_id' => true,
        'product_id' => true,
        'content' => true,
        'rating' => true,
        'created_at' => true,
        'is_visible' => true,
        'customer' => true,
        'product' => true,
    ];
}

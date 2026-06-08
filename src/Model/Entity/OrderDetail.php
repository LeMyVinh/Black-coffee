<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class OrderDetail extends Entity
{
    /**
     * Fields accepted from the checkout payload.
     *
     * The `note` column stores customer preparation notes per line item, such as
     * less sugar or no ice, without changing the base product record.
     */
    protected array $_accessible = [
        'order_id' => true,
        'product_id' => true,
        'quantity' => true,
        'price' => true,
        'note' => true,
    ];
}

<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Order extends Entity
{
    protected array $_accessible = [
        'customer_id' => true,
        'reservation_id' => true,
        'order_date' => true,
        'total_amount' => true,
        'status' => true,
        'payment_status' => true,
        'paid_at' => true,
        'customer' => true,
        'reservation' => true,
        'order_details' => true,
    ];
}

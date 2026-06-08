<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Reservation extends Entity
{
    protected array $_accessible = [
        'customer_id' => true,
        'table_id' => true,
        'reservation_time' => true,
        'number_of_people' => true,
        'status' => true,
        'deposit_amount' => true,
        'deposit_status' => true,
        'paid_at' => true,
        'customer' => true,
        'cafe_table' => true,
    ];
}

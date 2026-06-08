<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Product extends Entity
{
    /**
     * Fields that can be mass-assigned from form data.
     *
     * `is_available` is used by the customer ordering flow so staff can keep an
     * item on the menu while temporarily blocking new orders for it.
     */
    protected array $_accessible = [
        'name' => true,
        'category' => true,
        'price' => true,
        'description' => true,
        'image' => true,
        'is_available' => true,
    ];
}

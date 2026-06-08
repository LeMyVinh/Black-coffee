<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Request extends Entity
{
    /**
     * Fields accepted from employee and customer request forms.
     *
     * Employee requests keep `employee_id`; customer-facing requests keep
     * `customer_id`. Both share subject/message/status so admins have one queue.
     */
    protected array $_accessible = [
        'employee_id' => true,
        'customer_id' => true,
        'type' => true,
        'subject' => true,
        'message' => true,
        'status' => true,
        'created_at' => true,
        'employee' => true,
        'customer' => true,
    ];
}

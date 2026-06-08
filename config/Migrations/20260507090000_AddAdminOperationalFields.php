<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddAdminOperationalFields extends BaseMigration
{
    public function change(): void
    {
        $this->table('orders')
            ->addColumn('status', 'string', [
                'default' => 'pending',
                'limit' => 20,
                'null' => false,
            ])
            ->addColumn('payment_status', 'string', [
                'default' => 'unpaid',
                'limit' => 20,
                'null' => false,
            ])
            ->addColumn('paid_at', 'datetime', [
                'default' => null,
                'null' => true,
            ])
            ->update();

        $this->table('reservations')
            ->addColumn('deposit_amount', 'decimal', [
                'default' => 0,
                'null' => false,
                'precision' => 10,
                'scale' => 2,
            ])
            ->addColumn('deposit_status', 'string', [
                'default' => 'unpaid',
                'limit' => 20,
                'null' => false,
            ])
            ->update();

        $this->table('reviews')
            ->addColumn('is_visible', 'boolean', [
                'default' => true,
                'null' => false,
            ])
            ->update();
    }
}

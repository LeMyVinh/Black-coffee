<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class LinkUsersToCustomers extends BaseMigration
{
    public function change(): void
    {
        $this->table('users')
            ->addColumn('customer_id', 'integer', [
                'default' => null,
                'null' => true,
            ])
            ->addIndex(['customer_id'], [
                'name' => 'users_customer_id_idx',
            ])
            ->addIndex(['customer_id'], [
                'name' => 'users_customer_id_unique',
                'unique' => true,
            ])
            ->addForeignKey('customer_id', 'customers', 'customer_id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
            ])
            ->update();
    }
}

<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddCustomerFacingFields extends BaseMigration
{
    /**
     * Adds the columns and indexes needed by the public customer flow.
     *
     * - `products.is_available` lets staff temporarily hide a product from ordering.
     * - `order_details.note` stores per-item preparation notes.
     * - `requests.customer_id` lets customer support requests live beside staff requests.
     * - The unique reservation index prevents two simultaneous requests from booking
     *   the same table at exactly the same time.
     */
    public function change(): void
    {
        $this->table('products')
            ->addColumn('is_available', 'boolean', [
                'default' => true,
                'null' => false,
            ])
            ->update();

        $this->table('order_details')
            ->addColumn('note', 'string', [
                'default' => null,
                'limit' => 255,
                'null' => true,
            ])
            ->update();

        $this->table('customers')
            ->addIndex(['phone'], [
                'name' => 'customers_phone_unique',
                'unique' => true,
            ])
            ->update();

        $this->table('requests')
            ->addColumn('customer_id', 'integer', [
                'default' => null,
                'null' => true,
            ])
            ->addIndex(['customer_id'])
            ->addForeignKey('customer_id', 'customers', 'customer_id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
            ])
            ->update();

        $this->table('cafe_tables')
            ->insert([
                ['table_number' => 1, 'capacity' => 2, 'status' => 'available'],
                ['table_number' => 2, 'capacity' => 2, 'status' => 'available'],
                ['table_number' => 3, 'capacity' => 4, 'status' => 'available'],
                ['table_number' => 4, 'capacity' => 4, 'status' => 'available'],
                ['table_number' => 5, 'capacity' => 6, 'status' => 'available'],
                ['table_number' => 6, 'capacity' => 8, 'status' => 'available'],
            ])
            ->saveData();

        $this->table('reservations')
            ->addIndex(['table_id', 'reservation_time'], [
                'name' => 'reservations_table_time_unique',
                'unique' => true,
            ])
            ->update();
    }
}

<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddPaidAtToReservations extends BaseMigration
{
    /**
     * Adds paid_at column to reservations table for tracking payment time.
     */
    public function change(): void
    {
        $this->table('reservations')
            ->addColumn('paid_at', 'datetime', [
                'default' => null,
                'null' => true,
            ])
            ->update();
    }
}
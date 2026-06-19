<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddPositionToCafeTables extends BaseMigration
{
    public function change(): void
    {
        $this->table('cafe_tables')
            ->addColumn('pos_x', 'integer', [
                'null' => true,
                'default' => null,
            ])
            ->addColumn('pos_y', 'integer', [
                'null' => true,
                'default' => null,
            ])
            ->update();
    }
}

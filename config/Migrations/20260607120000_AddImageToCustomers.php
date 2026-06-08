<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddImageToCustomers extends BaseMigration
{
    public function change(): void
    {
        $this->table('customers')
            ->addColumn('image', 'string', [
                'default' => null,
                'limit' => 255,
                'null' => true,
            ])
            ->update();
    }
}

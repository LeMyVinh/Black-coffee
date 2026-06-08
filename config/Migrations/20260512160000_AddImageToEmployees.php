<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddImageToEmployees extends BaseMigration
{
    public function change(): void
    {
        $table = $this->table('employees');
        $table->addColumn('image', 'string', [
            'default' => null,
            'limit' => 512,
            'null' => true,
        ]);
        $table->update();
    }
}

<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddRequestSubjectMessage extends BaseMigration
{
    public function change(): void
    {
        $this->table('requests')
            ->addColumn('subject', 'string', [
                'default' => null,
                'limit' => 255,
                'null' => false,
            ])
            ->addColumn('message', 'text', [
                'default' => null,
                'null' => false,
            ])
            ->update();
    }
}

<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateAttendanceQrTokens extends BaseMigration
{
    public function change(): void
    {
        $table = $this->table('attendance_qr_tokens', ['id' => 'qr_token_id']);
        $table
            ->addColumn('token', 'string', [
                'limit' => 64,
                'null' => false,
            ])
            ->addColumn('shift_id', 'integer', [
                'null' => false,
            ])
            ->addColumn('work_date', 'date', [
                'null' => false,
            ])
            ->addColumn('expires_at', 'datetime', [
                'null' => false,
            ])
            ->addColumn('created_by', 'integer', [
                'null' => true,
            ])
            ->addColumn('created_at', 'datetime', [
                'default' => 'CURRENT_TIMESTAMP',
                'null' => false,
            ])
            ->addIndex(['token'], ['unique' => true])
            ->addIndex(['shift_id', 'work_date'])
            ->addForeignKey('shift_id', 'shifts', 'shift_id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->addForeignKey('created_by', 'users', 'user_id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
            ])
            ->create();
    }
}

<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class EnforceFixedCafeShifts extends BaseMigration
{
    /**
     * Normalizes the shift table to Black Coffee's three fixed operating shifts.
     *
     * Existing schedule foreign keys keep working because shift ids 1 and 2 are
     * updated in place; shift id 3 is inserted for the evening shift when needed.
     */
    public function up(): void
    {
        $this->execute("
            INSERT INTO shifts (shift_id, shift_name, start_time, end_time)
            VALUES (1, 'Ca sáng', '06:00:00', '12:00:00')
            ON DUPLICATE KEY UPDATE
                shift_name = VALUES(shift_name),
                start_time = VALUES(start_time),
                end_time = VALUES(end_time)
        ");
        $this->execute("
            INSERT INTO shifts (shift_id, shift_name, start_time, end_time)
            VALUES (2, 'Ca chiều', '12:00:00', '18:00:00')
            ON DUPLICATE KEY UPDATE
                shift_name = VALUES(shift_name),
                start_time = VALUES(start_time),
                end_time = VALUES(end_time)
        ");
        $this->execute("
            INSERT INTO shifts (shift_id, shift_name, start_time, end_time)
            VALUES (3, 'Ca tối', '18:00:00', '22:00:00')
            ON DUPLICATE KEY UPDATE
                shift_name = VALUES(shift_name),
                start_time = VALUES(start_time),
                end_time = VALUES(end_time)
        ");
    }

    /**
     * Leaves fixed shifts in place on rollback to avoid breaking schedules.
     */
    public function down(): void
    {
    }
}

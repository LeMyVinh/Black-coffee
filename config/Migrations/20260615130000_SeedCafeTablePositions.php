<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class SeedCafeTablePositions extends BaseMigration
{
    /**
     * Inserts sensible default absolute positions (pixels) for cafe tables so the
     * floorplan renders without manual setup. Adjust coordinates to match your
     * actual floor background image if any.
     */
    public function up(): void
    {
        // Adjust these coordinates to match your floor background.
        $this->execute("UPDATE cafe_tables SET pos_x = 120, pos_y = 80 WHERE table_number = 1");
        $this->execute("UPDATE cafe_tables SET pos_x = 300, pos_y = 80 WHERE table_number = 2");
        $this->execute("UPDATE cafe_tables SET pos_x = 120, pos_y = 200 WHERE table_number = 3");
        $this->execute("UPDATE cafe_tables SET pos_x = 300, pos_y = 200 WHERE table_number = 4");
        $this->execute("UPDATE cafe_tables SET pos_x = 480, pos_y = 200 WHERE table_number = 5");
        $this->execute("UPDATE cafe_tables SET pos_x = 660, pos_y = 200 WHERE table_number = 6");
    }

    public function down(): void
    {
        $this->execute("UPDATE cafe_tables SET pos_x = NULL, pos_y = NULL WHERE table_number IN (1,2,3,4,5,6)");
    }
}

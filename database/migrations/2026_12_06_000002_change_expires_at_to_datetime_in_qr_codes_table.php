<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Elimina el atributo implícito DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
     * que MySQL/MariaDB asigna al primer campo TIMESTAMP NOT NULL (expires_at),
     * convirtiendo expires_at y last_scanned_at a DATETIME.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `qr_codes` MODIFY `expires_at` DATETIME NOT NULL, MODIFY `last_scanned_at` DATETIME NULL DEFAULT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `qr_codes` MODIFY `expires_at` TIMESTAMP NULL DEFAULT NULL, MODIFY `last_scanned_at` TIMESTAMP NULL DEFAULT NULL');
        }
    }
};

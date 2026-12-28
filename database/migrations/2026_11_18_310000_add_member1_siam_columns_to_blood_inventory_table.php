<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member 1 (Siam) — adds the columns Feature R7 (FEFO Inventory) needs
 * to the SHARED `blood_inventory` table created by Rifaat.
 *
 * Member 1's migration already created: bag_serial_number, blood_group,
 * component_type, volume_ml, collection_date, expiry_date,
 * storage_location, status, hospital_name.
 *
 * Member 1 adds: donor_id, reserved_for_request_id, issued_at,
 * issued_to_request_id — used by the FEFO reserve / issue / release
 * workflow in InventoryService.
 *
 * Foreign keys are added conditionally (only if the referenced tables
 * exist) so this migration works whether Reehay's
 * blood_requests table has been migrated yet or not.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blood_inventory', function (Blueprint $table) {
            if (! Schema::hasColumn('blood_inventory', 'donor_id')) {
                $table->unsignedBigInteger('donor_id')->nullable()->after('hospital_name');
            }
            if (! Schema::hasColumn('blood_inventory', 'reserved_for_request_id')) {
                $table->unsignedBigInteger('reserved_for_request_id')->nullable()->after('status');
            }
            if (! Schema::hasColumn('blood_inventory', 'issued_at')) {
                $table->timestamp('issued_at')->nullable()->after('reserved_for_request_id');
            }
            if (! Schema::hasColumn('blood_inventory', 'issued_to_request_id')) {
                $table->unsignedBigInteger('issued_to_request_id')->nullable()->after('issued_at');
            }
        });

        // Add foreign keys only if the referenced tables already exist.
        // This makes the migration robust to ordering differences across team members.
        if (Schema::hasTable('users') && ! $this->hasFk('blood_inventory', 'blood_inventory_donor_id_foreign')) {
            Schema::table('blood_inventory', function (Blueprint $table) {
                $table->foreign('donor_id')->references('id')->on('users')->nullOnDelete();
            });
        }
        if (Schema::hasTable('blood_requests')) {
            if (! $this->hasFk('blood_inventory', 'blood_inventory_reserved_for_request_id_foreign')) {
                Schema::table('blood_inventory', function (Blueprint $table) {
                    $table->foreign('reserved_for_request_id')->references('id')->on('blood_requests')->nullOnDelete();
                });
            }
            if (! $this->hasFk('blood_inventory', 'blood_inventory_issued_to_request_id_foreign')) {
                Schema::table('blood_inventory', function (Blueprint $table) {
                    $table->foreign('issued_to_request_id')->references('id')->on('blood_requests')->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::table('blood_inventory', function (Blueprint $table) {
            if ($this->hasFk('blood_inventory', 'blood_inventory_issued_to_request_id_foreign')) {
                $table->dropForeign('blood_inventory_issued_to_request_id_foreign');
            }
            if ($this->hasFk('blood_inventory', 'blood_inventory_reserved_for_request_id_foreign')) {
                $table->dropForeign('blood_inventory_reserved_for_request_id_foreign');
            }
            if ($this->hasFk('blood_inventory', 'blood_inventory_donor_id_foreign')) {
                $table->dropForeign('blood_inventory_donor_id_foreign');
            }
            if (Schema::hasColumn('blood_inventory', 'issued_to_request_id')) {
                $table->dropColumn('issued_to_request_id');
            }
            if (Schema::hasColumn('blood_inventory', 'issued_at')) {
                $table->dropColumn('issued_at');
            }
            if (Schema::hasColumn('blood_inventory', 'reserved_for_request_id')) {
                $table->dropColumn('reserved_for_request_id');
            }
            if (Schema::hasColumn('blood_inventory', 'donor_id')) {
                $table->dropColumn('donor_id');
            }
        });
    }

    private function hasFk(string $table, string $key): bool
    {
        $conn = Schema::getConnection();
        // SQLite has no information_schema; under RefreshDatabase the tables are
        // migrated fresh each test, so no foreign key pre-exists. Returning false
        // lets the FK-adding logic run normally.
        if ($conn->getDriverName() === 'sqlite') {
            return false;
        }
        $db = $conn->getDatabaseName();
        $rows = $conn->select(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL",
            [$db, $table, $key]
        );
        return count($rows) > 0;
    }
};

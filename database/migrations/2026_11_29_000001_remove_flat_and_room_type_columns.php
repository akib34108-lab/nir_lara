
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('floor_flats', 'flat_type')) {
            Schema::table('floor_flats', function (Blueprint $table) {
                $table->dropColumn('flat_type');
            });
        }

        if (Schema::hasColumn('floor_flat_rooms', 'room_type')) {

            // Find the actual foreign key name
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'floor_flat_rooms'
                AND COLUMN_NAME = 'flat_id'
                AND REFERENCED_TABLE_NAME = 'floor_flats'
            ");

            // Drop foreign key first
            foreach ($foreignKeys as $foreignKey) {
                Schema::table('floor_flat_rooms', function (Blueprint $table) use ($foreignKey) {
                    $table->dropForeign($foreignKey->CONSTRAINT_NAME);
                });
            }

            // Drop composite index
            $indexExists = DB::select("
                SHOW INDEX FROM floor_flat_rooms
                WHERE Key_name = 'floor_flat_rooms_flat_id_room_type_index'
            ");

            if (!empty($indexExists)) {
                Schema::table('floor_flat_rooms', function (Blueprint $table) {
                    $table->dropIndex('floor_flat_rooms_flat_id_room_type_index');
                });
            }

            // Drop room_type column
            Schema::table('floor_flat_rooms', function (Blueprint $table) {
                $table->dropColumn('room_type');
            });

            // Recreate flat_id foreign key
            Schema::table('floor_flat_rooms', function (Blueprint $table) {
                $table->foreign('flat_id')
                    ->references('id')
                    ->on('floor_flats')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('floor_flats', 'flat_type')) {
            Schema::table('floor_flats', function (Blueprint $table) {
                $table->string('flat_type', 32)->nullable();
            });
        }

        if (!Schema::hasColumn('floor_flat_rooms', 'room_type')) {
            Schema::table('floor_flat_rooms', function (Blueprint $table) {
                $table->string('room_type', 32)->nullable();
            });

            Schema::table('floor_flat_rooms', function (Blueprint $table) {
                $table->index(['flat_id', 'room_type']);
            });
        }
    }
};

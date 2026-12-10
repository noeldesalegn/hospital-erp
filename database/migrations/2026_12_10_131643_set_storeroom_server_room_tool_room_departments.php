<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $targets = [
            'Storeroom'   => 'STORE',
            'Server Room' => 'SERVER',
            'Tool Room'   => 'TOOL',
        ];

        $ids = [];
        foreach ($targets as $name => $code) {
            $existing = \Illuminate\Support\Facades\DB::table('departments')->where('name', $name)->first();
            if ($existing) {
                $ids[] = $existing->id;
            } else {
                $ids[] = \Illuminate\Support\Facades\DB::table('departments')->insertGetId([
                    'name'       => $name,
                    'code'       => $code,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $defaultId = $ids[0];
        $dbName = \Illuminate\Support\Facades\DB::getDatabaseName();

        // Find every foreign key column in this database pointing to departments.id
        $references = \Illuminate\Support\Facades\DB::select("
            SELECT TABLE_NAME, COLUMN_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = ?
              AND REFERENCED_TABLE_NAME = 'departments'
              AND REFERENCED_COLUMN_NAME = 'id'
        ", [$dbName]);

        foreach ($references as $ref) {
            \Illuminate\Support\Facades\DB::table($ref->TABLE_NAME)
                ->whereNotIn($ref->COLUMN_NAME, $ids)
                ->update([$ref->COLUMN_NAME => $defaultId]);
        }

        \Illuminate\Support\Facades\DB::table('departments')
            ->whereNotIn('id', $ids)
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};

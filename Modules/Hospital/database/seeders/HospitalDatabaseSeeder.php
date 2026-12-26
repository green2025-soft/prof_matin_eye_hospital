<?php

namespace Modules\Hospital\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Tenant;
use RuntimeException;

class HospitalDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! Tenant::checkCurrent()) {
            throw new RuntimeException('Hospital catalog seeding requires a current tenant.');
        }

        $connection = DB::connection('tenant');
        $connection->transaction(function () use ($connection): void {
            $tables = ['investigation_categories', 'operation_categories', 'investigations', 'operations'];

            // The snapshot uses fixed category IDs and belongs only in an empty catalog.
            foreach ($tables as $table) {
                if ($connection->table($table)->exists()) {
                    return;
                }
            }

            $path = module_path('Hospital', 'database/data/catalog.json');
            $catalog = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

            foreach ($tables as $table) {
                $connection->table($table)->insert($catalog[$table]);
            }
        });
    }
}

<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Restores the exact exported local MySQL snapshot (database/seeders/local_snapshot.json)
     * so Render has the exact same stores, cover photos, logos, products, orders, and resellers
     * as localhost. Guarded by local_snapshot_version so it only applies once per snapshot version.
     */
    public function run(): void
    {
        $snapshotPath = database_path('seeders/local_snapshot.json');
        if (!is_file($snapshotPath)) {
            $this->command?->warn('Snapshot file not found: ' . $snapshotPath);
            return;
        }

        $snapshot = json_decode((string) file_get_contents($snapshotPath), true);
        if (!is_array($snapshot) || empty($snapshot['tables'])) {
            $this->command?->warn('Invalid snapshot JSON.');
            return;
        }

        $version = (string) ($snapshot['version'] ?? 'v1');
        $force   = filter_var(env('SYNC_LOCAL_SNAPSHOT', false), FILTER_VALIDATE_BOOLEAN);

        if (!$force && Schema::hasTable('platform_settings')) {
            $applied = PlatformSetting::where('setting_key', 'local_snapshot_version')->value('setting_value');
            if ($applied === $version) {
                $this->command?->info('Local snapshot ' . $version . ' already applied; skipping.');
                return;
            }
        }

        $driver = DB::getDriverName();
        Schema::disableForeignKeyConstraints();

        try {
            // Clear tables in reverse order first, then insert in dependency order
            $tableNames = array_keys($snapshot['tables']);
            foreach (array_reverse($tableNames) as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }

            foreach ($snapshot['tables'] as $table => $rows) {
                if (!Schema::hasTable($table) || empty($rows)) {
                    continue;
                }

                $validCols = array_flip(Schema::getColumnListing($table));
                $filtered  = [];
                foreach ($rows as $row) {
                    $clean = array_intersect_key($row, $validCols);
                    if (!empty($clean)) {
                        $filtered[] = $clean;
                    }
                }

                foreach (array_chunk($filtered, 50) as $chunk) {
                    DB::table($table)->insert($chunk);
                }

                // Reset auto-increment sequence on PostgreSQL after explicit ID inserts
                if ($driver === 'pgsql' && isset($validCols['id'])) {
                    DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), true)");
                }
            }

            if (Schema::hasTable('platform_settings')) {
                PlatformSetting::updateOrCreate(
                    ['setting_key' => 'local_snapshot_version'],
                    ['setting_value' => $version]
                );
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->command?->info('Applied local database snapshot ' . $version . ' successfully.');
    }
}

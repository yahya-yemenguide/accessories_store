<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerifyDarSchema extends Command
{
    protected $signature = 'dar:check-schema';
    protected $description = 'Verify the 70 expected Dar Al-Kurdi database tables, columns, foreign keys and indexes (read-only)';

    public function handle(): int
    {
        $path = database_path('dar_schema_manifest.json');
        if (!is_file($path)) {
            $this->error('Missing schema manifest.');
            return self::FAILURE;
        }
        $manifest = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $errors = [];
        foreach ($manifest as $table => $expected) {
            if (!Schema::hasTable($table)) {
                $errors[] = "Missing table: {$table}";
                continue;
            }
            $actual = Schema::getColumnListing($table);
            foreach (array_diff($expected['columns'], $actual) as $column) {
                $errors[] = "Missing column: {$table}.{$column}";
            }
            $foreign = Schema::getForeignKeys($table);
            foreach ($expected['foreign_keys'] as $fk) {
                $found = collect($foreign)->contains(fn ($actual) =>
                    $actual['columns'] === [$fk['column']] && $actual['foreign_table'] === $fk['table'] && $actual['foreign_columns'] === ['id']
                );
                if (!$found) $errors[] = "Missing foreign key: {$table}.{$fk['column']} -> {$fk['table']}.id";
            }
            $indexes = Schema::getIndexes($table);
            foreach ($expected['indexes'] as $index) {
                $found = collect($indexes)->contains(fn ($actual) =>
                    $actual['columns'] === $index['columns'] && ($index['type'] !== 'unique' || $actual['unique'])
                );
                if (!$found) $errors[] = "Missing index: {$table}.".implode(',', $index['columns']);
            }
        }
        if (!$errors && !DB::table('status_groups')->where('code','orders')->exists()) {
            $errors[] = 'Foundation reference data not seeded. Run the foundation seeder.';
        }
        foreach ($errors as $error) $this->error($error);
        if ($errors) return self::FAILURE;
        $this->info('OK: 70 expected tables, required columns, indexes and foreign keys verified.');
        $this->info('Schema check only; business workflows and hosting compatibility require separate tests.');
        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Saytni bir bazadan boshqasiga o'tkazish (MySQL va PostgreSQL):
 *  1. php artisan down
 *  2. php artisan db:copy mysql pgsql
 *  3. ildizdagi .env faylida SITE_DB=pgsql, keyin docker compose up -d --wait app
 */
class CopyDatabase extends Command
{
    protected $signature = 'db:copy {from : Manba ulanish} {to : Maqsad ulanish, undagi jadvallar qayta yaratiladi} {--force : Tasdiq so\'ramaslik}';

    protected $description = "Hamma ma'lumotni bir bazadan boshqasiga ko'chiradi va solishtiradi";

    /** Ko'chirilmaydi: migrations maqsadda o'zi to'ladi, kesh qayta yig'iladi. */
    private const SKIP = ['migrations', 'cache', 'cache_locks'];

    public function handle(): int
    {
        [$from, $to] = [$this->argument('from'), $this->argument('to')];

        if ($from === $to || $to === config('database.default')) {
            $this->error("Maqsad sayt ishlab turgan bazadan boshqa bo'lishi kerak.");

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("{$to} bazasidagi hamma jadval o'chirilib, {$from} bazasidan qayta to'ldiriladi. Davom etaymi?")) {
            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--database' => $to, '--force' => true]);

        [$source, $target] = [DB::connection($from), DB::connection($to)];
        $tables = $this->tables($source);

        if ($missing = $this->differences($source, $target, $tables)) {
            $this->error('Bazalar tuzilishi har xil: '.implode(', ', $missing));

            return self::FAILURE;
        }

        $target->transaction(function () use ($source, $target, $tables) {
            // Migratsiya yozgan qatorlar bo'lsa, manbadagisi bilan almashadi.
            foreach (array_reverse($tables) as $table) {
                $target->table($table)->delete();
            }
            foreach ($tables as $table) {
                $booleans = $this->booleans($target, $table);
                foreach ($source->table($table)->orderBy($this->key($source, $table))->lazy(500)->chunk(200) as $rows) {
                    $target->table($table)->insert($rows->map(fn (object $row) => $this->cast((array) $row, $booleans))->values()->all());
                }
            }
        });

        if ($target->getDriverName() === 'pgsql') {
            $this->moveSequences($target, $tables);
        }

        $wrong = array_filter($tables, function (string $table) use ($source, $target) {
            $same = $this->fingerprint($source, $table) === $this->fingerprint($target, $table);
            $this->line(sprintf('%s %s: %d', $same ? '✓' : '✗', $table, $target->table($table)->count()));

            return ! $same;
        });

        if ($wrong) {
            $this->error('Mos kelmagan jadvallar: '.implode(', ', $wrong));

            return self::FAILURE;
        }
        $this->info("{$from} bazasidagi hamma ma'lumot {$to} bazasiga aynan ko'chdi.");

        return self::SUCCESS;
    }

    /** Ota jadval har doim o'ziga bog'langan jadvaldan oldin turadi. @return list<string> */
    private function tables(Connection $db): array
    {
        $schema = $db->getSchemaBuilder();
        $left = [];
        foreach ($schema->getTableListing($schema->getCurrentSchemaListing(), false) as $table) {
            if (! in_array($table, self::SKIP, true)) {
                $left[$table] = array_diff(array_column($schema->getForeignKeys($table), 'foreign_table'), [$table]);
            }
        }

        $sorted = [];
        while ($left) {
            $free = array_keys(array_filter($left, fn (array $parents) => array_diff($parents, $sorted) === []));
            if ($free === []) {
                throw new \RuntimeException('Jadvallar aylana bog\'langan: '.implode(', ', array_keys($left)));
            }
            sort($free);
            $sorted = [...$sorted, ...$free];
            $left = array_diff_key($left, array_flip($free));
        }

        return $sorted;
    }

    /** @param list<string> $tables @return list<string> */
    private function differences(Connection $source, Connection $target, array $tables): array
    {
        $columns = fn (Connection $db, string $table) => collect($db->getSchemaBuilder()->getColumnListing($table))->sort()->values()->all();

        return [
            ...array_diff($this->tables($target), $tables),
            ...array_filter($tables, fn (string $table) => $columns($source, $table) !== $columns($target, $table)),
        ];
    }

    private function key(Connection $db, string $table): string
    {
        $primary = collect($db->getSchemaBuilder()->getIndexes($table))->firstWhere('primary', true);

        return $primary['columns'][0] ?? throw new \RuntimeException("{$table} jadvalida birlamchi kalit yo'q");
    }

    /** @return list<string> */
    private function booleans(Connection $db, string $table): array
    {
        return collect($db->getSchemaBuilder()->getColumns($table))
            ->filter(fn (array $column) => in_array($column['type'], ['boolean', 'tinyint(1)'], true))
            ->pluck('name')
            ->all();
    }

    private function cast(array $row, array $booleans): array
    {
        foreach ($booleans as $column) {
            $row[$column] = $row[$column] === null ? null : (bool) $row[$column];
        }

        return $row;
    }

    /** Aniq ID bilan yozilgandan keyin PostgreSQL hisoblagichi o'zi siljimaydi. */
    private function moveSequences(Connection $db, array $tables): void
    {
        foreach ($tables as $table) {
            foreach ($db->getSchemaBuilder()->getColumns($table) as $column) {
                if ($column['auto_increment']) {
                    $db->statement(
                        "select setval(pg_get_serial_sequence(?, ?), coalesce(max({$column['name']}), 1), max({$column['name']}) is not null) from \"{$table}\"",
                        ["\"{$table}\"", $column['name']],
                    );
                }
            }
        }
    }

    /** Qatorlarning baza turiga bog'liq bo'lmagan izi: mantiqiy qiymat va JSON bir xil ko'rinishga keltiriladi. */
    private function fingerprint(Connection $db, string $table): string
    {
        $booleans = $this->booleans($db, $table);
        $json = collect($db->getSchemaBuilder()->getColumns($table))
            ->filter(fn (array $column) => in_array($column['type_name'], ['json', 'jsonb'], true))
            ->pluck('name')
            ->all();
        $rows = [];

        foreach ($db->table($table)->orderBy($this->key($db, $table))->lazy(500) as $row) {
            $row = $this->cast((array) $row, $booleans);
            foreach ($json as $column) {
                $row[$column] = $row[$column] === null ? null : json_decode($row[$column], true);
                is_array($row[$column]) && ksort($row[$column]);
            }
            ksort($row);
            $rows[] = md5(serialize($row));
        }
        // Matnli kalitlar har bazada boshqacha tartiblanadi.
        sort($rows);

        return md5(implode($rows));
    }
}

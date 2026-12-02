<?php

/**
 * Marks migrations as "already run" when their schema changes are already in the database.
 *
 * Usage (from the project root):
 *   php scripts/mark-applied-migrations.php                      # dry run, shows a report only
 *   php scripts/mark-applied-migrations.php --apply              # records APPLIED migrations
 *   php scripts/mark-applied-migrations.php --apply --include-unknown
 *
 * Status of each pending migration:
 *   APPLIED  every table / column it creates or adds already exists  -> safe to mark
 *   MISSING  at least one table / column it creates or adds is absent -> never marked, must really run
 *   UNKNOWN  no table / column evidence (enum changes, data inserts, renames...) -> marked only with
 *            --include-unknown, and only if no earlier migration is MISSING
 *
 * Back up the database before using --apply. Nothing is ever dropped or altered, the script only
 * inserts rows into the `migrations` table.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

chdir(dirname(__DIR__));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$apply = in_array('--apply', $argv, true);
$includeUnknown = in_array('--include-unknown', $argv, true);

$addMethods = 'string|integer|bigInteger|unsignedInteger|unsignedBigInteger|tinyInteger|smallInteger|mediumInteger|text|mediumText|longText|decimal|double|float|boolean|date|dateTime|time|timestamp|enum|json|char|binary';

// Collect migration files in the order Laravel would run them (by file name).
$files = array_merge(
    glob('database/migrations/*.php'),
    glob('Modules/*/Database/Migrations/*.php')
);
usort($files, fn ($a, $b) => strcmp(basename($a), basename($b)));

$ran = DB::table('migrations')->pluck('migration')->flip();
$nextBatch = (int) DB::table('migrations')->max('batch') + 1;

$rows = [];
$blocked = false;   // becomes true after the first MISSING migration

foreach ($files as $file) {
    $name = basename($file, '.php');
    if (isset($ran[$name])) {
        continue;
    }

    $src = str_replace("\r\n", "\n", file_get_contents($file));
    $u = strpos($src, 'function up()');
    $d = strpos($src, 'function down()', $u === false ? 0 : $u);
    $body = $u === false ? '' : substr($src, $u, ($d === false || $d < $u ? strlen($src) : $d) - $u);

    $tables = [];
    $columns = [];

    if (preg_match_all('/Schema::create\(\s*[\'"](\w+)[\'"]/', $body, $m)) {
        $tables = $m[1];
    }

    // Columns added inside each Schema::table('t', ...) block.
    $parts = preg_split('/(?=Schema::table\()/', $body);
    foreach ($parts as $part) {
        if (! preg_match('/^Schema::table\(\s*[\'"](\w+)[\'"]/', $part, $tm)) {
            continue;
        }
        if (preg_match_all('/\$table->(?:' . $addMethods . ')\(\s*[\'"](\w+)[\'"]/', $part, $cm)) {
            foreach ($cm[1] as $col) {
                $columns[] = [$tm[1], $col];
            }
        }
    }

    $missing = [];
    foreach ($tables as $t) {
        if (! Schema::hasTable($t)) {
            $missing[] = $t;
        }
    }
    foreach ($columns as [$t, $c]) {
        if (! Schema::hasTable($t) || ! Schema::hasColumn($t, $c)) {
            $missing[] = "$t.$c";
        }
    }

    if ($missing) {
        $status = 'MISSING';
        $blocked = true;
    } elseif (! $tables && ! $columns) {
        $status = 'UNKNOWN';
    } else {
        $status = 'APPLIED';
    }

    $rows[] = [$name, $status, $missing, $blocked];
}

$counts = ['APPLIED' => 0, 'MISSING' => 0, 'UNKNOWN' => 0];
$toMark = [];

foreach ($rows as [$name, $status, $missing, $blockedAfter]) {
    $counts[$status]++;
    $line = sprintf('%-8s %s', $status, $name);
    if ($missing) {
        $line .= '   (absent: ' . implode(', ', array_slice($missing, 0, 4)) . (count($missing) > 4 ? ', ...' : '') . ')';
    }
    echo $line . PHP_EOL;

    if ($status === 'APPLIED') {
        $toMark[] = $name;
    } elseif ($status === 'UNKNOWN' && $includeUnknown && ! $blockedAfter) {
        $toMark[] = $name;
    }
}

echo PHP_EOL . "Pending: " . count($rows)
    . "  APPLIED: {$counts['APPLIED']}  MISSING: {$counts['MISSING']}  UNKNOWN: {$counts['UNKNOWN']}" . PHP_EOL;

if (! $apply) {
    echo "Dry run. Would mark " . count($toMark) . " migration(s). Re-run with --apply to record them." . PHP_EOL;
    exit(0);
}

foreach ($toMark as $name) {
    DB::table('migrations')->insert(['migration' => $name, 'batch' => $nextBatch]);
}

echo "Marked " . count($toMark) . " migration(s) as run in batch {$nextBatch}. "
    . "Now run: php artisan migrate" . PHP_EOL;

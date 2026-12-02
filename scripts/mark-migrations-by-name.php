<?php

/**
 * Marks the listed migrations as "already run" WITHOUT executing them.
 * Use for old data migrations (permission / template inserts) that
 * mark-applied-migrations.php reports as UNKNOWN after the first MISSING one.
 *
 * Usage (from the project root):
 *   php scripts/mark-migrations-by-name.php            # dry run
 *   php scripts/mark-migrations-by-name.php --apply    # insert rows into `migrations`
 *
 * Only inserts into the `migrations` table. Back up the database first.
 */

use Illuminate\Support\Facades\DB;

chdir(dirname(__DIR__));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$apply = in_array('--apply', $argv, true);

$names = [
    '2018_10_03_185947_add_default_notification_templates_to_database',
    '2018_10_10_110400_add_module_version_to_system_table',
    '2018_10_16_135229_create_permission_for_sells_and_purchase',
    '2018_10_22_134428_modify_variable_product_data',
    '2018_10_31_161328_add_new_permissions_for_pos_screen',
    '2018_11_02_171949_change_card_type_column_to_varchar_in_transaction_payments_table',
    '2018_11_08_105621_add_role_permissions',
    '2018_11_29_115918_add_primary_key_in_system_table',
    '2018_12_03_163945_add_woocommerce_permissions',
];

$ran = DB::table('migrations')->pluck('migration')->flip();
$nextBatch = (int) DB::table('migrations')->max('batch') + 1;

$toMark = [];
foreach ($names as $name) {
    if (isset($ran[$name])) {
        echo "ALREADY RECORDED  {$name}" . PHP_EOL;
    } elseif (! glob("database/migrations/{$name}.php") && ! glob("Modules/*/Database/Migrations/{$name}.php")) {
        echo "FILE NOT FOUND    {$name} (skipped)" . PHP_EOL;
    } else {
        echo "WOULD MARK        {$name}" . PHP_EOL;
        $toMark[] = $name;
    }
}

if (! $apply) {
    echo PHP_EOL . 'Dry run. Would mark ' . count($toMark) . ' migration(s). Re-run with --apply.' . PHP_EOL;
    exit(0);
}

foreach ($toMark as $name) {
    DB::table('migrations')->insert(['migration' => $name, 'batch' => $nextBatch]);
}
echo PHP_EOL . 'Marked ' . count($toMark) . " migration(s) as run in batch {$nextBatch}." . PHP_EOL;

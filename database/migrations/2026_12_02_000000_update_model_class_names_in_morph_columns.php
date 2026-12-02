<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Models moved to App\Models (and App\Models\Restaurant). Polymorphic columns store the
 * full class name, so existing rows are re-pointed to the new class names.
 */
return new class extends Migration
{
    /** Columns that hold a model class name, as [table, column]. */
    private array $morphColumns = [
        ['model_has_roles', 'model_type'],
        ['model_has_permissions', 'model_type'],
        ['notifications', 'notifiable_type'],
    ];

    /** App\ sub-namespaces that are not models and must not be rewritten. */
    private array $nonModelNamespaces = [
        'Console', 'Events', 'Exceptions', 'Http', 'Jobs', 'Mail', 'Models', 'Notifications', 'Providers', 'Utils',
    ];

    public function up(): void
    {
        foreach ($this->morphColumns as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach (DB::table($table)->where($column, 'like', 'App\\\\%')->distinct()->pluck($column) as $value) {
                $segment = explode('\\', $value)[1] ?? '';
                if (in_array($segment, $this->nonModelNamespaces, true)) {
                    continue;
                }

                DB::table($table)->where($column, $value)->update([
                    $column => 'App\\Models\\' . substr($value, strlen('App\\')),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->morphColumns as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach (DB::table($table)->where($column, 'like', 'App\\\\Models\\\\%')->distinct()->pluck($column) as $value) {
                DB::table($table)->where($column, $value)->update([
                    $column => 'App\\' . substr($value, strlen('App\\Models\\')),
                ]);
            }
        }
    }
};

<?php

namespace App\Services\Privacy;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Which tables hold a school's rows, worked out from the code and the schema so a new module's tables are
 * covered without editing this list: every model using BelongsToSchool, plus the school_id tables that have
 * no such model (pivots, users, the audit log, platform rows about the school). A test checks that every
 * table with a school_id column is either exported or listed in NOT_EXPORTED with a reason.
 */
class SchoolTables
{
    /** Tables with a school_id column but no BelongsToSchool model, exported as well. */
    public const ALSO_EXPORTED = ['guardian_student', 'parent_meeting_section', 'users', 'audit_logs', 'school_domains', 'school_modules', 'school_invoices'];

    /** Tables with a school_id column that are never put in an export, and why. */
    public const NOT_EXPORTED = [
        'data_exports' => 'bookkeeping of the exports themselves (archive paths)',
        'support_sessions' => 'platform support bookkeeping; holds browser session ids',
    ];

    /**
     * Columns never exported from any table: password and PIN hashes, two-factor secrets and recovery
     * codes, remember-me, API and session tokens, gateway secrets.
     */
    public const SECRET_COLUMN_PATTERN = '/password|secret|token|recovery_code|two_factor_last_used|(^|_)pin$|(^|_)session_id$/i';

    /** Settings rows (by key) never exported: gateway, SMS and mail credentials. */
    public const SECRET_SETTING_PATTERN = '/secret|token|password|private_key|api_key/i';

    /** @var list<class-string<Model>>|null */
    private static ?array $models = null;

    /**
     * Every concrete model under app/Models that uses BelongsToSchool.
     *
     * @return list<class-string<Model>>
     */
    public static function models(): array
    {
        if (self::$models !== null) {
            return self::$models;
        }

        $models = [];
        $root = app_path('Models');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = Str::of($file->getPathname())->after($root.DIRECTORY_SEPARATOR)->beforeLast('.php')->replace(DIRECTORY_SEPARATOR, '\\');
            $class = 'App\\Models\\'.$relative;
            if (! class_exists($class) || ! is_subclass_of($class, Model::class) || (new ReflectionClass($class))->isAbstract()) {
                continue;
            }
            if (in_array(BelongsToSchool::class, class_uses_recursive($class), true)) {
                $models[] = $class;
            }
        }
        sort($models);

        return self::$models = $models;
    }

    /**
     * Tables a whole-school export writes, one CSV each, in name order.
     *
     * @return list<string>
     */
    public static function exported(): array
    {
        $tables = array_map(fn (string $model) => (new $model)->getTable(), self::models());
        $tables = array_diff(array_unique([...$tables, ...self::ALSO_EXPORTED]), array_keys(self::NOT_EXPORTED));
        sort($tables);

        return array_values($tables);
    }

    /**
     * Every table in this database with a school_id column.
     *
     * @return list<string>
     */
    public static function withSchoolColumn(): array
    {
        $tables = array_values(array_filter(
            Schema::getTableListing(Schema::getCurrentSchemaListing(), schemaQualified: false),
            fn (string $table) => Schema::hasColumn($table, 'school_id'),
        ));
        sort($tables);

        return $tables;
    }

    /**
     * The school_id tables in an order that deletes children before the rows they point at, so foreign keys
     * that restrict deletes (enrollments → sections) never stop a purge. Users and schools-level rows last.
     *
     * @return list<string>
     */
    public static function deletionOrder(): array
    {
        $tables = self::withSchoolColumn();
        $parents = [];
        foreach ($tables as $table) {
            $parents[$table] = array_values(array_intersect(
                array_unique(array_column(Schema::getForeignKeys($table), 'foreign_table')),
                $tables,
            ));
        }

        // Depth-first: a table is emitted after every table that references it.
        $children = array_fill_keys($tables, []);
        foreach ($parents as $table => $refs) {
            foreach ($refs as $parent) {
                if ($parent !== $table) {
                    $children[$parent][] = $table;
                }
            }
        }

        $order = [];
        $state = [];
        $visit = function (string $table) use (&$visit, &$order, &$state, $children): void {
            if (isset($state[$table])) {
                return; // done, or a cycle (deleted in either order; their foreign keys null or cascade)
            }
            $state[$table] = true;
            foreach ($children[$table] as $child) {
                $visit($child);
            }
            $order[] = $table;
        };
        foreach ($tables as $table) {
            $visit($table);
        }

        return $order;
    }

    /** Whether a column may go into an export. */
    public static function isSecretColumn(string $column): bool
    {
        return (bool) preg_match(self::SECRET_COLUMN_PATTERN, $column);
    }

    public static function isSecretSetting(string $key): bool
    {
        return (bool) preg_match(self::SECRET_SETTING_PATTERN, $key);
    }
}

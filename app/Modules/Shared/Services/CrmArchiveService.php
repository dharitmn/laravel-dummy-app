<?php

declare(strict_types=1);

namespace App\Modules\Shared\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Backup and restore of the retired CRM data (decisions D1 and D12): the
 * customers and projects tables, and the CRM rows of activity_log and notifications.
 *
 * The backup is one JSON file with every row as stored, written outside the application
 * folder so it never ends up in the repository or a deployment. Restoring inserts the
 * rows that are missing and leaves existing rows alone, so it is safe to run on a
 * database that still has the data.
 */
class CrmArchiveService
{
    public const FORMAT = 'crm-backup-v1';

    /**
     * The class names the retired CRM code stored in activity_log.subject_type and
     * notifications.type. The classes were removed in Phase 7 (decision D12); the rows
     * keep these strings, so they are matched as plain text.
     */
    public const CRM_SUBJECT_TYPES = [
        'App\Modules\Customer\Models\Customer',
        'App\Modules\Project\Models\Project',
    ];

    public const CRM_NOTIFICATION_TYPES = [
        'App\Modules\Notification\Notifications\ProjectAssignedNotification',
    ];

    /**
     * Writes the backup into $directory and returns the file path and row counts.
     *
     * @return array{path: string, counts: array<string, int>, sha256: string}
     */
    public function backup(string $directory): array
    {
        $directory = rtrim($directory, '/'.DIRECTORY_SEPARATOR);
        $this->ensureOutsideApp($directory);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException("Cannot create {$directory}.");
        }

        $tables = [];
        $counts = [];
        foreach ($this->queries() as $table => $query) {
            $rows = $query->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
            $tables[$table] = $rows;
            $counts[$table] = count($rows);
        }

        $path = $directory.DIRECTORY_SEPARATOR.'crm-backup-'.now()->format('Ymd-His').'.json';
        $json = json_encode([
            'format' => self::FORMAT,
            'created_at' => now()->toIso8601String(),
            'database' => DB::connection()->getDriverName(),
            'counts' => $counts,
            'tables' => $tables,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if (file_put_contents($path, $json, LOCK_EX) === false) {
            throw new RuntimeException("Cannot write {$path}.");
        }

        return ['path' => $path, 'counts' => $counts, 'sha256' => hash_file('sha256', $path)];
    }

    /**
     * Inserts the rows from a backup that are not in the database. Returns, per table,
     * how many rows were added.
     *
     * @return array<string, int>
     */
    public function restore(string $path): array
    {
        $data = json_decode((string) @file_get_contents($path), true);

        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT) {
            throw new InvalidArgumentException("{$path} is not a CRM backup.");
        }

        $added = [];

        DB::transaction(function () use ($data, &$added) {
            foreach ($this->queries() as $table => $query) {
                $added[$table] = 0;

                foreach (array_chunk($data['tables'][$table] ?? [], 200) as $chunk) {
                    $added[$table] += DB::table($query->from)->insertOrIgnore($chunk);
                }
            }
        });

        return $added;
    }

    /**
     * @return array<string, Builder>
     */
    private function queries(): array
    {
        return [
            'customers' => DB::table('customers'),
            'projects' => DB::table('projects'),
            'activity_log' => DB::table(config('activitylog.table_name', 'activity_log'))
                ->where(fn (Builder $query) => $query->whereIn('log_name', ['customer', 'project'])->orWhereIn('subject_type', self::CRM_SUBJECT_TYPES)),
            'notifications' => DB::table('notifications')->whereIn('type', self::CRM_NOTIFICATION_TYPES),
        ];
    }

    private function ensureOutsideApp(string $directory): void
    {
        $base = realpath(base_path()) ?: base_path();
        $target = realpath($directory) ?: $directory;
        $normalise = fn (string $path) => rtrim(strtolower(str_replace(DIRECTORY_SEPARATOR, '/', $path)), '/').'/';

        if (str_starts_with($normalise($target), $normalise($base))) {
            throw new InvalidArgumentException('Write the CRM backup outside the application folder ('.base_path().'), so it never ends up in the repository.');
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The system now runs on Philippine time (Asia/Manila, UTC+8) instead of UTC, and the database connection
 * uses +08:00. Times already saved are moved so they show the same moment as before:
 *
 *  - TIMESTAMP columns written by the system (created_at, reviewed_at...) are kept by MySQL in UTC and read
 *    in the connection's zone. They were written as UTC wall time in the server's old zone, so they move by
 *    the old zone's offset (0 on a UTC server: they already read right).
 *  - TIMESTAMP columns typed by a person in local time (the interview schedule) move by old offset - 8 hours.
 *  - DATETIME columns are not converted by MySQL; the ones written by the system move 8 hours forward.
 *
 * Each table is changed in one UPDATE that names all its time columns, so no "ON UPDATE" column is touched
 * by accident. Dates (without time) are left as they are.
 */
return new class extends Migration
{
    private const SKIP_TABLES = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    /** Times typed by a person in Philippine time. */
    private const TYPED_LOCAL = ['seniors.interview_at'];

    private const MANILA = 8 * 3600;

    public function up(): void
    {
        $this->shift(1);
    }

    public function down(): void
    {
        $this->shift(-1);
    }

    private function shift(int $direction): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // The zone the server used before this connection was set to +08:00.
        $current = DB::selectOne('SELECT @@session.time_zone AS zone')->zone;
        DB::statement('SET time_zone = @@global.time_zone');
        $oldOffset = (int) (round(((int) DB::selectOne('SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW()) AS diff')->diff) / 900) * 900);
        DB::statement('SET time_zone = ?', [$current]);

        $columns = DB::select(
            "SELECT table_name AS tbl, column_name AS col, data_type AS type
               FROM information_schema.columns
              WHERE table_schema = DATABASE() AND data_type IN ('timestamp', 'datetime')
              ORDER BY table_name, ordinal_position"
        );
        $byTable = [];
        foreach ($columns as $column) {
            if (in_array($column->tbl, self::SKIP_TABLES, true)) {
                continue;
            }
            $typed = in_array($column->tbl . '.' . $column->col, self::TYPED_LOCAL, true);
            $seconds = match (true) {
                $column->type === 'datetime' => self::MANILA,
                $typed => $oldOffset - self::MANILA,
                default => $oldOffset,
            };
            $byTable[$column->tbl][$column->col] = $seconds * $direction;
        }

        foreach ($byTable as $table => $shifts) {
            if (!array_filter($shifts)) {
                continue;
            }
            $sets = [];
            foreach ($shifts as $column => $seconds) {
                $sets[] = $seconds === 0
                    ? "`{$column}` = `{$column}`"
                    : "`{$column}` = CASE WHEN `{$column}` IS NULL OR `{$column}` < '1971-01-02' THEN `{$column}` ELSE `{$column}` + INTERVAL {$seconds} SECOND END";
            }
            DB::statement("UPDATE `{$table}` SET " . implode(', ', $sets));
        }
    }
};

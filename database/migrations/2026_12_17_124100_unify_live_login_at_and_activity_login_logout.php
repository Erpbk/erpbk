<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Live: backfill login_at from first_login_at, then drop first_login_at.
        if (Schema::hasTable('liveactivities') && Schema::hasColumn('liveactivities', 'first_login_at')) {
            DB::table('liveactivities')
                ->whereNull('login_at')
                ->whereNotNull('first_login_at')
                ->orderBy('id')
                ->chunkById(500, function ($rows) {
                    foreach ($rows as $row) {
                        $date = $row->date ? substr((string) $row->date, 0, 10) : null;
                        $time = trim((string) $row->first_login_at);
                        if ($date === null || $date === '' || $time === '') {
                            continue;
                        }
                        // Normalize TIME "H:i:s" / "H:i"
                        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $time, $m)) {
                            $time = sprintf(
                                '%02d:%02d:%02d',
                                (int) $m[1],
                                (int) $m[2],
                                isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0
                            );
                        }
                        DB::table('liveactivities')
                            ->where('id', $row->id)
                            ->update(['login_at' => $date.' '.$time]);
                    }
                });

            Schema::table('liveactivities', function (Blueprint $table) {
                $table->dropColumn('first_login_at');
            });
        }

        // 2) Activities: add login_at / logout_at.
        if (Schema::hasTable('rider_activities')) {
            if (! Schema::hasColumn('rider_activities', 'login_at')) {
                Schema::table('rider_activities', function (Blueprint $table) {
                    $table->dateTime('login_at')->nullable()->after('login_hr');
                });
            }
            if (! Schema::hasColumn('rider_activities', 'logout_at')) {
                Schema::table('rider_activities', function (Blueprint $table) {
                    $table->time('logout_at')->nullable()->after('login_at');
                });
            }

            // Historical backfill onto existing activity rows only (no hollow creates).
            if (Schema::hasTable('liveactivities')) {
                $liveQuery = DB::table('liveactivities')
                    ->where(function ($q) {
                        $q->whereNotNull('login_at')
                            ->orWhereNotNull('logout_at')
                            ->orWhereNotNull('went_offline_at');
                    })
                    ->orderBy('id');

                $liveQuery->chunkById(500, function ($rows) {
                    foreach ($rows as $live) {
                        $date = $live->date ? substr((string) $live->date, 0, 10) : null;
                        if (! $date || ! $live->rider_id) {
                            continue;
                        }

                        $activity = DB::table('rider_activities')
                            ->where('rider_id', $live->rider_id)
                            ->whereDate('date', $date)
                            ->first();

                        if (! $activity) {
                            continue;
                        }

                        $updates = [];
                        if (($activity->login_at ?? null) === null && $live->login_at !== null) {
                            $updates['login_at'] = $live->login_at;
                        }

                        $activityLogout = $activity->logout_at ?? null;
                        if ($activityLogout === null || $activityLogout === '') {
                            $logout = $live->logout_at ?? null;
                            if ($logout === null || $logout === '') {
                                $logout = $live->went_offline_at ?? null;
                            }
                            if ($logout !== null && $logout !== '') {
                                $raw = trim((string) $logout);
                                if (preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?/', $raw, $m)) {
                                    $updates['logout_at'] = sprintf(
                                        '%02d:%02d:%02d',
                                        (int) $m[1],
                                        (int) $m[2],
                                        isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0
                                    );
                                }
                            }
                        }

                        if ($updates !== []) {
                            DB::table('rider_activities')
                                ->where('id', $activity->id)
                                ->update($updates);
                        }
                    }
                });
            }
        }

        // 3) Company import mappings: rename field keys.
        if (Schema::hasTable('rider_activity_import_settings')) {
            $rows = DB::table('rider_activity_import_settings')
                ->get(['id', 'column_mappings', 'required_fields']);

            foreach ($rows as $row) {
                $mappings = json_decode((string) $row->column_mappings, true);
                if (! is_array($mappings)) {
                    $mappings = [];
                }
                $required = json_decode((string) $row->required_fields, true);
                if (! is_array($required)) {
                    $required = [];
                }

                $renames = [
                    'first_login_time' => 'login_at',
                    'logout_time' => 'logout_at',
                ];

                $changed = false;

                $order = [];
                if (isset($mappings['__order']) && is_array($mappings['__order'])) {
                    $order = array_values(array_map('strval', $mappings['__order']));
                    unset($mappings['__order']);
                }

                foreach ($renames as $from => $to) {
                    if (array_key_exists($from, $mappings)) {
                        if (! array_key_exists($to, $mappings)) {
                            $mappings[$to] = $mappings[$from];
                        }
                        unset($mappings[$from]);
                        $changed = true;
                    }
                    if (array_key_exists($from, $required)) {
                        if (! array_key_exists($to, $required)) {
                            $required[$to] = $required[$from];
                        }
                        unset($required[$from]);
                        $changed = true;
                    }
                }

                if ($order !== []) {
                    $newOrder = [];
                    foreach ($order as $field) {
                        $field = (string) $field;
                        if ($field === 'first_login_time') {
                            $field = 'login_at';
                            $changed = true;
                        } elseif ($field === 'logout_time') {
                            $field = 'logout_at';
                            $changed = true;
                        }
                        if (! in_array($field, $newOrder, true)) {
                            $newOrder[] = $field;
                        }
                    }
                    $mappings['__order'] = $newOrder;
                }

                if (! $changed) {
                    continue;
                }

                DB::table('rider_activity_import_settings')
                    ->where('id', $row->id)
                    ->update([
                        'column_mappings' => json_encode($mappings),
                        'required_fields' => json_encode($required),
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('liveactivities') && ! Schema::hasColumn('liveactivities', 'first_login_at')) {
            Schema::table('liveactivities', function (Blueprint $table) {
                $table->time('first_login_at')->nullable()->after('login_hr');
            });
        }

        if (Schema::hasTable('rider_activities')) {
            Schema::table('rider_activities', function (Blueprint $table) {
                foreach (['logout_at', 'login_at'] as $column) {
                    if (Schema::hasColumn('rider_activities', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};

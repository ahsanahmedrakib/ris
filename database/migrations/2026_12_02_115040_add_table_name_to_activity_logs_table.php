<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('activity_logs', 'table_name')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->string('table_name')->nullable()->after('subject_type')->index();
            });
        }

        $modelTables = [];
        foreach (config('trashable', []) as $config) {
            $model = $config['model'] ?? null;
            if (! is_string($model)) {
                continue;
            }

            try {
                if (class_exists($model)) {
                    $modelTables[$model] = (new $model)->getTable();
                }
            } catch (\Throwable) {
                // Skip invalid/stale model mappings.
            }
        }

        DB::table('activity_logs')
            ->whereNull('table_name')
            ->whereNotNull('subject_type')
            ->orderBy('id')
            ->chunkById(200, function ($logs) use ($modelTables): void {
                foreach ($logs as $log) {
                    $tableName = $modelTables[$log->subject_type] ?? null;
                    if (! $tableName) {
                        try {
                            if (is_string($log->subject_type) && class_exists($log->subject_type)) {
                                $tableName = (new $log->subject_type)->getTable();
                            }
                        } catch (\Throwable) {
                            $tableName = null;
                        }
                    }

                    if ($tableName) {
                        DB::table('activity_logs')->where('id', $log->id)->update(['table_name' => $tableName]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['table_name']);
            $table->dropColumn('table_name');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            if (Schema::hasTable('application_settings')) {
                $existing = DB::table('application_settings')->where('key', 'main_account')->first();
                if ($existing) {
                    DB::table('application_settings')
                        ->where('key', 'main_account')
                        ->update([
                            'enabled' => false,
                            'revision' => ((int) $existing->revision) + 1,
                        ]);
                } else {
                    DB::table('application_settings')->insert([
                        'key' => 'main_account',
                        'enabled' => false,
                        'revision' => 1,
                    ]);
                }
            }

            $mainAccountIds = DB::table('partners')
                ->where('partner_role', 'main_account')
                ->pluck('id');

            $mainAccountUserIds = DB::table('partners')
                ->where('partner_role', 'main_account')
                ->whereNotNull('user_id')
                ->pluck('user_id');

            if ($mainAccountIds->isNotEmpty()) {
                // Convert all sub-accounts under Main Accounts into independent regular workers
                DB::table('partners')
                    ->whereIn('mitra_parent_id', $mainAccountIds)
                    ->update([
                        'mitra_parent_id' => null,
                        'bypass_worker_bank_onboarding' => false,
                        'updated_at' => now(),
                    ]);

                // Convert Main Account partners themselves into regular workers
                DB::table('partners')
                    ->whereIn('id', $mainAccountIds)
                    ->update([
                        'partner_role' => 'worker',
                        'bypass_worker_bank_onboarding' => false,
                        'updated_at' => now(),
                    ]);
            }

            DB::table('users')
                ->where('role', 'main_account')
                ->when($mainAccountUserIds->isNotEmpty(), fn ($q) => $q->orWhereIn('id', $mainAccountUserIds))
                ->update([
                    'role' => 'worker',
                    'updated_at' => now(),
                ]);
        });
    }

    public function down(): void
    {
        // Intentionally irreversible data normalization: converted accounts remain regular workers.
    }
};

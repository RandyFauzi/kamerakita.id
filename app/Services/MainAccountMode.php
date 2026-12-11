<?php

namespace App\Services;

use App\Models\Partner;
use Illuminate\Support\Facades\DB;

class MainAccountMode
{
    private ?object $setting = null;

    public function enabled(): bool
    {
        return (bool) $this->setting()->enabled;
    }

    public function revision(): int
    {
        return (int) $this->setting()->revision;
    }

    private function setting(): object
    {
        return $this->setting ??= DB::table('application_settings')->where('key', 'main_account')->first();
    }

    public function teamParentRoles(): array
    {
        return $this->enabled()
            ? Partner::TEAM_PARENT_ROLES
            : [Partner::ROLE_MITRA, Partner::ROLE_BUSINESS_OWNER];
    }

    public function update(bool $enabled): void
    {
        DB::transaction(function () use ($enabled): void {
            $setting = DB::table('application_settings')->where('key', 'main_account');

            $current = $setting->lockForUpdate()->first();
            if ((bool) $current->enabled === $enabled) {
                return;
            }

            $setting->update(['enabled' => $enabled, 'revision' => $current->revision + 1]);
            ActivityLogger::log('settings.main_account', $enabled ? 'Main Account diaktifkan.' : 'Main Account dinonaktifkan.');
        });

        $this->setting = null;
    }
}

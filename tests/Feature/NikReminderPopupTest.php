<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NikReminderPopupTest extends TestCase
{
    use RefreshDatabase;

    public function test_wni_partner_without_nik_sees_popup_on_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $user->id,
            'partner_role' => Partner::ROLE_WORKER,
            'country_code' => 'ID',
            'nik' => null,
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tolong Masukkan NIK Anda')
            ->assertSee(route('profile.edit', ['focus' => 'nik']) . '#nik', false);
    }

    public function test_wni_partner_with_nik_does_not_see_popup_on_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $user->id,
            'partner_role' => Partner::ROLE_WORKER,
            'country_code' => 'ID',
            'nik' => '3201010101990001',
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Tolong Masukkan NIK Anda');
    }

    public function test_non_wni_partner_without_nik_does_not_see_popup_on_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $user->id,
            'partner_role' => Partner::ROLE_WORKER,
            'country_code' => 'MY',
            'nik' => null,
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Tolong Masukkan NIK Anda');
    }

    public function test_profile_page_renders_nik_focus_anchor_and_script(): void
    {
        $user = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $user->id,
            'partner_role' => Partner::ROLE_WORKER,
            'country_code' => 'ID',
            'nik' => null,
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit', ['focus' => 'nik']))
            ->assertOk()
            ->assertSee('id="nik"', false)
            ->assertSee("params.get('focus') === 'nik'", false);
    }
}

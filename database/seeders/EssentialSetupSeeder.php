<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Minimal, essential bootstrap data only — no fake complaints, residents or notices:
 *   1. The initial Super Admin account (credentials from .env, see README)
 *   2. Default system settings
 *   3. Standard complaint categories
 * Safe to run more than once (idempotent).
 */
class EssentialSetupSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedAdmin();
            $this->seedSettings();
            $this->seedCategories();
        });

        app(SettingsService::class)->flush();
    }

    protected function seedAdmin(): void
    {
        $email = config('societycare.admin.email');

        $admin = User::firstOrNew(['email' => $email]);

        if (! $admin->exists) {
            $admin->fill([
                'name' => config('societycare.admin.name'),
                'password' => config('societycare.admin.password'),
                'locale' => 'en',
            ]);
        }

        $admin->forceFill([
            'role' => UserRole::Admin,
            'is_approved' => true,
            'approved_at' => $admin->approved_at ?? now(),
            'is_active' => true,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();

        $this->command?->info("Super Admin ready: {$email}");
    }

    protected function seedSettings(): void
    {
        foreach (SettingsService::DEFAULTS as $key => [$value, $type, $group]) {
            SystemSetting::firstOrCreate(['key' => $key], ['value' => $value, 'type' => $type, 'group' => $group]);
        }
    }

    protected function seedCategories(): void
    {
        $categories = [
            ['Plumbing', 'bi-droplet', 'Leaks, blocked drains, taps, pipes and sanitary fittings.', 'medium', 48],
            ['Electrical', 'bi-lightning-charge', 'Power faults, wiring, sockets, breakers and meters.', 'high', 24],
            ['Water Supply', 'bi-moisture', 'No water, low pressure, tank or pump issues.', 'high', 24],
            ['Gas Supply', 'bi-fire', 'Gas leaks or supply interruptions (report leaks as Urgent).', 'urgent', 4],
            ['Lift / Elevator', 'bi-arrow-down-up', 'Lift breakdowns, noises or stuck cabins.', 'high', 24],
            ['Cleanliness & Sanitation', 'bi-stars', 'Cleaning of corridors, stairs and common areas.', 'low', 72],
            ['Garbage Collection', 'bi-trash3', 'Missed pickups and overflowing bins.', 'medium', 48],
            ['Security', 'bi-shield-check', 'Gates, guards, CCTV and suspicious activity.', 'high', 12],
            ['Street Lights', 'bi-lightbulb', 'Faulty street or common-area lighting.', 'low', 72],
            ['Parking', 'bi-p-square', 'Parking violations and parking-area maintenance.', 'low', 96],
            ['Roads & Building Structure', 'bi-bricks', 'Cracks, seepage, potholes and structural damage.', 'medium', 120],
            ['Noise / Nuisance', 'bi-volume-up', 'Noise complaints and community nuisance.', 'low', 72],
            ['Other', 'bi-three-dots', 'Anything that does not fit another category.', 'medium', 96],
        ];

        foreach ($categories as [$name, $icon, $description, $priority, $sla]) {
            Category::firstOrCreate(['name' => $name], [
                'icon' => $icon,
                'description' => $description,
                'default_priority' => $priority,
                'sla_hours' => $sla,
                'is_active' => true,
            ]);
        }
    }
}

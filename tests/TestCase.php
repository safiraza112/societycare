<?php

namespace Tests;

use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
    }

    protected function setting(string $key, mixed $value): void
    {
        app(SettingsService::class)->set($key, $value);
    }

    protected function block(string $name = 'Block A'): Location
    {
        return Location::factory()->create(['name' => $name]);
    }

    protected function category(string $name = 'Plumbing'): Category
    {
        return Category::factory()->create(['name' => $name]);
    }

    protected function resident(?Location $block = null, string $house = 'A-12', array $attributes = []): User
    {
        $block ??= Location::first() ?? $this->block();

        return User::factory()->resident($block->id, $house)->create($attributes);
    }

    protected function staff(array $attributes = []): User
    {
        return User::factory()->staff()->create($attributes);
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    protected function complaintPayload(Category $category, ?Location $location = null, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'location_id' => ($location ?? Location::first())->id,
            'house_no' => 'A-12',
            'title' => 'Kitchen ceiling is leaking',
            'description' => 'Water has been dripping from the kitchen ceiling since last night.',
            'priority' => 'high',
        ], $overrides);
    }
}

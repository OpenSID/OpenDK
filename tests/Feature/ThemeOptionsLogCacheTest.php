<?php

use App\Models\Themes;
use App\Models\User;
use App\Services\ThemeService;
use Database\Seeders\RoleSpatieSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleSpatieSeeder::class);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');

    scan_themes();
    $this->tema = Themes::where('vendor', 'opendk')->where('name', 'default')->firstOrFail();
});

test('simpan pengaturan membersihkan cache tema (FR-013)', function () {
    $spy = Mockery::spy(ThemeService::class);
    app()->instance(ThemeService::class, $spy);

    $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => ['warna_utama' => '#ff0000'],
        ]);

    $spy->shouldHaveReceived('clearCache')->once();
});

test('simpan pengaturan dicatat di log aktivitas (FR-014)', function () {
    $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => ['warna_utama' => '#ff0000'],
        ]);

    $log = Activity::where('event', 'pengaturan tema')->latest('id')->first();

    expect($log)->not->toBeNull();
    expect($log->properties['tema'])->toBe('opendk/default');
    expect($log->properties['ip_address'])->not->toBeNull();
});

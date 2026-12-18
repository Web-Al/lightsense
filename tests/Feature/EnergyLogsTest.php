<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\EnergyLog;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnergyLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_lightsense_telemetry_persists_daily_energy_logs_and_returns_them(): void
    {
        $yesterday = now()->subDay()->toDateString();
        $today = now()->toDateString();

        $this->postJson('/api/lightsense', [
            'mode' => 1,
            'voltage' => 12.0,
            'current' => 150.0,
            'power' => 1800.0,
            'meter' => [
                'todayWh' => 125.5,
                'todayCostPhp' => 1.96,
                'ratePhp' => 15.59,
            ],
            'logs' => [
                [
                    'date' => $yesterday,
                    'wh' => 320.0,
                    'kwh' => 0.32,
                    'ratePhp' => 15.59,
                    'costPhp' => 4.99,
                ],
            ],
        ])->assertStatus(200);

        $this->assertDatabaseHas('energy_logs', ['date' => $yesterday]);
        $this->assertDatabaseHas('energy_logs', ['date' => $today]);

        $response = $this->getJson('/api/lightsense/logs')->assertStatus(200);
        $data = $response->json();

        $this->assertCount(2, $data);
        $this->assertSame($today, $data[0]['date']);
        $this->assertEquals(125.5, $data[0]['wh']);
        $this->assertEquals(0.1255, $data[0]['kwh']);
        $this->assertSame($yesterday, $data[1]['date']);
        $this->assertEquals(320.0, $data[1]['wh']);
    }

    public function test_lightsense_logs_falls_back_to_readings_and_handles_empty_state(): void
    {
        $this->getJson('/api/lightsense/logs')
            ->assertStatus(200)
            ->assertExactJson([]);

        $device = Device::create([
            'name' => 'Master Light',
            'location' => 'Living Room',
            'api_key_hash' => Device::hashKey(Device::newKey()),
        ]);

        Reading::create([
            'device_id' => $device->id,
            'lux' => 200,
            'presence' => true,
            'lights_on' => true,
            'energy_kwh' => 1.000,
            'recorded_at' => now()->subHours(3),
        ]);
        Reading::create([
            'device_id' => $device->id,
            'lux' => 200,
            'presence' => true,
            'lights_on' => true,
            'energy_kwh' => 1.450,
            'recorded_at' => now()->subHour(),
        ]);

        $data = $this->getJson('/api/lightsense/logs')->assertStatus(200)->json();

        $this->assertCount(1, $data);
        $this->assertSame(now()->toDateString(), $data[0]['date']);
        $this->assertEquals(0.45, $data[0]['kwh']);
        $this->assertEquals(450.0, $data[0]['wh']);
    }

    public function test_energy_page_renders_persisted_energy_logs_in_weekly_chart(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        EnergyLog::create([
            'date' => now()->toDateString(),
            'wh' => 250.0,
            'kwh' => 0.25,
            'rate_php' => 15.59,
            'cost_php' => 3.90,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.energy'))
            ->assertStatus(200)
            ->assertSee('0.250')
            ->assertSee('15.59');
    }
}

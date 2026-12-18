<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewerAndActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_cannot_see_management_controls_across_dashboard_pages(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);

        Device::create([
            'name' => 'Master Light',
            'location' => 'Living Room',
            'api_key_hash' => Device::hashKey(Device::newKey()),
        ]);

        // Overview: no Emergency Shutdown button
        $this->actingAs($viewer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Emergency Shutdown')
            ->assertSee('View all');

        // Control Panel: no Emergency Stop, no Save Rate / Reset Meter, no Toggle buttons
        $this->actingAs($viewer)
            ->get(route('dashboard.controls'))
            ->assertOk()
            ->assertDontSee('id="ctrl-emergency-btn"', false)
            ->assertDontSee('Save Rate')
            ->assertDontSee('Reset Meter')
            ->assertSee('View-only access');

        // Energy: no Tariff Save / Reset buttons
        $this->actingAs($viewer)
            ->get(route('dashboard.energy'))
            ->assertOk()
            ->assertDontSee('id="en-rate-save-btn"', false)
            ->assertDontSee('id="en-meter-reset-btn"', false);

        // Activity: no Control Panel management links
        $this->actingAs($viewer)
            ->get(route('dashboard.activity'))
            ->assertOk()
            ->assertDontSee('Manage on Control Panel')
            ->assertSee('Read-only view');
    }

    public function test_activity_panel_connects_all_devices_and_esp32_control_events(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $devA = Device::create([
            'name' => 'Node A',
            'location' => 'Room A',
            'api_key_hash' => Device::hashKey(Device::newKey()),
        ]);
        $devB = Device::create([
            'name' => 'Node B',
            'location' => 'Room B',
            'api_key_hash' => Device::hashKey(Device::newKey()),
        ]);

        // Telemetry state transitions on both devices
        Reading::create(['device_id' => $devA->id, 'lux' => 100, 'presence' => true, 'lights_on' => false, 'recorded_at' => now()->subMinutes(10)]);
        Reading::create(['device_id' => $devA->id, 'lux' => 100, 'presence' => true, 'lights_on' => true, 'recorded_at' => now()->subMinutes(5)]);

        Reading::create(['device_id' => $devB->id, 'lux' => 250, 'presence' => false, 'lights_on' => true, 'recorded_at' => now()->subMinutes(10)]);
        Reading::create(['device_id' => $devB->id, 'lux' => 250, 'presence' => false, 'lights_on' => false, 'recorded_at' => now()->subMinutes(5)]);

        // ESP32 control command via Reverb relay
        $this->postJson('/api/lightsense/control', [
            'mode' => 0,
            'b1' => 80,
        ])->assertOk();

        $this->actingAs($admin)
            ->get(route('dashboard.activity'))
            ->assertOk()
            ->assertSee('[Room A]')
            ->assertSee('[Room B]')
            ->assertSee('ESP32 operating mode set to Manual')
            ->assertSee('ESP32 Bulb 1: 80% updated');
    }
}

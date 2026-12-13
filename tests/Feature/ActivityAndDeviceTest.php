<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityAndDeviceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->device = Device::create([
            'name' => 'Main Node',
            'location' => 'Living Room',
            'area' => 'Ground Floor',
            'latitude' => 13.9799,
            'longitude' => 121.1642,
            'api_key_hash' => Device::hashKey(Device::newKey()),
            'mode' => 'automatic',
            'manual_on' => false,
            'lux_threshold' => 300,
        ]);
    }

    public function test_schedule_action_records_activity(): void
    {
        $this->actingAs($this->staff)->postJson(route('schedules.store'), [
            'name' => 'Office Hours',
            'days' => [1, 2, 3, 4, 5],
            'start_time' => '08:00',
            'end_time' => '17:00',
            'device_id' => $this->device->id,
        ])->assertStatus(201);

        $this->assertDatabaseHas('activities', [
            'type' => 'schedule',
            'action' => 'created',
            'device_id' => $this->device->id,
        ]);
    }

    public function test_device_controls_record_activity(): void
    {
        $this->actingAs($this->staff)->patchJson(route('devices.settings', $this->device), [
            'mode' => 'manual',
            'manual_on' => true,
            'lux_threshold' => 450,
        ])->assertStatus(200);

        $this->assertDatabaseHas('activities', [
            'type' => 'lights',
            'action' => 'mode_change',
            'device_id' => $this->device->id,
        ]);

        $this->assertDatabaseHas('activities', [
            'type' => 'lights',
            'action' => 'manual_override',
            'device_id' => $this->device->id,
        ]);

        $this->assertDatabaseHas('activities', [
            'type' => 'lights',
            'action' => 'threshold_change',
            'device_id' => $this->device->id,
        ]);
    }

    public function test_activity_page_displays_recorded_activities(): void
    {
        Activity::record('lights', 'Lights turned ON in Living Room', $this->device->id, $this->admin->id);

        $response = $this->actingAs($this->staff)->get(route('dashboard.activity'));
        $response->assertStatus(200);
        $response->assertSee('Lights turned ON in Living Room');
        $response->assertSee('Collapse all days');
    }

    public function test_activity_day_toggle_starts_on_expand_when_some_days_are_closed(): void
    {
        $yesterday = Activity::record('lights', 'Yesterday activity', $this->device->id, $this->admin->id);
        $yesterday->forceFill(['created_at' => now()->subDay()])->save();
        Activity::record('lights', 'Today activity', $this->device->id, $this->admin->id);

        $response = $this->actingAs($this->staff)->get(route('dashboard.activity'));

        $response->assertOk();
        $response->assertSee('Expand all days');
    }

    public function test_devices_page_shows_system_location_and_map(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard.devices'));
        $response->assertStatus(200);
        $response->assertSee('System Location Map');
        $response->assertSee('Living Room');
        $response->assertSee('13.979900');
    }

    public function test_energy_page_displays_ina219_monitor(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard.energy'));
        $response->assertStatus(200);
        $response->assertSee('INA219');
        $response->assertDontSee('PZEM-004T');
        $response->assertSee('Overall Energy Consumption');
        $response->assertSee('Node Energy Breakdown');
    }

    public function test_overview_page_renders_cleanly_without_redundant_controls_or_map(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Power telemetry');
        $response->assertSee('Sensor & Node Telemetry', false);
        $response->assertSee('Sensors & Hardware Status', false);
        $response->assertSee('PIR Sensor');
        $response->assertSee('Ambient Light');
        $response->assertSee('ESP32 Module');
        $response->assertSee('INA219');
        $response->assertDontSee('PZEM-004T');
        $response->assertSee('RTC Module');
        $response->assertSee('Emergency Shutdown');
        $response->assertDontSee('id="light-cell"', false);
        $response->assertDontSee('Where this light is');
    }

    public function test_staff_can_trigger_emergency_shutdown_for_all_devices(): void
    {
        $secondDevice = Device::create([
            'name' => 'Second Node',
            'location' => 'Hallway',
            'area' => 'Ground Floor',
            'api_key_hash' => Device::hashKey(Device::newKey()),
            'mode' => 'manual',
            'manual_on' => true,
            'lux_threshold' => 250,
        ]);

        $this->actingAs($this->staff)
            ->postJson(route('dashboard.emergency-shutdown'))
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'count' => 2,
            ]);

        $this->assertDatabaseHas('devices', [
            'id' => $this->device->id,
            'mode' => 'manual',
            'manual_on' => false,
        ]);

        $this->assertDatabaseHas('devices', [
            'id' => $secondDevice->id,
            'mode' => 'manual',
            'manual_on' => false,
        ]);

        $this->assertDatabaseHas('activities', [
            'type' => 'system',
            'action' => 'emergency_shutdown',
        ]);
    }

    public function test_viewer_cannot_trigger_emergency_shutdown(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($viewer)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Emergency Shutdown');

        $this->actingAs($viewer)
            ->postJson(route('dashboard.emergency-shutdown'))
            ->assertStatus(403);
    }

    public function test_viewer_only_sees_lights_and_schedule_activity(): void
    {
        Activity::record('lights', 'Lights turned on manually', deviceId: $this->device->id);
        Activity::record('schedule', 'Created evening schedule', deviceId: $this->device->id);
        Activity::record('system', 'Secret system login event');

        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($viewer)
            ->get(route('dashboard.activity'))
            ->assertStatus(200)
            ->assertSee('Lights turned on manually')
            ->assertSee('Created evening schedule')
            ->assertDontSee('Secret system login event')
            ->assertDontSee('data-filter="system"', false);

        $csvResponse = $this->actingAs($viewer)
            ->get(route('dashboard.activity.export'))
            ->assertStatus(200);

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Lights turned on manually', $csv);
        $this->assertStringContainsString('Created evening schedule', $csv);
        $this->assertStringNotContainsString('Secret system login event', $csv);
    }

    public function test_admin_and_staff_can_see_system_activity(): void
    {
        Activity::record('lights', 'Lights turned on manually', deviceId: $this->device->id);
        Activity::record('system', 'Admin system audit event');

        $staff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$staff, $admin] as $user) {
            $this->actingAs($user)
                ->get(route('dashboard.activity'))
                ->assertStatus(200)
                ->assertSee('Lights turned on manually')
                ->assertSee('Admin system audit event')
                ->assertSee('data-filter="system"', false);
        }
    }
}

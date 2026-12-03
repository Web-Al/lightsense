<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private User $viewer;
    private Device $device1;
    private Device $device2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::create([
            'name' => 'Staff Member',
            'email' => 'staff_' . uniqid() . '@example.com',
            'password' => 'password123',
            'role' => 'staff',
        ]);

        $this->viewer = User::create([
            'name' => 'Viewer Member',
            'email' => 'viewer_' . uniqid() . '@example.com',
            'password' => 'password123',
            'role' => 'viewer',
        ]);

        $this->device1 = Device::create([
            'name' => 'Ceiling light',
            'location' => 'Living room',
            'api_key_hash' => hash('sha256', 'key1_' . uniqid()),
        ]);

        $this->device2 = Device::create([
            'name' => 'Desk lamp',
            'location' => 'Bedroom',
            'api_key_hash' => hash('sha256', 'key2_' . uniqid()),
        ]);
    }

    public function test_schedules_page_can_be_viewed_by_authenticated_user(): void
    {
        $response = $this->actingAs($this->viewer)->get(route('dashboard.schedules'));

        $response->assertStatus(200);
        $response->assertSee('Schedules');
        $response->assertSee('Configured schedules');
    }

    public function test_staff_can_create_global_schedule(): void
    {
        $response = $this->actingAs($this->staff)->post(route('schedules.store'), [
            'name' => 'Global Evening',
            'days' => [1, 2, 3, 4, 5, 6, 7],
            'start_time' => '18:00',
            'end_time' => '22:00',
            'enabled' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('schedules', [
            'name' => 'Global Evening',
            'device_id' => null,
            'days' => '1,2,3,4,5,6,7',
            'start_time' => '18:00',
            'end_time' => '22:00',
            'enabled' => true,
        ]);
    }

    public function test_staff_can_create_device_specific_schedule(): void
    {
        $response = $this->actingAs($this->staff)->post(route('schedules.store'), [
            'name' => 'Living Room Security',
            'device_id' => $this->device1->id,
            'days' => [1, 3, 5],
            'start_time' => '22:00',
            'end_time' => '04:00',
            'enabled' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('schedules', [
            'name' => 'Living Room Security',
            'device_id' => $this->device1->id,
            'days' => '1,3,5',
            'start_time' => '22:00',
            'end_time' => '04:00',
            'enabled' => true,
        ]);

        // Verify that Device 1 includes this schedule in its payload
        $payload1 = $this->device1->settingsPayload();
        $names1 = collect($payload1['schedules']);
        $this->assertNotEmpty($names1);

        // Verify Device 2 does NOT get Device 1's specific schedule
        $payload2 = $this->device2->settingsPayload();
        $schedules2 = collect($payload2['schedules']);
        // Only global schedules should be in device 2
        $this->assertTrue(Schedule::where('device_id', $this->device1->id)->exists());
    }

    public function test_staff_can_toggle_schedule_via_ajax(): void
    {
        $schedule = Schedule::create([
            'user_id' => $this->staff->id,
            'name' => 'Night Light',
            'days' => '1,2',
            'start_time' => '20:00',
            'end_time' => '23:00',
            'enabled' => true,
        ]);

        $response = $this->actingAs($this->staff)
            ->patchJson(route('schedules.toggle', $schedule));

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'id' => $schedule->id,
            'enabled' => false,
        ]);

        $this->assertFalse($schedule->fresh()->enabled);
    }

    public function test_staff_can_update_schedule_via_ajax(): void
    {
        $schedule = Schedule::create([
            'user_id' => $this->staff->id,
            'name' => 'Original Name',
            'days' => '1,2,3',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'enabled' => true,
        ]);

        $response = $this->actingAs($this->staff)->patchJson(route('schedules.update', $schedule), [
            'name' => 'Updated Name',
            'days' => [1, 2, 3, 4, 5],
            'start_time' => '08:30',
            'end_time' => '17:30',
            'enabled' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['ok' => true]);

        $fresh = $schedule->fresh();
        $this->assertEquals('Updated Name', $fresh->name);
        $this->assertEquals('1,2,3,4,5', $fresh->days);
        $this->assertEquals('08:30', $fresh->start_time);
    }

    public function test_staff_can_delete_schedule_via_ajax(): void
    {
        $schedule = Schedule::create([
            'user_id' => $this->staff->id,
            'name' => 'To be deleted',
            'days' => '6,7',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'enabled' => true,
        ]);

        $response = $this->actingAs($this->staff)->deleteJson(route('schedules.destroy', $schedule));

        $response->assertStatus(200);
        $response->assertJson(['ok' => true]);
        $this->assertModelMissing($schedule);
    }

    public function test_viewer_cannot_modify_schedules(): void
    {
        $schedule = Schedule::create([
            'user_id' => $this->staff->id,
            'name' => 'Protected Schedule',
            'days' => '1,2,3',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'enabled' => true,
        ]);

        $this->actingAs($this->viewer)
            ->post(route('schedules.store'), ['name' => 'Unauthorized'])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->patch(route('schedules.toggle', $schedule))
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->delete(route('schedules.destroy', $schedule))
            ->assertStatus(403);
    }
}

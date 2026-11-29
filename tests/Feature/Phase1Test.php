<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed the full Phase 1 dataset (org, school, roles, demo data).
        $this->seed();
        User::query()->update(['must_change_password' => false]);

        $this->admin = User::where('email', 'admin@schoolos.local')->firstOrFail();

        // Pin the admin password for the login tests (the seeder takes its
        // password from env, which the test runner cannot reliably override
        // once .env has been loaded).
        $this->admin->forceFill(['password' => Hash::make('TestAdmin@123')])->save();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_login_succeeds_with_seeded_admin(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@schoolos.local',
            'password' => 'TestAdmin@123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@schoolos.local',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_renders_with_real_seeded_metrics(): void
    {
        $response = $this->actingAs($this->admin)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('metrics');
        $metrics = $response->viewData('metrics');

        // Real seeded demo data: 12 students, 15 classes, 4 teaching staff.
        $this->assertSame(12, $metrics['students']);
        $this->assertSame(15, $metrics['classes']);
        $this->assertSame(4, $metrics['teachers']);
        $this->assertSame(6, $metrics['employees']);
        $this->assertArrayHasKey('attendanceToday', $metrics);
        $this->assertArrayHasKey('feeOutstanding', $metrics);
    }

    public function test_dashboard_api_returns_real_metrics(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('metrics.students', 12)
            ->assertJsonPath('school.name', 'Demo Public School');
    }

    public function test_settings_page_loads_and_save_updates_school(): void
    {
        $school = $this->admin->school;

        $this->actingAs($this->admin)->get('/settings')->assertOk();

        $response = $this->actingAs($this->admin)->put('/settings', [
            'name' => 'Demo Public School',
            'city' => 'Patna',
            'state' => 'Bihar',
            'country' => 'IN',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd-m-Y',
            'receipt_prefix' => 'RCP',
            'receipt_next_no' => 1001,
            'grading_scale' => 'percentage',
            'pass_percentage' => 33,
            'working_days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
            'class_levels' => ['Nursery', 'Class 1'],
        ]);

        $response->assertRedirect(route('settings.index'));
        $this->assertDatabaseHas('schools', ['id' => $school->id, 'city' => 'Patna']);
        $this->assertDatabaseHas('system_settings', ['school_id' => $school->id, 'key' => 'receipt_prefix']);
    }

    public function test_settings_validation_rejects_bad_data(): void
    {
        $response = $this->actingAs($this->admin)->put('/settings', [
            'name' => '',
            'email' => 'not-an-email',
            'currency' => 'EURO',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'currency']);
    }

    public function test_global_search_finds_seeded_student(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/search?q=Aarav');

        $response->assertOk();
        $this->assertNotEmpty($response->json('results'));
    }

    public function test_global_search_requires_two_characters(): void
    {
        $this->actingAs($this->admin)->getJson('/search?q=A')
            ->assertOk()
            ->assertJsonPath('results', []);
    }

    public function test_placeholder_page_is_honest_about_phase(): void
    {
        $response = $this->actingAs($this->admin)->get('/placeholder/students');

        $response->assertOk();
        $response->assertSee('Phase 2');
    }

    public function test_design_system_and_profile_pages_load(): void
    {
        $this->actingAs($this->admin)->get('/design-system')->assertOk();
        $this->actingAs($this->admin)->get('/profile')->assertOk();
        $this->actingAs($this->admin)->get('/notifications')->assertOk();
    }

    public function test_logout_works(): void
    {
        $this->actingAs($this->admin)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}

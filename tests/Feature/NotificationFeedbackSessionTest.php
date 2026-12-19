<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Setting;
use App\Models\UserNotification;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\SeedsRoles;
use Tests\TestCase;

class NotificationFeedbackSessionTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
    }

    private function sessionInput(): array
    {
        $program = Program::factory()->create();
        app(\App\Services\AdmissionSettings::class)->save($this->makeUserWithRole('admin'), [
            'intent' => 'save', 'school_year' => '2026-2027', 'semester' => 2,
            'program_ids' => [$program->id], 'distinct_verifier' => true,
            'access_minutes' => 60, 'session_minutes' => 30, 'enabled' => true,
        ]);

        return ['school_year' => '2026-2027', 'semester' => 2,
            'program_id' => $program->id,
            'date' => now()->addDay()->toDateString(), 'start_time' => '09:00', 'end_time' => '10:00',
            'venue' => 'Retained room', 'capacity' => 10, 'status' => 'published',
            'operation_key' => (string) Str::uuid(), 'form_context' => 'session'];
    }

    public function test_saved_examination_feedback_survives_multiple_authenticated_polls(): void
    {
        $staff = $this->makeUserWithRole('registrar');
        $this->actingAs($staff)->from(route('staff.examinations.index'))
            ->post(route('staff.examinations.sessions.store'), $this->sessionInput())
            ->assertRedirect()->assertSessionHas('success', 'Examination session saved.');
        foreach (range(1, 3) as $ignored) {
            $this->getJson(route('notifications.poll'))->assertOk();
        }
        $this->get(route('staff.examinations.index'))->assertOk()->assertSee('Examination session saved.');
        $this->get(route('staff.examinations.index'))->assertOk()->assertDontSee('Examination session saved.');
        $this->assertDatabaseCount('entrance_examination_sessions', 1);
        $this->assertDatabaseCount('entrance_examination_events', 1);
    }

    public function test_rejected_input_and_errors_survive_polls_without_retaining_passwords(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        $input = array_replace($this->sessionInput(), ['date' => '2000-01-01',
            '_token' => 'Do not retain CSRF credentials', 'token' => 'Do not retain reset credentials',
            'password' => 'Never retain this', 'password_confirmation' => 'Never retain this',
            'current_password' => 'Never retain this']);
        $this->from(route('staff.examinations.index'))->post(route('staff.examinations.sessions.store'), $input)
            ->assertRedirect()->assertSessionHasErrors('date');
        foreach (range(1, 3) as $ignored) {
            $this->getJson(route('notifications.poll'))->assertOk();
        }
        $this->assertSame('Retained room', session()->getOldInput('venue'));
        foreach (['_token', 'token', 'password', 'password_confirmation', 'current_password'] as $field) {
            $this->assertArrayNotHasKey($field, session()->getOldInput());
        }
        $this->get(route('staff.examinations.index'))->assertOk()->assertSee('data-exam-errors', false)
            ->assertSee('Retained room');
        $this->get(route('staff.examinations.index'))->assertOk()->assertDontSee('data-exam-errors', false);
        $this->assertDatabaseCount('entrance_examination_sessions', 0);
        $this->assertDatabaseCount('entrance_examination_events', 0);
    }

    public function test_polling_keeps_recipient_scope_and_unread_counts_with_pending_feedback(): void
    {
        $owner = $this->makeUserWithRole('cashier');
        $other = $this->makeUserWithRole('cashier');
        foreach ([$owner, $other] as $user) {
            UserNotification::create(['user_id' => $user->id, 'title' => 'Private '.$user->id,
                'message' => 'Scoped notification', 'type' => 'info']);
        }
        $this->actingAs($owner)->withSession(['warning' => 'Review the payment.', '_flash.old' => ['warning']]);
        $this->getJson(route('cashier.notifications.poll'))->assertOk()->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'notifications')->assertJsonPath('notifications.0.title', 'Private '.$owner->id);
        $this->assertSame('Review the payment.', session('warning'));
        $this->assertDatabaseCount('user_notifications', 2);
        $this->assertSame(2, UserNotification::whereNull('read_at')->count());
    }

    public function test_a_stored_legacy_login_without_an_idle_marker_requires_sign_in_instead_of_polling_indefinitely(): void
    {
        $user = $this->makeUserWithRole('student', ['password' => bcrypt('SyntheticPassword123!')]);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'SyntheticPassword123!'])
            ->assertRedirect()->assertSessionHas('last_user_activity_at');
        $this->assertTrue(session()->has(auth()->guard()->getName()));
        session()->forget('last_user_activity_at');

        $this->getJson(route('notifications.poll'))->assertUnauthorized();
        $this->assertGuest();
        $this->getJson(route('notifications.poll'))->assertUnauthorized();
    }

    public function test_polling_cannot_restore_a_remember_cookie_but_foreground_navigation_can(): void
    {
        $user = $this->makeUserWithRole('student', ['remember_token' => Str::random(60)]);
        $name = auth()->guard()->getRecallerName();
        $cookie = $user->id.'|'.$user->remember_token.'|'.$user->password;
        auth()->forgetGuards();

        $this->withCredentials()->withCookie($name, $cookie)->getJson(route('notifications.poll'))
            ->assertUnauthorized()->assertCookieMissing($name)->assertJsonMissingPath('notifications');
        $this->assertGuest();

        auth()->forgetGuards();
        $this->get(route('portal.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(session('last_user_activity_at'));
        $this->getJson(route('notifications.poll'))->assertOk();

        try {
            $this->travel(\App\Support\SecuritySettings::sessionMinutes())->minutes();
            $this->getJson(route('notifications.poll'))->assertUnauthorized()->assertCookieExpired($name);
            $this->assertGuest();
        } finally {
            $this->travelBack();
        }
    }
}

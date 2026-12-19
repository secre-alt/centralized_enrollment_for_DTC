<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class PublicSignInFeedbackTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_expired_accountless_examination_access_keeps_feedback_on_the_recovery_form(): void
    {
        $this->get('/apply/examination')->assertRedirect(route('public.application.status.form'));

        $this->get(route('public.application.status.form'))->assertOk()
            ->assertSee('Your private examination session is unavailable or has expired.')
            ->assertSee('class="alert alert-danger status-error"', false)
            ->assertDontSee('class="dtc-modal-error"', false);
    }

    public function test_lookup_validation_remains_inline_and_does_not_become_sign_in_feedback(): void
    {
        $this->from(route('public.application.status.form'))
            ->post(route('public.application.status'), ['reference_no' => '', 'email' => 'invalid'])
            ->assertRedirect(route('public.application.status.form'))
            ->assertSessionHasErrors(['reference_no', 'email']);

        $this->get(route('public.application.status.form'))->assertOk()
            ->assertSee("We couldn't find your application.", false)
            ->assertDontSee('class="dtc-modal-error"', false)
            ->assertDontSee('dtc-modal-input--error', false);
    }

    public function test_wrong_credentials_return_to_recovery_with_only_sign_in_feedback(): void
    {
        $this->from(route('public.application.status.form'))->post(route('login'), [
            'email' => 'unknown@example.test', 'password' => 'Never retain this password',
        ])->assertRedirect(route('public.application.status.form'))
            ->assertSessionHasErrors(['email' => 'Invalid email or password.'], null, 'signin');

        $this->assertGuest();
        $this->assertArrayNotHasKey('password', session()->getOldInput());
        $this->get(route('public.application.status.form'))->assertOk()
            ->assertSee('class="dtc-modal-error"', false)
            ->assertSee('Invalid email or password.')
            ->assertDontSee("We couldn't find your application.", false)
            ->assertDontSee('Never retain this password');
    }

    public function test_sign_in_validation_uses_its_own_error_bag_without_losing_fields(): void
    {
        $this->from(route('public.application.status.form'))->post(route('login'), [
            'email' => 'invalid', 'password' => '',
        ])->assertRedirect(route('public.application.status.form'))
            ->assertSessionHasErrors(['email', 'password'], null, 'signin');

        $this->assertGuest();
        $this->get(route('public.application.status.form'))->assertOk()
            ->assertSee('class="dtc-modal-error"', false)
            ->assertDontSee("We couldn't find your application.", false);
    }

    public function test_locked_account_feedback_stays_with_sign_in_and_does_not_authenticate(): void
    {
        $this->seedRoles();
        $account = $this->makeUserWithRole('student', ['status' => 'locked', 'password' => bcrypt('Correct-password-123!')]);
        $this->from(route('public.application.status.form'))->post(route('login'), [
            'email' => $account->email, 'password' => 'Correct-password-123!',
        ])->assertRedirect(route('public.application.status.form'))
            ->assertSessionHasErrors(['email' => 'Your account is locked. Please contact the Administrator.'], null, 'signin');

        $this->assertGuest();
        $this->get(route('public.application.status.form'))->assertOk()
            ->assertSee('class="dtc-modal-error"', false)
            ->assertDontSee("We couldn't find your application.", false);
    }

    public function test_expired_authenticated_session_default_feedback_still_renders_on_login(): void
    {
        $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put(
            'default', new \Illuminate\Support\MessageBag(['email' => 'Please sign in again.'])
        )])->get(route('login'))->assertOk()
            ->assertSee('class="dtc-modal-error"', false)
            ->assertSee('Please sign in again.');
    }

    public function test_success_after_failed_sign_in_does_not_leave_stale_authentication_feedback(): void
    {
        $this->seedRoles();
        $account = $this->makeUserWithRole('student', ['status' => 'active', 'password' => bcrypt('Correct-password-123!')]);
        $this->from(route('public.application.status.form'))->post(route('login'), [
            'email' => $account->email, 'password' => 'wrong-password',
        ])->assertSessionHasErrors('email', null, 'signin');
        $this->get(route('public.application.status.form'))->assertSee('Invalid email or password.');

        $this->post(route('login'), ['email' => $account->email, 'password' => 'Correct-password-123!'])
            ->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($account);
        $this->assertFalse(session('errors', new \Illuminate\Support\ViewErrorBag)->getBag('signin')->any());
    }
}

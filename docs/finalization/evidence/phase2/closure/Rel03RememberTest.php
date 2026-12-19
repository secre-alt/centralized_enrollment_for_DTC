<?php

namespace Tests\Browser;

class Rel03RememberTest extends \Tests\Feature\NotificationFeedbackSessionTest
{
    public function test_polling_cannot_restore_a_remember_cookie_but_foreground_navigation_can(): void
    {
        $user = $this->makeUserWithRole('student', ['remember_token' => \Illuminate\Support\Str::random(60)]);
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
    }
}

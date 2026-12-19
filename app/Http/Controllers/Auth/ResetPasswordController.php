<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    /**
     * Show the password reset form.
     * GET /reset-password/{token}
     */
    public function showResetForm(Request $request, string $token)
    {
        $validated = $request->validate(['email' => ['nullable', 'string', 'max:255']]);
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $validated['email'] ?? '',
        ]);
    }

    /**
     * Handle the password reset submission.
     * POST /reset-password
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token'                 => ['required', 'string'],
            'email'                 => ['required', 'email'],
            'password'              => \App\Support\SecuritySettings::passwordRules(),
            'password_confirmation' => ['required'],
        ]);

        $case = app(\App\Services\ApplicantActivationService::class)->caseForEmail($request->input('email'));
        if ($case && ($case->application->user?->status !== 'active' || ! $case->application->user?->email_verified_at)) {
            return back()->withErrors(['email' => 'Use the eligible applicant activation link to set your password.']);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            // Redirect to the landing page; the success flash will auto-open
            // the sign-in modal via dtc-app.js if you wire that up, or just
            // show the toast notification.
            return redirect()->route('landing')
                ->with('success', 'Password reset. You can now sign in.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}

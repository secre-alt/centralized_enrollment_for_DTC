<?php

namespace App\Services;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class ApplicantActivationService
{
    public function caseForEmail(string $email): ?AdmissionCase
    {
        return AdmissionCase::whereHas('application', fn ($q) => $q->where('email', $email))->first();
    }

    public function activate(AdmissionCase $snapshot, array $credentials): string
    {
        return DB::transaction(function () use ($snapshot, $credentials) {
            $application = Application::whereKey($snapshot->application_id)->lockForUpdate()->firstOrFail();
            $case = AdmissionCase::whereKey($snapshot->id)->lockForUpdate()->firstOrFail();
            app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'activate');
            $user = User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            if ($user->status !== 'pending' || $user->email_verified_at || $user->email !== $application->email
                || $user->email !== $credentials['email'] || ! $user->hasRole('new_applicant')) {
                return Password::INVALID_USER;
            }

            // The user lock serializes token validation AND broker deletion across setup requests.
            return Password::broker('users')->reset($credentials, function ($resolved, $password) use ($user) {
                abort_unless($resolved->id === $user->id, 403);
                $user->forceFill(['password' => Hash::make($password), 'email_verified_at' => now(), 'status' => 'active'])->save();
            });
        }, 3);
    }
}

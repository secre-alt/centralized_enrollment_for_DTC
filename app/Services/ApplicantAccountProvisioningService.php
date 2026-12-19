<?php

namespace App\Services;

use App\Models\AdmissionCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplicantAccountProvisioningService
{
    /** Called while the qualification transaction owns the application and case locks. */
    public function provision(AdmissionCase $case): User
    {
        app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'provision');
        $application = $case->application()->firstOrFail();
        if ($application->user_id) {
            $user = User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            if ($user->email !== $application->email || ! $user->hasRole('new_applicant')) {
                throw ValidationException::withMessages(['admission' => 'The linked identity requires Registrar reconciliation.']);
            }

            return $user;
        }
        if (User::where('email', $application->email)->exists()) {
            throw ValidationException::withMessages(['admission' => 'An existing account conflicts with this applicant. No identity was merged; Registrar reconciliation is required.']);
        }
        $user = User::create(['name' => $application->full_name, 'email' => $application->email,
            'status' => 'pending', 'password' => Hash::make(Str::random(64))]);
        $user->assignRole('new_applicant');
        $application->update(['status' => 'approved', 'user_id' => $user->id]);
        DB::table('admission_deliveries')->insertOrIgnore(['admission_case_id' => $case->id,
            'intent_key' => 'activation:'.$case->id, 'kind' => 'activation', 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasFactory;

    protected $attributes = ['requires_section_assignment' => false];

    protected $fillable = [
        'original_cohort_id',
        'prescribed_subject_ids',
        'requires_section_assignment',
        'user_id',
        'program_id',
        'year_level',
        'semester',
        'school_year',
        'is_irregular',
        'subject_ids',
        'status',
        'remarks',
        'is_paid',
    ];

    protected $casts = [
        'prescribed_subject_ids' => 'array',
        'requires_section_assignment' => 'boolean',
        'subject_ids' => 'array',
        'is_paid' => 'boolean',
        'is_irregular' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForAlumniReview($query)
    {
        return $query->where('status', 'approved')->where('is_paid', true);
    }

    public function scopeAwaitingRegistrarReview(Builder $query): Builder
    {
        return $query->where(fn (Builder $review) => $review
            ->where(fn (Builder $pending) => $pending->where('status', 'pending')
                ->where(fn (Builder $ready) => $ready->where('requires_section_assignment', true)
                    ->orWhere(fn (Builder $paid) => $paid->where('is_paid', true)
                        ->whereHas('payment', fn (Builder $payment) => $payment->where('status', 'verified')))))
            ->orWhere(fn (Builder $resubmitted) => $resubmitted->where('status', 'rejected')->where('is_paid', true)
                ->whereHas('payment', fn (Builder $payment) => $payment->where('status', 'verified')->where('refund_status', '!=', 'refunded'))
                ->whereHas('replacementRequests', fn (Builder $revision) => $revision->where('status', 'reopen_requested'))));
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function originalCohort()
    {
        return $this->belongsTo(TimetableDraft::class, 'original_cohort_id');
    }

    public function hasFullPrescribedLoad(): bool
    {
        $required = $this->prescribed_subject_ids ?? CourseSubject::where('program_id', $this->program_id)
            ->where('year_level', $this->year_level)->where('semester', $this->semester)->pluck('id')->all();
        $selected = array_map('intval', $this->subject_ids ?? []);
        $required = array_map('intval', $required);
        sort($selected);
        sort($required);

        return $required !== [] && $selected === $required;
    }

    public function creditedSubjects()
    {
        return $this->hasMany(CreditedSubject::class);
    }

    public function replacementRequests()
    {
        return $this->hasMany(EnrollmentReplacementRequest::class);
    }

    public function subjectOfferings()
    {
        return $this->hasMany(EnrollmentSubjectOffering::class);
    }

    /**
     * Resolve the student's admission classification for display
     * (regular / transferee / shiftee / returnee / cross_enrollee).
     *
     * Prefers student_profiles.admission_type (set once the student is
     * promoted from new_applicant). Falls back to the linked approved
     * application's academic_status for students who haven't paid yet
     * (student_profiles doesn't exist until payment confirmation).
     */
    public function resolveClassification(): string
    {
        $profile = $this->user?->studentProfile;
        if ($profile) {
            return $profile->admission_type;
        }

        $application = \App\Models\Application::where('user_id', $this->user_id)
            ->where('status', 'approved')
            ->latest()
            ->first();

        return $application->academic_status ?? 'new_student';
    }

    public function payment()
    {
        // Always resolve the latest payment attempt.
        // This handles walk-in payments, GCash submissions,
        // rejected payments, and subsequent resubmissions.
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function isUnpaidResubmissionFor(Enrollment $original): bool
    {
        return $this->id !== $original->id && (int) $this->user_id === (int) $original->user_id
            && (int) $this->program_id === (int) $original->program_id
            && $this->school_year === $original->school_year && (int) $this->semester === (int) $original->semester
            && $this->status === 'pending' && ! $this->is_paid
            && ! $this->payments()->exists() && ! $this->replacementRequests()->exists();
    }
}

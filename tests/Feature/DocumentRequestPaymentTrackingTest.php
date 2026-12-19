<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\DocumentPaymentProof;
use App\Models\DocumentPaymentNotificationOutbox;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Setting;
use App\Models\UserNotification;
use App\Mail\DocumentRequestUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Event;
use Tests\SeedsRoles;
use Tests\TestCase;

class DocumentRequestPaymentTrackingTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
    }

    public function test_released_documents_are_read_only_in_ui_and_status_endpoint(): void
    {
        Mail::fake();
        $owner = $this->makeUserWithRole('alumni');
        $document = DocumentRequest::create([
            'user_id' => $owner->id, 'document_type' => 'certification', 'copies' => 1,
            'status' => 'released', 'fee' => 20, 'is_paid' => true,
            'payment_method' => 'walk_in', 'payment_status' => 'verified', 'remarks' => 'Collected',
        ]);
        $this->actingAs($this->makeUserWithRole('registrar'));
        $this->get(route('registrar.documents.index'))->assertOk()
            ->assertSee('Completed')
            ->assertDontSee('data-target="#statusModal'.$document->id.'"', false)
            ->assertDontSee('id="statusModal'.$document->id.'"', false);
        foreach (['submitted', 'processing', 'ready', 'released'] as $status) {
            $this->post(route('registrar.documents.status', $document), ['status' => $status, 'remarks' => 'Changed'])
                ->assertSessionHasErrors('status');
            $this->assertSame('released', $document->fresh()->status);
            $this->assertSame('Collected', $document->fresh()->remarks);
            $this->assertSame('verified', $document->fresh()->payment_status);
        }
        $this->assertSame(0, AuditLog::where('action', 'document_request.status_changed')->count());
        Mail::assertNothingSent();
    }

    public function test_alumni_payment_action_matches_booking_payment_attention_rules(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        $slot = AppointmentSlot::create([
            'date' => today()->addDay()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_bookings' => 1,
            'status' => 'open',
        ]);
        $appointment = Appointment::create([
            'user_id' => $alumni->id,
            'appointment_slot_id' => $slot->id,
            'document_type' => 'certification',
            'status' => 'confirmed',
        ]);
        $document = $this->makeDocumentRequest($alumni, [
            'appointment_id' => $appointment->id,
            'document_type' => 'certification',
            'status' => 'ready',
        ]);

        $this->actingAs($alumni)->get(route('portal.documents.index'))->assertOk()
            ->assertSee('>Payment details</a>', false)
            ->assertDontSee('>Review payment</a>', false);

        $appointment->update(['status' => 'cancelled']);
        $this->get(route('portal.documents.index'))->assertOk()
            ->assertSee('>Review payment</a>', false)
            ->assertDontSee('>Payment details</a>', false);

        $document->update(['fee' => 0]);
        $this->get(route('portal.documents.index'))->assertOk()
            ->assertSee('No Payment Required')
            ->assertDontSee('>Review payment</a>', false)
            ->assertDontSee('>Payment details</a>', false);

        $document->update(['fee' => 50, 'status' => 'cancelled']);
        $this->get(route('portal.documents.index'))->assertOk()
            ->assertDontSee('>Review payment</a>', false)
            ->assertDontSee('>Payment details</a>', false);

        $document->update(['status' => 'ready', 'is_paid' => true, 'payment_status' => 'verified']);
        $this->get(route('portal.documents.index'))->assertOk()
            ->assertDontSee('>Review payment</a>', false)
            ->assertDontSee('>Payment details</a>', false);
    }

    public function test_alumni_can_submit_gcash_proof_as_pending_without_marking_request_paid(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        $cashier = $this->makeUserWithRole('cashier');
        $registrar = $this->makeUserWithRole('registrar');
        Storage::disk('local')->put('gcash/official-qr.png', 'configured-qr');
        Setting::set('gcash_qr_path', 'gcash/official-qr.png');

        $response = $this->actingAs($alumni)->post(route('portal.documents.store'), [
            'purpose' => 'Employment requirements',
            'document_type' => 'tor',
            'copies' => 2,
            'payment_method' => 'gcash_qr',
            'reference_number' => 'GCASH-REF-103',
            'appointment_slot_id' => AppointmentSlot::factory()->create()->id,
            'proof_of_payment' => UploadedFile::fake()->image('proof.png'),
        ]);

        $response->assertRedirect(route('portal.documents.index'))->assertSessionHasNoErrors();
        $documentRequest = DocumentRequest::firstOrFail();
        $this->assertSame('pending_verification', $documentRequest->payment_status);
        $this->assertFalse($documentRequest->is_paid);
        $this->assertSame('100.00', $documentRequest->fee);
        $payment = $documentRequest;
        $this->assertNull($documentRequest->payment_appointment_id);
        $this->assertSame('GCASH-REF-103', $payment->reference_number);
        Storage::disk('local')->assertExists($payment->proof_of_payment);
        $this->assertStringStartsWith('document-request-proofs/', $payment->proof_of_payment);
        $this->assertDatabaseCount('appointment_payments', 0);
        $this->assertSame(0, $registrar->userNotifications()->where('title', 'Document Payment Verified')->count());
        $this->assertDatabaseCount('document_payment_notification_outbox', 0);
    }

    public function test_alumni_can_submit_multiple_standalone_documents_and_quantities(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        $slot = AppointmentSlot::factory()->create();

        $this->actingAs($alumni)->post(route('portal.documents.store'), [
            'documents' => [
                ['document_type' => 'tor', 'copies' => 1],
                ['document_type' => 'diploma', 'copies' => 1],
                ['document_type' => 'certification', 'copies' => 2],
            ],
            'appointment_slot_id' => $slot->id,
            'payment_method' => 'walk_in',
            'purpose' => 'Employment',
        ])->assertRedirect(route('portal.documents.index'))->assertSessionHasNoErrors();

        $requests = DocumentRequest::where('user_id', $alumni->id)->orderBy('id')->get();
        $this->assertCount(3, $requests);
        $this->assertSame(['tor', 'diploma', 'certification'], $requests->pluck('document_type')->all());
        $this->assertSame(['50.00', '100.00', '60.00'], $requests->pluck('fee')->all());
        $this->assertSame([1, 1, 2], $requests->pluck('copies')->all());
        $this->assertDatabaseCount('appointment_payments', 0);

        $this->actingAs($alumni)->get(route('portal.documents.index'))
            ->assertOk()
            ->assertSee('Transcript of Records')
            ->assertSee('Diploma')
            ->assertSee('Certification')
            ->assertDontSee('Appointment combined total');
    }

    public function test_student_and_alumni_document_selection_use_the_shared_redesigned_cards(): void
    {
        $student = $this->makeUserWithRole('student');
        $alumni = $this->makeUserWithRole('alumni');

        $this->actingAs($student)->get(route('portal.documents.create'))
            ->assertOk()
            ->assertSee('data-document-submission', false)
            ->assertSee('data-document-option', false)
            ->assertSee('per copy')
            ->assertSee('data-document-field', false)
            ->assertDontSee('name="appointment_slot_id"', false);

        $this->actingAs($alumni)->get(route('portal.documents.create'))
            ->assertOk()
            ->assertSee('data-document-submission', false)
            ->assertSee('data-document-option', false)
            ->assertSee('per copy')
            ->assertSee('data-document-field', false)
            ->assertDontSee('name="appointment_slot_id"', false);
    }

    public function test_alumni_rejects_mixed_formats_but_needs_no_slot(): void
    {
        $alumni = $this->makeUserWithRole('alumni');

        $this->actingAs($alumni)->post(route('portal.documents.store'), [
            'purpose' => 'Employment requirements',
            'document_type' => 'tor',
            'copies' => 1,
            'documents' => [['document_type' => 'diploma', 'copies' => 1]],
            'payment_method' => 'walk_in',
        ])->assertSessionHasErrors('documents');

        $this->actingAs($alumni)->post(route('portal.documents.store'), [
            'purpose' => 'Employment requirements',
            'documents' => [
                ['document_type' => 'tor', 'copies' => 1],
                ['document_type' => 'diploma', 'copies' => 1],
            ],
            'payment_method' => 'walk_in',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('document_requests', 2);
    }

    public function test_alumni_cannot_submit_gcash_claim_without_a_configured_official_qr(): void
    {
        $alumni = $this->makeUserWithRole('alumni');

        $this->actingAs($alumni)->from(route('portal.documents.create'))
            ->post(route('portal.documents.store'), [
                'purpose' => 'Employment requirements',
                'appointment_slot_id' => AppointmentSlot::factory()->create()->id,
            'document_type' => 'tor',
                'copies' => 1,
                'payment_method' => 'gcash_qr',
                'reference_number' => 'GCASH-REF-104',
                'proof_of_payment' => UploadedFile::fake()->image('proof.png'),
            ])
            ->assertRedirect(route('portal.documents.create'))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_gcash_proof_must_have_an_allowed_detected_content_type(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        Storage::disk('local')->put('gcash/official-qr.png', 'configured-qr');
        Setting::set('gcash_qr_path', 'gcash/official-qr.png');

        $this->actingAs($alumni)->from(route('portal.documents.create'))
            ->post(route('portal.documents.store'), [
                'purpose' => 'Employment requirements',
                'document_type' => 'tor',
                'copies' => 1,
                'payment_method' => 'gcash_qr',
                'reference_number' => 'GCASH-REF-105',
                'proof_of_payment' => UploadedFile::fake()->create('proof.txt', 20, 'text/plain'),
            ])
            ->assertRedirect(route('portal.documents.create'))
            ->assertSessionHasErrors('proof_of_payment');

        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_cashier_can_verify_gcash_only_after_entering_the_exact_received_amount(): void
    {
        $cashier = $this->makeUserWithRole('cashier');
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $documentRequest = $this->makeDocumentRequest($alumni, [
            'payment_method' => 'gcash_qr',
            'payment_status' => 'pending_verification',
            'reference_number' => 'GCASH-REF-200',
            'proof_of_payment' => 'document-request-proofs/gcash.png',
        ]);
        Storage::disk('local')->put($documentRequest->proof_of_payment, 'private-proof');
        $verifyUrl = route('cashier.document-payments.verify-gcash', $documentRequest);

        $this->actingAs($cashier)->from(route('cashier.document-payments.show', $documentRequest))
            ->post($verifyUrl, ['amount_received' => '55.00', 'receipt_no' => 'DTC-GC-200'])
            ->assertSessionHasErrors('amount_received');
        $this->assertSame('pending_verification', $documentRequest->fresh()->payment_status);
        $this->assertFalse($documentRequest->fresh()->is_paid);

        $this->actingAs($cashier)->post($verifyUrl, ['amount_received' => '50.00', 'receipt_no' => 'DTC-GC-200'])
            ->assertRedirect(route('cashier.document-payments.show', $documentRequest));

        $outboxEvent = DocumentPaymentNotificationOutbox::firstOrFail();
        $this->assertSame('pending', $outboxEvent->status);
        $this->artisan('document-payment-notifications:process')->assertExitCode(0);

        $documentRequest->refresh();
        $this->assertSame('verified', $documentRequest->payment_status);
        $this->assertTrue($documentRequest->is_paid);
        $this->assertSame($cashier->id, $documentRequest->verified_by);

        $notice = $registrar->userNotifications()->where('title', 'Document Payment Verified')->firstOrFail();
        $this->assertSame(route('registrar.documents.index'), $notice->link);
        $this->assertStringContainsString($alumni->name, $notice->message);
        $this->assertStringContainsString('Transcript of Records', $notice->message);
        $this->assertStringContainsString('PHP 50.00', $notice->message);
        $this->assertStringContainsString('GCash', $notice->message);
        $this->assertStringNotContainsString('private-proof', $notice->message);
        $this->assertStringNotContainsString('GCASH-REF-200', $notice->message);
        $this->actingAs($registrar)->get($notice->link)->assertOk();
    }

    public function test_alumni_and_cashier_payment_screens_render_with_private_qr_and_request_details(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        $cashier = $this->makeUserWithRole('cashier');
        Storage::disk('local')->put('gcash/official-qr.png', 'configured-qr');
        Setting::set('gcash_qr_path', 'gcash/official-qr.png');
        $documentRequest = $this->makeDocumentRequest($alumni, [
            'payment_method' => 'gcash_qr',
            'payment_status' => 'pending_verification',
            'reference_number' => 'GCASH-REF-300',
            'proof_of_payment' => 'document-request-proofs/proof.png',
        ]);
        Storage::disk('local')->put($documentRequest->proof_of_payment, 'private-proof');

        $this->actingAs($alumni)->get(route('portal.documents.create'))
            ->assertOk()->assertSee('GCash')->assertSee('Official DTC GCash QR code');
        $this->actingAs($alumni)->get(route('portal.documents.index'))
            ->assertOk()->assertSee('Under verification');
        $this->actingAs($cashier)->get(route('cashier.document-payments.index'))
            ->assertOk()->assertSee('Document Fee Payments');
        $this->actingAs($cashier)->get(route('cashier.document-payments.show', $documentRequest))
            ->assertOk()->assertSee('GCASH-REF-300')->assertSee('css/cashier-payment-pages.css');
    }

    public function test_cashier_can_verify_a_walk_in_payment_with_exact_amount_and_manual_receipt(): void
    {
        $cashier = $this->makeUserWithRole('cashier');
        $registrar = $this->makeUserWithRole('registrar');
        $student = $this->makeUserWithRole('student');
        $documentRequest = $this->makeDocumentRequest($student, ['payment_method' => 'walk_in']);

        $response = $this->actingAs($cashier)->post(route('cashier.document-payments.verify-walk-in', $documentRequest), [
            'amount_received' => '50.00',
            'receipt_no' => 'DTC-OR-2026-1001',
        ]);

        $response->assertRedirect(route('cashier.document-payments.show', $documentRequest));
        $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        $documentRequest->refresh();
        $this->assertSame('verified', $documentRequest->payment_status);
        $this->assertTrue($documentRequest->is_paid);
        $this->assertSame('50.00', $documentRequest->amount_received);
        $this->assertSame('DTC-OR-2026-1001', $documentRequest->receipt_no);
        $this->assertSame($cashier->id, $documentRequest->verified_by);
        $this->assertNotNull($documentRequest->verified_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'document_payment.verified', 'user_id' => $cashier->id]);

        $notice = $registrar->userNotifications()->where('title', 'Document Payment Verified')->firstOrFail();
        $this->assertSame(route('registrar.documents.index'), $notice->link);
        $this->assertStringContainsString($student->name, $notice->message);
        $this->assertStringContainsString('Transcript of Records', $notice->message);
        $this->assertStringContainsString('PHP 50.00', $notice->message);
        $this->assertStringContainsString('Cash / walk-in', $notice->message);
        $this->actingAs($registrar)->get($notice->link)->assertOk();
    }

    public function test_notification_persistence_failure_does_not_undo_verified_payment(): void
    {
        Mail::fake();
        $cashier = $this->makeUserWithRole('cashier');
        $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $documentRequest = $this->makeDocumentRequest($alumni);
        $event = 'eloquent.creating: ' . UserNotification::class;
        Event::listen($event, function () {
            throw new \RuntimeException('Simulated notification persistence failure.');
        });

        try {
            $this->actingAs($cashier)->post(route('cashier.document-payments.verify-walk-in', $documentRequest), [
                'amount_received' => '50.00',
                'receipt_no' => 'DTC-OR-FAILURE',
            ])->assertRedirect(route('cashier.document-payments.show', $documentRequest));
        } finally {
            Event::forget($event);
        }

        $this->assertTrue($documentRequest->fresh()->is_paid);
        $this->assertSame('verified', $documentRequest->fresh()->payment_status);
        $this->assertSame(1, AuditLog::where('action', 'document_payment.verified')->count());
        $outboxEvent = DocumentPaymentNotificationOutbox::firstOrFail();
        $this->assertSame('pending', $outboxEvent->status);
        $this->assertSame(0, $outboxEvent->attempts);

        Event::listen($event, function () {
            throw new \RuntimeException('Simulated notification persistence failure.');
        });
        $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        Event::forget($event);
        $outboxEvent->refresh();
        $this->assertSame('pending', $outboxEvent->status);
        $this->assertSame(1, $outboxEvent->attempts);
        $outboxEvent->update(['available_at' => now()->subSecond()]);

        $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        $this->assertSame('delivered', $outboxEvent->fresh()->status);
        $this->assertSame(1, UserNotification::where('title', 'Document Payment Verified')->count());
    }

    public function test_outbox_marks_event_failed_after_bounded_delivery_attempts(): void
    {
        $cashier = $this->makeUserWithRole('cashier');
        $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $request = $this->makeDocumentRequest($alumni);
        $this->actingAs($cashier)->post(route('cashier.document-payments.verify-walk-in', $request), [
            'amount_received' => '50.00', 'receipt_no' => 'DTC-OR-FAILED',
        ]);

        $event = DocumentPaymentNotificationOutbox::firstOrFail();
        $event->update(['max_attempts' => 1, 'available_at' => now()->subSecond()]);
        $listener = 'eloquent.creating: ' . UserNotification::class;
        Event::listen($listener, function () {
            throw new \RuntimeException('Simulated persistent storage failure.');
        });
        try {
            $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        } finally {
            Event::forget($listener);
        }

        $this->assertSame('failed', $event->fresh()->status);
        $this->assertSame(1, $event->fresh()->attempts);
        $this->assertSame(\RuntimeException::class, $event->fresh()->last_error);
        $this->assertSame('verified', $request->fresh()->payment_status);
    }

    public function test_outbox_retry_after_acknowledgement_failure_creates_only_one_notification(): void
    {
        $cashier = $this->makeUserWithRole('cashier');
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $request = $this->makeDocumentRequest($alumni);
        $this->actingAs($cashier)->post(route('cashier.document-payments.verify-walk-in', $request), [
            'amount_received' => '50.00', 'receipt_no' => 'DTC-OR-ACK',
        ]);

        $event = DocumentPaymentNotificationOutbox::firstOrFail();
        $listener = 'eloquent.updating: ' . DocumentPaymentNotificationOutbox::class;
        Event::listen($listener, function ($outbox) {
            if ($outbox->status === 'delivered') {
                throw new \RuntimeException('Simulated acknowledgement failure.');
            }
        });
        try {
            $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        } finally {
            Event::forget($listener);
        }

        $this->assertSame('pending', $event->fresh()->status);
        $this->assertSame(1, $event->fresh()->attempts);
        $this->assertSame(0, $registrar->userNotifications()->where('event_key', $event->event_key)->count());

        $event->refresh()->update(['available_at' => now()->subSecond()]);
        $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        $this->artisan('document-payment-notifications:process')->assertExitCode(0);

        $this->assertSame('delivered', $event->fresh()->status);
        $this->assertSame(1, $registrar->userNotifications()->where('event_key', $event->event_key)->count());
    }

    public function test_cashier_cannot_verify_an_inconsistent_amount_or_verify_twice(): void
    {
        $cashier = $this->makeUserWithRole('cashier');
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $documentRequest = $this->makeDocumentRequest($alumni);
        $route = route('cashier.document-payments.verify-walk-in', $documentRequest);

        $this->actingAs($cashier)->from(route('cashier.document-payments.show', $documentRequest))
            ->post($route, ['amount_received' => '49.00', 'receipt_no' => 'DTC-OR-1'])
            ->assertSessionHasErrors('amount_received');

        $this->assertFalse($documentRequest->fresh()->is_paid);

        $this->actingAs($cashier)->post($route, ['amount_received' => '50.00', 'receipt_no' => 'DTC-OR-1'])
            ->assertSessionHasNoErrors();

        $this->actingAs($cashier)->from(route('cashier.document-payments.show', $documentRequest))
            ->post($route, ['amount_received' => '50.00', 'receipt_no' => 'DTC-OR-2'])
            ->assertSessionHasErrors('payment');

        $this->assertSame(1, AuditLog::where('action', 'document_payment.verified')->count());
        $this->assertSame('DTC-OR-1', $documentRequest->fresh()->receipt_no);
        $this->assertSame(1, DocumentPaymentNotificationOutbox::where('document_request_id', $documentRequest->id)->count());
        $this->assertSame(0, $registrar->userNotifications()->where('title', 'Document Payment Verified')->count());
        $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        $this->artisan('document-payment-notifications:process')->assertExitCode(0);
        $this->assertSame(1, $registrar->userNotifications()->where('title', 'Document Payment Verified')->count());
    }

    public function test_cashier_can_reject_and_alumni_can_resubmit_gcash_payment(): void
    {
        $cashier = $this->makeUserWithRole('cashier');
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        Storage::disk('local')->put('gcash/official-qr.png', 'configured-qr');
        Setting::set('gcash_qr_path', 'gcash/official-qr.png');
        $documentRequest = $this->makeDocumentRequest($alumni, [
            'payment_method' => 'gcash_qr',
            'payment_status' => 'pending_verification',
            'reference_number' => 'OLD-REF',
            'proof_of_payment' => 'document-request-proofs/old.png',
        ]);
        Storage::disk('local')->put($documentRequest->proof_of_payment, 'old-proof');

        $this->actingAs($cashier)->post(route('cashier.document-payments.reject', $documentRequest), [
            'rejection_reason' => 'The reference does not match the receiving account records.',
        ])->assertSessionHasNoErrors();

        $documentRequest->refresh();
        $this->assertSame('rejected', $documentRequest->payment_status);
        $this->assertFalse($documentRequest->is_paid);
        $this->assertSame('The reference does not match the receiving account records.', $documentRequest->payment_rejection_reason);
        $this->assertSame($cashier->id, $documentRequest->rejected_by);
        $this->assertNotNull($documentRequest->rejected_at);
        $this->assertNull($documentRequest->verified_at);
        $this->assertSame(0, $registrar->userNotifications()->where('title', 'Document Payment Verified')->count());
        $this->assertDatabaseCount('document_payment_notification_outbox', 0);

        $response = $this->actingAs($alumni)->post(route('portal.documents.payment.submit', $documentRequest), [
            'reference_number' => 'NEW-REF',
            'proof_of_payment' => UploadedFile::fake()->image('new-proof.png'),
        ]);

        $response->assertRedirect(route('portal.payments.document', $documentRequest))->assertSessionHasNoErrors();
        $documentRequest->refresh();
        $this->assertSame('pending_verification', $documentRequest->payment_status);
        $this->assertSame('NEW-REF', $documentRequest->reference_number);
        $this->assertNull($documentRequest->payment_rejection_reason);
        $this->assertFalse($documentRequest->is_paid);
        $this->assertSame(1, AuditLog::where('action', 'document_payment.rejected')->count());
        $this->assertSame(1, AuditLog::where('action', 'document_payment.resubmitted')->count());
        $proofs = DocumentPaymentProof::where('document_request_id', $documentRequest->id)->oldest('id')->get();
        $this->assertCount(2, $proofs);
        $this->assertSame('rejected', $proofs[0]->status);
        $this->assertSame('The reference does not match the receiving account records.', $proofs[0]->rejection_reason);
        $this->assertSame('pending', $proofs[1]->status);
        Storage::disk('local')->assertExists('document-request-proofs/old.png');
        Storage::disk('local')->assertExists($documentRequest->proof_of_payment);
    }

    public function test_only_owner_and_cashier_can_open_private_payment_proof(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        $otherAlumni = $this->makeUserWithRole('alumni');
        $registrar = $this->makeUserWithRole('registrar');
        $cashier = $this->makeUserWithRole('cashier');
        $documentRequest = $this->makeDocumentRequest($alumni, [
            'payment_method' => 'gcash_qr',
            'payment_status' => 'pending_verification',
            'proof_of_payment' => 'document-request-proofs/private.png',
        ]);
        Storage::disk('local')->put($documentRequest->proof_of_payment, 'private-proof');
        $proofUrl = route('portal.documents.payment.proof', $documentRequest);

        $this->actingAs($otherAlumni)->get($proofUrl)->assertForbidden();
        $this->actingAs($alumni)->get($proofUrl)->assertOk()
            ->assertSee('Back to details')
            ->assertSee(route('portal.payments.document', $documentRequest), false);
        $this->get($proofUrl.'?raw=1')->assertOk();
        $this->actingAs($registrar)->get(route('cashier.document-payments.proof', $documentRequest))->assertForbidden();
        $this->actingAs($cashier)->get(route('cashier.document-payments.proof', $documentRequest))->assertOk()
            ->assertSee('Back to details')
            ->assertSee(route('cashier.document-payments.show', $documentRequest), false);

        $historical = DocumentPaymentProof::create([
            'document_request_id' => $documentRequest->id,
            'path' => $documentRequest->proof_of_payment,
            'submitted_by' => $alumni->id,
            'submitted_at' => now(),
            'status' => 'rejected',
            'reviewed_by' => $cashier->id,
            'reviewed_at' => now(),
        ]);
        $this->actingAs($otherAlumni)->get(route('cashier.document-payments.proofs.show', $historical))->assertForbidden();
        $this->actingAs($cashier)->get(route('cashier.document-payments.proofs.show', $historical))->assertOk();
    }

    public function test_release_is_blocked_until_payment_is_verified_and_allowed_afterward(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $documentRequest = $this->makeDocumentRequest($alumni, ['status' => 'ready']);
        $releaseUrl = route('registrar.documents.status', $documentRequest);

        $this->actingAs($registrar)->from(route('registrar.documents.index'))
            ->post($releaseUrl, ['status' => 'released'])
            ->assertSessionHasErrors('status');

        $this->assertSame('ready', $documentRequest->fresh()->status);

        $documentRequest->update(['is_paid' => true, 'payment_status' => 'verified']);
        $this->actingAs($registrar)->post(route('registrar.documents.walk-in-release'), ['claimant_id' => $alumni->id,
            'document_ids' => [$documentRequest->id], 'handover_confirmed' => '1', 'operation_key' => (string) \Illuminate\Support\Str::uuid()])
            ->assertRedirect();

        $this->assertSame('released', $documentRequest->fresh()->status);
    }

    public function test_non_cashier_cannot_access_document_payment_verification(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $documentRequest = $this->makeDocumentRequest($alumni);

        $this->actingAs($registrar)
            ->post(route('cashier.document-payments.verify-walk-in', $documentRequest), [
                'amount_received' => '50.00', 'receipt_no' => 'DTC-OR-1',
            ])->assertForbidden();
    }

    public function test_document_request_routes_are_available_to_students_but_not_applicants(): void
    {
        $student = $this->makeUserWithRole('student');
        $applicant = $this->makeUserWithRole('new_applicant');

        $this->actingAs($student)->get(route('portal.documents.index'))->assertOk();
        $this->actingAs($applicant)->get(route('portal.documents.create'))->assertForbidden();
    }

    public function test_standalone_submission_does_not_send_obsolete_appointment_alerts(): void
    {
        Mail::fake();
        $admin = $this->makeUserWithRole('admin');
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');

        $this->actingAs($alumni)->post(route('portal.documents.store'), [
            'purpose' => 'Employment requirements',
            'appointment_slot_id' => AppointmentSlot::factory()->create()->id,
            'document_type' => 'tor',
            'copies' => 1,
            'payment_method' => 'walk_in',
        ])->assertRedirect(route('portal.documents.index'));

        $this->assertSame(0, $admin->userNotifications()->where('title', 'New Appointment Request')->count());
        $this->assertSame(0, $registrar->userNotifications()->where('title', 'New Appointment Request')->count());
        $this->assertSame(1, $admin->userNotifications()->where('title', 'New Document Request')->count());
        $this->assertSame(1, $registrar->userNotifications()->where('title', 'New Document Request')->count());
    }

    public function test_status_flow_is_forward_only_and_audits_only_successful_changes(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $request = $this->makeDocumentRequest($alumni, ['is_paid' => true, 'payment_status' => 'verified']);
        $url = route('registrar.documents.status', $request);

        $this->actingAs($registrar)->post($url, ['status' => 'processing', 'remarks' => 'Started'])->assertRedirect(route('registrar.documents.index'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $registrar->id,
            'action' => 'document_request.status_changed',
            'description' => "Document request #{$request->id} status changed from submitted to processing.",
        ]);
        $log = AuditLog::where('action', 'document_request.status_changed')->firstOrFail();
        $this->assertSame($request->id, $log->metadata['document_request_id']);
        $this->assertSame('submitted', $log->metadata['previous_status']);
        $this->assertSame('processing', $log->metadata['new_status']);
        $this->assertSame('Started', $log->metadata['remarks']);

        $this->actingAs($registrar)->from(route('registrar.documents.index'))->post($url, ['status' => 'processing'])
            ->assertRedirect(route('registrar.documents.index'))->assertSessionHasErrors('status');
        $this->actingAs($registrar)->from(route('registrar.documents.index'))->post($url, ['status' => 'submitted'])
            ->assertRedirect(route('registrar.documents.index'))->assertSessionHasErrors('status');
        $this->assertSame(1, AuditLog::where('action', 'document_request.status_changed')->count());
        $this->assertSame(1, $alumni->userNotifications()->where('title', 'Document Request Update')->count());
    }

    public function test_registrar_cannot_start_preparation_before_cashier_verifies_payment(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $requester = $this->makeUserWithRole('alumni');
        $request = $this->makeDocumentRequest($requester);

        $this->actingAs($registrar)->from(route('registrar.documents.index'))
            ->post(route('registrar.documents.status', $request), ['status' => 'processing'])
            ->assertRedirect(route('registrar.documents.index'))
            ->assertSessionHasErrors('payment');

        $this->assertSame('submitted', $request->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['description' => "Document request #{$request->id} status changed from submitted to processing."]);
    }

    public function test_registrar_cannot_mark_document_ready_before_cashier_verifies_payment(): void
    {
        Mail::fake();
        $registrar = $this->makeUserWithRole('registrar');
        $student = $this->makeUserWithRole('student');
        $cashier = $this->makeUserWithRole('cashier');
        $request = $this->makeDocumentRequest($student, [
            'document_type' => 'certification',
            'status' => 'processing',
            'payment_method' => 'gcash_qr',
            'payment_status' => 'pending_verification',
        ]);

        $this->actingAs($registrar)->from(route('registrar.documents.index'))->post(route('registrar.documents.status', $request), [
            'status' => 'ready',
        ])->assertRedirect(route('registrar.documents.index'))->assertSessionHasErrors('payment');

        $this->assertSame('processing', $request->fresh()->status);
        $this->assertSame(0, UserNotification::whereIn('user_id', [$student->id, $cashier->id])->count());
        Mail::assertNothingQueued();
    }

    public function test_historical_pickup_confirmation_is_retired_and_preserves_payment_and_history(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $slot = AppointmentSlot::create([
            'date' => today()->addDay()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_bookings' => 1,
        ]);
        $appointment = Appointment::create([
            'user_id' => $alumni->id,
            'appointment_slot_id' => $slot->id,
            'document_type' => 'tor',
            'status' => 'pending',
        ]);
        $request = $this->makeDocumentRequest($alumni, ['appointment_id' => $appointment->id]);

        $this->actingAs($registrar)->post(route('registrar.appointments.confirm', $appointment))
            ->assertStatus(410);
        $this->assertSame('pending', $appointment->fresh()->status);

        $request->update(['status' => 'ready', 'is_paid' => true, 'payment_status' => 'verified']);
        $paymentBefore = $request->fresh()->only(['fee', 'is_paid', 'payment_status', 'receipt_no', 'amount_received', 'verified_at']);
        $this->actingAs($registrar)->post(route('registrar.appointments.confirm', $appointment))
            ->assertStatus(410);
        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertEquals($paymentBefore, $request->fresh()->only(array_keys($paymentBefore)));

        $this->actingAs($alumni)->get(route('portal.appointments.index'))
            ->assertRedirect(route('portal.documents.index'));
        $this->assertSame($slot->date, $appointment->fresh()->slot->date);
        $this->get(route('portal.documents.index'))->assertOk()->assertSee('Transcript of Records');
        $this->actingAs($alumni)->post(route('registrar.appointments.confirm', $appointment))->assertForbidden();
    }

    public function test_confirmed_pickup_is_blocked_if_its_slot_is_unavailable(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $slot = AppointmentSlot::create([
            'date' => today()->addDay()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'max_bookings' => 1,
            'status' => 'closed',
        ]);
        $appointment = Appointment::create([
            'user_id' => $alumni->id,
            'appointment_slot_id' => $slot->id,
            'document_type' => 'tor',
            'status' => 'pending',
        ]);
        $request = $this->makeDocumentRequest($alumni, [
            'appointment_id' => $appointment->id,
            'status' => 'ready',
            'is_paid' => true,
            'payment_status' => 'verified',
        ]);

        $paymentBefore = $request->fresh()->getAttributes();
        $this->actingAs($registrar)->post(route('registrar.appointments.confirm', $appointment))
            ->assertStatus(410);
        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertEquals($paymentBefore, $request->fresh()->getAttributes());
    }

    public function test_email_queue_failure_does_not_report_a_committed_request_as_failed(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('mail offline'));
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $request = $this->makeDocumentRequest($alumni, ['is_paid' => true, 'payment_status' => 'verified']);

        $this->actingAs($registrar)->from(route('registrar.documents.index'))
            ->post(route('registrar.documents.status', $request), ['status' => 'processing'])
            ->assertRedirect(route('registrar.documents.index'))
            ->assertSessionHas('success', 'Request status updated. Email could not be queued; the failure was logged.');

        $this->assertSame('processing', $request->fresh()->status);
        $this->assertSame(1, AuditLog::where('action', 'document_request.status_changed')->count());
    }

    public function test_cancelled_request_is_hidden_from_cashier_queue_and_cannot_be_paid(): void
    {
        $cashier = $this->makeUserWithRole('cashier');
        $alumni = $this->makeUserWithRole('alumni');
        $request = $this->makeDocumentRequest($alumni, [
            'status' => 'cancelled',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($cashier)
            ->get(route('cashier.document-payments.index'))
            ->assertOk()
            ->assertSee('No document payments match this filter.')
            ->assertDontSee('Review / record');

        $this->actingAs($cashier)
            ->from(route('cashier.document-payments.show', $request))
            ->post(route('cashier.document-payments.verify-walk-in', $request), [
                'amount_received' => '50.00',
                'receipt_no' => 'OR-CANCELLED',
            ])
            ->assertRedirect(route('cashier.document-payments.show', $request))
            ->assertSessionHasErrors('payment');

        $this->assertFalse($request->fresh()->is_paid);
        $this->assertSame('unpaid', $request->fresh()->payment_status);
    }

    public function test_alumni_history_has_a_cancelled_filter_and_preserves_cancelled_request_details(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        $appointment = Appointment::factory()->create([
            'user_id' => $alumni->id,
            'status' => 'cancelled',
            'remarks' => 'Pickup appointment cancelled.',
        ]);
        $request = $this->makeDocumentRequest($alumni, [
            'appointment_id' => $appointment->id,
            'document_type' => 'diploma',
            'status' => 'cancelled',
            'payment_status' => 'unpaid',
        ]);
        $cancelledPickup = Appointment::factory()->cancelled()->create(['user_id' => $alumni->id]);
        $activeRequest = $this->makeDocumentRequest($alumni, [
            'appointment_id' => $cancelledPickup->id,
            'document_type' => 'certification',
            'status' => 'ready',
            'is_paid' => true,
            'payment_status' => 'verified',
        ]);

        $this->actingAs($alumni)->get(route('portal.documents.index'))
            ->assertOk()
            ->assertSee('data-filter="cancelled"', false)
            ->assertSee('data-group="cancelled"', false)
            ->assertSee('data-group="ready"', false)
            ->assertSee('Diploma')
            ->assertSee('Certification')
            ->assertSee('This document request was cancelled and is kept here for your records.')
            ->assertDontSee('Pickup appointment cancelled.')
            ->assertSee('No appointment is required.')
            ->assertDontSee('>Payment details</a>', false)
            ->assertDontSee('>Review payment</a>', false);

        $this->assertSame('cancelled', $request->fresh()->status);
        $this->assertSame('ready', $activeRequest->fresh()->status);
    }

    private function makeDocumentRequest($user, array $attributes = []): DocumentRequest
    {
        return DocumentRequest::create(array_merge([
            'user_id' => $user->id,
            'document_type' => 'tor',
            'copies' => 1,
            'status' => 'submitted',
            'fee' => 50,
            'is_paid' => false,
            'payment_method' => 'walk_in',
            'payment_status' => 'unpaid',
        ], $attributes));
    }
}

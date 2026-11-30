# Executed scenario procedures and inputs

These are exact method excerpts from the inspected tests, included so the matrix inputs, requests and expected assertions remain reviewable inside the ZIP. Existing setup/helpers and synthetic factories still apply; excerpts are not standalone scripts. Fresh actual results are in the cited JUnit files. Four added methods are local evidence-only tests, not application changes. Initial fixture failures and corrected reruns are retained separately.

## LoginSecurityRemediationTest::test_login_succeeds_without_an_external_challenge

Source: tests/Feature/LoginSecurityRemediationTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/LoginSecurityRemediationTest.php

```php
function test_login_succeeds_without_an_external_challenge(): void
    {
        $user = $this->makeStudent('login-without-challenge@example.test');

        $response = $this->post(route('login'), $this->loginData($user->email));

        $response->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($user);
    }
```

## LoginSecurityRemediationTest::test_login_limits_normalized_identity_and_ip_without_disclosing_account_existence

Source: tests/Feature/LoginSecurityRemediationTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/LoginSecurityRemediationTest.php

```php
function test_login_limits_normalized_identity_and_ip_without_disclosing_account_existence(): void
    {
        $email = 'Limit.Tester@example.test';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login'), $this->loginData($email, 'wrong-password'))
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))
            ->post(route('login'), $this->loginData(strtolower($email), 'wrong-password'));

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Too many login attempts. Please wait a few minutes and try again.']);
        $this->assertGuest();
    }
```

## DocumentAssessmentTest::test_both_portals_require_registrar_assessment_and_preserve_the_saved_fee

Source: tests/Feature/DocumentAssessmentTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentAssessmentTest.php

```php
function test_both_portals_require_registrar_assessment_and_preserve_the_saved_fee(): void
    {
        foreach (['student', 'alumni'] as $role) {
            Setting::set('document_fee_tor', '12.25');
            $document = $this->submit($role);
            $this->assertTrue($document->assessment_required);
            $this->assertSame('pending', $document->assessment_status);
            $this->assertSame('24.50', $document->fee);
            $this->assertNull($document->assessed_fee);
            $this->assertNull($document->appointment_id);
            $registrar = $this->makeUserWithRole('registrar');
            $this->actingAs($registrar)->get(route('registrar.documents.index'))->assertOk()
                ->assertSee('Assess request')->assertSee('Stored configured fee:')
                ->assertSee('assessment_version', false)->assertSee('two 2×2 photos');
            $this->actingAs($registrar)->post(route('registrar.documents.status', $document), ['status' => 'processing'])
                ->assertSessionHasErrors('assessment');
            $url = route('registrar.documents.assessment', $document);
            $this->post($url, $this->assessment(['assessment_status' => 'incomplete', 'fee_confirmed' => null]))
                ->assertSessionHasErrors('requirements_notes');
            $this->post($url, $this->assessment(['assessment_status' => 'incomplete', 'fee_confirmed' => null,
                'requirements_notes' => '<script>Clearance needed</script>']))->assertSessionHasNoErrors();
            $this->assertSame('incomplete', $document->fresh()->assessment_status);
            $this->actingAs($document->user)->get(route('portal.documents.index'))->assertOk()
                ->assertSee('&lt;script&gt;Clearance needed&lt;/script&gt;', false)->assertDontSee('<script>Clearance needed</script>', false);
            Setting::set('document_fee_tor', '99');
            $this->actingAs($registrar)->post($url, $this->assessment(['assessment_version' => 1, 'fee_confirmed' => null]))
                ->assertSessionHasErrors('fee_confirmed');
            $this->post($url, $this->assessment(['assessment_version' => 1]))->assertSessionHasNoErrors();
            $document->refresh();
            $this->assertTrue($document->assessmentSatisfied());
            $this->assertSame('24.50', $document->assessed_fee);
            $this->assertSame('24.50', $document->fee);
            $this->assertFalse($document->is_paid);
            $this->assertSame($registrar->id, $document->assessed_by);
            $this->post(route('registrar.documents.status', $document), ['status' => 'processing'])->assertSessionHasNoErrors();
            $this->assertSame('processing', $document->fresh()->status);
        }
        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_payments', 0);
    }
```

## CapstoneAdditionalScenariosTest::test_missing_document_purpose_creates_no_request

Source: storage/framework/testing/capstone-tools/CapstoneAdditionalScenariosTest.php. Result: Pass. The dedicated testing-schema guard and role setup are in the local evidence test.

```php
function test_missing_document_purpose_creates_no_request(): void
    {
        $this->actingAs($this->makeUserWithRole('student'))
            ->post(route('portal.documents.store'), ['document_type'=>'certification', 'copies'=>1, 'payment_method'=>'walk_in'])
            ->assertSessionHasErrors('purpose');
        $this->assertDatabaseCount('document_requests', 0);
        $this->assertDatabaseCount('appointments', 0);
    }
```

## AppointmentServiceWorkflowTest::test_default_service_is_student_alumni_only_pending_and_free

Source: tests/Feature/AppointmentServiceWorkflowTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AppointmentServiceWorkflowTest.php

```php
function test_default_service_is_student_alumni_only_pending_and_free(): void
    {
        $service = AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
        $this->assertTrue($service->is_active);
        $this->assertTrue($service->requires_approval);
        $this->assertSame(['student', 'alumni'], $service->eligible_roles);
        $this->assertSame(8, AppointmentService::where('is_active', false)->count());

        $owner = $this->makeUserWithRole('student');
        $appointment = $this->book($owner, $service, $this->slot());
        $this->assertSame('pending', $appointment->status);
        $this->assertNotEmpty($appointment->reference_number);
        $this->assertSame($service->id, $appointment->appointment_service_id);
        $this->assertDatabaseCount('document_requests', 0);
        $this->assertDatabaseCount('appointment_payments', 0);
        $this->actingAs($owner)->get(route('portal.appointments.create'))->assertOk()
            ->assertSee(route('portal.documents.index'), false);
        $this->get(route('portal.advising.index', ['section' => 'appointments']))->assertOk()
            ->assertSee('id="appointments-history"', false)->assertSee('Review your Registrar consultation requests', false)
            ->assertDontSee('id="advising-intro"', false);
        $this->get(route('portal.advising.index', ['section' => 'booking']))->assertOk()
            ->assertSee('id="advising-services-title"', false)->assertSee('Choose a date and time')
            ->assertSee('data-advising-slot-picker', false)->assertSee('name="appointment_date"', false)
            ->assertSee('Appointment request steps')->assertSee('Choose time and date')->assertSee('Purpose (optional)')
            ->assertSee('data-appointment-next', false)
            ->assertDontSee('id="appointments-history"', false);

        $this->actingAs($this->makeUserWithRole('registrar'))
            ->get(route('registrar.appointments.index', ['status' => 'all', 'from' => now()->addDays(2)->toDateString(), 'to' => now()->addDays(4)->toDateString()]))
            ->assertOk()->assertSee('Consultation summary')->assertSee($service->name)->assertSee('1', false);
        $this->get(route('registrar.appointments.index', ['kind' => 'historical']))
            ->assertOk()->assertSee('kind=historical&amp;status=pending', false);
        $this->get(route('registrar.appointments.index', ['status' => 'all']))
            ->assertOk()->assertSee('staff-remarks-'.$appointment->id, false)
            ->assertSee(route('registrar.appointments.remarks', $appointment), false);
        $this->get(route('registrar.appointments.index', ['from' => 'invalid']))->assertSessionHasErrors('from');
    }
```

## AppointmentServiceWorkflowTest::test_service_eligibility_and_active_state_are_enforced_on_the_server

Source: tests/Feature/AppointmentServiceWorkflowTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AppointmentServiceWorkflowTest.php

```php
function test_service_eligibility_and_active_state_are_enforced_on_the_server(): void
    {
        $applicant = $this->makeUserWithRole('new_applicant');
        $service = AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
        $slot = $this->slot();

        $this->actingAs($applicant)->post(route('portal.advising.store'), [
            'appointment_service_id' => $service->id, 'appointment_slot_id' => $slot->id, 'purpose' => 'Question',
        ])->assertForbidden();
        $this->assertDatabaseCount('appointments', 0);

        $service->update(['is_active' => false]);
        $student = $this->makeUserWithRole('student');
        $this->actingAs($student)->post(route('portal.advising.store'), [
            'appointment_service_id' => $service->id, 'appointment_slot_id' => $slot->id, 'purpose' => 'Question',
        ])->assertNotFound();
        $this->assertDatabaseCount('appointments', 0);
    }
```

## ConsultationIntegrityTest::test_checked_in_and_completed_visits_keep_capacity_and_block_bookings

Source: tests/Feature/ConsultationIntegrityTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/ConsultationIntegrityTest.php

```php
function test_checked_in_and_completed_visits_keep_capacity_and_block_bookings(): void
    {
        foreach (['checked_in', 'completed'] as $status) {
            $appointment = $this->appointment(['status' => $status]);
            $slot = $appointment->slot;
            $this->assertSame(0, $slot->availableSlots());
            $this->assertFalse($slot->isAvailable());
            $this->actingAs($this->makeUserWithRole('student'))->post(route('portal.advising.store'), [
                'appointment_service_id' => $appointment->appointment_service_id,
                'appointment_slot_id' => $slot->id,
            ])->assertSessionHasErrors('appointment_slot_id');
            $this->assertSame(1, $slot->appointments()->count());
            $this->actingAs($this->makeUserWithRole('registrar'))->get(route('registrar.appointments.slots'))->assertOk();
        }
    }
```

## StudentGcashPaymentTest::a_student_can_submit_a_gcash_proof_for_their_own_pending_enrollment

Source: tests/Feature/StudentGcashPaymentTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/StudentGcashPaymentTest.php

```php
function a_student_can_submit_a_gcash_proof_for_their_own_pending_enrollment()
    {
        $student    = $this->makeUserWithRole('new_applicant');
        $cashier    = $this->makeUserWithRole('cashier');
        $secondCashier = $this->makeUserWithRole('cashier');
        $enrollment = Enrollment::factory()->create([
            'user_id' => $student->id,
            'status'  => 'pending',
            'is_paid' => false,
        ]);
        $this->assertSame(0, UserNotification::whereIn('user_id', [$cashier->id, $secondCashier->id])->count(), 'Cashiers must not be alerted before payment proof is submitted.');

        $response = $this->actingAs($student)->post(
            route('portal.enrollment.payment.gcash', $enrollment),
            [
                'reference_number' => '1234567890',
                'proof_of_payment' => UploadedFile::fake()->image('proof.jpg'),
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('payments', [
            'enrollment_id'     => $enrollment->id,
            'payment_method'    => 'gcash',
            'reference_number'  => '1234567890',
            'status'            => 'pending',
        ]);

        // Status must always be hardcoded server-side, never trusted from
        // client input — assert the record really is pending, not
        // whatever the request could have tried to smuggle in.
        $payment = Payment::where('enrollment_id', $enrollment->id)->first();
        $this->assertNull($payment->processed_by);
        $this->assertNull($payment->verified_by);
        $this->assertNull($payment->receipt_no);
        $this->assertTrue($student->fresh()->hasRole('new_applicant'));

        $notification = UserNotification::where('user_id', $cashier->id)
            ->where('title', 'New GCash Payment Pending Verification')
            ->firstOrFail();
        $this->assertSame(route('cashier.payments.show', $enrollment), $notification->link);
        $this->assertSame('enrollment-gcash-payment-pending:'.$payment->id, $notification->event_key);
        $this->actingAs($cashier)->get($notification->link)
            ->assertRedirect(route('cashier.payments.index', ['review' => $enrollment->id]));
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $secondCashier->id,
            'event_key' => 'enrollment-gcash-payment-pending:'.$payment->id,
            'link' => route('cashier.payments.show', $enrollment),
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
```

## DocumentRequestPaymentTrackingTest::test_gcash_proof_must_have_an_allowed_detected_content_type

Source: tests/Feature/DocumentRequestPaymentTrackingTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentRequestPaymentTrackingTest.php

```php
function test_gcash_proof_must_have_an_allowed_detected_content_type(): void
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
```

## CashierPaymentFlowTest::cashier_can_verify_a_pending_gcash_payment_and_it_marks_the_enrollment_paid

Source: tests/Feature/CashierPaymentFlowTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/CashierPaymentFlowTest.php

```php
function cashier_can_verify_a_pending_gcash_payment_and_it_marks_the_enrollment_paid()
    {
        $cashier    = $this->makeUserWithRole('cashier');
        $enrollment = Enrollment::factory()->create(['status' => 'approved', 'is_paid' => false]);
        $payment    = Payment::factory()->gcashPending()->create(['enrollment_id' => $enrollment->id]);

        $response = $this->actingAs($cashier)
            ->post(route('cashier.payments.verify', $payment));

        $response->assertRedirect();

        $payment->refresh();
        $enrollment->refresh();

        $this->assertSame('verified', $payment->status);
        $this->assertSame($cashier->id, $payment->processed_by);
        $this->assertSame($cashier->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertTrue($enrollment->is_paid);
    }

    #[\PHPUnit\Framework\Attributes\Test]
```

## DocumentRequestPaymentTrackingTest::test_non_cashier_cannot_access_document_payment_verification

Source: tests/Feature/DocumentRequestPaymentTrackingTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentRequestPaymentTrackingTest.php

```php
function test_non_cashier_cannot_access_document_payment_verification(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $alumni = $this->makeUserWithRole('alumni');
        $documentRequest = $this->makeDocumentRequest($alumni);

        $this->actingAs($registrar)
            ->post(route('cashier.document-payments.verify-walk-in', $documentRequest), [
                'amount_received' => '50.00', 'receipt_no' => 'DTC-OR-1',
            ])->assertForbidden();
    }
```

## DocumentPaymentReceiptTest::test_standalone_and_bundle_receipts_keep_identity_and_eligibility

Source: tests/Feature/DocumentPaymentReceiptTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentPaymentReceiptTest.php

```php
function test_standalone_and_bundle_receipts_keep_identity_and_eligibility(): void
    {
        $this->seedRoles();
        $owner = $this->makeUserWithRole('student');
        $document = DocumentRequest::create(['user_id' => $owner->id, 'document_type' => 'tor', 'copies' => 1, 'fee' => '20.00', 'amount_received' => '20.00', 'payment_method' => 'gcash_qr', 'payment_status' => 'verified', 'is_paid' => true, 'verified_at' => now(), 'receipt_no' => 'DOC-PDF-1', 'status' => 'processing']);
        $url = route('cashier.document-payments.receipt', $document);
        $this->actingAs($owner)->get($url)->assertForbidden();
        $this->actingAs($this->makeUserWithRole('cashier'));
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $document->update(['receipt_no' => null]);
        $this->get($url)->assertNotFound();
        $appointment = Appointment::factory()->create(['user_id' => $owner->id]);
        $bundle = AppointmentPayment::factory()->create(['appointment_id' => $appointment->id, 'is_document_bundle' => true, 'amount' => '20.00', 'status' => 'verified', 'verified_at' => now(), 'receipt_no' => 'BUNDLE-PDF-1']);
        $document->update(['appointment_id' => $appointment->id]);
        $this->get($url)->assertOk()->assertDownload('DTC_Receipt_A-'.$bundle->id.'.pdf');
        $bundle->update(['status' => 'pending']);
        $this->get($url)->assertNotFound();
    }
}
```

## DocumentIntegrityTest::test_origin_cannot_be_changed_and_failed_rebooking_preserves_it

Source: tests/Feature/DocumentIntegrityTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentIntegrityTest.php

```php
function test_origin_cannot_be_changed_and_failed_rebooking_preserves_it(): void
    {
        $owner = $this->makeUserWithRole('alumni');
        $appointment = Appointment::factory()->create(['user_id' => $owner->id, 'status' => 'cancelled']);
        $document = DocumentRequest::create(['user_id' => $owner->id, 'appointment_id' => $appointment->id,
            'document_type' => 'tor', 'status' => 'ready', 'fee' => 0]);
        $slot = AppointmentSlot::factory()->create(['date' => now()->addDays(2)->toDateString(), 'status' => 'closed']);
        $this->actingAs($owner)->post(route('portal.documents.pickup-appointment', $document), ['appointment_slot_id' => $slot->id])->assertSessionHasErrors();
        $this->assertEquals($appointment->id, $document->fresh()->appointment_id);
        $this->expectException(\LogicException::class);
        $document->payment_appointment_id = null;
        $document->save();
    }
}
```

## TransactionHistoryTest::test_alumni_can_only_open_owned_document_transactions

Source: tests/Feature/TransactionHistoryTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/TransactionHistoryTest.php

```php
function test_alumni_can_only_open_owned_document_transactions(): void
    {
        $alumni = $this->makeUserWithRole('alumni');
        $other = $this->makeUserWithRole('alumni');
        $own = DocumentRequest::create(['user_id' => $alumni->id, 'document_type' => 'tor', 'status' => 'submitted', 'fee' => 100, 'is_paid' => false, 'payment_status' => 'unpaid']);
        $foreign = DocumentRequest::create(['user_id' => $other->id, 'document_type' => 'diploma', 'status' => 'submitted', 'fee' => 150, 'is_paid' => false, 'payment_status' => 'unpaid']);

        $this->actingAs($alumni)->get(route('portal.transactions.show', 'D-' . $own->id))->assertOk();
        $this->get(route('portal.transactions.show', 'D-' . $foreign->id))->assertNotFound();
    }
```

## PersonalPaymentHistoryExportTest::test_both_roles_export_only_owned_categories_even_with_injected_user_ids_and_secondary_staff_role

Source: tests/Feature/PersonalPaymentHistoryExportTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/PersonalPaymentHistoryExportTest.php

```php
function test_both_roles_export_only_owned_categories_even_with_injected_user_ids_and_secondary_staff_role(): void
    {
        foreach (['student', 'alumni'] as $role) {
            $owner = $this->makeUserWithRole($role);
            $owner->assignRole('admin');
            $foreign = $this->makeUserWithRole('student');
            $payment = $this->payment($owner);
            $document = $this->document($owner);
            $appointment = Appointment::factory()->create(['user_id' => $owner->id]);
            $ap = AppointmentPayment::factory()->create(['appointment_id' => $appointment->id, 'amount' => '20.00']);
            $this->payment($foreign);
            $this->document($foreign);
            $this->actingAs($owner);
            $keys = array_column($this->csv(['user_id' => $foreign->id, 'role' => 'admin']), 'key');
            $expected = ['D-'.$document->id, 'A-'.$ap->id];
            if ($role === 'student') {
                $expected[] = 'E-'.$payment->id;
            }
            sort($keys);
            sort($expected);
            $this->assertSame($expected, $keys);
        }
    }
```

## WalkInDocumentReleaseTest::test_student_and_alumni_can_collect_exact_documents_without_an_appointment

Source: tests/Feature/WalkInDocumentReleaseTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/WalkInDocumentReleaseTest.php

```php
function test_student_and_alumni_can_collect_exact_documents_without_an_appointment(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $this->actingAs($registrar);
        foreach (['student', 'alumni'] as $role) {
            $owner = $this->makeUserWithRole($role);
            $documents = collect(range(1, 3))->map(fn () => $this->document($owner));
            $ids = $documents->take(2)->pluck('id')->all();
            $key = (string) Str::uuid();
            $this->handover($owner, $ids, ['operation_key' => $key])->assertRedirect()->assertSessionHasNoErrors();
            foreach ($documents->take(2) as $document) {
                $this->assertSame('released', $document->fresh()->status);
                $this->assertSame($registrar->id, $document->fresh()->released_by);
                $this->assertNotNull($document->fresh()->released_at);
                $this->assertNull($document->fresh()->appointment_id);
                $this->assertNull($document->fresh()->payment_appointment_id);
            }
            $this->assertSame('ready', $documents->last()->fresh()->status);
            $this->assertNull($documents->last()->fresh()->released_at);
            $event = DocumentWorkflowEvent::where('operation_key', $key)->sole();
            $this->assertSame($ids, $event->document_request_ids);
            $this->assertSame($registrar->id, $event->actor_id);
            $this->assertSame(2, UserNotification::where('user_id', $owner->id)->count());
            $this->handover($owner, $ids, ['operation_key' => $key])->assertSessionHasNoErrors();
            $this->assertSame(2, UserNotification::where('user_id', $owner->id)->count());
            $this->handover($owner, [$ids[0]], ['operation_key' => $key])->assertSessionHasErrors('operation_key');
            $this->handover($owner, $ids)->assertSessionHasErrors('document_ids');
        }
        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_payments', 0);
        Mail::assertQueued(\App\Mail\WorkflowUpdate::class, 4);
    }
```

## DocumentAssessmentTest::test_unassessed_requests_cannot_bypass_ready_or_physical_release_and_free_requests_can_be_assessed

Source: tests/Feature/DocumentAssessmentTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentAssessmentTest.php

```php
function test_unassessed_requests_cannot_bypass_ready_or_physical_release_and_free_requests_can_be_assessed(): void
    {
        Setting::set('document_fee_tor', '0');
        $document = $this->submit();
        $this->actingAs($this->makeUserWithRole('registrar'));
        $document->update(['status' => 'processing']);
        $this->post(route('registrar.documents.status', $document), ['status' => 'ready'])->assertSessionHasErrors('assessment');
        $document->update(['status' => 'ready']);
        $this->post(route('registrar.documents.walk-in-release'), ['operation_key' => (string) Str::uuid(),
            'claimant_id' => $document->user_id, 'document_ids' => [$document->id], 'handover_confirmed' => '1'])
            ->assertSessionHasErrors('document_ids');
        $document->update(['status' => 'submitted']);
        $this->post(route('registrar.documents.assessment', $document), $this->assessment())->assertSessionHasNoErrors();
        $this->assertSame('0.00', $document->fresh()->assessed_fee);
        $this->assertTrue($document->fresh()->paymentNotRequired());
        $this->post(route('registrar.documents.status', $document), ['status' => 'processing'])->assertSessionHasNoErrors();
    }
}
```

## AppointmentSchedulingTest::test_generation_is_weekday_only_and_idempotent

Source: tests/Feature/AppointmentSchedulingTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AppointmentSchedulingTest.php

```php
function test_generation_is_weekday_only_and_idempotent(): void
    {
        $service = app(AppointmentScheduleService::class);
        $this->assertSame(10, $service->generate());
        $this->assertSame(0, $service->generate());
        $this->assertSame(10, AppointmentSlot::where('source', 'automatic')->count());
        $this->assertSame(3, AppointmentSlot::first()->max_bookings);
        $this->assertSame('2026-10-19', AppointmentSlot::orderBy('date')->first()->date);
    }
```

## ConsultationIntegrityTest::test_all_appointment_history_prevents_slot_movement_and_deletion

Source: tests/Feature/ConsultationIntegrityTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/ConsultationIntegrityTest.php

```php
function test_all_appointment_history_prevents_slot_movement_and_deletion(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        foreach (['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'rejected', 'no_show'] as $status) {
            $appointment = $this->appointment(['status' => $status]);
            $slot = $appointment->slot;
            $before = $slot->getAttributes();
            $this->actingAs($registrar)->put(route('registrar.appointments.slots.update', $slot), [
                'date' => today()->addDay()->toDateString(), 'start_time' => '15:00', 'end_time' => '15:30', 'max_bookings' => 1,
            ])->assertSessionHasErrors('date');
            $this->delete(route('registrar.appointments.slots.delete', $slot))->assertSessionHasErrors('slot');
            $this->assertEquals($before, $slot->fresh()->getAttributes());
            $this->assertSame($status, $appointment->fresh()->status);
        }
    }
```

## AcademicRecordManagementTest::test_registrar_can_create_account_free_academic_record

Source: tests/Feature/AcademicRecordManagementTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AcademicRecordManagementTest.php

```php
function test_registrar_can_create_account_free_academic_record(): void
    {
        $registrar = $this->staff('registrar');
        $this->actingAs($registrar)->post(route('registrar.students.store'), [
            'student_number' => 'DTC-1001', 'first_name' => 'Ana', 'last_name' => 'Santos', 'academic_status' => 'active',
        ])->assertRedirect();

        $record = StudentProfile::where('student_number', 'DTC-1001')->firstOrFail();
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'DTC-1001', 'user_id' => null, 'first_name' => 'Ana']);
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($registrar)->get(route('registrar.students.index'))->assertOk();
        $this->actingAs($registrar)->get(route('registrar.students.show', $record))
            ->assertOk()
            ->assertSee('record-academic-status', false)
            ->assertDontSee('Rows per page');
        $this->actingAs($registrar)->get(route('registrar.students.edit', $record))->assertOk();
    }
```

## CapstoneAdditionalScenariosTest::test_student_cannot_modify_academic_record

Source: storage/framework/testing/capstone-tools/CapstoneAdditionalScenariosTest.php. Result: Pass. The dedicated testing-schema guard and role setup are in the local evidence test.

```php
function test_student_cannot_modify_academic_record(): void
    {
        $record=StudentProfile::create(['student_number'=>'CAPSTONE-ONLY-01','first_name'=>'Ari','last_name'=>'Reyes','academic_status'=>'active']);
        $before=$record->fresh()->getRawOriginal();
        $this->actingAs($this->makeUserWithRole('student'))->put(route('registrar.students.update',$record),['first_name'=>'Changed'])
            ->assertForbidden();
        $this->assertSame($before,$record->fresh()->getRawOriginal());
    }
```

## CapstoneAdditionalScenariosTest::test_admin_dashboard_counts_and_student_boundary

Source: storage/framework/testing/capstone-tools/CapstoneAdditionalScenariosTest.php. Result: Pass. The dedicated testing-schema guard and role setup are in the local evidence test.

```php
function test_admin_dashboard_counts_and_student_boundary(): void
    {
        $student=$this->makeUserWithRole('student');
        $this->makeUserWithRole('alumni');
        $admin=$this->makeUserWithRole('admin');
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertViewHas('totalStudents',1)->assertViewHas('totalAlumni',1)
            ->assertViewHas('pendingEnrollments',0)->assertViewHas('appointmentsToday',0)
            ->assertViewHas('totalRevenue', fn($value) => (string)$value === '0');
        $this->actingAs($student)->get('/admin/dashboard')->assertForbidden();
        $this->assertDatabaseCount('users',3);
        $this->assertDatabaseCount('payments',0);
    }
```

## PdfDownloadsTest::test_cashier_download_reuses_receipt_eligibility

Source: tests/Feature/PdfDownloadsTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/PdfDownloadsTest.php

```php
function test_cashier_download_reuses_receipt_eligibility(): void
    {
        $this->seedRoles();
        $payment = Payment::factory()->create(['verified_at' => now()]);
        $url = route('cashier.payments.receipt.pdf', $payment->enrollment_id);
        $this->actingAs($this->makeUserWithRole('student'))->get($url)->assertForbidden();
        $this->actingAs($this->makeUserWithRole('cashier'));
        $this->assertPdf($this->get($url));
        $payment->update(['receipt_no' => null]);
        $this->get($url)->assertNotFound();
        $payment->update(['receipt_no' => 'TEST-OR', 'status' => 'pending']);
        $this->get($url)->assertNotFound();
    }
```

## PdfDownloadsTest::test_academic_summary_and_saved_timetable_are_staff_only

Source: tests/Feature/PdfDownloadsTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/PdfDownloadsTest.php

```php
function test_academic_summary_and_saved_timetable_are_staff_only(): void
    {
        $this->seedRoles();
        $record = StudentProfile::create(['student_number' => 'PDF-1', 'first_name' => 'Pdf', 'last_name' => 'Record', 'academic_status' => 'active']);
        $admin = $this->makeUserWithRole('admin');
        $draft = TimetableDraft::create(['created_by' => $admin->id, 'program_id' => Program::factory()->create()->id, 'year_level' => 1, 'school_year' => '2026-2027', 'semester' => 1, 'group_code' => 'PDF-A', 'capacity' => 30, 'status' => 'draft', 'configuration' => [], 'proposals' => [], 'is_demo' => false]);
        $urls = [route('registrar.students.pdf', $record), route('admin.timetables.pdf', $draft)];
        $this->actingAs($this->makeUserWithRole('student'));
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actingAs($admin);
        foreach ($urls as $url) {
            $this->assertPdf($this->get($url));
        }
    }
```

## EnrollmentAutomaticSectionsTest::test_submission_assigns_complete_published_group_without_approval_or_payment

Source: tests/Feature/EnrollmentAutomaticSectionsTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/EnrollmentAutomaticSectionsTest.php

```php
function test_submission_assigns_complete_published_group_without_approval_or_payment(): void
    {
        $subjects = $this->subjects();
        [$group, $schedules] = $this->group($subjects);
        $student = $this->makeUserWithRole('student');
        $enrollment = $this->submit($student, $subjects);
        $this->assertFalse($enrollment->requires_section_assignment);
        $this->assertFalse($enrollment->is_paid);
        $this->assertFalse($enrollment->is_irregular);
        $this->assertSame('pending', $enrollment->status);
        $this->assertSame($subjects->pluck('id')->all(), $enrollment->subject_ids);
        $this->assertSame($schedules->pluck('id')->all(), $enrollment->subjectOfferings()->orderBy('curriculum_subject_id')->pluck('class_schedule_id')->all());
        $this->assertSame(0, Payment::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'enrollment.sections_assigned', 'user_id' => $student->id]);
        $this->actingAs($student)->get(route('portal.enrollment.index'))->assertOk()->assertSee('Assigned sections and timetable')->assertSee($group->group_code);
        $this->actingAs($student)->post(route('portal.enrollment.store'), ['program_id' => $subjects->first()->program_id,
            'year_level' => 1, 'semester' => 1, 'subject_ids' => $subjects->pluck('id')->all()])->assertRedirect(route('portal.dashboard'));
        $this->assertSame(1, Enrollment::where('user_id', $student->id)->count());
        $this->assertSame(2, $enrollment->subjectOfferings()->count());
    }
```

## DoubleEnrollmentTest::student_with_a_pending_enrollment_cannot_submit_another

Source: tests/Feature/DoubleEnrollmentTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DoubleEnrollmentTest.php

```php
function student_with_a_pending_enrollment_cannot_submit_another()
    {
        $student = $this->makeUserWithRole('student');
        $program = Program::factory()->create();
        $subject = $this->makeSubject($program);

        // Pre-existing pending enrollment
        Enrollment::factory()->pending()->create([
            'user_id'    => $student->id,
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
        ]);

        $response = $this->actingAs($student)
            ->post(route('portal.enrollment.store'), $this->storePayload($program, $subject));

        // Must redirect (not 422) with an error flash — the controller
        // returns redirect()->with('error', ...) for this case.
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // No second enrollment must have been created.
        $this->assertSame(
            1,
            Enrollment::where('user_id', $student->id)->count(),
            'Expected exactly one enrollment row but found more.'
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
```

## EnrollmentApprovalLoadTest::test_same_subject_approval_needs_no_classification_or_equivalency_and_preserves_payment

Source: tests/Feature/EnrollmentApprovalLoadTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/EnrollmentApprovalLoadTest.php

```php
function test_same_subject_approval_needs_no_classification_or_equivalency_and_preserves_payment(): void
    {
        [$enrollment, $subject, $section, $payment] = $this->load();
        $before = $payment->fresh()->getRawOriginal();
        $this->get(route('registrar.enrollments.show', $enrollment))->assertOk()
            ->assertSee('Academic equivalencies')->assertSee('Optional')->assertDontSee('Classify '.$subject->subject_code.' in subject management');
        $this->post(route('registrar.enrollments.approve', $enrollment), ['section_choices' => [$subject->id => $section->id]])
            ->assertSessionHasNoErrors()->assertRedirect(route('registrar.enrollments.index'));
        $this->assertSame('approved', $enrollment->fresh()->status);
        $this->assertFalse($enrollment->fresh()->is_irregular);
        $this->assertSame($before, $payment->fresh()->getRawOriginal());
        $this->assertSame(1, $enrollment->payments()->count());
        $this->assertDatabaseHas('enrollment_subject_offerings', ['enrollment_id' => $enrollment->id, 'class_schedule_id' => $section->id]);
        $this->post(route('registrar.enrollments.approve', $enrollment))->assertSessionHasErrors('enrollment');
    }
```

## EnrollmentApprovalLoadTest::test_missing_section_and_unknown_active_assignments_fail_without_creating_assignments

Source: tests/Feature/EnrollmentApprovalLoadTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/EnrollmentApprovalLoadTest.php

```php
function test_missing_section_and_unknown_active_assignments_fail_without_creating_assignments(): void
    {
        [$enrollment, $subject, $section] = $this->load();
        $this->post(route('registrar.enrollments.approve', $enrollment))->assertSessionHasErrors('enrollment');
        Enrollment::factory()->pending()->create(['program_id' => $subject->program_id, 'subject_ids' => [$subject->id], 'school_year' => $enrollment->school_year, 'semester' => 1]);
        $this->post(route('registrar.enrollments.approve', $enrollment), ['section_choices' => [$subject->id => $section->id]])->assertSessionHasErrors('replacements');
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
    }
```

## EnrollmentGapRegressionTest::test_paid_student_replaces_two_full_subjects_and_preserves_unaffected_load_and_receipt

Source: tests/Feature/EnrollmentGapRegressionTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/EnrollmentGapRegressionTest.php

```php
function test_paid_student_replaces_two_full_subjects_and_preserves_unaffected_load_and_receipt()
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $major = CourseSubject::factory()->create(['program_id' => $program->id, 'classification' => 'major']);
        $ge = CourseSubject::factory()->create(['program_id' => $program->id, 'classification' => 'general_education']);
        $retained = CourseSubject::factory()->create(['program_id' => $program->id]);
        $equiv = CourseSubject::factory()->create(['units' => $ge->units]);
        $e = $this->paid($student, [$major, $ge, $retained]);
        $before = $e->payments()->first()->getRawOriginal();
        $a = $this->section($major, 'FULL-M', 'MWF');
        $b = $this->section($ge, 'FULL-G', 'TTH');
        $c = $this->section($retained, 'KEEP', 'SA');
        $ma = $this->section($major, 'NEW-M', 'MWF');
        $gb = $this->section($equiv, 'NEW-G', 'TTH');
        foreach ([[$major, $a], [$ge, $b], [$retained, $c]] as [$s,$off]) {
            $e->subjectOfferings()->create(['curriculum_subject_id' => $s->id, 'class_schedule_id' => $off->id]);
        }CourseSubjectEquivalency::create(['source_subject_id' => $ge->id, 'equivalent_subject_id' => $equiv->id, 'approved_by' => $registrar->id, 'approval_reason' => 'Official directed GE equivalency.', 'approved_at' => now(), 'requires_irregular' => true]);
        $this->actingAs($registrar)->post(route('registrar.enrollments.subject-replacement', $e), ['affected_subject_ids' => [$major->id, $ge->id], 'unavailable_schedule_ids' => [$major->id => $a->id, $ge->id => $b->id], 'reason' => 'Both selected sections have become unavailable.'])->assertSessionHasNoErrors();
        $case = $e->replacementRequests()->first();
        $items = $case->items->keyBy('original_subject_id');
        $this->actingAs($student)->get(route('portal.enrollment.revise', $e))->assertOk();
        $this->post(route('portal.enrollment.revise.submit', $e), ['confirm_revision' => '1', 'replacements' => [$items[$major->id]->id => $ma->id, $items[$ge->id]->id => $gb->id]])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $case->fresh()->status);
        $this->assertSame($c->id, $e->subjectOfferings()->where('curriculum_subject_id', $retained->id)->value('class_schedule_id'));
        $this->assertSame([$major->id, $ge->id, $retained->id], $e->fresh()->subject_ids);
        $this->assertTrue($e->fresh()->is_irregular);
        $this->assertSame($program->id, $e->fresh()->program_id);
        $this->actingAs($registrar)->post(route('registrar.enrollments.approve', $e))->assertSessionHasNoErrors();
        $this->assertSame('approved', $e->fresh()->status);
        $this->assertSame('approved', $case->fresh()->status);
        $this->assertSame(1, $e->payments()->count());
        $this->assertSame($before, $e->payments()->first()->getRawOriginal());
    }
}
```

## EnrollmentSubjectReplacementWorkflowTest::test_approved_enrollment_and_payment_cannot_be_changed_by_replacement_actions

Source: tests/Feature/EnrollmentSubjectReplacementWorkflowTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/EnrollmentSubjectReplacementWorkflowTest.php

```php
function test_approved_enrollment_and_payment_cannot_be_changed_by_replacement_actions(): void
    {
        $student = $this->makeUserWithRole('student');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create();
        $enrollment = Enrollment::factory()->create([
            'user_id' => $student->id,
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$subject->id],
            'is_paid' => true,
            'status' => 'approved',
        ]);
        $payment = Payment::factory()->create([
            'enrollment_id' => $enrollment->id,
            'status' => 'verified',
            'refund_status' => 'not_required',
        ]);
        $request = EnrollmentReplacementRequest::create([
            'enrollment_id' => $enrollment->id,
            'requested_by' => $student->id,
            'status' => 'open',
            'reason' => 'Stale request used to verify approval guards.',
        ]);
        $item = $request->items()->create(['original_subject_id' => $subject->id]);
        $section = $this->section($subject, 'APPROVED');

        $this->actingAs($student)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertNotFound();
        $this->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$item->id => $section->id],
        ])->assertNotFound();

        $this->assertSame('approved', $enrollment->fresh()->status);
        $this->assertSame([$subject->id], $enrollment->fresh()->subject_ids);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertDatabaseMissing('enrollment_subject_offerings', [
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $subject->id,
            'class_schedule_id' => $section->id,
        ]);
    }
```

## SecurityAuditRemediationTest::test_approval_creates_account_notifies_student_and_repeated_approval_has_no_side_effects

Source: tests/Feature/SecurityAuditRemediationTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/SecurityAuditRemediationTest.php

```php
function test_approval_creates_account_notifies_student_and_repeated_approval_has_no_side_effects(): void
    {
        Mail::fake();
        $registrar = $this->makeUserWithRole('registrar');
        $application = $this->makeApplication([
            'status' => 'under_review',
            'email' => 'approved@example.test',
        ]);

        $this->actingAs($registrar)
            ->post(route('registrar.applications.approve', $application))
            ->assertRedirect(route('registrar.applications.index'));

        $application->refresh();
        $this->assertSame('approved', $application->status);
        $this->assertNotNull($application->user_id);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $application->user_id,
            'title' => 'Application Approved',
        ]);
        $this->assertSame(1, User::where('email', 'approved@example.test')->count());

        $notificationCount = UserNotification::count();
        $this->post(route('registrar.applications.approve', $application))
            ->assertRedirect(route('registrar.applications.show', $application));
        $this->assertSame(1, User::where('email', 'approved@example.test')->count());
        $this->assertSame($notificationCount, UserNotification::count());
        Mail::assertSent(\App\Mail\ApplicationApproved::class, 1);
    }
```

## EnrollmentRefundReconciliationTest::test_only_cashier_confirmed_full_refund_unlocks_new_payment_and_is_audited

Source: tests/Feature/EnrollmentRefundReconciliationTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/EnrollmentRefundReconciliationTest.php

```php
function test_only_cashier_confirmed_full_refund_unlocks_new_payment_and_is_audited(): void
    {
        $student = $this->makeUserWithRole('student');
        $cashier = $this->makeUserWithRole('cashier');
        [$program, $oldEnrollment, $payment] = $this->rejectedPaidEnrollment($student);

        $this->actingAs($cashier)
            ->post(route('cashier.payments.confirm-refund', $payment), [
                'refund_amount' => '499.99',
                'refund_reference' => 'EXT-REFUND-123',
            ])
            ->assertSessionHasErrors('refund_amount');
        $this->assertSame('pending', $payment->fresh()->refund_status);
        $this->assertNull($payment->fresh()->refunded_at);

        $this->post(route('cashier.payments.confirm-refund', $payment), [
            'refund_amount' => '500.00',
            'refund_reference' => 'EXT-REFUND-123',
        ])->assertRedirect(route('cashier.payments.show', $oldEnrollment));

        $payment->refresh();
        $this->assertSame('verified', $payment->status);
        $this->assertSame('refunded', $payment->refund_status);
        $this->assertSame('500.00', $payment->refund_amount);
        $this->assertSame('EXT-REFUND-123', $payment->refund_reference);
        $this->assertSame($cashier->id, $payment->refunded_by);
        $this->assertNotNull($payment->refunded_at);

        $newEnrollment = $this->submitFreshEnrollment($student, $program);
        $this->actingAs($cashier)->post(route('cashier.payments.store', $newEnrollment))
            ->assertRedirect(route('cashier.payments.index'));
        $this->assertSame(2, Payment::whereHas('enrollment', fn ($query) => $query
            ->where('user_id', $student->id)
            ->where('school_year', '2026-2027')
            ->where('semester', 1))->count());

        $this->get(route('cashier.transactions.show', 'E-'.$payment->id))
            ->assertOk()
            ->assertSee('Full refund confirmed')
            ->assertSee('EXT-REFUND-123')
            ->assertSee('500.00');

        $this->actingAs($cashier)->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertViewHas('totalRevenue', fn ($total) => (float) $total === 500.0)
            ->assertViewHas('todayCollection', fn ($total) => (float) $total === 500.0);
        $admin = $this->makeUserWithRole('admin');
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalRevenue', fn ($total) => (float) $total === 500.0);
        $this->followingRedirects()->get(route('admin.reports.payment'))->assertOk()->assertSee('Payment Reports');
    }
```

## DocumentRequestPaymentTrackingTest::test_cashier_can_verify_gcash_only_after_entering_the_exact_received_amount

Source: tests/Feature/DocumentRequestPaymentTrackingTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentRequestPaymentTrackingTest.php

```php
function test_cashier_can_verify_gcash_only_after_entering_the_exact_received_amount(): void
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
```

## AppointmentServiceWorkflowTest::test_automatic_confirmation_reschedule_rejection_and_cancellation_keep_lifecycle_identity

Source: tests/Feature/AppointmentServiceWorkflowTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AppointmentServiceWorkflowTest.php

```php
function test_automatic_confirmation_reschedule_rejection_and_cancellation_keep_lifecycle_identity(): void
    {
        $student = $this->makeUserWithRole('student');
        $service = AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
        $service->update(['requires_approval' => false]);
        $firstSlot = $this->slot();
        $appointment = $this->book($student, $service, $firstSlot);
        $this->assertSame('confirmed', $appointment->status);

        $reference = $appointment->reference_number;
        $newSlot = $this->slot(['date' => now()->addDays(4)->toDateString()]);
        $this->actingAs($student)->get(route('portal.appointments.edit', $appointment))->assertOk()
            ->assertSee('class="dr dtc-booking-page dtc-advising-reschedule"', false)
            ->assertSee('Choose a date and time')->assertSee('Philippine time (Asia/Manila)')
            ->assertSee('data-advising-slot-picker', false)->assertSee('name="appointment_date"', false)
            ->assertSee('data-advising-form', false)->assertDontSee('<select', false)
            ->assertSee('Current time')->assertSee($reference)
            ->assertSee('Need help reviewing my enrollment.')
            ->assertSee('Save new time')->assertSee('Keep current time');
        $this->actingAs($student)->put(route('portal.appointments.update', $appointment), $this->command($appointment) + [
            'appointment_slot_id' => $newSlot->id, 'purpose' => 'Updated concern.',
        ])->assertSessionHasNoErrors()->assertRedirect(route('portal.advising.index', ['section' => 'appointments']));
        $appointment->refresh();
        $this->assertSame($newSlot->id, $appointment->appointment_slot_id);
        $this->assertSame($reference, $appointment->reference_number);
        $this->assertSame(2, $appointment->lifecycle_version);

        $this->actingAs($this->makeUserWithRole('registrar'))->post(route('registrar.appointments.cancel', $appointment), $this->command($appointment) + [
            'remarks' => 'Office schedule changed.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('Office schedule changed.', $appointment->fresh()->cancellation_reason);
        $this->assertSame(3, $appointment->fresh()->lifecycle_version);
        $this->assertDatabaseCount('document_requests', 0);
        $this->assertDatabaseCount('appointment_payments', 0);
    }
```

## AppointmentServiceWorkflowTest::test_reject_check_in_completion_and_staff_remarks_enforce_transitions_and_privacy

Source: tests/Feature/AppointmentServiceWorkflowTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AppointmentServiceWorkflowTest.php

```php
function test_reject_check_in_completion_and_staff_remarks_enforce_transitions_and_privacy(): void
    {
        $this->travelTo(now()->copy()->setTime(8, 0));
        $student = $this->makeUserWithRole('student');
        $service = AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
        $slot = $this->slot(['date' => today()->toDateString(), 'start_time' => '09:00:00', 'end_time' => '09:30:00']);
        $appointment = $this->book($student, $service, $slot);
        $registrar = $this->makeUserWithRole('registrar');

        $this->actingAs($registrar)->post(route('registrar.appointments.reject', $appointment), $this->command($appointment) + [
            'rejection_reason' => 'Please choose a different service.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $appointment->fresh()->status);
        $this->assertSame('Please choose a different service.', $appointment->fresh()->rejection_reason);
        $this->post(route('registrar.appointments.check-in', $appointment), $this->command($appointment))->assertStatus(422);

        $appointment = $this->book($student, $service, $this->slot(['date' => today()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '10:30:00']));
        $this->actingAs($registrar)->post(route('registrar.appointments.confirm', $appointment), $this->command($appointment))->assertSessionHasNoErrors();
        $appointment->refresh();
        $this->post(route('registrar.appointments.check-in', $appointment), $this->command($appointment))->assertSessionHasNoErrors();
        $appointment->refresh();
        $this->post(route('registrar.appointments.complete', $appointment), $this->command($appointment))->assertSessionHasNoErrors();
        $appointment->refresh();
        $this->assertSame('completed', $appointment->status);
        $this->assertNotNull($appointment->completed_at);
        $this->assertSame($registrar->id, $appointment->completed_by);
        $this->post(route('registrar.appointments.remarks', $appointment), $this->command($appointment) + [
            'staff_remarks' => 'Confidential staff note.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($student)->get(route('portal.advising.index'))->assertDontSee('Confidential staff note.');
        $this->actingAs($registrar)->get(route('registrar.appointments.index', ['status' => 'completed']))->assertSee('Confidential staff note.');
    }
```

## ConsultationIntegrityTest::test_closure_destinations_are_accessible_to_all_eligible_roles_and_preserve_legacy_history

Source: tests/Feature/ConsultationIntegrityTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/ConsultationIntegrityTest.php

```php
function test_closure_destinations_are_accessible_to_all_eligible_roles_and_preserve_legacy_history(): void
    {
        $service = AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
        $service->update(['eligible_roles' => ['student', 'alumni', 'new_applicant']]);
        $appointments = [];
        foreach (['student', 'alumni', 'new_applicant'] as $role) {
            $appointments[] = $this->appointment(['user_id' => $this->makeUserWithRole($role)->id]);
            $appointments[] = $this->appointment(['user_id' => $this->makeUserWithRole($role)->id, 'appointment_service_id' => null, 'visit_type' => 'submission']);
        }
        $dates = ['start_date' => today()->toDateString(), 'end_date' => today()->toDateString()];
        $this->actingAs($this->makeUserWithRole('registrar'));
        $token = $this->getJson(route('registrar.appointments.closures.impact', $dates))->assertOk()->json('impact_token');
        $this->post(route('registrar.appointments.closures.store'), $dates + [
            'title' => 'Closure', 'type' => 'office_closure', 'confirmed' => 1, 'confirm_impact' => 1, 'impact_token' => $token,
        ])->assertSessionHasNoErrors();
        foreach ($appointments as $appointment) {
            $notice = UserNotification::where('user_id', $appointment->user_id)->where('title', 'Appointment Schedule Notice')->sole();
            $expected = $appointment->appointment_service_id ? route('portal.advising.index', ['section' => 'appointments'])
                : route($appointment->user->hasRole('new_applicant') ? 'portal.dashboard' : 'portal.appointments.index');
            $this->assertSame($expected, $notice->link);
            $response = $this->actingAs($appointment->user)->get($notice->link)->assertOk();
            if ($appointment->appointment_service_id) {
                $response->assertSee($appointment->reference_number);
            }
            $this->assertSame('confirmed', $appointment->fresh()->status);
        }
    }
```

## AppointmentFreeSubmissionTest::test_both_portals_submit_without_appointments_and_ignore_scheduling_and_owner_input

Source: tests/Feature/AppointmentFreeSubmissionTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AppointmentFreeSubmissionTest.php

```php
function test_both_portals_submit_without_appointments_and_ignore_scheduling_and_owner_input(): void
    {
        $slot = AppointmentSlot::factory()->create(['max_bookings' => 1]);
        Appointment::factory()->create(['appointment_slot_id' => $slot->id, 'status' => 'confirmed']);
        OfficeClosure::create(['start_date' => today(), 'end_date' => today()->addDays(30), 'title' => 'Closed', 'type' => 'office_closure', 'is_active' => true, 'is_confirmed' => true]);
        foreach (['student', 'alumni'] as $role) {
            $owner = $this->makeUserWithRole($role);
            $route = $role === 'alumni' ? 'portal.documents.store' : 'portal.appointments.store';
            $this->actingAs($owner)->post(route($route), ['purpose' => 'Employment requirements', 'documents' => [['document_type' => 'diploma', 'copies' => 2]],
                'payment_method' => 'walk_in', 'appointment_slot_id' => 999999, 'user_id' => 999999])->assertSessionHasNoErrors();
            $document = DocumentRequest::where('user_id', $owner->id)->sole();
            $this->assertNull($document->appointment_id);
            $this->assertNull($document->payment_appointment_id);
            $this->assertNull($document->pending_claim_appointment_id);
            $this->assertSame('200.00', $document->fee);
            $this->get(route('portal.documents.index'))->assertOk()->assertSee('D-'.$document->id);
            $this->get(route('portal.appointments.index'))->assertOk()->assertDontSee('D-'.$document->id.'<', false);
        }
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('appointment_document_items', 0);
        $this->assertDatabaseCount('appointment_payments', 0);
    }
```

## WalkInDocumentReleaseTest::test_partial_walk_in_collection_preserves_bundles_standalone_receipts_and_reports

Source: tests/Feature/WalkInDocumentReleaseTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/WalkInDocumentReleaseTest.php

```php
function test_partial_walk_in_collection_preserves_bundles_standalone_receipts_and_reports(): void
    {
        $owner = $this->makeUserWithRole('student');
        $cashier = $this->makeUserWithRole('cashier');
        $documents = collect();
        $payments = collect();
        $proofs = collect();
        foreach ([1, 2] as $number) {
            $origin = Appointment::factory()->create(['user_id' => $owner->id, 'visit_type' => 'submission']);
            $payment = \App\Models\AppointmentPayment::factory()->verified()->create(['appointment_id' => $origin->id,
                'is_document_bundle' => true, 'amount' => 50, 'receipt_no' => 'WALK-IN-BUNDLE-'.$number]);
            $payments->push($payment);
            $proofs->push(\App\Models\DocumentPaymentProof::create(['appointment_payment_id' => $payment->id,
                'path' => 'preserved-'.$number.'.png', 'status' => 'verified', 'submitted_at' => now(), 'reviewed_at' => now(), 'reviewed_by' => $cashier->id]));
            $documents->push($this->document($owner, ['appointment_id' => $origin->id, 'fee' => 50, 'is_paid' => true,
                'payment_status' => 'verified', 'amount_received' => 50, 'receipt_no' => $payment->receipt_no, 'verified_at' => now(), 'verified_by' => $cashier->id]));
        }
        $standalone = $this->document($owner, ['fee' => 30, 'is_paid' => true, 'payment_status' => 'verified', 'amount_received' => 30,
            'receipt_no' => 'WALK-IN-STANDALONE', 'verified_at' => now(), 'verified_by' => $cashier->id]);
        $paymentBefore = $payments->map(fn ($payment) => $payment->fresh()->getAttributes())->all();
        $proofBefore = $proofs->map(fn ($proof) => $proof->fresh()->getAttributes())->all();
        $history = app(\App\Services\TransactionHistory::class);
        $report = app(\App\Services\Reports\PaymentReportService::class);
        $filters = \App\Services\Reports\PaymentReportFilters::fromArray(['period' => 'today']);
        $reportBefore = $report->query($filters)->get()->toArray();
        $this->assertSame(13000, $history->summary($owner->id, 'student', [])['verified_cents']);
        $this->assertSame(3, $history->query($owner->id, 'student')->count());
        $this->actingAs($this->makeUserWithRole('registrar'));
        $this->handover($owner, [$documents[0]->id, $standalone->id])->assertSessionHasNoErrors();
        $this->assertSame('ready', $documents[1]->fresh()->status);
        $this->assertSame($paymentBefore, $payments->map(fn ($payment) => $payment->fresh()->getAttributes())->all());
        $this->assertSame($proofBefore, $proofs->map(fn ($proof) => $proof->fresh()->getAttributes())->all());
        $this->assertEquals($reportBefore, $report->query($filters)->get()->toArray());
        $this->assertSame(13000, $history->summary($owner->id, 'student', [])['verified_cents']);
        $this->assertSame(3, $history->query($owner->id, 'student')->count());
        $this->actingAs($owner)->get(route('portal.transactions.receipt', 'A-'.$payments[0]->id))->assertOk();
        $this->get(route('portal.transactions.receipt', 'D-'.$documents[0]->id))->assertNotFound();
        $this->get(route('portal.transactions.receipt', 'D-'.$standalone->id))->assertOk();
        $this->get(route('portal.transactions.export.pdf'))->assertOk();
        $this->get(route('portal.transactions.export.csv'))->assertOk();
    }
```

## EnrollmentSubjectReplacementWorkflowTest::test_non_owner_cannot_open_another_students_replacement_page

Source: tests/Feature/EnrollmentSubjectReplacementWorkflowTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/EnrollmentSubjectReplacementWorkflowTest.php

```php
function test_non_owner_cannot_open_another_students_replacement_page(): void
    {
        $student = $this->makeUserWithRole('student');
        $otherStudent = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create();
        [$enrollment] = $this->paidEnrollment($student, $program, $subject);
        $this->section($subject, 'OPEN-1');
        $this->returnForReplacement($registrar, $enrollment, $subject);

        $this->actingAs($otherStudent)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertForbidden();
    }
```

## CapstoneAdditionalScenariosTest::test_foreign_document_payment_details_are_private

Source: storage/framework/testing/capstone-tools/CapstoneAdditionalScenariosTest.php. Result: Pass. The dedicated testing-schema guard and role setup are in the local evidence test.

```php
function test_foreign_document_payment_details_are_private(): void
    {
        $owner=$this->makeUserWithRole('student');
        $other=$this->makeUserWithRole('student');
        $record=DocumentRequest::create(['user_id'=>$owner->id,'document_type'=>'certification','copies'=>1,'purpose'=>'Synthetic capstone evidence','status'=>'submitted','fee'=>20,'is_paid'=>false,'payment_status'=>'unpaid','payment_method'=>'walk_in']);
        $before=$record->fresh()->getRawOriginal();
        $this->actingAs($other)->get(route('portal.payments.document',$record))->assertForbidden()->assertDontSee('Synthetic capstone evidence');
        $this->assertSame($before,$record->fresh()->getRawOriginal());
    }
}
```

## DocumentRequestPaymentTrackingTest::test_only_owner_and_cashier_can_open_private_payment_proof

Source: tests/Feature/DocumentRequestPaymentTrackingTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentRequestPaymentTrackingTest.php

```php
function test_only_owner_and_cashier_can_open_private_payment_proof(): void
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
```

## AccountSessionSecurityTest::test_locking_an_account_rejects_its_existing_session_and_later_unlock_does_not_restore_it

Source: tests/Feature/AccountSessionSecurityTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AccountSessionSecurityTest.php

```php
function test_locking_an_account_rejects_its_existing_session_and_later_unlock_does_not_restore_it(): void
    {
        $user = $this->makeUserWithRole('student');
        $this->actingAs($user)->get(route('portal.dashboard'))->assertOk();
        User::findOrFail($user->id)->update(['status' => 'locked']);
        $this->getJson(route('search', ['q' => 'test']))->assertForbidden();
        $this->assertGuest();
        $user->refresh()->update(['status' => 'active']);
        $this->actingAs($user->fresh())->withSession(['auth_session_token' => null])
            ->getJson(route('search', ['q' => 'test']))->assertUnauthorized();
    }
```

## DocumentRequestPaymentTrackingTest::test_cashier_cannot_verify_an_inconsistent_amount_or_verify_twice

Source: tests/Feature/DocumentRequestPaymentTrackingTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/DocumentRequestPaymentTrackingTest.php

```php
function test_cashier_cannot_verify_an_inconsistent_amount_or_verify_twice(): void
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
```

## PublicApplicationSubmissionRateLimitTest::test_valid_submissions_are_allowed_up_to_the_ip_limit_and_fresh_forms_do_not_reset_it

Source: tests/Feature/PublicApplicationSubmissionRateLimitTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/PublicApplicationSubmissionRateLimitTest.php

```php
function test_valid_submissions_are_allowed_up_to_the_ip_limit_and_fresh_forms_do_not_reset_it(): void
    {
        config(['services.application_submission.per_ip_per_hour' => 2]);
        Mail::fake();
        $program = Program::factory()->create();

        foreach ([1, 2] as $number) {
            $this->get(route('public.application.create'))->assertOk();
            $payload = [
                'submission_token' => $this->app['session.store']->get('public_application_submission_token'),
                'academic_status' => 'new_student',
                'program_id' => $program->id,
                'first_name' => 'Applicant',
                'last_name' => $number === 1 ? 'Santos' : 'Reyes',
                'gender' => 'female',
                'birthdate' => '2005-01-01',
                'email' => 'applicant' . $number . '@example.test',
                'ack_enrollment' => 'on',
            ];

            $this->post(route('public.application.store'), $this->admissionPayload($payload))
                ->assertRedirect(route('public.application.success'));
        }

        $this->assertSame(2, Application::count());
        $this->get(route('public.application.create'))->assertOk();
        $payload['submission_token'] = $this->app['session.store']->get('public_application_submission_token');
        $payload['email'] = 'applicant3@example.test';

        $this->post(route('public.application.store'), $this->admissionPayload($payload))->assertStatus(429);
        $this->assertSame(2, Application::count());
    }
```

## PublicApplicationSubmissionRateLimitTest::test_submission_token_replay_remains_rejected_below_the_ip_limit

Source: tests/Feature/PublicApplicationSubmissionRateLimitTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/PublicApplicationSubmissionRateLimitTest.php

```php
function test_submission_token_replay_remains_rejected_below_the_ip_limit(): void
    {
        config(['services.application_submission.per_ip_per_hour' => 5]);
        Mail::fake();
        $program = Program::factory()->create();
        $this->get(route('public.application.create'))->assertOk();
        $payload = [
            'submission_token' => $this->app['session.store']->get('public_application_submission_token'),
            'academic_status' => 'new_student',
            'program_id' => $program->id,
            'first_name' => 'Token',
            'last_name' => 'Replay',
            'gender' => 'female',
            'birthdate' => '2005-01-01',
            'email' => 'token-replay@example.test',
            'ack_enrollment' => 'on',
        ];

        $this->post(route('public.application.store'), $this->admissionPayload($payload))
            ->assertRedirect(route('public.application.success'));
        $this->post(route('public.application.store'), $this->admissionPayload($payload))
            ->assertSessionHasErrors('application');

        $this->assertSame(1, Application::count());
    }
}
```

## PortalAccountProvisioningTest::test_expired_revoked_and_failed_delivery_tokens_cannot_activate

Source: tests/Feature/PortalAccountProvisioningTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/PortalAccountProvisioningTest.php

```php
function test_expired_revoked_and_failed_delivery_tokens_cannot_activate(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $record = $this->record();
        app(PortalAccountProvisioningService::class)->provision($record, $registrar);
        $invitation = $record->fresh()->portalInvitation;
        $rawToken = basename(parse_url(Mail::sent(PortalAccountInvitationMail::class)->first()->activationUrl, PHP_URL_PATH));
        $invitation->update(['expires_at' => now()->subMinute()]);
        $this->post(route('portal.activation.store'), ['token' => $rawToken, 'password' => 'A-long-strong-pass-123', 'password_confirmation' => 'A-long-strong-pass-123'])->assertSessionHasErrors('token');
        $this->assertSame('expired', $invitation->fresh()->status);
        $this->assertSame('pending', $record->fresh()->user->status);
    }
```

## PdfDownloadsTest::test_appointment_pdf_keeps_portal_ownership_with_secondary_staff_role

Source: tests/Feature/PdfDownloadsTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/PdfDownloadsTest.php

```php
function test_appointment_pdf_keeps_portal_ownership_with_secondary_staff_role(): void
    {
        $this->seedRoles();
        $owner = $this->makeUserWithRole('student');
        $owner->assignRole('registrar');
        $appointment = Appointment::factory()->create(['user_id' => $owner->id, 'status' => 'cancelled']);
        $url = route('portal.appointments.pdf', $appointment);
        $this->actingAs($this->makeUserWithRole('student'))->get($url)->assertNotFound();
        $this->actingAs($owner);
        $this->assertPdf($this->get($url));
        $other = Appointment::factory()->create();
        $this->get(route('portal.appointments.pdf', $other))->assertNotFound();
    }
}
```

## AppointmentEditingSafetyTest::test_legacy_document_booking_edit_routes_are_read_only_and_preserve_payment

Source: tests/Feature/AppointmentEditingSafetyTest.php. Result: Pass. Repository version: https://github.com/secre-alt/centralized_enrollment_for_DTC/blob/af2691c617fc8539736bede239df73275abd408c/tests/Feature/AppointmentEditingSafetyTest.php

```php
function test_legacy_document_booking_edit_routes_are_read_only_and_preserve_payment(): void
    {
        foreach (['unpaid', 'pending_verification', 'verified', 'rejected'] as $status) {
            [$appointment, $document] = $this->booking($status);
            $this->get(route('portal.appointments.edit', $appointment))->assertStatus(410);
            $this->put(route('portal.appointments.update', $appointment), $this->payload($appointment))->assertStatus(410);
            $this->post(route('portal.appointments.cancel', $appointment))->assertStatus(410);
            $this->assertSame('80.00', $document->fresh()->fee);
            $this->assertSame($status, $document->fresh()->payment_status);
            $this->assertSame('pending', $appointment->fresh()->status);
        }
    }
```

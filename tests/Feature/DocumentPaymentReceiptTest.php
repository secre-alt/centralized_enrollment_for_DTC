<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentPayment;
use App\Models\DocumentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\SeedsRoles;
use Tests\TestCase;

class DocumentPaymentReceiptTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_review_forms_and_list_render_shared_confirmation_and_payment_styles(): void
    {
        $this->seedRoles();
        $owner = $this->makeUserWithRole('student');
        $this->actingAs($this->makeUserWithRole('cashier'));
        $document = DocumentRequest::create(['user_id' => $owner->id, 'document_type' => 'tor', 'copies' => 1, 'fee' => '20.00', 'payment_method' => 'walk_in', 'payment_status' => 'unpaid', 'status' => 'submitted']);
        $directory = storage_path('framework/testing/document-payment-review');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $response = $this->get(route('cashier.document-payments.show', $document))->assertOk()->assertSee('data-dtc-confirm-title="Record cash payment?"', false);
        file_put_contents($directory.'/cash.html', $response->getContent());
        Storage::fake('local');
        Storage::disk('local')->put('payment-proofs/test.png', 'fixture');
        $document->update(['payment_method' => 'gcash_qr', 'payment_status' => 'pending_verification', 'proof_of_payment' => 'payment-proofs/test.png']);
        $response = $this->get(route('cashier.document-payments.show', $document))->assertOk()
            ->assertSee('data-dtc-confirm-title="Verify GCash payment?"', false)
            ->assertSee('data-dtc-confirm-title="Reject payment?"', false);
        file_put_contents($directory.'/gcash.html', $response->getContent());
        $document->update(['payment_status' => 'verified', 'amount_received' => '20.00', 'is_paid' => true, 'receipt_no' => 'DOC-UI-1', 'verified_at' => now()]);
        $response = $this->get(route('cashier.document-payments.show', $document))->assertOk()->assertSee('Download PDF');
        file_put_contents($directory.'/verified.html', $response->getContent());
        $appointment = Appointment::factory()->create(['user_id' => $owner->id]);
        AppointmentPayment::factory()->create(['appointment_id' => $appointment->id, 'is_document_bundle' => true, 'payment_method' => 'walk_in', 'status' => 'pending', 'amount' => '20.00']);
        DocumentRequest::create(['appointment_id' => $appointment->id, 'user_id' => $owner->id, 'document_type' => 'tor', 'copies' => 1, 'fee' => '20.00', 'payment_method' => 'walk_in', 'payment_status' => 'unpaid', 'status' => 'submitted']);
        $response = $this->get(route('cashier.document-payments.index'))->assertOk()->assertSee('Actions')->assertSee('btn-secondary dtc-docpay-action', false);
        file_put_contents($directory.'/list.html', $response->getContent());
    }

    public function test_standalone_and_bundle_receipts_keep_identity_and_eligibility(): void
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

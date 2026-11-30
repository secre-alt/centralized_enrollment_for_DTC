<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DocumentRequest;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\SeedsRoles;
use Tests\TestCase;

class DocumentRequestUiTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_timeline_uses_owned_audit_dates_in_manila_without_exposing_staff_notes(): void
    {
        foreach (['student', 'alumni'] as $role) {
            $owner = $this->makeUserWithRole($role);
            $document = DocumentRequest::create(['user_id' => $owner->id, 'document_type' => 'tor',
                'copies' => 1, 'fee' => 0, 'status' => 'ready', 'purpose' => '<script>privatePurpose()</script>']);
            $foreign = DocumentRequest::create(['user_id' => $this->makeUserWithRole($role)->id,
                'document_type' => 'tor', 'copies' => 1, 'fee' => 0, 'status' => 'ready']);
            foreach ([$document, $foreign] as $record) {
                \App\Models\AuditLog::create(['action' => 'document_request.status_changed',
                    'description' => 'Private audit description', 'metadata' => ['document_request_id' => $record->id,
                        'new_status' => 'processing', 'remarks' => 'Private audit remarks']])
                    ->forceFill(['created_at' => $record->id === $document->id ? '2026-11-01 00:30:00' : '2030-01-01 00:00:00'])->save();
            }
            $this->actingAs($owner)->get(route('portal.documents.index'))->assertOk()
                ->assertSee('Nov 1, 2026 12:30 AM')
                ->assertSee('2026-11-01T00:30:00+08:00', false)
                ->assertSee('Date not recorded')
                ->assertSee('No payment action needed')
                ->assertSee('&lt;script&gt;privatePurpose()&lt;/script&gt;', false)
                ->assertDontSee('<script>privatePurpose()</script>', false)
                ->assertDontSee('2030')->assertDontSee('Private audit remarks')->assertDontSee('Private audit description');
        }
    }

    public function test_charter_guidance_and_next_actions_are_visible_to_both_requester_roles(): void
    {
        foreach (['student', 'alumni'] as $role) {
            $owner = $this->makeUserWithRole($role);
            $this->actingAs($owner)->get(route('portal.documents.create'))->assertOk()
                ->assertSee('Clearance for a first request')
                ->assertSee('two 2×2 photos')
                ->assertSee('Original and photocopy')
                ->assertSee('Submitting this form does not confirm');
            foreach (['unpaid', 'pending_verification', 'rejected', 'verified'] as $paymentStatus) {
                DocumentRequest::create(['user_id' => $owner->id, 'document_type' => 'tor', 'copies' => 1,
                    'fee' => 50, 'status' => 'ready', 'payment_status' => $paymentStatus,
                    'is_paid' => $paymentStatus === 'verified']);
            }
            foreach (['submitted', 'processing'] as $status) {
                DocumentRequest::create(['user_id' => $owner->id, 'document_type' => 'certification',
                    'copies' => 1, 'fee' => 0, 'status' => $status]);
            }
            $historyPage = $this->get(route('portal.documents.index'))->assertOk()
                ->assertSee('Document request timeline')
                ->assertSee('dr-document-track', false)
                ->assertSee('Pay at the Cashier or review')
                ->assertSee('Wait for the Cashier to verify')
                ->assertSee('provide corrected payment details')
                ->assertSee('your claim stub if issued')
                ->assertSee('Await Registrar review')
                ->assertSee('applicable working-day lead time');
            $directory = storage_path('framework/testing');
            if (! is_dir($directory)) mkdir($directory, 0755, true);
            file_put_contents($directory.'/document-history-'.$role.'.html', $historyPage->getContent());
            $appointmentHistory = $this->get(route('portal.appointments.index'))->assertOk()
                ->assertSee('No document appointments')
                ->assertSee('Past claiming bookings')
                ->assertSee('Book a Registrar consultation')
                ->assertSee('dr-history-empty-actions', false)
                ->assertDontSee('class="dr-history-intro"', false)
                ->assertDontSee('Historical submission appointments appear below.');
            file_put_contents($directory.'/document-appointment-history-'.$role.'.html', $appointmentHistory->getContent());
            $this->get(route('portal.claiming-appointments.index'))->assertOk()
                ->assertSee('No claiming history')->assertSee('Back to appointments')
                ->assertDontSee('Historical records remain below.');
        }
    }

    public function test_staff_pages_explain_document_and_visit_responsibilities(): void
    {
        foreach (['registrar', 'admin'] as $role) {
            $this->actingAs($this->makeUserWithRole($role));
            $this->get(route('registrar.documents.index'))->assertOk()
                ->assertSee('Assess requirements and saved fees');
            $this->get(route('registrar.appointments.index'))->assertOk()
                ->assertSee('Consultations are free. Document requests and walk-in collection are handled separately.')->assertSee('Document requests');
        }
        foreach (['cashier', 'admin'] as $role) {
            $this->actingAs($this->makeUserWithRole($role))->get(route('cashier.document-payments.index'))->assertOk()
                ->assertSee('Document payment review')
                ->assertSee('Historical appointment bundles retain one payment and receipt.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->seedRoles();
    }

    public function test_both_roles_have_independent_navigation_and_owner_scoped_history(): void
    {
        foreach (['student', 'alumni'] as $role) {
            $owner = $this->makeUserWithRole($role);
            $other = $this->makeUserWithRole($role);
            $own = DocumentRequest::create(['user_id' => $owner->id, 'document_type' => 'diploma', 'copies' => 2,
                'fee' => 200, 'status' => 'ready', 'payment_status' => 'verified', 'is_paid' => true,
                'amount_received' => 200, 'verified_at' => now(), 'receipt_no' => 'UI-'.$owner->id,
                'purpose' => 'My visible request', 'remarks' => 'Staff-only confidential note']);
            $foreign = DocumentRequest::create(['user_id' => $other->id, 'document_type' => 'tor', 'copies' => 1,
                'fee' => 50, 'status' => 'submitted', 'purpose' => 'Foreign confidential purpose']);
            $history = $this->actingAs($owner)->get(route('portal.documents.index'))->assertOk()
                ->assertSee('My visible request')->assertSee('Awaiting collection')
                ->assertSee(route('portal.transactions.receipt', 'D-'.$own->id), false)
                ->assertDontSee('Staff-only confidential note')->assertDontSee('Foreign confidential purpose');
            $history->assertSee('href="'.route('portal.documents.create').'"', false)
                ->assertSee('href="'.route('portal.documents.index').'"', false)
                ->assertSee('href="'.route('portal.advising.index', ['section' => 'booking']).'"', false)
                ->assertSee('href="'.route('portal.appointments.index').'"', false);
            $this->get(route('portal.appointments.index'))->assertOk();
            $owner->assignRole('cashier');
            $this->get(route('portal.payments.document', $foreign))->assertForbidden();
            $this->get(route('portal.documents.payment.proof', $foreign))->assertForbidden();
            $this->get(route('portal.transactions.receipt', 'D-'.$foreign->id))->assertNotFound();
        }
    }

    public function test_form_uses_configured_fees_and_canonical_submission_for_both_roles(): void
    {
        Setting::set('document_fee_tor', '12.25');
        Setting::set('document_fee_certification', '0');
        foreach (['student', 'alumni'] as $role) {
            $this->actingAs($this->makeUserWithRole($role));
            $page = $this->get(route('portal.documents.create'))->assertOk()
                ->assertSee('data-document-cents="1225"', false)->assertSee('data-document-summary', false)
                ->assertSee('What happens next')->assertSee('Free')->assertDontSee('name="appointment_slot_id"', false);
            if ($role === 'student') {
                $directory = storage_path('framework/testing');
                if (! is_dir($directory)) mkdir($directory, 0777, true);
                file_put_contents($directory.'/document-request-ui.html', $page->getContent());
            }
            $this->post(route('portal.documents.store'), ['purpose' => 'Employment requirements', 'documents' => [
                ['document_type' => 'tor', 'copies' => 2, 'payment_method' => 'walk_in'],
                ['document_type' => 'certification', 'copies' => 1],
            ], 'fee' => 1, 'is_paid' => true])->assertRedirect(route('portal.documents.index'))->assertSessionHasNoErrors();
            $records = DocumentRequest::where('user_id', auth()->id())->get();
            $this->assertSame('24.50', $records->firstWhere('document_type', 'tor')->fee);
            $this->assertFalse($records->firstWhere('document_type', 'tor')->is_paid);
            $this->assertTrue($records->firstWhere('document_type', 'certification')->paymentNotRequired());
            $this->post(route('portal.documents.store'), ['purpose' => 'Employment requirements', 'documents' => [
                ['document_type' => 'tor', 'copies' => 11, 'payment_method' => 'walk_in'],
            ]])->assertSessionHasErrors('documents.0.copies');
        }
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_partial_historical_collection_keeps_collected_and_ready_documents_visible(): void
    {
        $owner = $this->makeUserWithRole('student');
        $appointment = Appointment::factory()->create(['user_id' => $owner->id]);
        foreach (['released', 'ready'] as $status) {
            DocumentRequest::create(['user_id' => $owner->id, 'appointment_id' => $appointment->id,
                'document_type' => $status === 'released' ? 'diploma' : 'tor', 'copies' => 1,
                'fee' => 0, 'status' => $status]);
        }
        $this->actingAs($owner)->get(route('portal.documents.index'))->assertOk()
            ->assertSee('Partially released: 1')->assertSee('Collected')->assertSee('Awaiting collection');
    }

    public function test_non_portal_roles_and_applicants_cannot_access_document_module(): void
    {
        foreach (['new_applicant', 'registrar', 'cashier', 'admin'] as $role) {
            $this->actingAs($this->makeUserWithRole($role));
            foreach (['portal.documents.index', 'portal.documents.create', 'portal.appointments.index'] as $route) {
                $this->get(route($route))->assertForbidden();
            }
            $this->post(route('portal.documents.store'))->assertForbidden();
        }
    }

    public function test_sparse_selection_errors_stay_with_the_selected_document(): void
    {
        Storage::fake('local');
        Setting::set('gcash_qr_path', 'qr.png');
        Storage::disk('local')->put('qr.png', 'qr');
        $this->actingAs($this->makeUserWithRole('student'))
            ->from(route('portal.documents.create'))->post(route('portal.documents.store'), ['purpose' => 'Employment requirements', 'documents' => [
                1 => ['document_type' => 'diploma', 'copies' => 1, 'payment_method' => 'gcash_qr'],
            ]])->assertSessionHasErrors(['documents.1.reference_number', 'documents.1.proof_of_payment']);
        $this->get(route('portal.documents.create'))->assertOk()
            ->assertSee('id="reference-error-1" class="dr-field-error">A separate GCash reference is required.', false);
        $this->assertDatabaseCount('document_requests', 0);
    }
}

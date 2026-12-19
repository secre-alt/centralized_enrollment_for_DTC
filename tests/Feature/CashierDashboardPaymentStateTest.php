<?php

namespace Tests\Feature;

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\SeedsRoles;
use Tests\TestCase;

class CashierDashboardPaymentStateTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public static function unverifiedPayments(): array
    {
        return [
            'pending without collection time' => ['pending', null],
            'pending with legacy timestamp' => ['pending', '2026-12-17 09:00:00'],
            'rejected with legacy timestamp' => ['rejected', '2026-12-17 09:00:00'],
        ];
    }

    #[DataProvider('unverifiedPayments')]
    public function test_unverified_proof_has_no_collection_date_and_is_not_presented_as_paid(string $status, ?string $paidAt): void
    {
        $this->seedRoles();
        $cashier = $this->makeUserWithRole('cashier');
        $payment = Payment::factory()->gcashPending()->create(['receipt_no' => null, 'status' => $status, 'paid_at' => $paidAt]);
        $payment->enrollment->user->update(['name' => 'Synthetic Pending Payer']);
        $storedDate = $payment->fresh()->getRawOriginal('paid_at');

        $response = $this->actingAs($cashier)->get(route('cashier.dashboard'))->assertOk();

        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($document);
        $rows = $xpath->query('//table[contains(@class, "dashboard-summary-table")]//tr[td[contains(., "Synthetic Pending Payer")]]');
        $this->assertCount(1, $rows);
        $cells = $xpath->query('./td', $rows->item(0));
        $this->assertSame("\u{2014}", trim($cells->item(0)->textContent));
        $this->assertSame("\u{2014}", trim($cells->item(3)->textContent));
        $this->assertSame(ucfirst($status), trim($cells->item(4)->textContent));
        $this->assertSame($storedDate, $payment->fresh()->getRawOriginal('paid_at'));
        $this->assertNull($payment->fresh()->verified_at);
    }

    public function test_paid_counts_require_verification_current_year_and_the_recorded_method(): void
    {
        $this->seedRoles();
        $this->travelTo(now('Asia/Manila')->setDate(2026, 12, 17)->setTime(12, 0));
        $cashier = $this->makeUserWithRole('cashier');
        foreach ([
            ['verified', 'walk_in', '2026-12-17 09:00:00'],
            ['verified', 'gcash', '2026-12-17 10:00:00'],
            ['verified', 'walk_in', '2025-12-17 09:00:00'],
            ['verified', 'walk_in', '2026-11-17 09:00:00'],
            ['pending', 'gcash', '2026-12-17 11:00:00'],
            ['rejected', 'gcash', '2026-12-17 11:00:00'],
        ] as [$status, $method, $date]) {
            // Legacy engines could populate paid_at on unverified rows; they are still not collections.
            Payment::factory()->create(['status' => $status, 'payment_method' => $method, 'paid_at' => $date]);
        }

        $this->actingAs($cashier)->get(route('cashier.dashboard'))->assertOk()
            ->assertViewHas('paidThisMonth', 2)
            ->assertViewHas('walkinPayments', 1)
            ->assertViewHas('totalPaid', 4)
            ->assertViewHas('totalTransactions', 6);
    }
}

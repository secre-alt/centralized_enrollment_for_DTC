<?php

namespace Tests\Feature;

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentTimestampMigrationTest extends TestCase
{
    public function test_nullable_upgrade_and_safe_rollback_preserve_verified_history(): void
    {
        $this->assertSame('dtc_testing', DB::connection()->getPdo()->query('SELECT DATABASE()')->fetchColumn());
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->beforeApplicationDestroyed(function () {
            $this->artisan('migrate:fresh')->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        });
        $previous = require database_path('migrations/2026_11_19_000001_preserve_payment_collection_timestamp.php');
        $previous->up();
        $payment = Payment::factory()->create([
            'paid_at' => '2020-01-02 03:04:05', 'verified_at' => '2020-01-02 03:04:05',
        ]);
        $before = $payment->fresh()->getRawOriginal();
        $migration = require database_path('migrations/2026_12_17_000001_allow_pending_payment_collection_timestamp.php');

        $migration->up();

        $this->assertSame($before, $payment->fresh()->getRawOriginal());
        $column = DB::selectOne("SELECT IS_NULLABLE AS nullable_flag, COLUMN_DEFAULT AS default_value, EXTRA AS extra FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'paid_at'");
        $this->assertSame('YES', $column->nullable_flag);
        $this->assertNull($column->default_value);
        $this->assertStringNotContainsString('on update', strtolower($column->extra));
        $pending = Payment::factory()->gcashPending()->create();
        $this->assertNull($pending->fresh()->paid_at);
        $payment->update(['refund_status' => 'pending']);
        $this->assertSame($before['paid_at'], $payment->fresh()->getRawOriginal('paid_at'));

        $migration->down();

        $this->assertNull($pending->fresh()->paid_at);
        $this->assertSame($before['paid_at'], $payment->fresh()->getRawOriginal('paid_at'));
        $this->assertSame($before['verified_at'], $payment->fresh()->getRawOriginal('verified_at'));
        $this->assertSame($before['amount'], $payment->fresh()->getRawOriginal('amount'));
        $this->assertSame($before['receipt_no'], $payment->fresh()->getRawOriginal('receipt_no'));
        $this->assertSame('verified', $payment->fresh()->status);
    }
}

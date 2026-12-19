<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    public function test_destructive_statement_checks_actual_database_instead_of_configuration(): void
    {
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        DB::statement('USE information_schema');

        try {
            $this->assertSame('dtc_testing', DB::connection()->getDatabaseName());
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Destructive tests require the actual dtc_testing database.');
            DB::statement('DROP TABLE guard_should_never_execute');
        } finally {
            DB::statement('USE dtc_testing');
        }
    }
}

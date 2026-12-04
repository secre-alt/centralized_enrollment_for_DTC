<?php

namespace Tests\Unit;

use App\Models\Enrollment;
use PHPUnit\Framework\TestCase;

class PrescribedEnrollmentLoadTest extends TestCase
{
    public function test_regular_load_matches_the_entire_snapshot_regardless_of_order(): void
    {
        $enrollment = new Enrollment(['prescribed_subject_ids' => [10, 20], 'subject_ids' => ['20', '10']]);
        $this->assertTrue($enrollment->hasFullPrescribedLoad());
        foreach ([[10], [10, 20, 30], [10, 10], [], [20, 30]] as $ids) {
            $enrollment->subject_ids = $ids;
            $this->assertFalse($enrollment->hasFullPrescribedLoad());
        }
        $enrollment->prescribed_subject_ids = [];
        $enrollment->subject_ids = [];
        $this->assertFalse($enrollment->hasFullPrescribedLoad());
    }
}

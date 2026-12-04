<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class TimetableSamplesTest extends TestCase
{
    public function test_a_and_b_samples_have_complete_subjects_and_no_overlaps(): void
    {
        $root = dirname(__DIR__, 2).'/docs/timetable-import-samples';
        $files = array_merge(glob($root.'/*.csv'), glob($root.'/additional-sections/*.csv'));
        $this->assertCount(32, $files);
        $meetings = [];
        $subjects = [];
        foreach ($files as $file) {
            $handle = fopen($file, 'r');
            $header = fgetcsv($handle, escape: '\\');
            $ids = [];
            while (($values = fgetcsv($handle, escape: '\\')) !== false) {
                $this->assertCount(8, $values);
                $row = array_combine($header, $values);
                $ids[] = $row['subject_id'];
                $this->assertNotEmpty($row['instructor_id']);
                $this->assertNotEmpty($row['room_id']);
                $this->assertContains($row['pattern'], ['MWF', 'TTH']);
                $this->assertTrue($row['start'] >= '08:00' && $row['end'] <= '17:00' && $row['start'] < $row['end']);
                $this->assertTrue($row['end'] <= '12:00' || $row['start'] >= '13:00');
                $duration = (strtotime($row['end']) - strtotime($row['start'])) / 60;
                $this->assertEquals($row['minutes'], $duration);
                $this->assertEquals(180, $duration * ($row['pattern'] === 'MWF' ? 3 : 2));
                $meetings[] = ['file' => $file] + $row;
            }
            fclose($handle);
            $this->assertSame(count($ids), count(array_unique($ids)));
            sort($ids);
            $key = str_replace('-section-b', '', basename($file));
            if (isset($subjects[$key])) {
                $this->assertSame($subjects[$key], $ids);
            }
            $subjects[$key] = $ids;
        }
        foreach ($meetings as $i => $left) {
            foreach (array_slice($meetings, $i + 1) as $right) {
                if ($left['pattern'] !== $right['pattern'] || $left['end'] <= $right['start'] || $left['start'] >= $right['end']) {
                    continue;
                }
                $this->assertFalse($left['file'] === $right['file'] || $left['instructor_id'] === $right['instructor_id'] || $left['room_id'] === $right['room_id'],
                    basename($left['file']).' subject '.$left['subject_id'].' overlaps '.basename($right['file']).' subject '.$right['subject_id']);
            }
        }
    }
}

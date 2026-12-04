<?php

namespace Tests\Unit\Attendance;

use App\Services\Attendance\RosterImportMappingService;
use App\Services\Attendance\RosterImportParser;
use PHPUnit\Framework\TestCase;

class RosterImportParserTest extends TestCase
{
    private RosterImportParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new RosterImportParser(new RosterImportMappingService);
    }

    public function test_merges_back_to_back_confirmed_slots_same_zone(): void
    {
        $summary = '00:00-02:00,No shift|02:00-04:00,No shift|04:00-07:00,No shift|'
            .'07:00-09:00,Confirmed,Deira & Mirdif (sub-area)|09:00-11:00,Confirmed,Deira & Mirdif (sub-area)|'
            .'11:00-13:00,Confirmed,Deira & Mirdif (sub-area)|13:00-15:00,Confirmed,Deira & Mirdif (sub-area)|'
            .'15:00-18:00,Confirmed,Deira & Mirdif (sub-area)|18:00-22:00,No shift|22:00-24:00,No shift';

        $result = $this->parser->parseKeetaSlots(
            $summary,
            RosterImportMappingService::defaultSlotRules(),
            ['Confirmed'],
            true,
            true,
            4
        );

        $this->assertNull($result['error']);
        $this->assertSame(5, $result['confirmed_slots']);
        $this->assertSame(5, $result['no_shift_slots']);
        $this->assertCount(1, $result['shifts']);
        $this->assertSame('07:00:00', $result['shifts'][0]['start_time']);
        $this->assertSame(11.0, $result['shifts'][0]['hours']);
        $this->assertSame('Deira & Mirdif (sub-area)', $result['shifts'][0]['zone']);
    }

    public function test_does_not_merge_different_zones_when_same_zone_only(): void
    {
        $summary = '07:00-09:00,Confirmed,Zone A|09:00-11:00,Confirmed,Zone B';

        $result = $this->parser->parseKeetaSlots(
            $summary,
            RosterImportMappingService::defaultSlotRules(),
            ['Confirmed'],
            true,
            true,
            4
        );

        $this->assertCount(2, $result['shifts']);
    }

    public function test_handles_24_00_end_of_day(): void
    {
        $summary = '18:00-22:00,Confirmed,Marina|22:00-24:00,Confirmed,Marina';

        $result = $this->parser->parseKeetaSlots(
            $summary,
            RosterImportMappingService::defaultSlotRules(),
            ['Confirmed'],
            true,
            true,
            4
        );

        $this->assertCount(1, $result['shifts']);
        $this->assertTrue($result['shifts'][0]['end_next_day']);
        $this->assertSame(6.0, $result['shifts'][0]['hours']);
        $this->assertSame(24 * 60, $result['shifts'][0]['end_minutes']);
    }

    public function test_too_many_shifts_errors(): void
    {
        $summary = '00:00-02:00,Confirmed,A|03:00-05:00,Confirmed,A|06:00-08:00,Confirmed,A|'
            .'09:00-11:00,Confirmed,A|12:00-14:00,Confirmed,A';

        $result = $this->parser->parseKeetaSlots(
            $summary,
            RosterImportMappingService::defaultSlotRules(),
            ['Confirmed'],
            true,
            true,
            4
        );

        $this->assertNotNull($result['error']);
        $this->assertSame('TOO_MANY_SHIFTS', $result['error']['type']);
    }

    public function test_overnight_join_moves_midnight_slot_to_previous_day(): void
    {
        $rows = [
            [
                'rider_db_id' => 1,
                'date' => '2026-12-04',
                'min_hours' => 11,
                'shifts' => [[
                    'shift_no' => 1,
                    'start_time' => '18:00:00',
                    'end_time' => '23:59:59',
                    'start_minutes' => 18 * 60,
                    'end_minutes' => 24 * 60,
                    'end_next_day' => true,
                    'hours' => 6.0,
                    'zone' => 'Marina',
                    'status' => 'Confirmed',
                ]],
                'total_hours' => 6.0,
                'under_min' => true,
            ],
            [
                'rider_db_id' => 1,
                'date' => '2026-12-05',
                'min_hours' => 11,
                'shifts' => [[
                    'shift_no' => 1,
                    'start_time' => '00:00:00',
                    'end_time' => '02:00:00',
                    'start_minutes' => 0,
                    'end_minutes' => 120,
                    'end_next_day' => false,
                    'hours' => 2.0,
                    'zone' => 'Marina',
                    'status' => 'Confirmed',
                ]],
                'total_hours' => 2.0,
                'under_min' => true,
            ],
        ];

        $joined = $this->parser->applyOvernightJoin($rows);

        $this->assertSame(8.0, $joined[0]['total_hours']);
        $this->assertTrue($joined[0]['shifts'][0]['end_next_day']);
        $this->assertSame(0, $joined[1]['shift_count'] ?? count($joined[1]['shifts']));
        $this->assertSame([], $joined[1]['shifts']);
    }

    public function test_long_rider_id_stays_string_via_cell_text_logic(): void
    {
        $id = '1783429365502028';
        $ref = new \ReflectionClass($this->parser);
        $method = $ref->getMethod('cellAsText');
        $method->setAccessible(true);

        $asString = $method->invoke($this->parser, [$id], 0);
        $this->assertSame($id, $asString);

        // Integer-valued float formatted without scientific notation
        $asFloat = $method->invoke($this->parser, [1.783429365502028E15], 0);
        $this->assertMatchesRegularExpression('/^\d+$/', $asFloat);
        $this->assertGreaterThan(14, strlen($asFloat));
    }

    public function test_parse_date_yyyymmdd(): void
    {
        $this->assertSame('2026-12-04', $this->parser->parseDate('20261204', 'YYYYMMDD'));
    }

    public function test_example_rider_three_shifts(): void
    {
        $summary = '00:00-02:00,Confirmed,Dubai Marina (sub-area)|02:00-04:00,No shift|'
            .'04:00-07:00,Confirmed,Dubai Marina (sub-area)|07:00-09:00,No shift|'
            .'09:00-11:00,No shift|11:00-13:00,No shift|13:00-15:00,No shift|'
            .'15:00-18:00,No shift|18:00-22:00,Confirmed,Dubai Marina (sub-area)|'
            .'22:00-24:00,Confirmed,Dubai Marina (sub-area)';

        $result = $this->parser->parseKeetaSlots(
            $summary,
            RosterImportMappingService::defaultSlotRules(),
            ['Confirmed'],
            true,
            true,
            4
        );

        $this->assertCount(3, $result['shifts']);
        $this->assertSame(2.0, $result['shifts'][0]['hours']);
        $this->assertSame(3.0, $result['shifts'][1]['hours']);
        $this->assertSame(6.0, $result['shifts'][2]['hours']);
        $total = array_sum(array_column($result['shifts'], 'hours'));
        $this->assertSame(11.0, $total);
    }
}

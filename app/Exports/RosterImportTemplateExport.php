<?php

namespace App\Exports;

use App\Services\Attendance\RosterImportMappingService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RosterImportTemplateExport implements FromArray, ShouldAutoSize, WithStyles
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public function __construct(
        private readonly array $settings,
        private readonly bool $withSample = false
    ) {
    }

    public function array(): array
    {
        $map = (array) ($this->settings['column_map'] ?? []);
        $skip = max(0, (int) ($this->settings['header_rows_skip'] ?? 0));
        $service = new RosterImportMappingService;

        $maxIndex = 0;
        foreach ($map as $row) {
            $maxIndex = max($maxIndex, $service->letterToIndex((string) ($row['col'] ?? 'A')));
        }
        $width = max(1, $maxIndex + 1);

        $rows = [];
        for ($i = 0; $i < $skip; $i++) {
            $rows[] = array_fill(0, $width, '');
        }

        $header = array_fill(0, $width, '');
        foreach ($map as $row) {
            $idx = $service->letterToIndex((string) ($row['col'] ?? 'A'));
            $header[$idx] = (string) ($row['heading'] ?? '');
        }
        $rows[] = $header;

        if ($this->withSample) {
            $sample = array_fill(0, $width, '');
            $format = (string) ($this->settings['format'] ?? 'fleetvalue');
            foreach ($map as $row) {
                $field = $row['field'] ?? null;
                if (! is_string($field) || $field === '') {
                    continue;
                }
                $idx = $service->letterToIndex((string) ($row['col'] ?? 'A'));
                $sample[$idx] = $this->sampleValue($field, $format);
            }
            $rows[] = $sample;
        }

        return $rows;
    }

    protected function sampleValue(string $field, string $format): string
    {
        return match ($field) {
            'date' => $format === RosterImportMappingService::FORMAT_KEETA ? date('Ymd') : date('Y-m-d'),
            'rider_id' => '1760955001514941',
            'rider_name' => 'Sample Rider',
            'transporter_id' => 'TR-001',
            'status' => 'Confirmed',
            'shift_start' => '09:00',
            'shift_end' => '18:00',
            'shift_single' => $format === RosterImportMappingService::FORMAT_FLEETVALUE
                ? '02:00-14:00, 16:00-22:00'
                : '9 AM',
            'break_time' => '1h',
            'week_off_day' => 'Sunday',
            'zone' => 'Deira & Mirdif (sub-area)',
            'vehicle_type' => 'Motorcycle',
            'total_shift_hours' => '11',
            'scheduling_status_summary' => '00:00-07:00,No shift|07:00-09:00,Confirmed,Deira & Mirdif (sub-area)|09:00-18:00,Confirmed,Deira & Mirdif (sub-area)|18:00-24:00,No shift',
            'supervisor' => 'Supervisor A',
            'branch' => 'DXB',
            default => '',
        };
    }

    public function styles(Worksheet $sheet)
    {
        $headerRow = max(1, (int) ($this->settings['header_rows_skip'] ?? 0) + 1);

        return [
            $headerRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E3A8A'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }
}

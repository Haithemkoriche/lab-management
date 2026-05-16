<?php

namespace App\Exports;

use App\Models\Result;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class BillingExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    protected string $dateFrom;
    protected string $dateTo;
    protected $rows;
    protected float $grandTotal = 0;

    public function __construct(string $dateFrom, string $dateTo)
    {
        $this->dateFrom = $dateFrom;
        $this->dateTo   = $dateTo;
    }

    public function collection()
    {
        $results = Result::with(['patient', 'analysis'])
            ->whereHas('analysis')
            ->whereBetween('sample_date', [$this->dateFrom, $this->dateTo])
            ->orderBy('patient_id')
            ->get();

        $rows = collect();
        $grouped = $results->groupBy('patient_id');

        foreach ($grouped as $patientId => $patientResults) {
            $patient = $patientResults->first()->patient;
            $total   = 0;

            foreach ($patientResults as $r) {
                $total += (float) $r->analysis->price;
                $rows->push([
                    'patient'     => $patient->first_name . ' ' . $patient->last_name,
                    'national_id' => $patient->national_id ?? '-',
                    'analysis'    => $r->analysis->name,
                    'code'        => $r->analysis->code,
                    'price'       => (float) $r->analysis->price,
                    'status'      => $r->status,
                    'date'        => $r->sample_date?->format('Y-m-d'),
                    'subtotal'    => '',
                ]);
            }

            $rows->push([
                'patient'     => '',
                'national_id' => '',
                'analysis'    => '',
                'code'        => '',
                'price'       => '',
                'status'      => '',
                'date'        => 'TOTAL ' . $patient->first_name . ' ' . $patient->last_name,
                'subtotal'    => round($total, 2),
            ]);

            $this->grandTotal += $total;
        }

        // Grand total row
        $rows->push([
            'patient'     => '',
            'national_id' => '',
            'analysis'    => '',
            'code'        => '',
            'price'       => '',
            'status'      => '',
            'date'        => 'GRAND TOTAL (' . $this->dateFrom . ' → ' . $this->dateTo . ')',
            'subtotal'    => round($this->grandTotal, 2),
        ]);

        $this->rows = $rows;
        return $rows;
    }

    public function headings(): array
    {
        return ['Patient', 'National ID', 'Analysis', 'Code', 'Price (DA)', 'Status', 'Date', 'Subtotal (DA)'];
    }

    public function map($row): array
    {
        return is_array($row) ? array_values($row) : (array) $row;
    }

    public function title(): string
    {
        return 'Billing ' . $this->dateFrom;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF7367F0']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                // Style total rows
                for ($i = 2; $i <= $lastRow; $i++) {
                    $val = $sheet->getCell("H{$i}")->getValue();
                    if ($val !== '' && $val !== null) {
                        $sheet->getStyle("A{$i}:H{$i}")->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF3F0FF']],
                        ]);
                    }
                }

                // Grand total row
                $sheet->getStyle("A{$lastRow}:H{$lastRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF28C76F']],
                ]);
            },
        ];
    }
}

<?php

namespace App\Exports;

use App\Models\Result;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ResultsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(private array $filters = []) {}

    public function query()
    {
        return Result::with(['patient', 'analysis'])
            ->when($this->filters['patient_id'] ?? null, fn ($q, $v) => $q->where('patient_id', $v))
            ->when($this->filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($this->filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('sample_date', '>=', $v))
            ->when($this->filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('sample_date', '<=', $v))
            ->orderBy('sample_date', 'desc');
    }

    public function headings(): array
    {
        return [
            '#',
            'Patient',
            'Analysis',
            'Value',
            'Unit',
            'Normal Range',
            'Abnormal',
            'Status',
            'Sample Date',
            'Comment',
        ];
    }

    public function map($result): array
    {
        return [
            $result->id,
            $result->patient?->full_name ?? 'N/A',
            $result->analysis?->name ?? 'N/A',
            $result->value ?? '-',
            $result->analysis?->unit ?? '-',
            $result->analysis?->normal_range ?? '-',
            $result->is_abnormal ? 'Yes' : 'No',
            ucfirst($result->status),
            $result->sample_date?->format('Y-m-d'),
            $result->comment ?? '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}

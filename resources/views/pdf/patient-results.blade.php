<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Results - {{ $patient->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #1976D2; padding-bottom: 10px; }
        .header h1 { color: #1976D2; margin: 0; font-size: 22px; }
        .header h3 { margin: 4px 0; font-size: 14px; color: #666; }
        .patient-info { background: #f5f5f5; padding: 12px; border-radius: 4px; margin-bottom: 20px; }
        .patient-info table { width: 100%; border-collapse: collapse; }
        .patient-info td { padding: 4px 8px; }
        .patient-info .label { font-weight: bold; width: 150px; }
        table.results { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.results th { background: #1976D2; color: #fff; padding: 8px; text-align: left; font-size: 11px; }
        table.results td { padding: 7px 8px; border-bottom: 1px solid #ddd; }
        table.results tr:nth-child(even) { background: #f9f9f9; }
        .abnormal { color: #D32F2F; font-weight: bold; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: bold; }
        .badge-pending { background: #FFF3E0; color: #E65100; }
        .badge-completed { background: #E8F5E9; color: #2E7D32; }
        .badge-validated { background: #E3F2FD; color: #1565C0; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #999; border-top: 1px solid #ddd; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔬 Laboratory Management System</h1>
        <h3>Patient Analysis Report</h3>
        <small>Generated: {{ now()->format('Y-m-d H:i') }}</small>
    </div>

    <div class="patient-info">
        <table>
            <tr>
                <td class="label">Patient Name:</td>
                <td>{{ $patient->full_name }}</td>
                <td class="label">Gender:</td>
                <td>{{ ucfirst($patient->gender) }}</td>
            </tr>
            <tr>
                <td class="label">Date of Birth:</td>
                <td>{{ $patient->date_of_birth?->format('Y-m-d') ?? 'N/A' }}</td>
                <td class="label">Phone:</td>
                <td>{{ $patient->phone ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td class="label">National ID:</td>
                <td>{{ $patient->national_id ?? 'N/A' }}</td>
                <td class="label">Email:</td>
                <td>{{ $patient->email ?? 'N/A' }}</td>
            </tr>
        </table>
    </div>

    <table class="results">
        <thead>
            <tr>
                <th>#</th>
                <th>Analysis</th>
                <th>Value</th>
                <th>Unit</th>
                <th>Normal Range</th>
                <th>Status</th>
                <th>Sample Date</th>
                <th>Comment</th>
            </tr>
        </thead>
        <tbody>
            @forelse($results as $i => $result)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $result->analysis?->name ?? 'N/A' }}</td>
                <td class="{{ $result->is_abnormal ? 'abnormal' : '' }}">
                    {{ $result->value ?? '-' }}
                    @if($result->is_abnormal) ⚠ @endif
                </td>
                <td>{{ $result->analysis?->unit ?? '-' }}</td>
                <td>{{ $result->analysis?->normal_range ?? '-' }}</td>
                <td>
                    <span class="badge badge-{{ $result->status }}">
                        {{ ucfirst($result->status) }}
                    </span>
                </td>
                <td>{{ $result->sample_date?->format('Y-m-d') }}</td>
                <td>{{ $result->comment ?? '' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center; padding: 20px; color: #999;">
                    No results found for this patient.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>This is an official laboratory document. Total analyses: {{ $results->count() }}</p>
    </div>
</body>
</html>

<?php

namespace App\Http\Controllers\Api;

use App\Models\Result;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BillingExport;
use App\Http\Controllers\Api\Concerns\ValidatesDownloadToken;

class BillingController extends Controller
{
    use ValidatesDownloadToken;
    /**
     * Return billing summary grouped by patient for a date range.
     */
    public function index(Request $request)
    {
        $request->validate([
            'date_preset' => 'nullable|in:today,yesterday,custom',
            'date_from'   => 'nullable|date',
            'date_to'     => 'nullable|date',
        ]);

        [$dateFrom, $dateTo] = $this->resolveDates($request);

        $results = Result::with(['patient', 'analysis'])
            ->whereHas('analysis')
            ->whereBetween('sample_date', [$dateFrom, $dateTo])
            ->get();

        // Group by patient
        $grouped = $results->groupBy('patient_id')->map(function ($rows) {
            $patient   = $rows->first()->patient;
            $analyses  = $rows->map(fn($r) => [
                'id'       => $r->analysis->id,
                'name'     => $r->analysis->name,
                'code'     => $r->analysis->code,
                'price'    => (float) $r->analysis->price,
                'status'   => $r->status,
                'sample_date' => $r->sample_date?->format('Y-m-d'),
                'result_id'   => $r->id,
            ])->values();

            return [
                'patient_id'   => $patient->id,
                'patient_name' => $patient->first_name . ' ' . $patient->last_name,
                'phone'        => $patient->phone,
                'national_id'  => $patient->national_id,
                'analyses'     => $analyses,
                'total'        => round($analyses->sum('price'), 2),
                'count'        => $analyses->count(),
            ];
        })->values()->sortByDesc('total')->values();

        return response()->json([
            'data'        => $grouped,
            'grand_total' => round($grouped->sum('total'), 2),
            'count'       => $grouped->count(),
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
        ]);
    }

    /**
     * Export billing to Excel.
     */
    public function export(Request $request)
    {
        $this->authorizeDownload($request);

        [$dateFrom, $dateTo] = $this->resolveDates($request);

        $filename = "billing_{$dateFrom}_to_{$dateTo}.xlsx";

        return Excel::download(new BillingExport($dateFrom, $dateTo), $filename);
    }

    private function resolveDates(Request $request): array
    {
        $preset = $request->input('date_preset', 'today');

        if ($preset === 'yesterday') {
            $date = now()->subDay()->format('Y-m-d');
            return [$date, $date];
        }

        if ($preset === 'custom') {
            $from = $request->input('date_from', now()->format('Y-m-d'));
            $to   = $request->input('date_to', now()->format('Y-m-d'));
            return [$from, $to];
        }

        // default: today
        $today = now()->format('Y-m-d');
        return [$today, $today];
    }
}

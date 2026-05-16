<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use App\Models\Patient;
use App\Models\Result;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $today = today();

        return response()->json([
            'patients' => [
                'total'   => Patient::count(),
                'today'   => Patient::whereDate('created_at', $today)->count(),
                'male'    => Patient::where('gender', 'male')->count(),
                'female'  => Patient::where('gender', 'female')->count(),
            ],
            'analyses' => [
                'total'  => Analysis::count(),
                'active' => Analysis::where('is_active', true)->count(),
            ],
            'results' => [
                'total'    => Result::count(),
                'today'    => Result::whereDate('sample_date', $today)->count(),
                'pending'  => Result::where('status', 'pending')->count(),
                'abnormal' => Result::where('is_abnormal', true)->count(),
            ],
            'recent_results' => Result::with(['patient', 'analysis'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(fn ($r) => [
                    'id'           => $r->id,
                    'patient_name' => $r->patient?->full_name,
                    'analysis'     => $r->analysis?->name,
                    'status'       => $r->status,
                    'is_abnormal'  => $r->is_abnormal,
                    'sample_date'  => $r->sample_date?->format('Y-m-d'),
                ]),
        ]);
    }
}

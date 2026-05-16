<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ResultResource;
use App\Models\Patient;
use App\Models\Result;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ResultsExport;
use App\Http\Controllers\Api\Concerns\ValidatesDownloadToken;

class ResultController extends Controller
{
    use ValidatesDownloadToken;
    public function index(Request $request)
    {
        $query = Result::with(['patient', 'analysis'])
            ->when($request->input('patient_id'), fn ($q, $v) => $q->where('patient_id', $v))
            ->when($request->input('analysis_id'), fn ($q, $v) => $q->where('analysis_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('is_abnormal') !== null, fn ($q) => $q->where('is_abnormal', filter_var($request->input('is_abnormal'), FILTER_VALIDATE_BOOLEAN)))
            ->when($request->input('date_from'), fn ($q, $v) => $q->whereDate('sample_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->whereDate('sample_date', '<=', $v));

        // Search by patient name
        if ($search = $request->input('search')) {
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 15);
        $results = $query->orderBy('sample_date', 'desc')->paginate($perPage);

        return ResultResource::collection($results);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'  => 'required|exists:patients,id',
            'analysis_id' => 'required|exists:analyses,id',
            'value'       => 'nullable|string|max:255',
            'status'      => 'in:pending,completed,validated',
            'comment'     => 'nullable|string',
            'is_abnormal' => 'boolean',
            'sample_date' => 'required|date',
        ]);

        $validated['user_id'] = Auth::id();

        $result = Result::create($validated);
        $result->load(['patient', 'analysis']);

        return new ResultResource($result);
    }

    public function show(Result $result)
    {
        $result->load(['patient', 'analysis', 'technician']);

        return new ResultResource($result);
    }

    public function update(Request $request, Result $result)
    {
        $validated = $request->validate([
            'value'       => 'nullable|string|max:255',
            'status'      => 'in:pending,completed,validated',
            'comment'     => 'nullable|string',
            'is_abnormal' => 'boolean',
            'sample_date' => 'sometimes|date',
        ]);

        // Auto set validated_at timestamp
        if (isset($validated['status']) && $validated['status'] === 'validated') {
            $validated['validated_at'] = now();
        }

        $result->update($validated);
        $result->load(['patient', 'analysis']);

        return new ResultResource($result);
    }

    public function destroy(Result $result)
    {
        $result->delete();

        return response()->json(['message' => 'Result deleted successfully.']);
    }

    /**
     * Export results to Excel
     */
    public function exportExcel(Request $request)
    {
        $this->authorizeDownload($request);

        return Excel::download(new ResultsExport($request->all()), 'results_' . now()->format('Y-m-d') . '.xlsx');
    }

    /**
     * Generate PDF report for a specific patient's results
     */
    public function exportPdf(Request $request, Patient $patient)
    {
        $this->authorizeDownload($request);
        $results = Result::with('analysis')
            ->where('patient_id', $patient->id)
            ->orderBy('sample_date', 'desc')
            ->get();

        $pdf = Pdf::loadView('pdf.patient-results', [
            'patient' => $patient,
            'results' => $results,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("patient_{$patient->id}_results.pdf");
    }

    /**
     * Dashboard statistics
     */
    public function stats()
    {
        return response()->json([
            'total_results'    => Result::count(),
            'pending_results'  => Result::where('status', 'pending')->count(),
            'abnormal_results' => Result::where('is_abnormal', true)->count(),
            'today_results'    => Result::whereDate('sample_date', today())->count(),
        ]);
    }
}

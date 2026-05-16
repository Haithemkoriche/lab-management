<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $query = Patient::withCount('results');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%");
            });
        }

        // Filter by gender
        if ($gender = $request->input('gender')) {
            $query->where('gender', $gender);
        }

        // Filter by date range
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $perPage  = $request->input('per_page', 15);
        $patients = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return PatientResource::collection($patients);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name'    => 'required|string|max:255',
            'last_name'     => 'required|string|max:255',
            'gender'        => 'required|in:male,female',
            'date_of_birth' => 'nullable|date',
            'phone'         => 'nullable|string|max:20',
            'email'         => 'nullable|email|unique:patients,email',
            'address'       => 'nullable|string',
            'national_id'   => 'nullable|string|unique:patients,national_id',
            'medical_notes' => 'nullable|string',
        ]);

        $patient = Patient::create($validated);

        return new PatientResource($patient);
    }

    public function show(Patient $patient)
    {
        $patient->loadCount('results');

        return new PatientResource($patient);
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'first_name'    => 'sometimes|string|max:255',
            'last_name'     => 'sometimes|string|max:255',
            'gender'        => 'sometimes|in:male,female',
            'date_of_birth' => 'nullable|date',
            'phone'         => 'nullable|string|max:20',
            'email'         => "nullable|email|unique:patients,email,{$patient->id}",
            'address'       => 'nullable|string',
            'national_id'   => "nullable|string|unique:patients,national_id,{$patient->id}",
            'medical_notes' => 'nullable|string',
        ]);

        $patient->update($validated);

        return new PatientResource($patient);
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();

        return response()->json(['message' => 'Patient deleted successfully.']);
    }
}

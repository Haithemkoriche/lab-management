<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnalysisResource;
use App\Models\Analysis;
use Illuminate\Http\Request;

class AnalysisController extends Controller
{
    public function index(Request $request)
    {
        $query = Analysis::query();

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        // Filter by price range
        if ($priceMin = $request->input('price_min')) {
            $query->where('price', '>=', $priceMin);
        }
        if ($priceMax = $request->input('price_max')) {
            $query->where('price', '<=', $priceMax);
        }

        $perPage  = $request->input('per_page', 15);
        $analyses = $query->orderBy('name')->paginate($perPage);

        return AnalysisResource::collection($analyses);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'code'         => 'required|string|max:50|unique:analyses,code',
            'description'  => 'nullable|string',
            'unit'         => 'nullable|string|max:50',
            'normal_range' => 'nullable|string|max:100',
            'price'        => 'required|numeric|min:0',
            'category'     => 'nullable|string|max:100',
            'tube_color'   => 'nullable|string|max:50',
            'is_active'    => 'boolean',
        ]);

        $analysis = Analysis::create($validated);

        return new AnalysisResource($analysis);
    }

    public function show(Analysis $analysis)
    {
        return new AnalysisResource($analysis);
    }

    public function update(Request $request, Analysis $analysis)
    {
        $validated = $request->validate([
            'name'         => 'sometimes|string|max:255',
            'code'         => "sometimes|string|max:50|unique:analyses,code,{$analysis->id}",
            'description'  => 'nullable|string',
            'unit'         => 'nullable|string|max:50',
            'normal_range' => 'nullable|string|max:100',
            'price'        => 'sometimes|numeric|min:0',
            'category'     => 'nullable|string|max:100',
            'tube_color'   => 'nullable|string|max:50',
            'is_active'    => 'boolean',
        ]);

        $analysis->update($validated);

        return new AnalysisResource($analysis);
    }

    public function destroy(Analysis $analysis)
    {
        $analysis->delete();

        return response()->json(['message' => 'Analysis deleted successfully.']);
    }

    public function categories()
    {
        $categories = Analysis::distinct()->pluck('category')->filter()->values();

        return response()->json($categories);
    }
}

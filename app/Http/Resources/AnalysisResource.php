<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnalysisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'code'         => $this->code,
            'description'  => $this->description,
            'unit'         => $this->unit,
            'normal_range' => $this->normal_range,
            'price'        => (float) $this->price,
            'category'     => $this->category,
            'tube_color'   => $this->tube_color,
            'is_active'    => $this->is_active,
            'created_at'   => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}

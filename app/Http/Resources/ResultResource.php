<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'patient_id'   => $this->patient_id,
            'analysis_id'  => $this->analysis_id,
            'user_id'      => $this->user_id,
            'patient'      => new PatientResource($this->whenLoaded('patient')),
            'analysis'     => new AnalysisResource($this->whenLoaded('analysis')),
            'value'        => $this->value,
            'status'       => $this->status,
            'comment'      => $this->comment,
            'is_abnormal'  => $this->is_abnormal,
            'sample_date'  => $this->sample_date?->format('Y-m-d'),
            'validated_at' => $this->validated_at?->format('Y-m-d H:i:s'),
            'created_at'   => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}

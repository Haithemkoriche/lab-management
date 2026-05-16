<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'first_name'    => $this->first_name,
            'last_name'     => $this->last_name,
            'full_name'     => $this->full_name,
            'gender'        => $this->gender,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'phone'         => $this->phone,
            'email'         => $this->email,
            'address'       => $this->address,
            'national_id'   => $this->national_id,
            'medical_notes' => $this->medical_notes,
            'results_count' => $this->whenCounted('results'),
            'created_at'    => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}

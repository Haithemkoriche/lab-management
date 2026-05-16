<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Result extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'patient_id',
        'analysis_id',
        'user_id',
        'value',
        'status',
        'comment',
        'is_abnormal',
        'sample_date',
        'validated_at',
    ];

    protected $casts = [
        'is_abnormal'  => 'boolean',
        'sample_date'  => 'date',
        'validated_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function analysis()
    {
        return $this->belongsTo(Analysis::class);
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

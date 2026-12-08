<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AdReport extends Model
{
    protected $table = 'ad_reports';

    protected $fillable = [
        'user_id',
        'reportable_type',
        'reportable_id',
        'reason',
        'details',
        'reporter_ip',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Human label for what was reported (Car ad, Part ad, Part Help post / reply). */
    public function getTypeLabelAttribute(): string
    {
        return [
            \Modules\Car\Entities\Car::class => 'Car ad',
            CarPart::class => 'Car part ad',
            CarPartRequest::class => 'Part Help post',
            CarPartRequestReply::class => 'Part Help reply',
        ][$this->reportable_type] ?? class_basename($this->reportable_type);
    }
}

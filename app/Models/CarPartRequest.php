<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarPartRequest extends Model
{
    protected $table = 'car_part_requests';

    protected $fillable = [
        'user_id',
        'title',
        'category',
        'part_description',
        'car_make',
        'car_model',
        'car_year',
        'additional_notes',
        'status',
        'image',
        'image_two',
    ];

    /** Posts that are on the website (not removed by an admin after a report). */
    public function scopeVisible($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('status')->orWhere('status', '!=', 'hidden');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(CarPartRequestReply::class, 'car_part_request_id');
    }

    /** Replies that are on the website (not in the admin trash). */
    public function visibleReplies(): HasMany
    {
        return $this->hasMany(CarPartRequestReply::class, 'car_part_request_id')->whereNull('hidden_at');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(CarPartRequestVote::class, 'car_part_request_id');
    }

    public function saves(): HasMany
    {
        return $this->hasMany(CarPartRequestSave::class, 'car_part_request_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Calendar extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'color',
        'is_public',
        'is_default',
        'company_id',
        'user_id',
        'created_by',
        'updated_by',
        'outlook_calendar_id',
        'is_synced_to_outlook',
        'last_synced_at',
        'google_calendar_id',
        'is_synced_to_google',
        'last_google_synced_at',
        'external_calendar_type',
        'sync_status'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at', 'last_synced_at', 'last_google_synced_at'];

    protected $casts = [
        'is_public' => 'boolean',
        'is_default' => 'boolean',
        'is_synced_to_outlook' => 'boolean',
        'is_synced_to_google' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'last_google_synced_at' => 'datetime'
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class, 'calendar_id');
    }

    public function activeEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class, 'calendar_id')
            ->where('status', 'active')
            ->whereNull('deleted_at');
    }
}

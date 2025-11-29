<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CalendarEvent extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'location',
        'color',
        'status',
        'is_all_day',
        'is_recurring',
        'recurrence_pattern',
        'recurrence_end_date',
        'event_type',
        'reminder_before',
        'reminder_unit',
        'calendar_id',
        'project_id',
        'task_id',
        'user_id',
        'created_by',
        'updated_by',
        'outlook_event_id',
        'is_synced_to_outlook',
        'last_synced_at',
        'sync_status',
        'google_event_id',
        'is_synced_to_google',
        'last_google_synced_at',
        'external_event_id',
        'sync_error_message'
    ];

    protected $dates = ['start_date', 'end_date', 'recurrence_end_date', 'created_at', 'updated_at', 'deleted_at', 'last_synced_at', 'last_google_synced_at'];

    protected $casts = [
        'is_all_day' => 'boolean',
        'is_recurring' => 'boolean',
        'is_synced_to_outlook' => 'boolean',
        'is_synced_to_google' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'recurrence_end_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'last_google_synced_at' => 'datetime'
    ];

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class, 'calendar_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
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

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'calendar_event_attendees', 'event_id', 'user_id')
            ->withPivot('status', 'reminder_sent')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')->whereNull('deleted_at');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_date', '>=', now())
            ->where('status', 'active')
            ->orderBy('start_date', 'asc');
    }

    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_date', [$startDate, $endDate])
            ->orWhereBetween('end_date', [$startDate, $endDate]);
    }
}

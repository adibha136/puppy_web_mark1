<?php

namespace App\Models;

use App\Traits\HasCompany;

/**
 * App\Models\OutlookCalendarModule
 *
 * @property int $id
 * @property int $lead_status
 * @property int $leave_status
 * @property int $invoice_status
 * @property int $contract_status
 * @property int $task_status
 * @property int $event_status
 * @property int $holiday_status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $company_id
 * @property-read \App\Models\Company|null $company
 * @mixin \Eloquent
 */
class OutlookCalendarModule extends BaseModel
{
    use HasCompany;

    protected $table = 'outlook_calendar_modules';

    protected $fillable = [
        'company_id',
        'lead_status',
        'leave_status',
        'invoice_status',
        'contract_status',
        'task_status',
        'event_status',
        'holiday_status'
    ];

    protected $casts = [
        'lead_status' => 'boolean',
        'leave_status' => 'boolean',
        'invoice_status' => 'boolean',
        'contract_status' => 'boolean',
        'task_status' => 'boolean',
        'event_status' => 'boolean',
        'holiday_status' => 'boolean',
    ];
}
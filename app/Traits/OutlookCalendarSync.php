<?php

namespace App\Traits;

use App\Helpers\OutlookCalendarHelper;
use App\Models\OutlookCalendarModule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

trait OutlookCalendarSync
{
    /**
     * Sync event to Outlook Calendar
     */
    protected function syncToOutlookCalendar($model, string $eventType)
    {
        try {
            // Get company from model if company() helper fails
            $company = company() ?: $model->company;
            if (!$company) {
                return;
            }

            // Check if Outlook is enabled
            $globalSetting = global_setting();
            if ($globalSetting->outlook_calendar_status !== 'active' || 
                $company->outlook_calendar_verification_status !== 'verified') {
                return;
            }

            $module = OutlookCalendarModule::where('company_id', $company->id)->first();
            if (!$module || !$this->shouldSyncEventType($module, $eventType)) {
                return;
            }

            $eventData = $this->prepareOutlookEventData($model, $eventType);
            if (!$eventData) {
                return;
            }

            // Create or update event in Outlook
            if (empty($model->outlook_event_id)) {
                $eventId = OutlookCalendarHelper::createEvent($eventData, $company);
                if ($eventId) {
                    $model->outlook_event_id = $eventId;
                    $model->saveQuietly(); // Save without triggering observers
                }
            } else {
                OutlookCalendarHelper::updateEvent($model->outlook_event_id, $eventData, $company);
            }

        } catch (\Exception $e) {
            Log::error('Outlook Calendar sync error: ' . $e->getMessage());
        }
    }

    /**
     * Delete event from Outlook Calendar
     */
    protected function deleteFromOutlookCalendar($model)
    {
        try {
            // Get company from model if company() helper fails
            $company = company() ?: $model->company;
            if (!$company || empty($model->outlook_event_id)) {
                return;
            }

            // Check if Outlook is enabled
            $globalSetting = global_setting();
            if ($globalSetting->outlook_calendar_status !== 'active' || 
                $company->outlook_calendar_verification_status !== 'verified') {
                return;
            }

            OutlookCalendarHelper::deleteEvent($model->outlook_event_id, $company);

        } catch (\Exception $e) {
            Log::error('Outlook Calendar delete error: ' . $e->getMessage());
        }
    }

    /**
     * Check if event type should be synced
     */
    private function shouldSyncEventType(OutlookCalendarModule $module, string $eventType): bool
    {
        switch ($eventType) {
            case 'event':
                return $module->event_status;
            case 'task':
                return $module->task_status;
            case 'leave':
                return $module->leave_status;
            case 'holiday':
                return $module->holiday_status;
            case 'lead':
                return $module->lead_status;
            case 'invoice':
                return $module->invoice_status;
            case 'contract':
                return $module->contract_status;
            default:
                return false;
        }
    }

    /**
     * Prepare event data for Outlook Calendar
     */
    private function prepareOutlookEventData($model, string $eventType): ?array
    {
        $company = company() ?: $model->company;
        $timezone = $company ? $company->timezone : 'UTC';

        switch ($eventType) {
            case 'event':
                if (!$model->start_date_time || !$model->end_date_time) {
                    return null;
                }
                
                return [
                    'subject' => $model->event_name,
                    'body' => $model->description ?? '',
                    'start_time' => Carbon::parse($model->start_date_time)->setTimezone($timezone)->toISOString(),
                    'end_time' => Carbon::parse($model->end_date_time)->setTimezone($timezone)->toISOString(),
                    'timezone' => $timezone,
                ];

            case 'task':
                if (!$model->due_date) {
                    return null;
                }
                
                $startTime = Carbon::parse($model->due_date)->setTimezone($timezone);
                $endTime = $startTime->copy()->addHour();
                
                return [
                    'subject' => '[WorkSuite] Task: ' . $model->heading,
                    'body' => ($model->description ?? '') . "\n\n" . "Created by WorkSuite - Task ID: " . $model->id,
                    'start_time' => $startTime->toISOString(),
                    'end_time' => $endTime->toISOString(),
                    'timezone' => $timezone,
                ];

            case 'leave':
                if (!$model->leave_date) {
                    return null;
                }
                
                $startTime = Carbon::parse($model->leave_date)->setTimezone($timezone)->startOfDay();
                $endTime = $model->half_day_type ? $startTime->copy()->addHours(4) : $startTime->copy()->endOfDay();
                
                return [
                    'subject' => 'Leave: ' . ($model->leaveType->type_name ?? 'Leave'),
                    'body' => $model->reason ?? '',
                    'start_time' => $startTime->toISOString(),
                    'end_time' => $endTime->toISOString(),
                    'timezone' => $timezone,
                ];

            case 'holiday':
                if (!$model->date) {
                    return null;
                }
                
                $startTime = Carbon::parse($model->date)->setTimezone($timezone)->startOfDay();
                $endTime = $startTime->copy()->endOfDay();
                
                return [
                    'subject' => 'Holiday: ' . $model->name,
                    'body' => $model->description ?? '',
                    'start_time' => $startTime->toISOString(),
                    'end_time' => $endTime->toISOString(),
                    'timezone' => $timezone,
                ];

            default:
                return null;
        }
    }
}
@component('mail::message')
# Task Completion Report

Dear Client,

We are pleased to inform you that the following task has been completed:

## Task Details

**Task Name:** {{ $task->heading }}

**Project:** {{ $task->project->project_name ?? 'N/A' }}

**Due Date:** {{ $task->due_date ? $task->due_date->format('Y-m-d') : 'N/A' }}

**Completed On:** {{ $task->completed_on ? \Carbon\Carbon::parse($task->completed_on)->format('Y-m-d') : 'N/A' }}

@if($task->description)
**Description:**
{{ $task->description }}
@endif

## Work Summary

**Total Working Hours:** {{ $totalHours ?? '0:00' }}

**Team Members:**
@foreach($assignedUsers as $user)
- {{ $user->name }}
@endforeach

## Time Tracking Details

| Start Time | End Time | Duration | Notes |
|------------|----------|----------|-------|
@foreach($timeLogs as $log)
| {{ $log->start_time->format('Y-m-d H:i') }} | {{ $log->end_time ? $log->end_time->format('Y-m-d H:i') : 'N/A' }} | {{ $log->total_hours ?? '0 hrs' }} | {{ $log->memo ?? '-' }} |
@endforeach

@if($task->signature_image)
## Client Signature

Signature has been received and verified.
@endif

---

Thank you for your business. If you have any questions, please feel free to contact us.

@lang('email.regards'),<br>
{{ config('app.name') }}
@endcomponent

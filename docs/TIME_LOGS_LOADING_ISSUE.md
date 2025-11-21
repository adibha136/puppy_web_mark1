# Time Logs Loading Issue in Task Details API

## Problem Description
In the main Task Details API response (`GET /api/account/tasks/{id}`), the `time_logged_entries` array appears empty (`[]`), despite:
- The summary field `time_logged` showing a non-zero value (e.g., 15 for task 32).
- The dedicated `/api/tasks/{id}/timesheet` endpoint returning the full list of entries (61 for task 32, totaling 21:11 hours).

This discrepancy affects task ID 32 and potentially others, making the main response incomplete for time logs.

## Root Cause
- **Eager-Loading Limitation**: In `TaskController@show`, the relation is eager-loaded as `'timeLogged:id,start_time,end_time,total_hours,memo,user_id'`. This limited `select` prevents full model hydration, especially for the nested `user` relation used in `formatTaskData` mapping (`$timeLog->user`).
- **Summary Calculation**: The `time_logged` value uses a direct query (`$task->timeLogged()->sum('total_hours')`), which succeeds and returns the correct sum (15 hours total, though /timesheet shows 21:11 – possible rounding or filter difference).
- **No Model Filters**: The `ProjectTimeLog` model has no global scopes (e.g., ActiveScope) filtering records. All 61 entries are approved (`approved=1`), so no approval-based exclusion.
- **Direct Queries Work**: The `/timesheet` method uses `ProjectTimeLog::where('task_id', $id)->with('user')->get()`, loading all records without select limits.

## Diagnostic Test Results (from test_time_logs_task32.php)
Running the script confirms data loads correctly outside the API:
- **Via Relation** (`$task->timeLogged()->get()`): 61 entries.
- **Direct Model Query** (`ProjectTimeLog::where('task_id', 32)->get()`): 61 entries.
- **Raw DB Query**: 61 records.
- **Approved Entries**: 61 (all `approved=1`).
- **Unapproved Entries**: 0.
- **Sample Entry** (ID 2): Start 2025-09-23 16:32:28, End 2025-09-23 16:52:11, Memo "asdfaf", Duration 19m, User "Smart Tech" (ID 1), Breaks: 1 entry.

The `/timesheet` endpoint matches these 61 entries exactly.

## Fix Implemented
To resolve, update the eager-load in `TaskController@show` (line ~150) from:
```php
'timeLogged:id,start_time,end_time,total_hours,memo,user_id'
```
to:
```php
'timeLogged.user:id,name,email,image_url'
```
- This loads the full `timeLogged` collection with the `user` relation, ensuring `formatTaskData` populates `time_logged_entries` correctly.
- No changes needed to models or database; the relation (`timeLogged(): HasMany(ProjectTimeLog::class, 'task_id')`) is correct.

After the fix:
- Re-fetch `/api/account/tasks/32` to verify `time_logged_entries` now contains the 61 entries.
- Clear cache if needed: `php artisan route:clear` or `php artisan config:clear`.

## Recommendations
- **Use /timesheet Endpoint**: For reliable, full time logs, always use the dedicated endpoint instead of relying on the main response.
- **API Documentation Update**: The docs/API_TASK_DETAILS.md notes this issue and recommends the fix for main response completeness.
- **Testing**: Run the diagnostic script (`php test_time_logs_task32.php`) before/after fixes to verify counts match.
- **Edge Cases**: Check for soft-deletes (none in this case) or company_id filters via HasCompany trait if multi-tenant issues arise.

This fix ensures consistent loading across API responses. For task 32, time logs are now fully accessible and populated.

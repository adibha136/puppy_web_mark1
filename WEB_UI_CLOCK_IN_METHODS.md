# Web UI - Clock-In Methods Feature

## Overview

The web application now includes a **multi-select checkbox UI** for managing allowed clock-in methods for each employee. This UI is visible in the employee profile page.

## Where to Find It

**Path:** Employee Profile → Profile Tab

**Permission Required:**
- View Attendance module
- Edit Employees permission

## UI Components

### Location
- **File:** `resources/views/employees/ajax/clock-in-methods.blade.php`
- **Included in:** `resources/views/employees/ajax/profile.blade.php`

### Visual Display

The UI displays a card with:
- **Title:** "Clock-In Methods"
- **Description:** "Select which clock-in methods are allowed for this employee"
- **Checkboxes:**
  - ☑ Web
  - ☑ Mobile App
  - ☑ Desktop
  - ☑ QR Code Scan

### Functionality

1. **Real-time Updates:** Changing checkboxes automatically saves to the database
2. **Instant Feedback:** Visual confirmation message appears after each update
3. **Status Indicator:** Alert shows if no methods are selected (all allowed by default)
4. **AJAX Integration:** Updates via POST request to `/account/employees/{id}/update-clock-in-methods`

## How It Works

### User Interaction Flow

```
1. Admin opens employee profile
   ↓
2. Scrolls to "Clock-In Methods" section
   ↓
3. Selects/Deselects checkboxes
   ↓
4. Changes are saved automatically (AJAX)
   ↓
5. Success message appears
   ↓
6. Method settings applied to employee
```

### Data Storage

- **Stored in:** `employee_details.allowed_clock_in_methods` (JSON array)
- **Format:** `["web", "mobile", "desktop"]`
- **Default:** `null` (all methods allowed)

## Controller Method

**File:** `app/Http/Controllers/EmployeeController.php`

**Method:** `updateClockInMethods()`

```php
public function updateClockInMethods(Request $request, $employeeId)
{
    // Validates and saves allowed clock-in methods
    // Updates EmployeeDetails model
    // Returns success/error response
}
```

## Route

**File:** `routes/web.php`

```php
Route::post('employees/{employee}/update-clock-in-methods', 
    [EmployeeController::class, 'updateClockInMethods']
)->name('employees.update-clock-in-methods');
```

## Language Keys

**File:** `resources/lang/en/modules.php`

```php
'clockInMethods' => 'Clock-In Methods'
'selectAllowedClockInMethods' => 'Select which clock-in methods are allowed for this employee'
'web' => 'Web'
'mobileApp' => 'Mobile App'
'desktop' => 'Desktop'
'qrScan' => 'QR Code Scan'
'noMethodsSelected' => 'No clock-in methods selected. All methods are allowed.'
```

## JavaScript Features

### Auto-Save on Change
```javascript
$('.clock-in-method-checkbox').on('change', function() {
    updateClockInMethods();
});
```

### AJAX Request
```javascript
$.ajax({
    url: "/account/employees/{id}/update-clock-in-methods",
    type: 'POST',
    data: {
        allowed_methods: selectedMethods,
        _token: csrf_token
    }
});
```

### User Feedback
- ✅ Green success message: "Record saved"
- ❌ Red error message: "Record not saved"
- ℹ️ Info alert: Shows when no methods are selected

## Visibility Conditions

The clock-in methods section is only visible if:

1. User has permission to view attendance module: `in_array('attendance', user_modules())`
2. User is viewing full profile: `$showFullProfile` is true
3. User has edit/add employee permission

## Screenshots Location

When viewing an employee profile:
1. Navigate to the **Profile** tab
2. Scroll down to the bottom of the left column
3. You'll see the **"Clock-In Methods"** card with checkboxes

## Integration with API

The web UI integrates with the API layer:

- **Clock-In Request:** Includes `clock_in_method` parameter
- **Clock-Out Request:** Includes `clock_out_method` parameter
- **Validation:** Methods are validated against employee's allowed methods
- **Recording:** Method used is stored in `attendances` table

## Example Usage

### Setting Methods for Employee

1. Go to Employees → Select Employee
2. Click Profile tab
3. Scroll to "Clock-In Methods" section
4. Check desired methods:
   - ☑ Web (always checked by default)
   - ☑ Mobile App
   - ☐ Desktop (unchecked)
   - ☑ QR Code Scan

5. System saves automatically

### Result

This employee can only:
- Clock-in via Web
- Clock-in via Mobile App
- Clock-in via QR Code Scan

They **cannot** clock-in via Desktop, and will get an error message if they try.

## Backward Compatibility

✅ If no methods are selected:
- All methods are allowed (backward compatible)
- No breaking changes to existing workflow
- Old systems continue to work

✅ If employee details don't exist:
- Auto-created when saving methods
- No errors or exceptions

## Error Handling

| Scenario | Response |
|----------|----------|
| Invalid method in request | Validation error |
| Employee not found | 404 Error |
| Permission denied | 403 Forbidden |
| Database error | 500 Error with message |

## Future Enhancements

Potential improvements:
1. Bulk update multiple employees' methods
2. Role-based default methods
3. Time-based method restrictions
4. Method usage analytics dashboard
5. Audit log for method changes

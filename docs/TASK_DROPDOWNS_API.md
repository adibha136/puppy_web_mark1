# Task Dropdowns API Documentation

## Overview

This document describes the Task Dropdowns API endpoint that provides predefined values for task status, priority, and categories. This endpoint is useful for populating dropdown menus in task creation or update forms. The API returns fixed options for status and priority, and dynamic categories from the database specific to the user's company.

## API Endpoint

### GET /api/tasks/dropdowns

**Authentication:** Required (Bearer Token)  
**Rate Limiting:** Enabled  
**Content-Type:** application/json  

## Request Parameters

No request body or parameters required.

## Response Example

### Success Response (200 OK)

```json
{
  "status": "success",
  "message": "Dropdown values retrieved successfully",
  "data": {
    "status": [
      "Incomplete",
      "To Do",
      "Doing",
      "Completed",
      "Waiting Approval"
    ],
    "priority": [
      "High",
      "Medium",
      "Low"
    ],
    "categories": [
      {
        "id": 1,
        "category_name": "Development"
      },
      {
        "id": 2,
        "category_name": "Design"
      },
      {
        "id": 3,
        "category_name": "Testing"
      }
    ]
  }
}
```

### Error Response (500 Server Error)

```json
{
  "status": "error",
  "message": "Failed to retrieve dropdown values: [error message]"
}
```

## Features

### 1. Fixed Status Options
- Returns the allowed task statuses: pending, in progress, review, testing, completed
- These values match the validation in task creation API

### 2. Fixed Priority Options
- Returns the allowed priorities: low, medium, high, urgent
- These values match the validation in task creation API

### 3. Dynamic Categories
- Fetches task categories specific to the authenticated user's company
- Only returns active categories
- Categories are ordered alphabetically by name

### 4. Permission-Based Access
- Requires authentication
- Categories are filtered by company to ensure users only see relevant options

### 5. Error Handling
- Proper HTTP status codes
- Detailed error messages
- Server error logging

## Implementation Details

### Files Created/Modified

1. **app/Http/Controllers/Api/TaskController.php**
   - Added `dropdowns()` method
   - Returns structured response with status, priority, and categories

2. **routes/api.php**
   - Added GET route for `/api/tasks/dropdowns`
   - Protected with auth and rate limiting middleware

### Database Models Used

- **TaskCategory**: For fetching company-specific categories
- **User**: For authentication and company context

### Middleware

- `api.auth`: Ensures user is authenticated
- `api.rate_limit`: Applies rate limiting to prevent abuse

## Usage Examples

### Basic Request

```bash
curl -X GET "http://your-app.com/api/tasks/dropdowns" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Response Usage in Frontend

The response can be used to populate select dropdowns:

```javascript
// Status dropdown
<select name="status">
  {data.status.map(status => (
    <option key={status} value={status}>{status}</option>
  ))}
</select>

// Priority dropdown
<select name="priority">
  {data.priority.map(priority => (
    <option key={priority} value={priority}>{priority}</option>
  ))}
</select>

// Categories dropdown
<select name="task_category_id">
  <option value="">Select Category</option>
  {data.categories.map(category => (
    <option key={category.id} value={category.id}>{category.category_name}</option>
  ))}
</select>
```

## Testing

To test the endpoint, you can use the following command (assuming you have a valid token):

```bash
php artisan test --filter testTaskDropdownsApi
```

Or create a manual test using Postman or curl with a valid authentication token.

## Security Considerations

1. **Authentication**: All requests require valid authentication token
2. **Company Isolation**: Categories are filtered by company_id to prevent data leakage
3. **Rate Limiting**: Prevents abuse and excessive requests
4. **Input Validation**: No user input required, but authentication is validated
5. **SQL Injection Prevention**: Uses Eloquent ORM for safe database operations

## Error Handling

The API handles various error scenarios:

- **Authentication Errors**: 401 Unauthorized
- **Server Errors**: 500 Internal Server Error

## Future Enhancements

Potential future improvements:

1. **Additional Dropdowns**: Include labels, board columns, or milestones if needed
2. **Filtering Options**: Allow filtering categories by project or status
3. **Caching**: Implement caching for frequently accessed dropdown data
4. **Localization**: Support translated category names for multi-language apps
5. **Validation**: Add query parameters for specific dropdown types (e.g., ?type=status)

## Support

For issues or questions regarding this API endpoint:

1. Verify your authentication token is valid
2. Check that you have the necessary permissions to access task categories
3. Review the server error logs for detailed error information
4. Ensure the categories table has data for your company

---

**Last Updated:** 2025-09-19  
**Version:** 1.0.0

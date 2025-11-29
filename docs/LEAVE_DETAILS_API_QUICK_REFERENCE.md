# Leave Details API - Quick Reference Guide

## API Endpoint Overview

**Endpoint**: `GET /api/leaves/{id}`

**Purpose**: Retrieve detailed information about a specific leave request

**Base URL**: `/api`

**Authentication**: Required (Bearer token)

**Rate Limit**: 60 requests per minute

---

## Quick Start

### 1. Login First
```bash
curl -X POST "http://localhost:8000/api/auth/login" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

**Response** (extract `access_token`):
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
  }
}
```

### 2. Get Leave Details
```bash
curl -X GET "http://localhost:8000/api/leaves/1" \
  -H "Authorization: Bearer {access_token}" \
  -H "Accept: application/json"
```

---

## Response Format

### Success Response (200)
```json
{
  "status": "success",
  "message": "Leave retrieved successfully",
  "data": {
    "id": 1,
    "user_id": 2,
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-01-20",
    "reason": "Personal vacation",
    "status": "pending|approved|rejected",
    "reject_reason": null,
    "approve_reason": null,
    "paid": true,
    "half_day_type": null,
    "count": 1,
    "approved_at": null,
    "created_at": "2025-01-15T09:00:00Z",
    "updated_at": "2025-01-15T09:00:00Z",
    "user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "type": {
      "id": 1,
      "type_name": "Annual Leave",
      "days": 20
    },
    "files": [],
    "approvedBy": null
  }
}
```

### Error Responses

**404 Not Found**:
```json
{
  "status": "error",
  "message": "Leave not found"
}
```

**401 Unauthorized**:
```json
{
  "success": false,
  "message": "Token not provided."
}
```

---

## Response Fields Reference

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Leave request ID |
| `user_id` | integer | ID of employee who requested leave |
| `leave_type_id` | integer | Type of leave (Annual, Sick, etc.) |
| `duration` | string | "full day" or "half day" |
| `leave_date` | string | Date of leave (YYYY-MM-DD) |
| `reason` | string | Reason for the leave request |
| `status` | string | "pending", "approved", or "rejected" |
| `reject_reason` | string\|null | Reason for rejection |
| `approve_reason` | string\|null | Reason for approval |
| `paid` | boolean | Is this a paid leave? |
| `half_day_type` | string\|null | "first_half" or "second_half" |
| `count` | number | Number of days (1 for full day, 0.5 for half day) |
| `approved_at` | string\|null | Timestamp when approved |
| `created_at` | string | When the request was created |
| `updated_at` | string | Last update timestamp |
| `user` | object | Employee details |
| `type` | object | Leave type details |
| `files` | array | Attached supporting documents |
| `approvedBy` | object\|null | Approver details |

---

## Testing Files Provided

### 1. **LEAVE_DETAILS_API_TEST.md**
Comprehensive documentation with:
- Detailed test cases for all scenarios
- Example requests and responses
- cURL commands
- Python and JavaScript examples
- Postman instructions

### 2. **Leave_Details_API.postman_collection.json**
Import into Postman to test:
- Login endpoint
- All test cases
- Pre-configured variables
- Example responses

### 3. **test_leave_details_api.sh**
Bash script for Linux/Mac:
```bash
bash test_leave_details_api.sh http://localhost:8000 john@example.com password123 1
```

### 4. **test_leave_details_api.bat**
Batch script for Windows:
```cmd
test_leave_details_api.bat http://localhost:8000 john@example.com password123 1
```

---

## How to Test

### Using cURL (Simple)
```bash
# Set variables
TOKEN="your_auth_token"
LEAVE_ID=1

# Make request
curl -X GET "http://localhost:8000/api/leaves/$LEAVE_ID" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -s | jq '.'
```

### Using Postman
1. Import `Leave_Details_API.postman_collection.json`
2. Set `base_url` variable to your server URL
3. Run "Login" request first
4. Run any test request

### Using Python
```python
import requests
import json

# Get token
login_response = requests.post(
    'http://localhost:8000/api/auth/login',
    json={'email': 'john@example.com', 'password': 'password123'}
)
token = login_response.json()['data']['access_token']

# Get leave details
response = requests.get(
    'http://localhost:8000/api/leaves/1',
    headers={'Authorization': f'Bearer {token}'}
)

print(json.dumps(response.json(), indent=2))
```

### Using JavaScript
```javascript
const token = 'your_auth_token';

fetch('http://localhost:8000/api/leaves/1', {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json'
  }
})
  .then(res => res.json())
  .then(data => console.log(JSON.stringify(data, null, 2)));
```

---

## Key Points to Remember

### Leave Status Values
- **pending**: Leave request awaiting approval
- **approved**: Leave has been approved by manager/admin
- **rejected**: Leave request was rejected

### Duration Types
- **full day**: Entire day off
- **half day**: Half day off (requires `half_day_type`)

### Half Day Types
- **first_half**: Morning off (typically 12:00 PM - 5:00 PM working)
- **second_half**: Afternoon off (typically 9:00 AM - 12:00 PM working)

### Authorization Notes
- Users see only their own leaves by default
- Admins with `manage_leaves` permission can see all leaves
- Only the leave owner or admin can view details

---

## Common HTTP Status Codes

| Status | Meaning | Solution |
|--------|---------|----------|
| 200 | Success | Request processed successfully |
| 401 | Unauthorized | Check authentication token or login again |
| 404 | Not Found | Verify the leave ID exists |
| 422 | Validation Error | Check request parameters |
| 429 | Rate Limited | Wait before making more requests |
| 500 | Server Error | Contact server administrator |

---

## Example Test Scenarios

### Scenario 1: View Own Pending Leave
```bash
# User checks their pending leave request
curl -X GET "http://localhost:8000/api/leaves/1" \
  -H "Authorization: Bearer {user_token}"
```

### Scenario 2: Manager Views Approved Leave with Files
```bash
# Manager reviews an approved leave with supporting documents
curl -X GET "http://localhost:8000/api/leaves/2" \
  -H "Authorization: Bearer {manager_token}"
```

### Scenario 3: Check Why Leave Was Rejected
```bash
# Employee checks rejection reason
curl -X GET "http://localhost:8000/api/leaves/3" \
  -H "Authorization: Bearer {employee_token}"
# Look for reject_reason field
```

---

## Troubleshooting

### Issue: 404 Not Found
**Cause**: Leave ID doesn't exist or was deleted

**Solution**: 
- Verify the leave ID is correct
- Check GET /api/leaves to see available leaves
- Use a valid leave ID from the list

### Issue: 401 Unauthorized
**Cause**: Missing or invalid token

**Solution**:
- Make sure you logged in and got a token
- Check token is in Authorization header
- Token may have expired, login again

### Issue: 429 Too Many Requests
**Cause**: Exceeded rate limit (60 req/min)

**Solution**:
- Wait 1 minute before making more requests
- Space out requests if doing bulk operations

---

## API Validation Rules

### Input Validation
- `id` parameter must be a positive integer

### Permission Rules
- Employees can view only their own leaves
- Managers/Admins with `manage_leaves` permission can view all
- Owner and admins can see all fields

### Response Rules
- `approvedBy` is only set if status is "approved"
- `approved_at` is only set if status is "approved"
- `reject_reason` is only set if status is "rejected"
- `approve_reason` is only set if status is "approved"

---

## Integration Example

### Create a Leave Viewer Function
```javascript
async function getLeaveDetails(leaveId, token) {
  try {
    const response = await fetch(`/api/leaves/${leaveId}`, {
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json'
      }
    });

    if (!response.ok) {
      throw new Error(`HTTP Error: ${response.status}`);
    }

    const data = await response.json();
    
    if (data.status === 'success') {
      return data.data;
    } else {
      throw new Error(data.message);
    }
  } catch (error) {
    console.error('Failed to fetch leave:', error);
    return null;
  }
}

// Usage
const leaveDetails = await getLeaveDetails(1, accessToken);
console.log(leaveDetails);
```

---

## Related Endpoints

- **List Leaves**: `GET /api/leaves` - Get paginated list
- **Create Leave**: `POST /api/leaves` - Submit new request
- **Update Leave**: `PUT /api/leaves/{id}` - Modify request
- **Approve Leave**: `POST /api/leaves/{id}/approve` - Approve request
- **Reject Leave**: `POST /api/leaves/{id}/reject` - Reject request
- **Upload Files**: `POST /api/leaves/{id}/files` - Add documents
- **Delete Leave**: `DELETE /api/leaves/{id}` - Remove request

---

## Performance Notes

- Average response time: 10-50ms
- Database queries: ~4 per request (with eager loading)
- Recommended for production: Cache responses for 5-10 minutes
- Consider pagination when fetching large datasets

---

## Documentation Files

1. **LEAVE_MANAGEMENT_API.md** - Full API documentation
2. **LEAVE_DETAILS_API_TEST.md** - Detailed testing guide
3. **LEAVE_DETAILS_API_QUICK_REFERENCE.md** - This file
4. **Leave_Details_API.postman_collection.json** - Postman collection
5. **test_leave_details_api.sh** - Bash test script
6. **test_leave_details_api.bat** - Windows batch test script
7. **tests/Feature/ApiLeaveDetailsTest.php** - Laravel test suite

---

## Quick Commands Reference

### Get Token
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","password":"password123"}' \
  | jq '.data.access_token' -r
```

### Get Leave (single line)
```bash
curl -X GET http://localhost:8000/api/leaves/1 \
  -H "Authorization: Bearer YOUR_TOKEN" -s | jq '.'
```

### Test All Leaves
```bash
for i in 1 2 3 4 5; do
  echo "=== Leave $i ==="
  curl -s -X GET http://localhost:8000/api/leaves/$i \
    -H "Authorization: Bearer YOUR_TOKEN" | jq '.data.status'
done
```

---

**Last Updated**: 2025-01-16
**API Version**: 1.0
**Status**: Production Ready

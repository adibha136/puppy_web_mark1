# Leave Details API Test Documentation

## Endpoint: GET /api/leaves/{id}

**Description**: Retrieve detailed information about a specific leave request.

**Base URL**: `/api`

**HTTP Method**: `GET`

**Authentication**: Required (Bearer token)

**Rate Limiting**: 60 requests per minute

---

## URL Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | integer | Yes | Leave ID to retrieve |

---

## Headers

```
Authorization: Bearer {access_token}
Accept: application/json
Content-Type: application/json
```

---

## Sample Test Cases

### Test Case 1: Retrieve Pending Leave Details

**Scenario**: User retrieves their own pending leave request

**URL**: `GET /api/leaves/1`

**Headers**:
```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
Accept: application/json
```

**Response (200 OK)**:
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
    "status": "pending",
    "reject_reason": null,
    "approve_reason": null,
    "paid": true,
    "half_day_type": null,
    "count": 1,
    "approved_at": null,
    "approved_by": null,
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
      "days": 20,
      "no_of_leaves": 20,
      "paid": 1,
      "color": "#16813D"
    },
    "files": [],
    "approvedBy": null
  }
}
```

---

### Test Case 2: Retrieve Approved Leave Details

**Scenario**: User retrieves their approved leave request with approval details

**URL**: `GET /api/leaves/2`

**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Leave retrieved successfully",
  "data": {
    "id": 2,
    "user_id": 2,
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-01-20",
    "reason": "Personal vacation",
    "status": "approved",
    "reject_reason": null,
    "approve_reason": "Approved for vacation",
    "paid": true,
    "half_day_type": null,
    "count": 1,
    "approved_at": "2025-01-15T10:00:00Z",
    "approved_by": 1,
    "created_at": "2025-01-15T09:00:00Z",
    "updated_at": "2025-01-15T10:00:00Z",
    "user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "type": {
      "id": 1,
      "type_name": "Annual Leave",
      "days": 20,
      "no_of_leaves": 20,
      "paid": 1,
      "color": "#16813D"
    },
    "files": [
      {
        "id": 1,
        "file_name": "doctor_note.pdf",
        "file_size": 102400,
        "created_at": "2025-01-15T09:05:00Z"
      }
    ],
    "approvedBy": {
      "id": 1,
      "name": "Admin User"
    }
  }
}
```

---

### Test Case 3: Retrieve Rejected Leave Details

**Scenario**: User retrieves their rejected leave request with rejection reason

**URL**: `GET /api/leaves/3`

**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Leave retrieved successfully",
  "data": {
    "id": 3,
    "user_id": 2,
    "leave_type_id": 2,
    "duration": "half day",
    "leave_date": "2025-01-25",
    "reason": "Personal appointment",
    "status": "rejected",
    "reject_reason": "Cannot approve at this time due to project deadline",
    "approve_reason": null,
    "paid": false,
    "half_day_type": "first_half",
    "count": 0.5,
    "approved_at": null,
    "approved_by": null,
    "created_at": "2025-01-14T14:30:00Z",
    "updated_at": "2025-01-15T11:00:00Z",
    "user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "type": {
      "id": 2,
      "type_name": "Sick Leave",
      "days": 10,
      "no_of_leaves": 10,
      "paid": 1,
      "color": "#DB1313"
    },
    "files": [],
    "approvedBy": null
  }
}
```

---

### Test Case 4: Retrieve Leave with Multiple Files

**Scenario**: User retrieves leave that has multiple supporting documents

**URL**: `GET /api/leaves/4`

**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Leave retrieved successfully",
  "data": {
    "id": 4,
    "user_id": 3,
    "leave_type_id": 3,
    "duration": "full day",
    "leave_date": "2025-02-10",
    "reason": "Medical emergency - surgery required",
    "status": "approved",
    "reject_reason": null,
    "approve_reason": "Approved with medical documentation",
    "paid": true,
    "half_day_type": null,
    "count": 3,
    "approved_at": "2025-01-16T08:00:00Z",
    "approved_by": 1,
    "created_at": "2025-01-14T09:00:00Z",
    "updated_at": "2025-01-16T08:00:00Z",
    "user": {
      "id": 3,
      "name": "Jane Smith",
      "email": "jane@example.com"
    },
    "type": {
      "id": 3,
      "type_name": "Medical Leave",
      "days": 15,
      "no_of_leaves": 15,
      "paid": 1,
      "color": "#B078C6"
    },
    "files": [
      {
        "id": 1,
        "file_name": "doctor_note.pdf",
        "file_size": 102400,
        "created_at": "2025-01-14T09:05:00Z"
      },
      {
        "id": 2,
        "file_name": "medical_report.pdf",
        "file_size": 256000,
        "created_at": "2025-01-14T09:10:00Z"
      },
      {
        "id": 3,
        "file_name": "prescription.pdf",
        "file_size": 51200,
        "created_at": "2025-01-14T09:15:00Z"
      }
    ],
    "approvedBy": {
      "id": 1,
      "name": "Admin User"
    }
  }
}
```

---

### Test Case 5: Non-Existent Leave (404)

**Scenario**: User tries to retrieve a leave that doesn't exist

**URL**: `GET /api/leaves/999999`

**Response (404 Not Found)**:
```json
{
  "status": "error",
  "message": "Leave not found"
}
```

---

### Test Case 6: Unauthenticated Request (401)

**Scenario**: Request without authentication token

**URL**: `GET /api/leaves/1`

**Headers**:
```
Accept: application/json
```

**Response (401 Unauthorized)**:
```json
{
  "success": false,
  "message": "Token not provided."
}
```

---

### Test Case 7: Invalid Token (401)

**Scenario**: Request with invalid or expired authentication token

**URL**: `GET /api/leaves/1`

**Headers**:
```
Authorization: Bearer invalid_token_here
Accept: application/json
```

**Response (401 Unauthorized)**:
```json
{
  "success": false,
  "message": "Token is invalid or expired."
}
```

---

## cURL Examples

### Basic Request
```bash
curl -X GET "http://localhost:8000/api/leaves/1" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### With Response Pretty Print
```bash
curl -X GET "http://localhost:8000/api/leaves/1" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" | json_pp
```

### Using Python Requests
```python
import requests

headers = {
    'Authorization': 'Bearer {token}',
    'Accept': 'application/json'
}

response = requests.get(
    'http://localhost:8000/api/leaves/1',
    headers=headers
)

print(response.json())
```

### Using JavaScript Fetch
```javascript
const token = 'your_auth_token_here';

fetch('http://localhost:8000/api/leaves/1', {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json'
  }
})
  .then(response => response.json())
  .then(data => console.log(data));
```

### Using Postman
1. **Method**: GET
2. **URL**: `http://localhost:8000/api/leaves/1`
3. **Headers**:
   - Key: `Authorization`
   - Value: `Bearer {token}`
   - Key: `Accept`
   - Value: `application/json`

---

## Response Codes

| Code | Message | Description |
|------|---------|-------------|
| 200 | Success | Leave retrieved successfully |
| 401 | Unauthorized | Token not provided or invalid |
| 404 | Not Found | Leave ID does not exist |
| 429 | Too Many Requests | Rate limit exceeded (60 requests/minute) |
| 500 | Server Error | Internal server error |

---

## Response Structure

### Success Response (200)

```typescript
{
  status: "success",           // Response status
  message: string,              // Success message
  data: {
    id: number,                 // Leave ID
    user_id: number,            // User ID who requested leave
    leave_type_id: number,      // Leave type ID
    duration: string,           // "full day" or "half day"
    leave_date: string,         // Date in YYYY-MM-DD format
    reason: string,             // Reason for leave
    status: string,             // "pending", "approved", or "rejected"
    reject_reason: string | null,    // Reason for rejection (if rejected)
    approve_reason: string | null,   // Reason for approval (if approved)
    paid: boolean,              // Whether leave is paid
    half_day_type: string | null,    // "first_half" or "second_half"
    count: number,              // Number of days
    approved_at: string | null, // Approval timestamp
    approved_by: number | null, // ID of approver
    created_at: string,         // Creation timestamp
    updated_at: string,         // Last update timestamp
    user: {
      id: number,
      name: string,
      email: string
    },
    type: {
      id: number,
      type_name: string,
      days: number,
      no_of_leaves: number,
      paid: number,
      color: string
    },
    files: Array<{
      id: number,
      file_name: string,
      file_size: number,
      created_at: string
    }>,
    approvedBy: {
      id: number,
      name: string
    } | null
  }
}
```

---

## Testing with Automated Tests

Create a test file at `tests/Feature/ApiLeaveDetailsTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiLeaveDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $leaveType;
    protected $leave;

    protected function setUp(): void
    {
        parent::setUp();

        // Create leave type
        $this->leaveType = LeaveType::factory()->create([
            'type_name' => 'Annual Leave',
            'no_of_leaves' => 20,
            'paid' => 1,
        ]);

        // Create user
        $this->user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);

        // Create employee role
        $employeeRole = Role::factory()->create(['name' => 'employee']);
        $this->user->roles()->attach($employeeRole->id);

        // Create leave
        $this->leave = Leave::factory()->create([
            'user_id' => $this->user->id,
            'leave_type_id' => $this->leaveType->id,
            'duration' => 'full day',
            'leave_date' => now()->addDays(5),
            'reason' => 'Personal vacation',
            'status' => 'pending',
            'paid' => 1,
        ]);
    }

    public function test_user_can_view_leave_details()
    {
        $token = $this->getAuthToken($this->user);

        $response = $this->getJson("/api/leaves/{$this->leave->id}", [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $this->leave->id,
                    'user_id' => $this->user->id,
                    'status' => 'pending',
                ],
            ]);
    }

    private function getAuthToken(User $user): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        return $response->json('data.access_token');
    }
}
```

Run tests:
```bash
php artisan test tests/Feature/ApiLeaveDetailsTest.php
```

---

## Important Notes

1. **Authorization**: Users can only view their own leaves unless they have `manage_leaves` permission (admin).
2. **Files**: The `files` array is empty if no files are attached to the leave request.
3. **Approval Details**: `approvedBy`, `approved_at`, and `approve_reason` are only populated for approved leaves.
4. **Rejection Reason**: `reject_reason` is only populated for rejected leaves.
5. **Timestamps**: All timestamps are in UTC format (ISO 8601).
6. **Half Day**: When `duration` is "half day", the `half_day_type` will be either "first_half" or "second_half".

---

## Related Endpoints

- **List Leaves**: `GET /api/leaves` - Get paginated list of leaves
- **Create Leave**: `POST /api/leaves` - Submit a new leave request
- **Update Leave**: `PUT /api/leaves/{id}` - Update leave details
- **Delete Leave**: `DELETE /api/leaves/{id}` - Delete a leave request
- **Approve Leave**: `POST /api/leaves/{id}/approve` - Approve a leave request
- **Reject Leave**: `POST /api/leaves/{id}/reject` - Reject a leave request
- **Upload Files**: `POST /api/leaves/{id}/files` - Upload supporting documents
- **Delete File**: `DELETE /api/leaves/{leaveId}/files/{fileId}` - Delete a file

---

## Troubleshooting

### Issue: 404 Not Found
- **Solution**: Verify the leave ID exists in the database
- **Check**: Ensure you're using the correct leave ID

### Issue: 401 Unauthorized
- **Solution**: Verify your authentication token is valid
- **Check**: Token hasn't expired (tokens typically expire after 24 hours)

### Issue: Rate Limit Exceeded
- **Solution**: Wait a minute before making more requests
- **Check**: You're not making more than 60 requests per minute

---

## Performance Considerations

- This endpoint loads related data (user, type, files, approvedBy) through eager loading
- Typical response time: 10-50ms
- Database queries: 4 (one main query + 3 relationships)

---

## Changelog

**Version 1.0** - Initial Documentation
- Created GET endpoint for retrieving leave details
- Added support for pending, approved, and rejected leaves
- File attachment support included
- Full API documentation with examples

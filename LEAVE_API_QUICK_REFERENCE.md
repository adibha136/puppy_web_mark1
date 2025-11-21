# Leave Management API - Quick Reference

## Base URL
```
http://192.168.1.2/api
```

## Authentication
All endpoints require Bearer token in Authorization header:
```
Authorization: Bearer {your_token_here}
```

---

## Core Leave Endpoints

### 1. Get Leave Types (for dropdowns)
```
GET /api/leaves/types
```
**Returns:** List of all leave types with their properties (no_of_leaves, color, paid, monthly_limit)

**Example cURL:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://192.168.1.2/api/leaves/types
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave types retrieved successfully",
  "data": [
    {
      "id": 1,
      "type_name": "Casual",
      "no_of_leaves": 5,
      "color": "#16813D",
      "paid": 1,
      "monthly_limit": 0
    }
  ]
}
```

---

### 2. Get Leave Balance
```
GET /api/leaves/balance?user_id=2&year=2025
```
**Query Parameters:**
- `user_id` (optional): For checking other user's balance (admin only)
- `year` (optional): Year to check (default: current year)

**Example cURL:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "http://192.168.1.2/api/leaves/balance?user_id=2&year=2025"
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave balance retrieved successfully",
  "data": {
    "user_id": 2,
    "year": 2025,
    "taken": 3,
    "quota": 20,
    "balance": 17
  }
}
```

---

### 3. Create Leave Request
```
POST /api/leaves/create
```
**Request Body:**
```json
{
  "leave_type_id": 1,
  "duration": "full day",
  "leave_date": "2025-11-25",
  "reason": "Personal leave",
  "half_day_type": null,
  "count": 1,
  "paid": true
}
```

**For Half Day:**
```json
{
  "leave_type_id": 2,
  "duration": "half day",
  "leave_date": "2025-11-25",
  "reason": "Doctor appointment",
  "half_day_type": "first_half",
  "count": 1,
  "paid": true
}
```

**Duration Values:** `"full day"` or `"half day"`  
**Half Day Types:** `"first_half"` or `"second_half"` (required when duration is half day)

**Example cURL:**
```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-11-25",
    "reason": "Personal vacation",
    "half_day_type": null,
    "count": 1,
    "paid": true
  }' \
  http://192.168.1.2/api/leaves/create
```

**Response:**
```json
{
  "status": "success",
  "message": "Leave request submitted successfully",
  "data": {
    "id": 1,
    "user_id": 2,
    "leave_type_id": 1,
    "duration": "full day",
    "leave_date": "2025-11-25",
    "reason": "Personal vacation",
    "status": "pending",
    "created_at": "2025-11-21T08:00:00Z",
    "user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "type": {
      "id": 1,
      "type_name": "Casual",
      "no_of_leaves": 5
    },
    "files": []
  }
}
```

---

### 4. Create Leave with Files (Multipart)
```
POST /api/leaves/create
Content-Type: multipart/form-data
```

**Form Fields:**
- `leave_type_id`: 1
- `duration`: "full day"
- `leave_date`: "2025-11-25"
- `reason`: "Sick leave with doctor's note"
- `half_day_type`: null
- `count`: 1
- `paid`: true
- `files`: [file1.pdf, file2.jpg]

**Example cURL:**
```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
  -F "leave_type_id=1" \
  -F "duration=full day" \
  -F "leave_date=2025-11-25" \
  -F "reason=Sick leave" \
  -F "paid=true" \
  -F "files=@doctor_note.pdf" \
  http://192.168.1.2/api/leaves/create
```

---

### 5. Upload Files to Existing Leave
```
POST /api/leaves/{id}/files
Content-Type: multipart/form-data
```

**URL Parameter:**
- `id`: Leave ID

**Form Field:**
- `files`: Array of files

**Example cURL:**
```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
  -F "files=@document1.pdf" \
  -F "files=@document2.pdf" \
  http://192.168.1.2/api/leaves/5/files
```

---

### 6. List All Leaves
```
GET /api/leaves?page=1&status=pending&leave_type_id=1
```

**Query Parameters:**
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 15)
- `status`: Filter by status (pending, approved, rejected)
- `leave_type_id`: Filter by leave type
- `start_date`: Filter leaves from this date
- `end_date`: Filter leaves until this date
- `user_id`: Filter by user (admin only)
- `search`: Search in reason or user name

**Example cURL:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "http://192.168.1.2/api/leaves?status=pending&page=1"
```

---

### 7. Get Leave Details
```
GET /api/leaves/{id}
```

**URL Parameter:**
- `id`: Leave ID

**Example cURL:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://192.168.1.2/api/leaves/5
```

---

### 8. Update Leave Request
```
PUT /api/leaves/{id}
```
or
```
PATCH /api/leaves/{id}
```

**Request Body:** (only editable fields)
```json
{
  "leave_date": "2025-11-26",
  "reason": "Updated reason"
}
```

**Example cURL:**
```bash
curl -X PATCH -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "reason": "Family emergency"
  }' \
  http://192.168.1.2/api/leaves/5
```

---

### 9. Delete Leave Request (Pending Only)
```
DELETE /api/leaves/{id}
```

**Note:** Only pending leaves can be deleted

**Example cURL:**
```bash
curl -X DELETE -H "Authorization: Bearer YOUR_TOKEN" \
  http://192.168.1.2/api/leaves/5
```

---

### 10. Approve Leave Request
```
POST /api/leaves/{id}/approve
```

**Requires:** `manage_leaves` permission

**Request Body:**
```json
{
  "approve_reason": "Approved for annual vacation"
}
```

**Example cURL:**
```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "approve_reason": "Approved"
  }' \
  http://192.168.1.2/api/leaves/5/approve
```

---

### 11. Reject Leave Request
```
POST /api/leaves/{id}/reject
```

**Requires:** `manage_leaves` permission

**Request Body:**
```json
{
  "reject_reason": "Insufficient balance"
}
```

**Example cURL:**
```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "reject_reason": "Does not meet approval criteria"
  }' \
  http://192.168.1.2/api/leaves/5/reject
```

---

### 12. Delete File from Leave
```
DELETE /api/leaves/{leaveId}/files/{fileId}
```

**URL Parameters:**
- `leaveId`: Leave ID
- `fileId`: File ID

**Example cURL:**
```bash
curl -X DELETE -H "Authorization: Bearer YOUR_TOKEN" \
  http://192.168.1.2/api/leaves/5/files/3
```

---

## Common Issues & Solutions

### Issue: GET /api/leaves/types returns 404
**Solution:** Ensure you have the correct API route. The endpoint should be accessible and return leave type data.

### Issue: Leave creation returns validation errors
**Solutions:**
- Check `leave_type_id` exists in database
- Check `duration` is either "full day" or "half day"
- Check `leave_date` is today or future date
- If duration is "half day", ensure `half_day_type` is provided ("first_half" or "second_half")

### Issue: 403 Forbidden when approving/rejecting
**Solution:** Your user account needs `manage_leaves` permission to approve/reject leaves.

### Issue: Cannot upload files (multipart)
**Solution:**
- Use `multipart/form-data` Content-Type
- File size limit: 10MB per file
- Use `-F` flag in cURL for form fields and files

---

## Status Values
- `pending`: Awaiting approval
- `approved`: Approved by manager/admin
- `rejected`: Rejected by manager/admin

## Leave Types
Common leave types (check your system):
- Casual Leave
- Sick Leave
- Earned Leave
- Maternity/Paternity Leave
- etc.

Each has:
- `no_of_leaves`: Number of days/leaves available
- `color`: UI color representation
- `paid`: Whether it's a paid leave (1/0)
- `monthly_limit`: Monthly limit (if any)

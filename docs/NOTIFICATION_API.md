# Notification API Documentation

## Overview

The Notification API provides endpoints to manage user notifications in the mobile application. Users can retrieve, mark as read, and delete notifications.

## Base URL

```
/api/notifications
```

## Authentication

All endpoints require authentication using the **Bearer Token** method. Include the token in the `Authorization` header:

```
Authorization: Bearer <your_access_token>
```

## Rate Limiting

All endpoints are rate-limited to prevent abuse. Rate limits are applied per user based on API key.

---

## Endpoints

### 1. Get All Notifications

Retrieve all notifications for the authenticated user with pagination support.

**Endpoint:** `GET /api/notifications`

**Method:** GET

**Authentication:** Required

**Query Parameters:**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `page` | integer | 1 | Page number for pagination |
| `per_page` | integer | 20 | Number of notifications per page (max: 100) |
| `type` | string | 'all' | Filter type: `all`, `read`, `unread` |

**Success Response (200):**

```json
{
  "status": "success",
  "message": "Notifications retrieved successfully",
  "data": [
    {
      "id": "900c2d2a-43d6-4f3e-8f48-2da08e3beedf",
      "type": "task_assignment",
      "title": "Task Assignment",
      "message": "A New Task has been Assigned to You",
      "url": "https://puppy.renacto.com/account/tasks/72",
      "avatar": "https://puppy.renacto.com/user-uploads/avatar/3ee708add216d59e131be55466546217.png",
      "action_text": "View Task",
      "action_url": "https://puppy.renacto.com/account/tasks/72",
      "is_read": false,
      "read_at": null,
      "created_at": "2025-11-29T10:25:30Z",
      "time_ago": "39 seconds ago",
      "raw_data": {
        "id": 72,
        "title": "Task Assignment: A New Task has been Assigned to You",
        "message": "tiem task",
        "url": "https://puppy.renacto.com/account/tasks/72"
      }
    },
    {
      "id": "cdd26fd3-a389-4e53-9a6d-f9cb0f4385c9",
      "type": "task_updated",
      "title": "Task updated",
      "message": "Good afternoon Good afternoon",
      "url": "https://puppy.renacto.com/account/tasks/67",
      "avatar": "https://puppy.renacto.com/user-uploads/avatar/3ee708add216d59e131be55466546217.png",
      "action_text": "",
      "action_url": "https://puppy.renacto.com/account/tasks/67",
      "is_read": true,
      "read_at": "2025-11-22T15:30:00Z",
      "created_at": "2025-11-22T10:25:30Z",
      "time_ago": "1 week ago",
      "raw_data": {
        "id": 67,
        "title": "Task updated",
        "message": "Good afternoon Good afternoon"
      }
    }
  ],
  "pagination": {
    "total": 45,
    "per_page": 20,
    "current_page": 1,
    "last_page": 3,
    "from": 1,
    "to": 20
  }
}
```

**Error Response (500):**

```json
{
  "status": "error",
  "message": "Failed to retrieve notifications",
  "error": "Database connection error"
}
```

---

### 2. Get Unread Notifications Count

Get the count of unread notifications for the authenticated user.

**Endpoint:** `GET /api/notifications/count`

**Method:** GET

**Authentication:** Required

**Query Parameters:** None

**Success Response (200):**

```json
{
  "status": "success",
  "data": {
    "unread_count": 5
  }
}
```

**Error Response (500):**

```json
{
  "status": "error",
  "message": "Failed to retrieve unread count",
  "error": "Database connection error"
}
```

---

### 3. Get Notification Details

Retrieve detailed information about a specific notification. Automatically marks the notification as read if it was unread.

**Endpoint:** `GET /api/notifications/{id}`

**Method:** GET

**Authentication:** Required

**URL Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | string (UUID) | Yes | Notification ID |

**Success Response (200):**

```json
{
  "status": "success",
  "data": {
    "id": "900c2d2a-43d6-4f3e-8f48-2da08e3beedf",
    "type": "task_assignment",
    "title": "Task Assignment",
    "message": "A New Task has been Assigned to You",
    "url": "https://puppy.renacto.com/account/tasks/72",
    "avatar": "https://puppy.renacto.com/user-uploads/avatar/3ee708add216d59e131be55466546217.png",
    "action_text": "View Task",
    "action_url": "https://puppy.renacto.com/account/tasks/72",
    "is_read": true,
    "read_at": "2025-11-29T10:26:00Z",
    "created_at": "2025-11-29T10:25:30Z",
    "time_ago": "1 minute ago",
    "raw_data": {
      "id": 72,
      "title": "Task Assignment: A New Task has been Assigned to You",
      "message": "tiem task"
    }
  }
}
```

**Error Response (404):**

```json
{
  "status": "error",
  "message": "Notification not found"
}
```

---

### 4. Mark Single Notification as Read

Mark a specific notification as read.

**Endpoint:** `PUT /api/notifications/{id}/read`

**Method:** PUT

**Authentication:** Required

**URL Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | string (UUID) | Yes | Notification ID |

**Request Body:** None

**Success Response (200):**

```json
{
  "status": "success",
  "message": "Notification marked as read",
  "data": {
    "id": "900c2d2a-43d6-4f3e-8f48-2da08e3beedf",
    "type": "task_assignment",
    "title": "Task Assignment",
    "message": "A New Task has been Assigned to You",
    "is_read": true,
    "read_at": "2025-11-29T10:26:00Z",
    "created_at": "2025-11-29T10:25:30Z"
  }
}
```

**Error Response (404):**

```json
{
  "status": "error",
  "message": "Notification not found"
}
```

---

### 5. Mark All Notifications as Read

Mark all unread notifications as read for the authenticated user.

**Endpoint:** `PUT /api/notifications/mark-all/read`

**Method:** PUT

**Authentication:** Required

**Query Parameters:** None

**Request Body:** None

**Success Response (200):**

```json
{
  "status": "success",
  "message": "All notifications marked as read",
  "data": {
    "marked_count": 12
  }
}
```

**Error Response (500):**

```json
{
  "status": "error",
  "message": "Failed to mark all notifications as read",
  "error": "Database connection error"
}
```

---

### 6. Delete Single Notification

Delete a specific notification permanently.

**Endpoint:** `DELETE /api/notifications/{id}`

**Method:** DELETE

**Authentication:** Required

**URL Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | string (UUID) | Yes | Notification ID |

**Request Body:** None

**Success Response (200):**

```json
{
  "status": "success",
  "message": "Notification deleted successfully"
}
```

**Error Response (404):**

```json
{
  "status": "error",
  "message": "Notification not found"
}
```

---

### 7. Delete All Notifications

Delete all notifications for the authenticated user permanently.

**Endpoint:** `DELETE /api/notifications`

**Method:** DELETE

**Authentication:** Required

**Query Parameters:** None

**Request Body:** None

**Success Response (200):**

```json
{
  "status": "success",
  "message": "All notifications deleted successfully",
  "data": {
    "deleted_count": 45
  }
}
```

**Error Response (500):**

```json
{
  "status": "error",
  "message": "Failed to delete notifications",
  "error": "Database connection error"
}
```

---

## Notification Types

The system supports the following notification types:

| Type | Description | Example |
|------|-------------|---------|
| `task_assignment` | When a task is assigned to the user | "A New Task has been Assigned to You" |
| `task_updated` | When a task assigned to the user is updated | "Task updated" |
| `leave_request` | When a new leave request is received | "New leave request received" |
| `leave_applied` | When a user applies for leave | "Leave application applied" |
| `project_created` | When a new project is created | "New Project Created" |
| `project_updated` | When a project is updated | "Project Updated" |
| `comment_added` | When a comment is added to an item | "New Comment Added" |
| `mention` | When a user is mentioned | "You have been mentioned" |
| `approval` | When an approval is needed | "Approval Required" |
| `reminder` | System reminders | "Reminder" |

---

## Response Codes

| Code | Status | Description |
|------|--------|-------------|
| 200 | OK | Request successful |
| 400 | Bad Request | Invalid request parameters |
| 401 | Unauthorized | Missing or invalid authentication token |
| 403 | Forbidden | Access denied |
| 404 | Not Found | Resource not found |
| 429 | Too Many Requests | Rate limit exceeded |
| 500 | Internal Server Error | Server error |

---

## Example Usage

### JavaScript/Fetch

```javascript
// Get all unread notifications
const response = await fetch('/api/notifications?type=unread&per_page=10', {
  method: 'GET',
  headers: {
    'Authorization': 'Bearer ' + token,
    'Content-Type': 'application/json'
  }
});

const data = await response.json();
console.log(data.data);

// Get unread count
const countResponse = await fetch('/api/notifications/count', {
  method: 'GET',
  headers: {
    'Authorization': 'Bearer ' + token
  }
});

const countData = await countResponse.json();
console.log('Unread: ' + countData.data.unread_count);

// Mark notification as read
const markResponse = await fetch('/api/notifications/900c2d2a-43d6-4f3e-8f48-2da08e3beedf/read', {
  method: 'PUT',
  headers: {
    'Authorization': 'Bearer ' + token,
    'Content-Type': 'application/json'
  }
});

// Mark all as read
const markAllResponse = await fetch('/api/notifications/mark-all/read', {
  method: 'PUT',
  headers: {
    'Authorization': 'Bearer ' + token
  }
});

// Delete notification
const deleteResponse = await fetch('/api/notifications/900c2d2a-43d6-4f3e-8f48-2da08e3beedf', {
  method: 'DELETE',
  headers: {
    'Authorization': 'Bearer ' + token
  }
});
```

### cURL

```bash
# Get all notifications
curl -X GET "http://localhost:8000/api/notifications?type=unread" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"

# Get unread count
curl -X GET "http://localhost:8000/api/notifications/count" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Mark notification as read
curl -X PUT "http://localhost:8000/api/notifications/900c2d2a-43d6-4f3e-8f48-2da08e3beedf/read" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"

# Mark all as read
curl -X PUT "http://localhost:8000/api/notifications/mark-all/read" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Delete notification
curl -X DELETE "http://localhost:8000/api/notifications/900c2d2a-43d6-4f3e-8f48-2da08e3beedf" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Delete all notifications
curl -X DELETE "http://localhost:8000/api/notifications" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## Mobile App Integration

### Swift (iOS)

```swift
import Foundation

class NotificationService {
    private let baseURL = "https://api.puppy.renacto.com/api"
    private let token: String
    
    init(token: String) {
        self.token = token
    }
    
    func getNotifications(type: String = "all", page: Int = 1) async throws -> [Notification] {
        let url = URL(string: "\(baseURL)/notifications?type=\(type)&page=\(page)")!
        var request = URLRequest(url: url)
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        
        let (data, _) = try await URLSession.shared.data(for: request)
        let response = try JSONDecoder().decode(NotificationResponse.self, from: data)
        return response.data
    }
    
    func getUnreadCount() async throws -> Int {
        let url = URL(string: "\(baseURL)/notifications/count")!
        var request = URLRequest(url: url)
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        
        let (data, _) = try await URLSession.shared.data(for: request)
        let response = try JSONDecoder().decode(CountResponse.self, from: data)
        return response.data.unread_count
    }
    
    func markAsRead(id: String) async throws {
        let url = URL(string: "\(baseURL)/notifications/\(id)/read")!
        var request = URLRequest(url: url)
        request.httpMethod = "PUT"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        
        _ = try await URLSession.shared.data(for: request)
    }
    
    func markAllAsRead() async throws {
        let url = URL(string: "\(baseURL)/notifications/mark-all/read")!
        var request = URLRequest(url: url)
        request.httpMethod = "PUT"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        
        _ = try await URLSession.shared.data(for: request)
    }
    
    func deleteNotification(id: String) async throws {
        let url = URL(string: "\(baseURL)/notifications/\(id)")!
        var request = URLRequest(url: url)
        request.httpMethod = "DELETE"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        
        _ = try await URLSession.shared.data(for: request)
    }
}
```

### Kotlin (Android)

```kotlin
import retrofit2.http.*
import okhttp3.OkHttpClient
import okhttp3.Interceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory

interface NotificationApi {
    @GET("notifications")
    suspend fun getNotifications(
        @Query("type") type: String = "all",
        @Query("page") page: Int = 1,
        @Query("per_page") perPage: Int = 20
    ): NotificationResponse
    
    @GET("notifications/count")
    suspend fun getUnreadCount(): CountResponse
    
    @GET("notifications/{id}")
    suspend fun getNotification(@Path("id") id: String): NotificationDetailResponse
    
    @PUT("notifications/{id}/read")
    suspend fun markAsRead(@Path("id") id: String)
    
    @PUT("notifications/mark-all/read")
    suspend fun markAllAsRead()
    
    @DELETE("notifications/{id}")
    suspend fun deleteNotification(@Path("id") id: String)
    
    @DELETE("notifications")
    suspend fun deleteAllNotifications()
}

object RetrofitClient {
    private const val BASE_URL = "https://api.puppy.renacto.com/"
    private var token: String = ""
    
    fun init(authToken: String) {
        token = authToken
    }
    
    val apiService: NotificationApi by lazy {
        val client = OkHttpClient.Builder()
            .addInterceptor(Interceptor { chain ->
                val request = chain.request().newBuilder()
                    .addHeader("Authorization", "Bearer $token")
                    .build()
                chain.proceed(request)
            })
            .build()
        
        Retrofit.Builder()
            .baseUrl(BASE_URL)
            .client(client)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(NotificationApi::class.java)
    }
}
```

---

## Best Practices

1. **Polling Strategy**: For mobile apps, implement exponential backoff when polling for notifications to reduce server load.
2. **Caching**: Cache notification lists locally and update them periodically.
3. **Real-time Updates**: Consider using WebSockets for real-time notification delivery instead of polling.
4. **Pagination**: Always use pagination when fetching large lists of notifications.
5. **Error Handling**: Implement proper error handling and retry logic for failed requests.
6. **User Experience**: Show notification badges with unread count in the UI.
7. **Cleanup**: Implement automatic deletion of old read notifications to optimize storage.

---

## Common Issues and Solutions

### Issue: Notifications not appearing in the list
**Solution**: Ensure the user is authenticated with a valid token and the notifications were created with the correct `notifiable_id`.

### Issue: Rate limiting errors
**Solution**: Implement exponential backoff in your polling logic. Use the `notifications/count` endpoint periodically instead of constantly fetching the full list.

### Issue: Notification timestamps are in wrong timezone
**Solution**: The API returns timestamps in ISO 8601 format (UTC). Convert them to the user's local timezone on the client side.

---

## Support

For issues or questions regarding the Notification API, please contact the development team or check the main API documentation.

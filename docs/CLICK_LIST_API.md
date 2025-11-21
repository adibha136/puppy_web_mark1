# Click List API

This API provides endpoints for managing click lists, which are collections of links or other items that users can track clicks on.

## Endpoints

### Base URL
```
/api/click-lists
```

### Authentication
All endpoints require authentication via the `api.auth` middleware.

### Rate Limiting
All endpoints are subject to rate limiting via the `api.rate_limit` middleware.

## Endpoints

### 1. List Click Lists

**Endpoint:** `GET /api/click-lists`

**Description:** Retrieve a paginated list of click lists for the authenticated user's company.

**Query Parameters:**
- `search` (optional): Search term to filter click lists by name or description
- `is_active` (optional): Filter by active status (`true` or `false`)
- `per_page` (optional): Number of items per page (default: 15)
- `page` (optional): Page number (default: 1)

**Response:**
```json
{
    "status": "success",
    "message": "Click lists retrieved successfully",
    "data": [
        {
            "id": 1,
            "name": "Quick Links",
            "description": "Frequently used links",
            "user_id": 1,
            "user": {
                "id": 1,
                "name": "John Doe",
                "email": "john@example.com"
            },
            "company_id": 1,
            "is_active": true,
            "click_count": 25,
            "last_clicked_at": "2023-12-01T10:30:00Z",
            "created_at": "2023-11-15T09:00:00Z",
            "updated_at": "2023-12-01T10:30:00Z",
            "item_count": 5,
            "total_item_clicks": 25
        }
    ],
    "pagination": {
        "total": 1,
        "per_page": 15,
        "current_page": 1,
        "last_page": 1,
        "from": 1,
        "to": 1
    }
}
```

### 2. Create Click List

**Endpoint:** `POST /api/click-lists`

**Description:** Create a new click list with optional items.

**Request Body:**
```json
{
    "name": "Quick Links",
    "description": "Frequently used links",
    "is_active": true,
    "items": [
        {
            "item_type": "link",
            "item_name": "Google",
            "item_url": "https://google.com",
            "item_id": null
        },
        {
            "item_type": "task",
            "item_name": "Project Task",
            "item_id": 123,
            "item_url": null
        }
    ]
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Click list created successfully",
    "data": {
        "id": 1,
        "name": "Quick Links",
        "description": "Frequently used links",
        "user_id": 1,
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com"
        },
        "company_id": 1,
        "is_active": true,
        "click_count": 0,
        "last_clicked_at": null,
        "created_at": "2023-11-15T09:00:00Z",
        "updated_at": "2023-11-15T09:00:00Z",
        "items": [
            {
                "id": 1,
                "item_type": "link",
                "item_id": null,
                "item_name": "Google",
                "item_url": "https://google.com",
                "click_count": 0,
                "last_clicked_at": null,
                "position": 1
            },
            {
                "id": 2,
                "item_type": "task",
                "item_id": 123,
                "item_name": "Project Task",
                "item_url": null,
                "click_count": 0,
                "last_clicked_at": null,
                "position": 2
            }
        ]
    }
}
```

### 3. Get Click List

**Endpoint:** `GET /api/click-lists/{id}`

**Description:** Retrieve a specific click list with all its items.

**URL Parameters:**
- `id`: The ID of the click list

**Response:**
```json
{
    "status": "success",
    "message": "Click list retrieved successfully",
    "data": {
        "id": 1,
        "name": "Quick Links",
        "description": "Frequently used links",
        "user_id": 1,
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com"
        },
        "company_id": 1,
        "is_active": true,
        "click_count": 25,
        "last_clicked_at": "2023-12-01T10:30:00Z",
        "created_at": "2023-11-15T09:00:00Z",
        "updated_at": "2023-12-01T10:30:00Z",
        "items": [
            {
                "id": 1,
                "item_type": "link",
                "item_id": null,
                "item_name": "Google",
                "item_url": "https://google.com",
                "click_count": 15,
                "last_clicked_at": "2023-12-01T10:30:00Z",
                "position": 1
            },
            {
                "id": 2,
                "item_type": "task",
                "item_id": 123,
                "item_name": "Project Task",
                "item_url": null,
                "click_count": 10,
                "last_clicked_at": "2023-12-01T09:15:00Z",
                "position": 2
            }
        ]
    }
}
```

### 4. Update Click List

**Endpoint:** `PUT /api/click-lists/{id}`

**Description:** Update an existing click list and its items.

**URL Parameters:**
- `id`: The ID of the click list

**Request Body:**
```json
{
    "name": "Updated Quick Links",
    "description": "Updated frequently used links",
    "is_active": true,
    "items": [
        {
            "item_type": "link",
            "item_name": "Google",
            "item_url": "https://google.com",
            "item_id": null
        },
        {
            "item_type": "project",
            "item_name": "New Project",
            "item_id": 456,
            "item_url": null
        }
    ]
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Click list updated successfully",
    "data": {
        "id": 1,
        "name": "Updated Quick Links",
        "description": "Updated frequently used links",
        "user_id": 1,
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com"
        },
        "company_id": 1,
        "is_active": true,
        "click_count": 25,
        "last_clicked_at": "2023-12-01T10:30:00Z",
        "created_at": "2023-11-15T09:00:00Z",
        "updated_at": "2023-12-01T11:00:00Z",
        "items": [
            {
                "id": 1,
                "item_type": "link",
                "item_id": null,
                "item_name": "Google",
                "item_url": "https://google.com",
                "click_count": 15,
                "last_clicked_at": "2023-12-01T10:30:00Z",
                "position": 1
            },
            {
                "id": 3,
                "item_type": "project",
                "item_id": 456,
                "item_name": "New Project",
                "item_url": null,
                "click_count": 0,
                "last_clicked_at": null,
                "position": 2
            }
        ]
    }
}
```

### 5. Delete Click List

**Endpoint:** `DELETE /api/click-lists/{id}`

**Description:** Delete a click list and all its items.

**URL Parameters:**
- `id`: The ID of the click list

**Response:**
```json
{
    "status": "success",
    "message": "Click list deleted successfully"
}
```

### 6. Get Click List Items

**Endpoint:** `GET /api/click-lists/{id}/items`

**Description:** Retrieve all items for a specific click list.

**URL Parameters:**
- `id`: The ID of the click list

**Response:**
```json
{
    "status": "success",
    "message": "Click list items retrieved successfully",
    "data": [
        {
            "id": 1,
            "item_type": "link",
            "item_id": null,
            "item_name": "Google",
            "item_url": "https://google.com",
            "click_count": 15,
            "last_clicked_at": "2023-12-01T10:30:00Z",
            "position": 1
        },
        {
            "id": 2,
            "item_type": "task",
            "item_id": 123,
            "item_name": "Project Task",
            "item_url": null,
            "click_count": 10,
            "last_clicked_at": "2023-12-01T09:15:00Z",
            "position": 2
        }
    ]
}
```

### 7. Add Item to Click List

**Endpoint:** `POST /api/click-lists/{id}/items`

**Description:** Add a new item to an existing click list.

**URL Parameters:**
- `id`: The ID of the click list

**Request Body:**
```json
{
    "item_type": "client",
    "item_name": "ABC Company",
    "item_id": 789,
    "item_url": null
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Item added to click list successfully",
    "data": {
        "id": 3,
        "item_type": "client",
        "item_id": 789,
        "item_name": "ABC Company",
        "item_url": null,
        "click_count": 0,
        "last_clicked_at": null,
        "position": 3
    }
}
```

### 8. Remove Item from Click List

**Endpoint:** `DELETE /api/click-lists/{id}/items`

**Description:** Remove an item from a click list.

**URL Parameters:**
- `id`: The ID of the click list

**Request Body:**
```json
{
    "item_id": 2
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Item removed from click list successfully"
}
```

### 9. Track Click

**Endpoint:** `POST /api/click-lists/{id}/track-click`

**Description:** Track a click on a specific item in a click list.

**URL Parameters:**
- `id`: The ID of the click list

**Request Body:**
```json
{
    "item_id": 1
}
```

**Response:**
```json
{
    "status": "success",
    "message": "Click tracked successfully"
}
```

## Item Types

The following item types are supported:
- `link`: External URL
- `task`: Internal task ID
- `project`: Internal project ID
- `client`: Internal client ID

## Error Responses

All endpoints may return error responses in the following format:

```json
{
    "status": "error",
    "message": "Error description"
}
```

Common HTTP status codes:
- `400`: Bad Request - Invalid input data
- `401`: Unauthorized - Authentication required
- `403`: Forbidden - Insufficient permissions
- `404`: Not Found - Resource not found
- `422`: Unprocessable Entity - Validation errors
- `500`: Internal Server Error - Server error

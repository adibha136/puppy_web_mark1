# Client Details View API Documentation

This document provides comprehensive documentation for the Client Details View API endpoint, which returns detailed information about a specific client with all related information.

## Authentication

All endpoints in this API require authentication using the `api.auth` middleware. Users must include a valid authentication token in their requests.

## Base URL

```
/api
```

## Table of Contents

- [Get Client Details](#get-client-details)
- [Response Fields](#response-fields)
- [Error Responses](#error-responses)
- [Usage Examples](#usage-examples)
- [Notes](#notes)

---

## Get Client Details

### Endpoint

**GET** `/clients/{id}/details`

### Description

Retrieve comprehensive details about a specific client, including user information, client details, company information, and related statistics. Returns all available information for the authenticated user's company.

### Authentication

**Required** - Bearer token

### URL Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `id` | integer | Yes | Client user ID |

### Query Parameters

| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `include` | string | Comma-separated relations to include (optional) | `projects,tasks,documents` |

### Example Request

```bash
curl -X GET "http://localhost:8000/api/clients/1/details" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

### Example Request with Includes

```bash
curl -X GET "http://localhost:8000/api/clients/1/details?include=projects,tasks" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

### Success Response (200)

```json
{
  "status": "success",
  "message": "Client details retrieved successfully",
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "mobile": "+1234567890",
    "gender": "male",
    "salutation": "Mr.",
    "locale": "en",
    "image": "profile_image_url",
    "image_url": "http://cdn.example.com/profile_image.jpg",
    "status": "active",
    "created_at": "2023-01-01T00:00:00.000000Z",
    "updated_at": "2023-01-02T10:30:00.000000Z",
    "country": {
      "id": 1,
      "name": "United States",
      "iso": "US",
      "iso3": "USA"
    },
    "company": {
      "id": 1,
      "name": "Company Name",
      "short_code": "COM",
      "logo_url": "http://cdn.example.com/logo.png"
    },
    "client_details": {
      "id": 1,
      "user_id": 1,
      "company_name": "Client Company",
      "address": "123 Business St",
      "shipping_address": "456 Shipping Ave",
      "postal_code": "12345",
      "state": "California",
      "city": "San Francisco",
      "office": "Suite 100",
      "website": "https://example.com",
      "note": "VIP client",
      "linkedin": "https://linkedin.com/in/johndoe",
      "facebook": "https://facebook.com/johndoe",
      "twitter": "https://twitter.com/johndoe",
      "skype": "john.doe",
      "gst_number": "GST123456",
      "category_id": 5,
      "sub_category_id": 12,
      "company_logo": "client_logo_filename.png",
      "image_url": "http://cdn.example.com/client_logo.png",
      "electronic_address": "john@edi.example.com",
      "electronic_address_scheme": "EDI",
      "created_at": "2023-01-01T00:00:00.000000Z",
      "updated_at": "2023-01-02T10:30:00.000000Z"
    },
    "statistics": {
      "total_projects": 5,
      "active_projects": 3,
      "total_invoices": 12,
      "pending_invoices": 2,
      "total_estimates": 8,
      "total_tasks": 25,
      "completed_tasks": 15,
      "total_contracts": 3,
      "active_contracts": 2
    },
    "recent_activity": {
      "last_login": "2023-01-02T10:30:00.000000Z",
      "last_project_assignment": "2023-01-01T09:15:00.000000Z",
      "last_invoice_sent": "2022-12-28T14:22:00.000000Z"
    }
  }
}
```

### Pagination Note

This endpoint does not use pagination as it returns information for a single client.

---

## Response Fields

### User Object

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Unique user identifier |
| `name` | string | Client's full name |
| `email` | string | Client's email address |
| `mobile` | string | Client's mobile number |
| `gender` | string | Client's gender (male, female, other) |
| `salutation` | string | Client's salutation (Mr., Mrs., Ms., Dr., etc.) |
| `locale` | string | Client's preferred locale/language |
| `image` | string | Profile image filename |
| `image_url` | string | Full URL to profile image |
| `status` | string | User status (active, inactive, suspended) |
| `created_at` | datetime | User creation timestamp (ISO 8601) |
| `updated_at` | datetime | Last update timestamp (ISO 8601) |

### Country Object

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Country ID |
| `name` | string | Country name |
| `iso` | string | 2-letter ISO country code |
| `iso3` | string | 3-letter ISO country code |

### Company Object

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Company ID |
| `name` | string | Company name |
| `short_code` | string | Company short code |
| `logo_url` | string | Full URL to company logo |

### Client Details Object

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Client details record ID |
| `user_id` | integer | Associated user ID |
| `company_name` | string | Client's company name |
| `address` | string | Primary business address |
| `shipping_address` | string | Shipping address |
| `postal_code` | string | Postal/ZIP code |
| `state` | string | State/Province |
| `city` | string | City |
| `office` | string | Office suite/number |
| `website` | string | Company website URL |
| `note` | string | Additional notes about client |
| `linkedin` | string | LinkedIn profile URL |
| `facebook` | string | Facebook profile URL |
| `twitter` | string | Twitter profile URL |
| `skype` | string | Skype username |
| `gst_number` | string | GST/Tax identification number |
| `category_id` | integer | Client category ID |
| `sub_category_id` | integer | Client sub-category ID |
| `company_logo` | string | Logo filename |
| `image_url` | string | Full URL to company logo |
| `electronic_address` | string | EDI or electronic address |
| `electronic_address_scheme` | string | Type of electronic address scheme |
| `created_at` | datetime | Creation timestamp (ISO 8601) |
| `updated_at` | datetime | Last update timestamp (ISO 8601) |

### Statistics Object

| Field | Type | Description |
|-------|------|-------------|
| `total_projects` | integer | Total number of projects for this client |
| `active_projects` | integer | Number of active/ongoing projects |
| `total_invoices` | integer | Total invoices issued to client |
| `pending_invoices` | integer | Number of unpaid/pending invoices |
| `total_estimates` | integer | Total estimates sent to client |
| `total_tasks` | integer | Total tasks assigned to client projects |
| `completed_tasks` | integer | Number of completed tasks |
| `total_contracts` | integer | Total contracts with client |
| `active_contracts` | integer | Number of active contracts |

### Recent Activity Object

| Field | Type | Description |
|-------|------|-------------|
| `last_login` | datetime | Client's last login timestamp |
| `last_project_assignment` | datetime | Last time client was assigned to a project |
| `last_invoice_sent` | datetime | Last invoice sent to client |

---

## Error Responses

### 401 Unauthorized

```json
{
  "status": "error",
  "message": "Unauthenticated"
}
```

### 403 Forbidden

```json
{
  "status": "error",
  "message": "You do not have permission to view this client"
}
```

### 404 Not Found

```json
{
  "status": "error",
  "message": "Client not found"
}
```

### 500 Internal Server Error

```json
{
  "status": "error",
  "message": "Failed to retrieve client details: [error_details]"
}
```

---

## Usage Examples

### Example 1: Get Basic Client Information

```bash
curl -X GET "http://localhost:8000/api/clients/1/details" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Accept: application/json"
```

### Example 2: Get Client with Related Projects and Tasks

```bash
curl -X GET "http://localhost:8000/api/clients/1/details?include=projects,tasks" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Accept: application/json"
```

### Example 3: JavaScript Fetch

```javascript
const clientId = 1;
const token = 'your_auth_token';

fetch(`http://localhost:8000/api/clients/${clientId}/details`, {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
})
.then(response => response.json())
.then(data => {
  if (data.status === 'success') {
    console.log('Client Details:', data.data);
    console.log('Client Name:', data.data.name);
    console.log('Company:', data.data.company_name);
  }
})
.catch(error => console.error('Error:', error));
```

### Example 4: Python Requests

```python
import requests

client_id = 1
token = 'your_auth_token'
url = f'http://localhost:8000/api/clients/{client_id}/details'

headers = {
    'Authorization': f'Bearer {token}',
    'Accept': 'application/json'
}

response = requests.get(url, headers=headers)
data = response.json()

if data['status'] == 'success':
    client = data['data']
    print(f"Client: {client['name']}")
    print(f"Email: {client['email']}")
    print(f"Company: {client['client_details']['company_name']}")
    print(f"Total Projects: {client['statistics']['total_projects']}")
```

---

## Notes

- Only authenticated users can access this endpoint
- Users can only view client details for clients in their company (unless they are superadmin)
- The response includes comprehensive information about the client, including contact details, social media, and statistics
- All timestamps are returned in ISO 8601 format (UTC)
- Company logo and profile images return full URLs ready for display
- The `include` parameter is optional and can be used to load related relations for performance optimization
- Client status can be 'active', 'inactive', or 'suspended'
- The statistics object provides quick overview of client business metrics
- Recent activity timestamps may be null if the client has never performed that action

---

## Rate Limiting

This endpoint is subject to rate limiting as defined by the `api.rate_limit` middleware. Exceeding the rate limit will result in a 429 Too Many Requests response.

## Related Endpoints

- `GET /clients` - List all clients
- `GET /clients/{id}` - Get client basic information  
- `POST /clients` - Create a new client
- `PUT /clients/{id}` - Update client
- `DELETE /clients/{id}` - Delete client
- `GET /clients/list` - Get clients for dropdown/autocomplete
- `POST /clients/create` - Simplified client creation

# Client Creation API Documentation

This document provides comprehensive documentation for the Client Creation API endpoints. These endpoints are designed to provide a simplified way to create and list clients with only the required fields from the admin panel form.

## Authentication

All endpoints in this API require authentication using the `api.auth` middleware. Users must include a valid authentication token in their requests.

## Base URL

```
/api
```

## Table of Contents

- [Client Creation API Endpoint](#client-creation-api-endpoint)
- [Client List API Endpoint](#client-list-api-endpoint)
- [Client Dropdown API Endpoint](#client-dropdown-api-endpoint)
- [Error Responses](#error-responses)
- [Rate Limiting](#rate-limiting)
- [Data Relationships](#data-relationships)
- [Notes](#notes)

## Client Creation API Endpoint

### Create Client

**Endpoint:** `POST /clients/create`

**Description:** Creates a new client with simplified required fields based on the admin panel form. This endpoint only includes the essential fields needed for client creation.

**Authentication:** Required

**Request Body:**
```json
{
    "name": "Client Name",
    "email": "client@example.com",
    "company_name": "Company Name",
    "address": "Company Address",
    "password": "optional_password", // Optional - if not provided, a random password will be generated
    "mobile": "+1234567890",
    "website": "https://example.com",
    "gst_number": "GST123456",
    "city": "City",
    "state": "State",
    "postal_code": "12345",
    "shipping_address": "Shipping Address",
    "note": "Additional notes",
    "locale": "en",
    "gender": "male",
    "salutation": "Mr.",
    "country": "US", // ISO country code
    "country_phonecode": "+1"
}
```

### Required Fields:
- `name` (string, required): Client's name
- `email` (string, required): Client's email address
- `company_name` (string, required): Company name
- `address` (string, required): Company address

### Optional Fields:
- `password` (string, optional): Client's password. If not provided, a random password will be generated
- `mobile` (string, optional): Client's mobile number
- `website` (string, optional): Company website URL
- `gst_number` (string, optional): GST number
- `city` (string, optional): City
- `state` (string, optional): State
- `postal_code` (string, optional): Postal code
- `shipping_address` (string, optional): Shipping address
- `note` (string, optional): Additional notes
- `locale` (string, optional): Locale (default: 'en')
- `gender` (string, optional): Client's gender
- `salutation` (string, optional): Salutation (Mr., Mrs., etc.)
- `country` (string, optional): Country ISO code (e.g., "US", "IN", "GB")
- `country_phonecode` (string, optional): Country phone code

**Response:**
```json
{
    "status": "success",
    "message": "Client created successfully",
    "data": {
        "id": 1,
        "name": "Client Name",
        "email": "client@example.com",
        "mobile": "+1234567890",
        "gender": "male",
        "salutation": "Mr.",
        "locale": "en",
        "company": {
            "id": 1,
            "name": "Company Name"
        },
        "client_details": {
            "id": 1,
            "company_name": "Company Name",
            "address": "Company Address",
            "website": "https://example.com",
            "gst_number": "GST123456",
            "office": null,
            "city": "City",
            "state": "State",
            "postal_code": "12345",
            "shipping_address": "Shipping Address",
            "tax_name": null,
            "note": "Additional notes",
            "category_id": null,
            "sub_category_id": null,
            "company_logo": null,
            "image_url": null
        },
        "created_at": "2023-01-01T00:00:00.000000Z",
        "updated_at": "2023-01-01T00:00:00.000000Z"
    }
}
```

## Client List API Endpoint

### List Clients

**Endpoint:** `GET /clients`

**Description:** Retrieves a paginated list of all clients with their associated details. This endpoint supports filtering and searching capabilities.

**Authentication:** Required

**Query Parameters:**
- `search` (string, optional): Search clients by name, email, or company name
- `page` (integer, optional): Page number for pagination (default: 1)
- `limit` (integer, optional): Number of items per page (default: 15, max: 100)
- `sort_by` (string, optional): Field to sort by (default: 'created_at')
- `sort_order` (string, optional): Sort direction ('asc' or 'desc', default: 'desc')

**Request Example:**
```
GET /clients?search=example&page=1&limit=10&sort_by=name&sort_order=asc
Authorization: Bearer {token}
```

**Response:**
```json
{
    "status": "success",
    "message": "Clients retrieved successfully",
    "data": {
        "current_page": 1,
        "data": [
            {
                "id": 1,
                "name": "Client Name",
                "email": "client@example.com",
                "mobile": "+1234567890",
                "gender": "male",
                "salutation": "Mr.",
                "locale": "en",
                "company": {
                    "id": 1,
                    "name": "Company Name"
                },
                "client_details": {
                    "id": 1,
                    "company_name": "Company Name",
                    "address": "Company Address",
                    "website": "https://example.com",
                    "gst_number": "GST123456",
                    "office": null,
                    "city": "City",
                    "state": "State",
                    "postal_code": "12345",
                    "shipping_address": "Shipping Address",
                    "tax_name": null,
                    "note": "Additional notes",
                    "category_id": null,
                    "sub_category_id": null,
                    "company_logo": null,
                    "image_url": null
                },
                "created_at": "2023-01-01T00:00:00.000000Z",
                "updated_at": "2023-01-01T00:00:00.000000Z"
            },
            {
                "id": 2,
                "name": "Another Client",
                "email": "another@example.com",
                "mobile": "+0987654321",
                "gender": "female",
                "salutation": "Mrs.",
                "locale": "en",
                "company": {
                    "id": 1,
                    "name": "Company Name"
                },
                "client_details": {
                    "id": 2,
                    "company_name": "Another Company",
                    "address": "Another Address",
                    "website": "https://another.com",
                    "gst_number": "GST654321",
                    "office": null,
                    "city": "Another City",
                    "state": "Another State",
                    "postal_code": "54321",
                    "shipping_address": "Another Shipping Address",
                    "tax_name": null,
                    "note": "Another note",
                    "category_id": null,
                    "sub_category_id": null,
                    "company_logo": null,
                    "image_url": null
                },
                "created_at": "2023-01-02T00:00:00.000000Z",
                "updated_at": "2023-01-02T00:00:00.000000Z"
            }
        ],
        "first_page_url": "http://your-app.com/api/clients?page=1",
        "last_page_url": "http://your-app.com/api/clients?page=1",
        "next_page_url": null,
        "prev_page_url": null,
        "path": "http://your-app.com/api/clients",
        "per_page": 10,
        "to": 2,
        "total": 2
    }
}
```

**Empty Response:**
```json
{
    "status": "success",
    "message": "No clients found",
    "data": {
        "current_page": 1,
        "data": [],
        "first_page_url": "http://your-app.com/api/clients?page=1",
        "last_page_url": "http://your-app.com/api/clients?page=1",
        "next_page_url": null,
        "prev_page_url": null,
        "path": "http://your-app.com/api/clients",
        "per_page": 10,
        "to": 0,
        "total": 0
    }
}
```

## Client Dropdown API Endpoint

### List Clients for Dropdown

**Endpoint:** `GET /clients/dropdown`

**Description:** Retrieves a list of all clients with only `id` and `name` fields, optimized for dropdown/select lists.

**Authentication:** Required

**Query Parameters:**
- `search` (string, optional): Filter clients by name

**Request Example:**
```
GET /clients/dropdown?search=example
Authorization: Bearer {token}
```

**Response:**
```json
{
    "status": "success",
    "message": "Clients retrieved successfully",
    "data": [
        {
            "id": 1,
            "name": "Client Name"
        },
        {
            "id": 2,
            "name": "Another Client"
        }
    ]
}
```

**Empty Response:**
```json
{
    "status": "success",
    "message": "No clients found",
    "data": []
}
```

## Error Responses

### 422 Unprocessable Entity
```json
{
    "status": "error",
    "message": "Client name is required"
}
```

### 401 Unauthorized
```json
{
    "status": "error",
    "message": "Unauthenticated"
}
```

### 404 Not Found
```json
{
    "status": "error",
    "message": "No clients found"
}
```

### 500 Internal Server Error
```json
{
    "status": "error",
    "message": "Failed to create client: [error details]"
}
```

## Rate Limiting

This endpoint is subject to rate limiting as defined by the `api.rate_limit` middleware. Exceeding the rate limit will result in a 429 Too Many Requests response.

## Data Relationships

### User Model Relationships
- `clientDetails`: Relationship to ClientDetails model
- `company`: Relationship to Company model

### ClientDetails Model Relationships
- `user`: Relationship to User model
- `company`: Relationship to Company model
- `addedBy`: Relationship to User model

## Notes

- The client will automatically be assigned the 'client' role after creation
- The password is automatically hashed before storage
- If password is not provided, a random password will be generated automatically
- The company_id is automatically set from the authenticated user's company if not provided
- All optional fields can be omitted from the request
- The response includes both user and client details information
- The client list endpoint supports pagination with configurable page size
- Search functionality across multiple fields (name, email, company_name) is available
- Results can be sorted by any field in ascending or descending order

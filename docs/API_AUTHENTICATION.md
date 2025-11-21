# API Authentication Documentation

This document provides details about the authentication API endpoints in the application.

## Table of Contents
1. [Login API](#login-api)
2. [Forgot Password API](#forgot-password-api)
3. [Error Responses](#error-responses)
4. [Rate Limiting](#rate-limiting)
5. [Authentication Flow](#authentication-flow)

## Login API

### Endpoint
```
POST /api/auth/login
```

### Description
Authenticates a user with their email and password, returning a JWT token for subsequent API requests.

### Request Body
```json
{
    "email": "user@example.com",
    "password": "password123"
}
```

### Request Parameters
| Parameter | Type   | Required | Description                     |
|-----------|--------|----------|---------------------------------|
| email     | string | Yes      | User's email address            |
| password  | string | Yes      | User's password                 |

### Success Response (200 OK)
```json
{
    "success": true,
    "data": {
        "access_token": "1|abcdef123456...",
        "token_type": "Bearer",
        "expires_in": 31536000,
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "user@example.com",
            "image": null,
            "roles": ["employee"],
            "permissions": ["view_dashboard"],
            "company_id": 1,
            "last_login": "2025-09-11T15:22:36.000000Z",
            "two_factor_enabled": false
        }
    }
}
```

### Error Responses
- **401 Unauthorized**: Invalid credentials or inactive account
  ```json
  {
      "success": false,
      "message": "Invalid credentials."
  }
  ```

- **422 Unprocessable Entity**: Validation errors
  ```json
  {
      "message": "The given data was invalid.",
      "errors": {
          "email": ["The email field is required."],
          "password": ["The password field is required."]
      }
  }
  ```

### Two-Factor Authentication
If two-factor authentication is enabled for the user, the response will be:
```json
{
    "success": false,
    "message": "Two-factor authentication required.",
    "requires_2fa": true,
    "user_id": 1
}
```

In this case, the client should call the `/api/auth/two-factor-login` endpoint with the 6-digit code.

## Forgot Password API

### Endpoint
```
POST /api/auth/forgot-password
```

### Description
Sends a password reset link to the user's email address if the account exists and is active.

### Request Body
```json
{
    "email": "user@example.com"
}
```

### Request Parameters
| Parameter | Type   | Required | Description                     |
|-----------|--------|----------|---------------------------------|
| email     | string | Yes      | User's email address            |

### Success Response (200 OK)
```json
{
    "success": true,
    "message": "If your email address exists in our database, you will receive a password reset link shortly."
}
```

### Error Responses
- **400 Bad Request**: Inactive account
  ```json
  {
      "success": false,
      "message": "Your account is inactive. Please contact support."
  }
  ```

- **422 Unprocessable Entity**: Validation errors
  ```json
  {
      "message": "The given data was invalid.",
      "errors": {
          "email": ["The email field is required."],
          "email": ["The email must be a valid email address."]
      }
  }
  ```

## Error Responses

All API endpoints return consistent error response structures:

### Validation Errors (422)
```json
{
    "message": "The given data was invalid.",
    "errors": {
        "field_name": ["Error message 1", "Error message 2"]
    }
}
```

### Authentication Errors (401)
```json
{
    "success": false,
    "message": "Error message describing the authentication issue."
}
```

### Server Errors (500)
```json
{
    "success": false,
    "message": "An unexpected error occurred. Please try again later."
}
```

## Rate Limiting

Authentication endpoints are rate limited to prevent abuse:

- **Login endpoint**: 5 attempts per minute
- **Forgot Password endpoint**: 5 attempts per minute

When rate limited, the response will be:
```json
{
    "success": false,
    "message": "Too many attempts. Please try again after 60 seconds."
}
```

Rate limit headers are included in responses:
- `X-RateLimit-Limit`: Maximum number of allowed requests
- `X-RateLimit-Remaining`: Remaining number of requests in the current window

## Authentication Flow

### 1. User Login
1. Client sends POST request to `/api/auth/login` with email and password
2. Server validates credentials and user status
3. If successful, server returns JWT token and user data
4. Client stores the token for subsequent API requests

### 2. Accessing Protected Routes
1. Client includes JWT token in the Authorization header
2. Example: `Authorization: Bearer 1|abcdef123456...`
3. Server validates token and grants access if valid

### 3. Password Reset Flow
1. User requests password reset via POST to `/api/auth/forgot-password`
2. Server sends password reset email if account exists and is active
3. User clicks reset link in email
4. User sets new password on the reset page
5. User can now login with the new password

### 4. Token Refresh
Tokens can be refreshed by sending a POST request to `/api/auth/refresh` with a valid token in the Authorization header.

## Security Considerations

1. **HTTPS**: All API requests should be made over HTTPS to protect sensitive data
2. **Token Storage**: JWT tokens should be stored securely on the client side
3. **Password Security**: Passwords are hashed using Laravel's default bcrypt hashing
4. **Input Validation**: All inputs are validated before processing
5. **Rate Limiting**: Prevents brute force attacks on authentication endpoints
6. **User Status**: Only active users with login enabled can authenticate
7. **Two-Factor Authentication**: Optional additional security layer for user accounts

## Testing

The authentication endpoints have comprehensive tests covering:
- Valid and invalid login attempts
- Password reset functionality
- Validation errors
- Rate limiting
- Error handling

Run tests with:
```bash
php artisan test tests/Feature/ApiAuthenticationTest.php

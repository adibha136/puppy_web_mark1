# OAuth API Quick Reference

## Google OAuth Endpoints

### 1. Get Authorization URL

```bash
curl -X GET https://yourdomain.com/api/auth/google/mobile/url
```

**Response:**
```json
{
  "success": true,
  "data": {
    "auth_url": "https://accounts.google.com/o/oauth2/v2/auth?...",
    "code_verifier": "string_128_chars",
    "state": "random_string",
    "redirect_uri": "puppy://auth",
    "scopes": [
      "https://www.googleapis.com/auth/userinfo.email",
      "https://www.googleapis.com/auth/userinfo.profile"
    ]
  }
}
```

### 2. Handle OAuth Callback

```bash
curl -X POST https://yourdomain.com/api/auth/google/mobile/callback \
  -H "Content-Type: application/json" \
  -d '{
    "code": "4/0Ad...",
    "code_verifier": "KxPlrUdo...9SzzwKU",
    "redirect_uri": "puppy://auth",
    "state": "random_state"
  }'
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "1|ABC123...",
    "token_type": "Bearer",
    "expires_in": 86400,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "image": "avatar.jpg",
      "roles": ["employee"],
      "permissions": ["view_dashboard"],
      "company_id": 1,
      "last_login": "2025-11-30T15:30:00Z",
      "two_factor_enabled": false
    }
  }
}
```

---

## Apple OAuth Endpoints

### 1. Get Authorization URL

```bash
curl -X GET https://yourdomain.com/api/auth/apple/mobile/url
```

**Response:**
```json
{
  "success": true,
  "data": {
    "auth_url": "https://appleid.apple.com/auth/authorize?...",
    "state": "random_string",
    "nonce": "random_nonce_string",
    "redirect_uri": "puppy://auth",
    "scopes": ["name", "email"]
  }
}
```

### 2. Handle OAuth Callback

```bash
curl -X POST https://yourdomain.com/api/auth/apple/mobile/callback \
  -H "Content-Type: application/json" \
  -d '{
    "code": "c.Aab...",
    "id_token": "eyJhbGciOiJFUzI1NiIs...",
    "user": "{\"user\":\"001234.abc...\",\"email\":\"user@example.com\",\"name\":{\"firstName\":\"John\",\"lastName\":\"Doe\"}}",
    "state": "random_state"
  }'
```

**Response:** (Same as Google)
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "1|ABC123...",
    "token_type": "Bearer",
    "expires_in": 86400,
    "user": { /* user data */ }
  }
}
```

---

## Request/Response Parameters

### GET /api/auth/{google|apple}/mobile/url

**Response Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `auth_url` | string | Authorization URL to open in web view |
| `code_verifier` | string | PKCE code verifier (Google only) |
| `state` | string | State parameter for validation |
| `nonce` | string | Nonce parameter (Apple only) |
| `redirect_uri` | string | Deep-link URI for callback |
| `scopes` | array | OAuth scopes being requested |

### POST /api/auth/{google|apple}/mobile/callback

**Request Parameters:**
| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `code` | string | Yes | Authorization code from OAuth provider |
| `code_verifier` | string | Yes (Google) | PKCE code verifier |
| `id_token` | string | No (Apple) | JWT ID token from Apple |
| `user` | string | No (Apple) | JSON string with user info |
| `redirect_uri` | string | No | Original redirect_uri |
| `state` | string | No | State parameter for validation |

**Response Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `success` | boolean | Operation success status |
| `message` | string | Response message |
| `data.access_token` | string | Bearer token for API calls |
| `data.token_type` | string | Token type (Bearer) |
| `data.expires_in` | number | Token expiration in seconds |
| `data.user` | object | User object |

---

## User Response Object

```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "image": "avatar.jpg",
  "roles": ["employee", "admin"],
  "permissions": ["view_dashboard", "manage_users"],
  "company_id": 1,
  "last_login": "2025-11-30T15:30:00Z",
  "two_factor_enabled": false
}
```

---

## Error Responses

### Configuration Error
```json
{
  "success": false,
  "message": "Google login configuration is invalid",
  "status_code": 500
}
```

### Validation Error
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "code": ["The code field is required."],
    "code_verifier": ["The code_verifier field is required."]
  },
  "status_code": 422
}
```

### Token Exchange Error
```json
{
  "success": false,
  "message": "Failed to obtain access token",
  "status_code": 400
}
```

### Authentication Error
```json
{
  "success": false,
  "message": "Authentication failed: Invalid authorization code",
  "status_code": 500
}
```

---

## Implementation Checklist

- [ ] Copy client ID and secret from Google/Apple Developer
- [ ] Update `.env` with credentials
- [ ] Run `php artisan migrate` to create tables
- [ ] Register redirect URIs in provider consoles
- [ ] Test `/api/auth/google/mobile/url` endpoint
- [ ] Test `/api/auth/apple/mobile/url` endpoint
- [ ] Implement callback handling in mobile app
- [ ] Test complete OAuth flow
- [ ] Enable 2FA if needed
- [ ] Deploy to production

---

## Environment Variables Template

```bash
# Google OAuth
GOOGLE_CLIENT_ID=your_google_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT=https://yourdomain.com/auth/google/callback
GOOGLE_MOBILE_REDIRECT_URI=puppy://auth
GOOGLE_MOBILE_TOKEN_REDIRECT_URI=https://yourdomain.com/api/auth/google/mobile/callback

# Apple OAuth
APPLE_CLIENT_ID=com.yourcompany.app
APPLE_TEAM_ID=your_team_id
APPLE_KEY_ID=your_key_id
APPLE_PRIVATE_KEY_PATH=/path/to/AuthKey_XXXXX.p8
APPLE_REDIRECT=https://yourdomain.com/auth/apple/callback
APPLE_MOBILE_REDIRECT_URI=puppy://auth
APPLE_MOBILE_TOKEN_REDIRECT_URI=https://yourdomain.com/api/auth/apple/mobile/callback
```

---

## Common HTTP Status Codes

| Code | Meaning | Action |
|------|---------|--------|
| 200 | Success | Use returned data |
| 400 | Bad Request | Check request parameters |
| 403 | Forbidden | Provider disabled or not configured |
| 422 | Unprocessable | Validation errors, check error response |
| 500 | Server Error | Check logs, verify configuration |

---

## Token Usage

After successful OAuth login, use the returned `access_token` for API calls:

```bash
curl -X GET https://yourdomain.com/api/auth/me \
  -H "Authorization: Bearer {access_token}"
```

---

## Logout

Revoke OAuth token:

```bash
curl -X POST https://yourdomain.com/api/auth/logout \
  -H "Authorization: Bearer {access_token}"
```


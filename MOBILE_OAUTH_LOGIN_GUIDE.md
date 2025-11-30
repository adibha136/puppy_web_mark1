# Mobile OAuth Login Guide: Google & Apple

This document provides comprehensive implementation guidelines for integrating Google (Gmail) and Apple OAuth login into your mobile application.

## Table of Contents

1. [Overview](#overview)
2. [Supported Providers](#supported-providers)
3. [Google OAuth Setup](#google-oauth-setup)
4. [Apple OAuth Setup](#apple-oauth-setup)
5. [Implementation Flow](#implementation-flow)
6. [API Endpoints](#api-endpoints)
7. [Error Handling](#error-handling)
8. [Best Practices](#best-practices)

---

## Overview

Both Google and Apple OAuth implementations use:
- **PKCE Flow** (Proof Key for Code Exchange) - More secure for mobile apps
- **Authorization Code Grant** - Industry standard OAuth 2.0 flow
- **Token Storage** - Tokens stored in app-specific database tables

### Security Features

✅ PKCE with SHA256 code challenge  
✅ Automatic user creation/update  
✅ Token refresh capability  
✅ Expiration tracking  
✅ Secure token storage on backend

---

## Supported Providers

### Google OAuth 2.0
- **Authorization**: https://accounts.google.com/o/oauth2/v2/auth
- **Token Exchange**: https://oauth2.googleapis.com/token
- **User Info**: https://www.googleapis.com/oauth2/v2/userinfo
- **Scopes**: Email, Profile

### Apple Sign In
- **Authorization**: https://appleid.apple.com/auth/authorize
- **Token Exchange**: https://appleid.apple.com/auth/token
- **User Data**: From ID token or request body
- **Scopes**: name, email

---

## Google OAuth Setup

### 1. Create Google OAuth Application

**Steps:**
1. Go to [Google Cloud Console](https://console.cloud.google.com)
2. Create a new project
3. Enable OAuth 2.0 Consent Screen
4. Create OAuth 2.0 Credentials (Web application type)
5. Add authorized redirect URIs:
   ```
   https://yourdomain.com/api/auth/google/mobile/callback
   https://yourdomain.com/auth/google/callback
   ```

### 2. Configure Environment Variables

```bash
GOOGLE_CLIENT_ID=your_google_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT=https://yourdomain.com/auth/google/callback
GOOGLE_MOBILE_REDIRECT_URI=puppy://auth
GOOGLE_MOBILE_TOKEN_REDIRECT_URI=https://yourdomain.com/api/auth/google/mobile/callback
```

### 3. Database Setup

Migrations are auto-created. Run:
```bash
php artisan migrate
```

This creates:
- `google_tokens` table - Stores OAuth tokens
- Relationship to `users` table

---

## Apple OAuth Setup

### 1. Create Apple App Registration

**Prerequisites:**
- Active Apple Developer Account
- Apple Developer Team ID

**Steps:**
1. Go to [Apple Developer](https://developer.apple.com)
2. Create App ID with "Sign in with Apple" capability
3. Create Service ID
4. Create private key (save the `.p8` file)
5. Configure return URLs:
   ```
   https://yourdomain.com/api/auth/apple/mobile/callback
   https://yourdomain.com/auth/apple/callback
   ```

### 2. Configure Environment Variables

```bash
APPLE_CLIENT_ID=com.yourcompany.app
APPLE_TEAM_ID=your_team_id
APPLE_KEY_ID=your_key_id
APPLE_PRIVATE_KEY_PATH=/path/to/private/key.p8
APPLE_REDIRECT=https://yourdomain.com/auth/apple/callback
APPLE_MOBILE_REDIRECT_URI=puppy://auth
APPLE_MOBILE_TOKEN_REDIRECT_URI=https://yourdomain.com/api/auth/apple/mobile/callback
```

### 3. Private Key Management

Store your Apple private key file securely:

```bash
# Place .p8 file in storage directory
cp AuthKey_XXXXX.p8 storage/app/apple/AuthKey_XXXXX.p8

# Update .env
APPLE_PRIVATE_KEY_PATH=/path/to/storage/app/apple/AuthKey_XXXXX.p8
```

### 4. Database Setup

```bash
php artisan migrate
```

This creates:
- `apple_tokens` table - Stores OAuth tokens
- Relationship to `users` table

---

## Implementation Flow

### Step 1: Get Authorization URL

#### Request
```http
GET /api/auth/google/mobile/url
GET /api/auth/apple/mobile/url
```

#### Response (Google)
```json
{
  "success": true,
  "data": {
    "auth_url": "https://accounts.google.com/o/oauth2/v2/auth?client_id=...&code_challenge=...",
    "code_verifier": "KxPlrUdo...9SzzwKU",
    "state": "random_state_string",
    "redirect_uri": "puppy://auth",
    "scopes": [
      "https://www.googleapis.com/auth/userinfo.email",
      "https://www.googleapis.com/auth/userinfo.profile"
    ]
  }
}
```

#### Response (Apple)
```json
{
  "success": true,
  "data": {
    "auth_url": "https://appleid.apple.com/auth/authorize?client_id=...&nonce=...",
    "state": "random_state_string",
    "nonce": "random_nonce_string",
    "redirect_uri": "puppy://auth",
    "scopes": ["name", "email"]
  }
}
```

**What to do:**
1. Save `code_verifier` (Google) or keep `state`/`nonce` (Apple) in app memory
2. Open the `auth_url` in web view or browser
3. User authorizes the app
4. Browser redirects to `redirect_uri` with authorization code

### Step 2: Handle OAuth Callback

User is redirected to your deep-link with authorization code.

**Deep-link example:**
```
puppy://auth?code=authorization_code&state=random_state
```

### Step 3: Exchange Code for Access Token

#### Request (Google)
```http
POST /api/auth/google/mobile/callback
Content-Type: application/json

{
  "code": "authorization_code",
  "code_verifier": "KxPlrUdo...9SzzwKU",
  "redirect_uri": "puppy://auth",
  "state": "random_state_string"
}
```

#### Request (Apple)
```http
POST /api/auth/apple/mobile/callback
Content-Type: application/json

{
  "code": "authorization_code",
  "id_token": "eyJhbGciOiJFUzI1NiIs...",
  "user": "{\"user\":\"001234.abc...\",\"email\":\"user@example.com\",\"name\":{\"firstName\":\"John\",\"lastName\":\"Doe\"}}",
  "state": "random_state_string"
}
```

#### Response
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "1|ABC123DEF456...",
    "token_type": "Bearer",
    "expires_in": 86400,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "image": "user1.jpg",
      "roles": ["employee"],
      "permissions": ["view_dashboard", "clock_in"],
      "company_id": 1,
      "last_login": "2025-11-30T15:30:00Z",
      "two_factor_enabled": false
    }
  }
}
```

---

## API Endpoints

### Google OAuth

**Get Authorization URL**
```
GET /api/auth/google/mobile/url
```

Returns authorization URL and PKCE parameters.

**Handle OAuth Callback**
```
POST /api/auth/google/mobile/callback
```

**Request Body:**
```json
{
  "code": "string|required",
  "code_verifier": "string|required",
  "redirect_uri": "string|optional",
  "state": "string|optional"
}
```

**Response:** User object with auth token

### Apple OAuth

**Get Authorization URL**
```
GET /api/auth/apple/mobile/url
```

Returns authorization URL and state/nonce parameters.

**Handle OAuth Callback**
```
POST /api/auth/apple/mobile/callback
```

**Request Body:**
```json
{
  "code": "string|required",
  "id_token": "string|optional",
  "user": "string|optional (JSON)",
  "state": "string|optional"
}
```

**Response:** User object with auth token

---

## Error Handling

### Common Errors

#### 1. Invalid Configuration
```json
{
  "success": false,
  "message": "Google login configuration is invalid",
  "status_code": 500
}
```

**Solution:** Verify environment variables are set correctly.

#### 2. Invalid Code Verifier
```json
{
  "success": false,
  "message": "Code verifier is required. Please restart authentication.",
  "status_code": 400
}
```

**Solution:** Ensure code_verifier from Step 1 is passed to callback.

#### 3. Token Exchange Failed
```json
{
  "success": false,
  "message": "Failed to obtain access token",
  "status_code": 400
}
```

**Causes:**
- Redirect URI doesn't match what's registered
- Authorization code expired (5 minutes)
- Invalid client credentials

#### 4. Email Not Provided (Apple Only)
```json
{
  "success": false,
  "message": "Email is required for Apple login",
  "status_code": 500
}
```

**Solution:** Ensure user granted email permission during Apple authorization.

### Error Response Format

All errors follow this format:
```json
{
  "success": false,
  "message": "Human-readable error message",
  "status_code": 400
}
```

Check HTTP status code and message to determine next action.

---

## Best Practices

### Mobile App Implementation

#### React Native Example

```javascript
import * as WebBrowser from 'expo-web-browser';
import * as Crypto from 'expo-crypto';

async function loginWithGoogle() {
  try {
    // Step 1: Get authorization URL
    const authUrlResponse = await fetch(
      'https://yourdomain.com/api/auth/google/mobile/url'
    );
    const { data } = await authResponse.json();
    
    // Step 2: Open web browser
    const result = await WebBrowser.openAuthSessionAsync(
      data.auth_url,
      'puppy://auth'
    );
    
    if (result.type === 'success') {
      const url = new URL(result.url);
      const code = url.searchParams.get('code');
      
      // Step 3: Exchange code for token
      const tokenResponse = await fetch(
        'https://yourdomain.com/api/auth/google/mobile/callback',
        {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            code,
            code_verifier: data.code_verifier,
            redirect_uri: data.redirect_uri,
            state: data.state,
          }),
        }
      );
      
      const tokenData = await tokenResponse.json();
      
      if (tokenData.success) {
        // Store token
        await AsyncStorage.setItem(
          'auth_token',
          tokenData.data.access_token
        );
        
        // Navigate to home
        navigation.navigate('Home');
      }
    }
  } catch (error) {
    console.error('Login failed:', error);
  }
}
```

#### Flutter Example

```dart
import 'package:flutter_web_browser/flutter_web_browser.dart';
import 'package:uni_links/uni_links.dart';

Future<void> loginWithApple() async {
  try {
    // Step 1: Get authorization URL
    final response = await http.get(
      Uri.parse('https://yourdomain.com/api/auth/apple/mobile/url'),
    );
    
    final data = jsonDecode(response.body);
    
    // Step 2: Open web browser
    await FlutterWebBrowser.openWebPage(
      url: data['data']['auth_url'],
    );
    
    // Step 3: Listen for deep-link callback
    _deepLinkSubscription = deepLinkStream.listen((String? deeplink) {
      if (deeplink != null) {
        final uri = Uri.parse(deeplink);
        final code = uri.queryParameters['code'];
        
        _exchangeCodeForToken(
          code,
          data['data']['nonce'],
          data['data']['redirect_uri'],
        );
      }
    });
  } catch (e) {
    print('Login failed: $e');
  }
}

Future<void> _exchangeCodeForToken(
  String code,
  String nonce,
  String redirectUri,
) async {
  final response = await http.post(
    Uri.parse('https://yourdomain.com/api/auth/apple/mobile/callback'),
    headers: {'Content-Type': 'application/json'},
    body: jsonEncode({
      'code': code,
      'nonce': nonce,
      'redirect_uri': redirectUri,
    }),
  );
  
  final data = jsonDecode(response.body);
  
  if (data['success']) {
    // Store token and navigate
    await storage.write(
      key: 'auth_token',
      value: data['data']['access_token'],
    );
    
    navigateTo(HomePage());
  }
}
```

### Security Recommendations

1. **Store Code Verifier Securely**
   - In React Native: Use `@react-native-async-storage/async-storage`
   - In Flutter: Use `flutter_secure_storage`
   - Never hardcode values

2. **Use HTTPS Only**
   - All API calls must use HTTPS
   - Validate SSL certificates

3. **Handle Token Refresh**
   - Store refresh_token when available
   - Implement automatic token refresh before expiration

4. **Validate State Parameter**
   - Always verify state matches what you sent
   - Prevents CSRF attacks

5. **Handle Edge Cases**
   - App backgrounded during OAuth flow
   - Browser closed by user
   - Network timeout during callback

---

## Testing

### Test Cases

#### Google OAuth
- [ ] Authorization URL generated correctly
- [ ] PKCE parameters valid
- [ ] Code exchange succeeds
- [ ] User created/updated correctly
- [ ] Token stored in database
- [ ] Auth token returned to app

#### Apple OAuth
- [ ] Authorization URL generated correctly
- [ ] State/nonce parameters valid
- [ ] ID token parsed correctly
- [ ] Code exchange succeeds
- [ ] Apple ID stored
- [ ] Token stored in database

### Manual Testing

**Local Development:**
```bash
# Update URLs in .env.example
GOOGLE_MOBILE_TOKEN_REDIRECT_URI=http://localhost/api/auth/google/mobile/callback
APPLE_MOBILE_TOKEN_REDIRECT_URI=http://localhost/api/auth/apple/mobile/callback

# Run migrations
php artisan migrate

# Start app
php artisan serve
```

**Testing Redirect URI:**
```bash
# Using curl to test callback
curl -X POST http://localhost/api/auth/google/mobile/callback \
  -H "Content-Type: application/json" \
  -d '{
    "code": "test_code",
    "code_verifier": "test_verifier",
    "redirect_uri": "puppy://auth"
  }'
```

---

## Troubleshooting

### Issue: "Invalid redirect_uri"
**Cause:** Redirect URI doesn't match what's registered with provider  
**Solution:** 
1. Check `GOOGLE_MOBILE_TOKEN_REDIRECT_URI` in .env
2. Verify URL is registered in Google Cloud Console / Apple Developer
3. Ensure exact match including protocol and domain

### Issue: "Code expired"
**Cause:** More than 5 minutes between authorization and callback  
**Solution:** Users must complete OAuth flow within 5 minutes

### Issue: "Email not provided" (Apple)
**Cause:** User didn't grant email permission or is using private email relay  
**Solution:** 
1. Show user explicit email permission request
2. Handle private email relay emails in your app

### Issue: "Invalid signature" (Apple)
**Cause:** Private key path incorrect or key corrupted  
**Solution:**
1. Verify `APPLE_PRIVATE_KEY_PATH` is accessible
2. Confirm .p8 file is valid (not corrupted)
3. Check file permissions

---

## Database Schema

### google_tokens table
```sql
CREATE TABLE google_tokens (
  id BIGINT PRIMARY KEY,
  user_id BIGINT NOT NULL UNIQUE,
  access_token TEXT NOT NULL,
  refresh_token TEXT,
  expires_at DATETIME,
  google_id VARCHAR(255),
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### apple_tokens table
```sql
CREATE TABLE apple_tokens (
  id BIGINT PRIMARY KEY,
  user_id BIGINT NOT NULL UNIQUE,
  access_token TEXT NOT NULL,
  refresh_token TEXT,
  expires_at DATETIME,
  apple_id VARCHAR(255),
  email VARCHAR(255),
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## Support

For issues or questions:
1. Check logs: `storage/logs/laravel-*.log`
2. Enable debug mode: `APP_DEBUG=true` in .env
3. Check environment variables are correct
4. Verify provider app registrations


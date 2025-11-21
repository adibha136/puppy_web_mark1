<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'login' => 'enable',
        ]);

        // Assign a role with permissions
        $role = Role::factory()->create(['name' => 'employee']);
        $this->user->roles()->attach($role->id);

        $permission = Permission::factory()->create(['name' => 'view_dashboard']);
        $role->permissions()->attach($permission->id);
    }

    /**
     * Test user login with valid credentials
     *
     * @return void
     */
    public function test_user_can_login_with_valid_credentials()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'image',
                        'roles',
                        'permissions',
                        'company_id',
                        'last_login',
                        'two_factor_enabled',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'token_type' => 'Bearer',
                    'user' => [
                        'email' => 'test@example.com',
                        'roles' => ['employee'],
                        'permissions' => ['view_dashboard'],
                    ],
                ],
            ]);
    }

    /**
     * Test user login with invalid credentials
     *
     * @return void
     */
    public function test_user_cannot_login_with_invalid_credentials()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials.',
            ]);
    }

    /**
     * Test user login with non-existent user
     *
     * @return void
     */
    public function test_user_cannot_login_with_non_existent_user()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials or account is inactive.',
            ]);
    }

    /**
     * Test user login with inactive user
     *
     * @return void
     */
    public function test_user_cannot_login_with_inactive_user()
    {
        $this->user->update(['status' => 'inactive']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials or account is inactive.',
            ]);
    }

    /**
     * Test login validation
     *
     * @return void
     */
    public function test_login_validates_required_fields()
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    /**
     * Test login with invalid email format
     *
     * @return void
     */
    public function test_login_validates_email_format()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'invalid-email',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test login with short password
     *
     * @return void
     */
    public function test_login_validates_password_length()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => '123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    /**
     * Test authenticated user can access protected routes
     *
     * @return void
     */
    public function test_authenticated_user_can_access_protected_routes()
    {
        // Login first
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        // Test accessing protected route
        $response = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $this->user->id,
                    'email' => 'test@example.com',
                ],
            ]);
    }

    /**
     * Test unauthenticated user cannot access protected routes
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_access_protected_routes()
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Token not provided.',
            ]);
    }

    /**
     * Test user can logout
     *
     * @return void
     */
    public function test_user_can_logout()
    {
        // Login first
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        // Test logout
        $response = $this->postJson('/api/auth/logout', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Successfully logged out',
            ]);

        // Test that token is invalidated
        $response = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test user can get their roles and permissions
     *
     * @return void
     */
    public function test_user_can_get_roles_and_permissions()
    {
        // Login first
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        // Test getting roles and permissions
        $response = $this->getJson('/api/user/roles-permissions', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'roles',
                    'direct_permissions',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'roles' => [
                        [
                            'name' => 'employee',
                            'permissions' => [
                                [
                                    'name' => 'view_dashboard',
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
    }

    /**
     * Test user can get dynamic menu
     *
     * @return void
     */
    public function test_user_can_get_dynamic_menu()
    {
        // Login first
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        // Test getting menu
        $response = $this->getJson('/api/user/menu', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'name',
                        'icon',
                        'route',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    [
                        'name' => 'Dashboard',
                        'route' => 'dashboard',
                    ],
                ],
            ]);
    }

    /**
     * Test rate limiting on authentication endpoints
     *
     * @return void
     */
    public function test_rate_limiting_on_authentication_endpoints()
    {
        // Try to login multiple times with wrong password
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'test@example.com',
                'password' => 'wrongpassword',
            ]);
        }

        // The next request should be rate limited
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Too many attempts. Please try again after',
            ]);
    }

    /**
     * Test token refresh
     *
     * @return void
     */
    public function test_user_can_refresh_token()
    {
        // Login first
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        // Test token refresh
        $response = $this->postJson('/api/auth/refresh', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'token_type' => 'Bearer',
                ],
            ]);
    }

    /**
     * Test user can request password reset with valid email
     *
     * @return void
     */
    public function test_user_can_request_password_reset_with_valid_email()
    {
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'If your email address exists in our database, you will receive a password reset link shortly.',
            ]);
    }

    /**
     * Test forgot password validation for required email
     *
     * @return void
     */
    public function test_forgot_password_validates_required_email()
    {
        $response = $this->postJson('/api/auth/forgot-password', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test forgot password validation for email format
     *
     * @return void
     */
    public function test_forgot_password_validates_email_format()
    {
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'invalid-email',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test forgot password with non-existent email
     *
     * @return void
     */
    public function test_forgot_password_with_non_existent_email()
    {
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'nonexistent@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'If your email address exists in our database, you will receive a password reset link shortly.',
            ]);
    }

    /**
     * Test forgot password with inactive user
     *
     * @return void
     */
    public function test_forgot_password_with_inactive_user()
    {
        $this->user->update(['status' => 'inactive']);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Your account is inactive. Please contact support.',
            ]);
    }

    /**
     * Test rate limiting on forgot password endpoint
     *
     * @return void
     */
    public function test_rate_limiting_on_forgot_password_endpoint()
    {
        // Try to send forgot password request multiple times
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/auth/forgot-password', [
                'email' => 'test@example.com',
            ]);
        }

        // The next request should be rate limited
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Too many attempts. Please try again after',
            ]);
    }
}

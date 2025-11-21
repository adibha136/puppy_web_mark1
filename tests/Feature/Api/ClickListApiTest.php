<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\User;
use App\Models\ClickList;
use App\Models\ClickListItem;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ClickListApiTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $company;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a company
        $this->company = Company::factory()->create();
        
        // Create a user and assign to company
        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        
        // Get authentication token
        $response = $this->postJson('/api/auth/login', [
            'email' => $this->user->email,
            'password' => 'password',
        ]);
        
        $this->token = $response->json('data.access_token');
    }

    /** @test */
    public function it_can_list_click_lists()
    {
        // Create test data
        ClickList::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->getJson('/api/click-lists');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'description',
                        'user_id',
                        'user',
                        'company_id',
                        'is_active',
                        'click_count',
                        'last_clicked_at',
                        'created_at',
                        'updated_at',
                        'item_count',
                        'total_item_clicks',
                    ]
                ],
                'pagination'
            ]);
    }

    /** @test */
    public function it_can_create_a_click_list()
    {
        $data = [
            'name' => 'Test Click List',
            'description' => 'Test description',
            'is_active' => true,
            'items' => [
                [
                    'item_type' => 'link',
                    'item_name' => 'Google',
                    'item_url' => 'https://google.com',
                ],
                [
                    'item_type' => 'task',
                    'item_name' => 'Test Task',
                    'item_id' => 1,
                ]
            ]
        ];

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->postJson('/api/click-lists', $data);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Click list created successfully',
                'data' => [
                    'name' => 'Test Click List',
                    'description' => 'Test description',
                    'is_active' => true,
                    'items' => [
                        [
                            'item_type' => 'link',
                            'item_name' => 'Google',
                            'item_url' => 'https://google.com',
                        ],
                        [
                            'item_type' => 'task',
                            'item_name' => 'Test Task',
                            'item_id' => 1,
                        ]
                    ]
                ]
            ]);

        $this->assertDatabaseHas('click_lists', [
            'name' => 'Test Click List',
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);
    }

    /** @test */
    public function it_can_show_a_click_list()
    {
        $clickList = ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        ClickListItem::factory()->create([
            'click_list_id' => $clickList->id,
            'item_type' => 'link',
            'item_name' => 'Test Item',
            'item_url' => 'https://example.com',
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->getJson("/api/click-lists/{$clickList->id}");

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Click list retrieved successfully',
                'data' => [
                    'id' => $clickList->id,
                    'name' => $clickList->name,
                    'items' => [
                        [
                            'item_type' => 'link',
                            'item_name' => 'Test Item',
                            'item_url' => 'https://example.com',
                        ]
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_can_update_a_click_list()
    {
        $clickList = ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        $data = [
            'name' => 'Updated Click List',
            'description' => 'Updated description',
            'is_active' => false,
            'items' => [
                [
                    'item_type' => 'project',
                    'item_name' => 'Updated Project',
                    'item_id' => 1,
                ]
            ]
        ];

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->putJson("/api/click-lists/{$clickList->id}", $data);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Click list updated successfully',
                'data' => [
                    'name' => 'Updated Click List',
                    'description' => 'Updated description',
                    'is_active' => false,
                    'items' => [
                        [
                            'item_type' => 'project',
                            'item_name' => 'Updated Project',
                            'item_id' => 1,
                        ]
                    ]
                ]
            ]);

        $this->assertDatabaseHas('click_lists', [
            'id' => $clickList->id,
            'name' => 'Updated Click List',
            'description' => 'Updated description',
            'is_active' => false,
        ]);
    }

    /** @test */
    public function it_can_delete_a_click_list()
    {
        $clickList = ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->deleteJson("/api/click-lists/{$clickList->id}");

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Click list deleted successfully'
            ]);

        $this->assertSoftDeleted($clickList);
    }

    /** @test */
    public function it_can_get_click_list_items()
    {
        $clickList = ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        ClickListItem::factory()->count(3)->create([
            'click_list_id' => $clickList->id,
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->getJson("/api/click-lists/{$clickList->id}/items");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'item_type',
                        'item_id',
                        'item_name',
                        'item_url',
                        'click_count',
                        'last_clicked_at',
                        'position',
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_can_add_item_to_click_list()
    {
        $clickList = ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        $data = [
            'item_type' => 'client',
            'item_name' => 'Test Client',
            'item_id' => 1,
        ];

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->postJson("/api/click-lists/{$clickList->id}/items", $data);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Item added to click list successfully',
                'data' => [
                    'item_type' => 'client',
                    'item_name' => 'Test Client',
                    'item_id' => 1,
                ]
            ]);

        $this->assertDatabaseHas('click_list_items', [
            'click_list_id' => $clickList->id,
            'item_type' => 'client',
            'item_name' => 'Test Client',
            'item_id' => 1,
        ]);
    }

    /** @test */
    public function it_can_remove_item_from_click_list()
    {
        $clickList = ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        $item = ClickListItem::factory()->create([
            'click_list_id' => $clickList->id,
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->deleteJson("/api/click-lists/{$clickList->id}/items", [
                'item_id' => $item->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Item removed from click list successfully'
            ]);

        $this->assertDatabaseMissing('click_list_items', [
            'id' => $item->id,
        ]);
    }

    /** @test */
    public function it_can_track_click_on_item()
    {
        $clickList = ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
        ]);

        $item = ClickListItem::factory()->create([
            'click_list_id' => $clickList->id,
            'click_count' => 0,
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->postJson("/api/click-lists/{$clickList->id}/track-click", [
                'item_id' => $item->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Click tracked successfully'
            ]);

        $this->assertDatabaseHas('click_list_items', [
            'id' => $item->id,
            'click_count' => 1,
        ]);

        $this->assertDatabaseHas('click_lists', [
            'id' => $clickList->id,
            'click_count' => 1,
        ]);
    }

    /** @test */
    public function it_requires_authentication()
    {
        $response = $this->getJson('/api/click-lists');
        $response->assertStatus(401);
    }

    /** @test */
    public function it_validates_required_fields_on_create()
    {
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->postJson('/api/click-lists', [
                'description' => 'Test description',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    /** @test */
    public function it_validates_item_type_on_create()
    {
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->postJson('/api/click-lists', [
                'name' => 'Test Click List',
                'items' => [
                    [
                        'item_type' => 'invalid_type',
                        'item_name' => 'Test Item',
                    ]
                ]
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.item_type']);
    }

    /** @test */
    public function it_filters_by_active_status()
    {
        ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'is_active' => false,
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->getJson('/api/click-lists?is_active=true');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    /** @test */
    public function it_searches_click_lists()
    {
        ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'name' => 'Test List',
        ]);

        ClickList::factory()->create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'name' => 'Another List',
        ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->token])
            ->getJson('/api/click-lists?search=Test');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}

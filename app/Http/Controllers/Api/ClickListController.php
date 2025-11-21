<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ClickListRequest;
use App\Models\ClickList;
use App\Models\ClickListItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ClickListController extends Controller
{
    /**
     * Display a listing of click lists.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $query = ClickList::with(['user:id,name,email', 'items' => function($query) {
                $query->orderBy('position');
            }]);

            // Filter by company
            $query->where('company_id', $user->company_id);

            // Filter by user if not admin
            if (!$user->isAdmin()) {
                $query->where('user_id', $user->id);
            }

            // Filter by active status
            if ($request->has('is_active') && $request->is_active !== '') {
                $query->where('is_active', $request->is_active === 'true');
            }

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Pagination
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);

            $clickLists = $query->orderBy('created_at', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            $formattedClickLists = $clickLists->getCollection()->map(function ($clickList) {
                return $this->formatClickListData($clickList);
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Click lists retrieved successfully',
                'data' => $formattedClickLists,
                'pagination' => [
                    'total' => $clickLists->total(),
                    'per_page' => $clickLists->perPage(),
                    'current_page' => $clickLists->currentPage(),
                    'last_page' => $clickLists->lastPage(),
                    'from' => $clickLists->firstItem(),
                    'to' => $clickLists->lastItem(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get click lists error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve click lists: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created click list.
     *
     * @param  \App\Http\Requests\Api\ClickListRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(ClickListRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $data = $request->except('items');
            $data['company_id'] = $user->company_id;
            $data['user_id'] = $user->id;

            $clickList = ClickList::create($data);

            // Add items if provided
            if ($request->has('items') && is_array($request->items)) {
                foreach ($request->items as $index => $item) {
                    ClickListItem::create([
                        'click_list_id' => $clickList->id,
                        'item_type' => $item['item_type'] ?? 'link',
                        'item_id' => $item['item_id'] ?? null,
                        'item_name' => $item['item_name'],
                        'item_url' => $item['item_url'] ?? null,
                        'position' => $index + 1,
                    ]);
                }
            }

            DB::commit();

            // Load relationships for response
            $clickList->load(['user:id,name,email', 'items' => function($query) {
                $query->orderBy('position');
            }]);

            return response()->json([
                'status' => 'success',
                'message' => 'Click list created successfully',
                'data' => $this->formatClickListData($clickList)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create click list error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create click list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified click list.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            $clickList = ClickList::with([
                'user:id,name,email',
                'items' => function($query) {
                    $query->orderBy('position');
                }
            ])->findOrFail($id);

            // Check if user has permission to view this click list
            if (!$this->canViewClickList($clickList, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this click list'
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Click list retrieved successfully',
                'data' => $this->formatClickListData($clickList, true)
            ]);

        } catch (\Exception $e) {
            Log::error('Get click list error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve click list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified click list.
     *
     * @param  \App\Http\Requests\Api\ClickListRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(ClickListRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $user = Auth::user();
            $clickList = ClickList::findOrFail($id);

            // Check if user has permission to update this click list
            if (!$this->canEditClickList($clickList, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this click list'
                ], 403);
            }

            $data = $request->except('items');
            $clickList->update($data);

            // Update items if provided
            if ($request->has('items')) {
                // Remove existing items
                ClickListItem::where('click_list_id', $clickList->id)->delete();
                
                // Add new items
                if (is_array($request->items)) {
                    foreach ($request->items as $index => $item) {
                        ClickListItem::create([
                            'click_list_id' => $clickList->id,
                            'item_type' => $item['item_type'] ?? 'link',
                            'item_id' => $item['item_id'] ?? null,
                            'item_name' => $item['item_name'],
                            'item_url' => $item['item_url'] ?? null,
                            'position' => $index + 1,
                        ]);
                    }
                }
            }

            DB::commit();

            // Load relationships for response
            $clickList->load(['user:id,name,email', 'items' => function($query) {
                $query->orderBy('position');
            }]);

            return response()->json([
                'status' => 'success',
                'message' => 'Click list updated successfully',
                'data' => $this->formatClickListData($clickList)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update click list error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update click list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified click list.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $clickList = ClickList::findOrFail($id);

            // Check if user has permission to delete this click list
            if (!$this->canDeleteClickList($clickList, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to delete this click list'
                ], 403);
            }

            $clickList->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Click list deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Delete click list error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete click list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get click list items.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function items($id)
    {
        try {
            $user = Auth::user();
            $clickList = ClickList::findOrFail($id);

            // Check if user has permission to view this click list
            if (!$this->canViewClickList($clickList, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this click list'
                ], 403);
            }

            $items = ClickListItem::where('click_list_id', $id)
                ->orderBy('position')
                ->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Click list items retrieved successfully',
                'data' => $items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'item_type' => $item->item_type,
                        'item_id' => $item->item_id,
                        'item_name' => $item->item_name,
                        'item_url' => $item->item_url,
                        'click_count' => $item->click_count,
                        'last_clicked_at' => $item->last_clicked_at,
                        'position' => $item->position,
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Get click list items error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve click list items: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add item to click list.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function addItem(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $clickList = ClickList::findOrFail($id);

            // Check if user has permission to update this click list
            if (!$this->canEditClickList($clickList, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this click list'
                ], 403);
            }

            $request->validate([
                'item_type' => 'required|string|in:link,task,project,client',
                'item_name' => 'required|string|max:255',
                'item_url' => 'nullable|url',
                'item_id' => 'nullable|integer',
            ]);

            // Get the next position
            $nextPosition = ClickListItem::where('click_list_id', $id)->max('position') + 1;

            $item = ClickListItem::create([
                'click_list_id' => $id,
                'item_type' => $request->item_type,
                'item_id' => $request->item_id,
                'item_name' => $request->item_name,
                'item_url' => $request->item_url,
                'position' => $nextPosition,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Item added to click list successfully',
                'data' => [
                    'id' => $item->id,
                    'item_type' => $item->item_type,
                    'item_id' => $item->item_id,
                    'item_name' => $item->item_name,
                    'item_url' => $item->item_url,
                    'click_count' => $item->click_count,
                    'last_clicked_at' => $item->last_clicked_at,
                    'position' => $item->position,
                ]
            ], 201);

        } catch (\Exception $e) {
            Log::error('Add item to click list error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add item to click list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove item from click list.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeItem(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $clickList = ClickList::findOrFail($id);

            // Check if user has permission to update this click list
            if (!$this->canEditClickList($clickList, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to update this click list'
                ], 403);
            }

            $request->validate([
                'item_id' => 'required|integer|exists:click_list_items,id',
            ]);

            $item = ClickListItem::where('click_list_id', $id)
                ->where('id', $request->item_id)
                ->first();

            if (!$item) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Item not found in this click list'
                ], 404);
            }

            $item->delete();

            // Reorder remaining items
            ClickListItem::where('click_list_id', $id)
                ->where('position', '>', $item->position)
                ->decrement('position');

            return response()->json([
                'status' => 'success',
                'message' => 'Item removed from click list successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Remove item from click list error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove item from click list: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Track click on an item.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function trackClick(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $clickList = ClickList::findOrFail($id);

            // Check if user has permission to view this click list
            if (!$this->canViewClickList($clickList, $user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to view this click list'
                ], 403);
            }

            $request->validate([
                'item_id' => 'required|integer|exists:click_list_items,id',
            ]);

            $item = ClickListItem::where('click_list_id', $id)
                ->where('id', $request->item_id)
                ->first();

            if (!$item) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Item not found in this click list'
                ], 404);
            }

            // Increment click count
            $item->incrementClick();
            $clickList->incrementClick();

            return response()->json([
                'status' => 'success',
                'message' => 'Click tracked successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Track click error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to track click: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if user can view click list.
     *
     * @param \App\Models\ClickList $clickList
     * @param \App\Models\User $user
     * @return bool
     */
    private function canViewClickList($clickList, $user)
    {
        // Admin can view all
        if ($user->isAdmin()) return true;
        
        // User can view their own click lists
        if ($clickList->user_id === $user->id) return true;
        
        // Check if click list is shared (if implemented)
        // if ($clickList->is_shared && $clickList->company_id === $user->company_id) return true;
        
        return false;
    }

    /**
     * Check if user can edit click list.
     *
     * @param \App\Models\ClickList $clickList
     * @param \App\Models\User $user
     * @return bool
     */
    private function canEditClickList($clickList, $user)
    {
        // Only owner can edit (for now)
        return $clickList->user_id === $user->id;
    }

    /**
     * Check if user can delete click list.
     *
     * @param \App\Models\ClickList $clickList
     * @param \App\Models\User $user
     * @return bool
     */
    private function canDeleteClickList($clickList, $user)
    {
        // Only owner can delete (for now)
        return $clickList->user_id === $user->id;
    }

    /**
     * Format click list data for response.
     *
     * @param \App\Models\ClickList $clickList
     * @param bool $detailed
     * @return array
     */
    private function formatClickListData($clickList, $detailed = false)
    {
        $data = [
            'id' => $clickList->id,
            'name' => $clickList->name,
            'description' => $clickList->description,
            'user_id' => $clickList->user_id,
            'user' => $clickList->user ? [
                'id' => $clickList->user->id,
                'name' => $clickList->user->name,
                'email' => $clickList->user->email,
            ] : null,
            'company_id' => $clickList->company_id,
            'is_active' => $clickList->is_active,
            'click_count' => $clickList->click_count,
            'last_clicked_at' => $clickList->last_clicked_at,
            'created_at' => $clickList->created_at,
            'updated_at' => $clickList->updated_at,
        ];

        if ($detailed) {
            $data['items'] = $clickList->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'item_type' => $item->item_type,
                    'item_id' => $item->item_id,
                    'item_name' => $item->item_name,
                    'item_url' => $item->item_url,
                    'click_count' => $item->click_count,
                    'last_clicked_at' => $item->last_clicked_at,
                    'position' => $item->position,
                ];
            });
        } else {
            $data['item_count'] = $clickList->items->count();
            $data['total_item_clicks'] = $clickList->items->sum('click_count');
        }

        return $data;
    }
}

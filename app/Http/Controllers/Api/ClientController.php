<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Client\StoreClientRequest;
use App\Http\Requests\Admin\Client\UpdateClientRequest;
use App\Models\User;
use App\Scopes\ActiveScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = auth()->user();

        if (!$user || !$user->company_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'User must belong to a company to access clients',
            ], 403);
        }

        $query = User::whereHas('clientDetails')
            ->where('users.status', 'active')
            ->whereNull('users.is_client_contact')
            ->where('users.company_id', $user->company_id)
            ->with('clientDetails');

        $clients = $query->orderBy('users.name')->get();

        return response()->json([
            'status' => 'success',
            'data' => $clients,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreClientRequest $request)
    {
        DB::beginTransaction();
        try {
            // Get country ID from ISO code if provided
            $countryId = null;
            if ($request->country) {
                $country = \App\Models\Country::where('iso', strtoupper($request->country))->first();
                $countryId = $country ? $country->id : null;
            }

            // Prepare user data
            $userData = $request->all();
            unset($userData['country']);
            $userData['password'] = Hash::make($request->password);
            $userData['name'] = $request->name;
            $userData['gender'] = $request->gender ?? null;
            $userData['locale'] = $request->locale ?? 'en';
            $userData['country_id'] = $countryId;

            // Set company_id from authenticated user if it exists
            if (auth()->check() && auth()->user()->company_id) {
                $userData['company_id'] = auth()->user()->company_id;
            }

            // Create user
            $user = User::create($userData);

            // Create client details
            $clientDetailsData = $request->all();
            $user->clientDetails()->create($clientDetailsData);

            // Assign client role
            $role = \App\Models\Role::where('name', 'client')->first();
            if ($role) {
                $user->attachRole($role->id);
                $user->assignUserRolePermission($role->id);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Client created successfully',
                'data' => $user->load('clientDetails'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create client: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $client = User::whereHas('clientDetails') // Workaround for missing client_details_id on users table
            ->with('clientDetails')
            ->find($id);

        if (! $client) {
            return response()->json([
                'status' => 'error',
                'message' => 'Client not found',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $client,
        ]);
    }

    /**
     * Display detailed client information with related data.
     *
     * @param  int  $id
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function details($id, Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user || !$user->company_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User must belong to a company to access clients',
                ], 403);
            }

            $client = User::whereHas('clientDetails')
                ->where('users.company_id', $user->company_id)
                ->with(['clientDetails', 'country', 'company'])
                ->find($id);

            if (!$client) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Client not found',
                ], 404);
            }

            $clientData = [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'mobile' => $client->mobile,
                'gender' => $client->gender,
                'salutation' => $client->salutation,
                'locale' => $client->locale,
                'image' => $client->image,
                'image_url' => $client->image_url,
                'status' => $client->status,
                'created_at' => $client->created_at,
                'updated_at' => $client->updated_at,
                'country' => $client->country ? [
                    'id' => $client->country->id,
                    'name' => $client->country->name,
                    'iso' => $client->country->iso,
                    'iso3' => $client->country->iso3 ?? null,
                ] : null,
                'company' => $client->company ? [
                    'id' => $client->company->id,
                    'name' => $client->company->name,
                    'short_code' => $client->company->short_code,
                    'logo_url' => $client->company->logo_url ?? null,
                ] : null,
                'client_details' => $client->clientDetails ? [
                    'id' => $client->clientDetails->id,
                    'user_id' => $client->clientDetails->user_id,
                    'company_name' => $client->clientDetails->company_name,
                    'address' => $client->clientDetails->address,
                    'shipping_address' => $client->clientDetails->shipping_address,
                    'postal_code' => $client->clientDetails->postal_code,
                    'state' => $client->clientDetails->state,
                    'city' => $client->clientDetails->city,
                    'office' => $client->clientDetails->office,
                    'website' => $client->clientDetails->website,
                    'note' => $client->clientDetails->note,
                    'linkedin' => $client->clientDetails->linkedin,
                    'facebook' => $client->clientDetails->facebook,
                    'twitter' => $client->clientDetails->twitter,
                    'skype' => $client->clientDetails->skype,
                    'gst_number' => $client->clientDetails->gst_number,
                    'category_id' => $client->clientDetails->category_id,
                    'sub_category_id' => $client->clientDetails->sub_category_id,
                    'company_logo' => $client->clientDetails->company_logo,
                    'image_url' => $client->clientDetails->image_url,
                    'electronic_address' => $client->clientDetails->electronic_address ?? null,
                    'electronic_address_scheme' => $client->clientDetails->electronic_address_scheme ?? null,
                    'created_at' => $client->clientDetails->created_at,
                    'updated_at' => $client->clientDetails->updated_at,
                ] : null,
                'statistics' => [
                    'total_projects' => \App\Models\Project::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->count(),
                    'active_projects' => \App\Models\Project::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->whereIn('status', ['active', 'on_hold'])
                        ->count(),
                    'total_invoices' => \App\Models\Invoice::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->count(),
                    'pending_invoices' => \App\Models\Invoice::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->where('status', 'draft')
                        ->count(),
                    'total_estimates' => \App\Models\Estimate::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->count(),
                    'total_tasks' => \App\Models\Task::whereHas('project', function ($query) use ($id, $user) {
                        $query->where('client_id', $id)
                            ->where('company_id', $user->company_id);
                    })->count(),
                    'completed_tasks' => \App\Models\Task::whereHas('project', function ($query) use ($id, $user) {
                        $query->where('client_id', $id)
                            ->where('company_id', $user->company_id);
                    })->where('status', 'completed')->count(),
                    'total_contracts' => \App\Models\Contract::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->count(),
                    'active_contracts' => \App\Models\Contract::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->whereIn('status', ['active', 'pending'])
                        ->count(),
                ],
                'recent_activity' => [
                    'last_login' => $client->last_login,
                    'last_project_assignment' => \App\Models\ProjectMember::whereHas('project', function ($query) use ($id, $user) {
                        $query->where('client_id', $id)
                            ->where('company_id', $user->company_id);
                    })->latest('updated_at')->value('updated_at'),
                    'last_invoice_sent' => \App\Models\Invoice::where('client_id', $id)
                        ->where('company_id', $user->company_id)
                        ->latest('created_at')
                        ->value('created_at'),
                ],
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Client details retrieved successfully',
                'data' => $clientData,
            ]);

        } catch (\Exception $e) {
            Log::error('Get client details error: '.$e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve client details: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateClientRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $user = User::withoutGlobalScope(ActiveScope::class)->findOrFail($id);

            // Get country ID from ISO code if provided
            $countryId = null;
            if ($request->country) {
                $country = \App\Models\Country::where('iso', strtoupper($request->country))->first();
                $countryId = $country ? $country->id : null;
            }

            // Prepare user data
            $userData = $request->all();
            unset($userData['password']);
            unset($userData['country']);

            if ($request->password != '') {
                $userData['password'] = Hash::make($request->password);
            }

            $userData['country_id'] = $countryId;

            // Set company_id from authenticated user if it exists
            if (auth()->check() && auth()->user()->company_id) {
                $userData['company_id'] = auth()->user()->company_id;
            }

            $user->update($userData);

            // Update client details
            if ($user->clientDetails) {
                $fields = $request->only($user->clientDetails->getFillable());
                $user->clientDetails->fill($fields);
                $user->clientDetails->save();
            } else {
                $user->clientDetails()->create($userData);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Client updated successfully',
                'data' => $user->load('clientDetails'),
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update client: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $user = User::whereHas('clientDetails')
                ->find($id);

            if (! $user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Client not found',
                ], 404);
            }

            $user->clientDetails->delete();
            $user->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Client deleted successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete client: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all clients as a simple list for dropdowns/autocomplete.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function fetch(Request $request)
    {
        try {
            $user = auth()->user();
            if (! $user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not authenticated',
                ], 401);
            }

            if (!$user->company_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User must belong to a company to access clients',
                ], 403);
            }

            $query = User::whereHas('clientDetails')
                ->where('users.status', 'active')
                ->whereNull('users.is_client_contact')
                ->where('users.company_id', $user->company_id)
                ->with('clientDetails');

            // Search functionality
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('client_details.company_name', 'like', "%{$search}%");
                });
            }

            // Order by name
            $clients = $query->orderBy('users.name')->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Clients retrieved successfully',
                'data' => $clients->map(function ($client) {
                    return [
                        'id' => $client->id,
                        'name' => $client->name,
                        'email' => $client->email,
                        'company_name' => $client->clientDetails->company_name ?? null,
                        'mobile' => $client->mobile,
                        'image' => $client->image,
                        'image_url' => $client->image_url,
                    ];
                }),
            ]);

        } catch (\Exception $e) {
            Log::error('Get clients fetch error: '.$e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve clients: '.$e->getMessage(),
            ], 500);
        }
    }
}

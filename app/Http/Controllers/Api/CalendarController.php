<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Calendar;
use App\Models\CalendarEvent;
use App\Models\User;
use App\Services\OutlookCalendarSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CalendarController extends Controller
{
    /**
     * Get all calendars for the authenticated user
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            $calendars = Calendar::where('company_id', $user->company_id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->orWhere('is_public', true);
                })
                ->with('user:id,name,email', 'creator:id,name,email')
                ->orderBy('is_default', 'desc')
                ->orderBy('created_at', 'desc')
                ->paginate($request->input('per_page', 15));

            $formattedCalendars = $calendars->getCollection()->map(function ($calendar) {
                return $this->formatCalendarData($calendar);
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Calendars retrieved successfully',
                'data' => $formattedCalendars,
                'pagination' => [
                    'total' => $calendars->total(),
                    'per_page' => $calendars->perPage(),
                    'current_page' => $calendars->currentPage(),
                    'last_page' => $calendars->lastPage(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get calendars error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve calendars'
            ], 500);
        }
    }

    /**
     * Create a new calendar
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->company_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User must be part of a company'
                ], 403);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'color' => 'nullable|string|regex:/^#[0-9A-F]{6}$/i',
                'is_public' => 'nullable|boolean'
            ]);

            $calendar = Calendar::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'color' => $validated['color'] ?? '#007BFF',
                'is_public' => $validated['is_public'] ?? false,
                'is_default' => false,
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'created_by' => $user->id
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Calendar created successfully',
                'data' => $this->formatCalendarData($calendar)
            ], 201);
        } catch (\Exception $e) {
            Log::error('Create calendar error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create calendar'
            ], 500);
        }
    }

    /**
     * Get specific calendar details
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = Auth::user();

            $calendar = Calendar::where('company_id', $user->company_id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->orWhere('is_public', true);
                })
                ->with([
                    'user:id,name,email',
                    'creator:id,name,email',
                    'events' => function ($q) {
                        $q->where('status', 'active')->orderBy('start_date', 'asc');
                    }
                ])
                ->find($id);

            if (!$calendar) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Calendar not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Calendar retrieved successfully',
                'data' => $this->formatCalendarDetailsData($calendar)
            ]);
        } catch (\Exception $e) {
            Log::error('Get calendar error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve calendar'
            ], 500);
        }
    }

    /**
     * Update calendar
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $user = Auth::user();

            $calendar = Calendar::where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->find($id);

            if (!$calendar) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Calendar not found'
                ], 404);
            }

            $validated = $request->validate([
                'name' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'color' => 'nullable|string|regex:/^#[0-9A-F]{6}$/i',
                'is_public' => 'nullable|boolean',
                'is_default' => 'nullable|boolean'
            ]);

            $calendar->update([
                'name' => $validated['name'] ?? $calendar->name,
                'description' => $validated['description'] ?? $calendar->description,
                'color' => $validated['color'] ?? $calendar->color,
                'is_public' => $validated['is_public'] ?? $calendar->is_public,
                'is_default' => $validated['is_default'] ?? $calendar->is_default,
                'updated_by' => $user->id
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Calendar updated successfully',
                'data' => $this->formatCalendarData($calendar)
            ]);
        } catch (\Exception $e) {
            Log::error('Update calendar error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update calendar'
            ], 500);
        }
    }

    /**
     * Delete calendar
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();

            $calendar = Calendar::where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->find($id);

            if (!$calendar) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Calendar not found'
                ], 404);
            }

            $calendar->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Calendar deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Delete calendar error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete calendar'
            ], 500);
        }
    }

    /**
     * Get events for a calendar within date range
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function events(Request $request, $id)
    {
        try {
            $user = Auth::user();

            $calendar = Calendar::where('company_id', $user->company_id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->orWhere('is_public', true);
                })
                ->find($id);

            if (!$calendar) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Calendar not found'
                ], 404);
            }

            $query = CalendarEvent::where('calendar_id', $id)
                ->where('status', 'active');

            if ($request->has('start_date') && $request->start_date) {
                $query->where('start_date', '>=', $request->start_date);
            }

            if ($request->has('end_date') && $request->end_date) {
                $query->where('end_date', '<=', $request->end_date);
            }

            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('location', 'like', "%{$search}%");
                });
            }

            $events = $query->with([
                'user:id,name,email',
                'project:id,project_name',
                'task:id,heading',
                'attendees:id,name,email'
            ])
            ->orderBy('start_date', 'asc')
            ->paginate($request->input('per_page', 50));

            $formattedEvents = $events->getCollection()->map(function ($event) {
                return $this->formatEventData($event);
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Events retrieved successfully',
                'data' => $formattedEvents,
                'pagination' => [
                    'total' => $events->total(),
                    'per_page' => $events->perPage(),
                    'current_page' => $events->currentPage(),
                    'last_page' => $events->lastPage(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get events error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve events'
            ], 500);
        }
    }

    /**
     * Create a new event
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createEvent(Request $request)
    {
        try {
            $user = Auth::user();

            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'calendar_id' => 'required|exists:calendars,id',
                'start_date' => 'required|date_format:Y-m-d H:i:s',
                'end_date' => 'nullable|date_format:Y-m-d H:i:s',
                'start_time' => 'nullable|date_format:H:i',
                'end_time' => 'nullable|date_format:H:i',
                'location' => 'nullable|string|max:255',
                'color' => 'nullable|string|regex:/^#[0-9A-F]{6}$/i',
                'is_all_day' => 'nullable|boolean',
                'is_recurring' => 'nullable|boolean',
                'recurrence_pattern' => 'nullable|string|in:daily,weekly,monthly,yearly',
                'recurrence_end_date' => 'nullable|date_format:Y-m-d',
                'event_type' => 'nullable|string|in:meeting,deadline,reminder,birthday,task',
                'reminder_before' => 'nullable|integer|min:0',
                'reminder_unit' => 'nullable|string|in:minutes,hours,days',
                'project_id' => 'nullable|exists:projects,id',
                'task_id' => 'nullable|exists:tasks,id',
                'attendees' => 'nullable|array',
                'attendees.*' => 'exists:users,id'
            ]);

            $calendar = Calendar::where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->find($validated['calendar_id']);

            if (!$calendar) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Calendar not found'
                ], 404);
            }

            $event = CalendarEvent::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'calendar_id' => $validated['calendar_id'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? $validated['start_date'],
                'start_time' => $validated['start_time'] ?? '00:00',
                'end_time' => $validated['end_time'] ?? '23:59',
                'location' => $validated['location'] ?? null,
                'color' => $validated['color'] ?? '#007BFF',
                'is_all_day' => $validated['is_all_day'] ?? false,
                'is_recurring' => $validated['is_recurring'] ?? false,
                'recurrence_pattern' => $validated['recurrence_pattern'] ?? null,
                'recurrence_end_date' => $validated['recurrence_end_date'] ?? null,
                'event_type' => $validated['event_type'] ?? 'reminder',
                'reminder_before' => $validated['reminder_before'] ?? 15,
                'reminder_unit' => $validated['reminder_unit'] ?? 'minutes',
                'project_id' => $validated['project_id'] ?? null,
                'task_id' => $validated['task_id'] ?? null,
                'user_id' => $user->id,
                'status' => 'active',
                'created_by' => $user->id,
                'sync_status' => 'pending',
                'is_synced_to_outlook' => false
            ]);

            if ($request->has('attendees') && is_array($request->attendees)) {
                $event->attendees()->attach($request->attendees, ['status' => 'pending', 'reminder_sent' => false]);
            }

            $event->load('attendees');

            $outlookService = new OutlookCalendarSyncService();
            $syncValidation = $outlookService->validateOutlookAccess($user);

            if ($syncValidation['success'] && $outlookService->checkModuleSync($user->company, 'event')) {
                try {
                    $syncResult = $outlookService->syncEventToOutlook($event);
                    if (!$syncResult['success']) {
                        Log::warning('Outlook sync failed during event creation', ['error' => $syncResult['error']]);
                    }
                } catch (\Exception $e) {
                    Log::error('Outlook sync exception: ' . $e->getMessage());
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Event created successfully',
                'data' => $this->formatEventData($event),
                'sync_status' => [
                    'is_synced' => $event->is_synced_to_outlook,
                    'status' => $event->sync_status,
                    'outlook_id' => $event->outlook_event_id
                ]
            ], 201);
        } catch (\Exception $e) {
            Log::error('Create event error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create event'
            ], 500);
        }
    }

    /**
     * Get event details
     *
     * @param  int  $eventId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEvent($eventId)
    {
        try {
            $user = Auth::user();

            $event = CalendarEvent::whereHas('calendar', function ($q) use ($user) {
                $q->where('company_id', $user->company_id)
                  ->where(function ($q2) use ($user) {
                      $q2->where('user_id', $user->id)
                        ->orWhere('is_public', true);
                  });
            })
            ->with([
                'calendar:id,name,color',
                'user:id,name,email',
                'project:id,project_name',
                'task:id,heading',
                'attendees:id,name,email'
            ])
            ->find($eventId);

            if (!$event) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Event not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Event retrieved successfully',
                'data' => $this->formatEventData($event)
            ]);
        } catch (\Exception $e) {
            Log::error('Get event error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve event'
            ], 500);
        }
    }

    /**
     * Update event
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $eventId
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateEvent(Request $request, $eventId)
    {
        try {
            $user = Auth::user();

            $event = CalendarEvent::whereHas('calendar', function ($q) use ($user) {
                $q->where('company_id', $user->company_id)
                  ->where('user_id', $user->id);
            })->find($eventId);

            if (!$event) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Event not found'
                ], 404);
            }

            $validated = $request->validate([
                'title' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'start_date' => 'nullable|date_format:Y-m-d H:i:s',
                'end_date' => 'nullable|date_format:Y-m-d H:i:s',
                'location' => 'nullable|string|max:255',
                'color' => 'nullable|string|regex:/^#[0-9A-F]{6}$/i',
                'is_all_day' => 'nullable|boolean',
                'is_recurring' => 'nullable|boolean',
                'event_type' => 'nullable|string|in:meeting,deadline,reminder,birthday,task',
                'status' => 'nullable|string|in:active,cancelled,completed',
                'attendees' => 'nullable|array',
                'attendees.*' => 'exists:users,id'
            ]);

            $event->update([
                'title' => $validated['title'] ?? $event->title,
                'description' => $validated['description'] ?? $event->description,
                'start_date' => $validated['start_date'] ?? $event->start_date,
                'end_date' => $validated['end_date'] ?? $event->end_date,
                'location' => $validated['location'] ?? $event->location,
                'color' => $validated['color'] ?? $event->color,
                'is_all_day' => $validated['is_all_day'] ?? $event->is_all_day,
                'is_recurring' => $validated['is_recurring'] ?? $event->is_recurring,
                'event_type' => $validated['event_type'] ?? $event->event_type,
                'status' => $validated['status'] ?? $event->status,
                'updated_by' => $user->id,
                'sync_status' => 'pending',
                'is_synced_to_outlook' => false
            ]);

            if ($request->has('attendees') && is_array($request->attendees)) {
                $event->attendees()->sync($request->attendees);
            }

            $event->load('attendees');

            $outlookService = new OutlookCalendarSyncService();
            $syncValidation = $outlookService->validateOutlookAccess($user);

            if ($syncValidation['success'] && $outlookService->checkModuleSync($user->company, 'event')) {
                try {
                    if ($event->outlook_event_id) {
                        $syncResult = $outlookService->updateEventInOutlook($event);
                    } else {
                        $syncResult = $outlookService->syncEventToOutlook($event);
                    }
                    if (!$syncResult['success']) {
                        Log::warning('Outlook sync failed during update', ['error' => $syncResult['error']]);
                    }
                } catch (\Exception $e) {
                    Log::error('Outlook sync exception during update: ' . $e->getMessage());
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Event updated successfully',
                'data' => $this->formatEventData($event),
                'sync_status' => [
                    'is_synced' => $event->is_synced_to_outlook,
                    'status' => $event->sync_status,
                    'outlook_id' => $event->outlook_event_id
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Update event error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update event'
            ], 500);
        }
    }

    /**
     * Delete event
     *
     * @param  int  $eventId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteEvent($eventId)
    {
        try {
            $user = Auth::user();

            $event = CalendarEvent::whereHas('calendar', function ($q) use ($user) {
                $q->where('company_id', $user->company_id)
                  ->where('user_id', $user->id);
            })->find($eventId);

            if (!$event) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Event not found'
                ], 404);
            }

            $outlookEventId = $event->outlook_event_id;

            $outlookService = new OutlookCalendarSyncService();
            $syncValidation = $outlookService->validateOutlookAccess($user);

            if ($syncValidation['success'] && $outlookService->checkModuleSync($user->company, 'event')) {
                try {
                    if ($outlookEventId) {
                        $syncResult = $outlookService->deleteEventFromOutlook($event);
                        if (!$syncResult['success']) {
                            Log::warning('Failed to delete from Outlook', ['error' => $syncResult['error']]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Outlook delete sync exception: ' . $e->getMessage());
                }
            }

            $event->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Event deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Delete event error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete event'
            ], 500);
        }
    }

    /**
     * Get upcoming events
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upcomingEvents(Request $request)
    {
        try {
            $user = Auth::user();

            $daysAhead = $request->input('days', 30);
            $endDate = now()->addDays($daysAhead);

            $events = CalendarEvent::whereHas('calendar', function ($q) use ($user) {
                $q->where('company_id', $user->company_id)
                  ->where(function ($q2) use ($user) {
                      $q2->where('user_id', $user->id)
                        ->orWhere('is_public', true);
                  });
            })
            ->where('start_date', '>=', now())
            ->where('start_date', '<=', $endDate)
            ->where('status', 'active')
            ->with([
                'calendar:id,name,color',
                'user:id,name,email',
                'attendees:id,name,email'
            ])
            ->orderBy('start_date', 'asc')
            ->paginate($request->input('per_page', 20));

            $formattedEvents = $events->getCollection()->map(function ($event) {
                return $this->formatEventData($event);
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Upcoming events retrieved successfully',
                'data' => $formattedEvents,
                'pagination' => [
                    'total' => $events->total(),
                    'per_page' => $events->perPage(),
                    'current_page' => $events->currentPage(),
                    'last_page' => $events->lastPage(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get upcoming events error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve upcoming events'
            ], 500);
        }
    }

    /**
     * Get event sync status
     *
     * @param  int  $eventId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEventSyncStatus($eventId)
    {
        try {
            $user = Auth::user();

            $event = CalendarEvent::whereHas('calendar', function ($q) use ($user) {
                $q->where('company_id', $user->company_id)
                  ->where(function ($q2) use ($user) {
                      $q2->where('user_id', $user->id)
                        ->orWhere('is_public', true);
                  });
            })->find($eventId);

            if (!$event) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Event not found'
                ], 404);
            }

            $outlookService = new OutlookCalendarSyncService();
            $syncStatus = $outlookService->getOutlookEventStatus($event);

            return response()->json([
                'status' => 'success',
                'message' => 'Sync status retrieved',
                'data' => $syncStatus
            ]);
        } catch (\Exception $e) {
            Log::error('Get sync status error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve sync status'
            ], 500);
        }
    }

    /**
     * Format calendar data for response
     *
     * @param  \App\Models\Calendar  $calendar
     * @return array
     */
    private function formatCalendarData($calendar)
    {
        return [
            'id' => $calendar->id,
            'name' => $calendar->name,
            'description' => $calendar->description,
            'color' => $calendar->color,
            'is_public' => $calendar->is_public,
            'is_default' => $calendar->is_default,
            'user' => [
                'id' => $calendar->user?->id,
                'name' => $calendar->user?->name,
                'email' => $calendar->user?->email
            ],
            'created_by' => [
                'id' => $calendar->creator?->id,
                'name' => $calendar->creator?->name
            ],
            'created_at' => $calendar->created_at,
            'updated_at' => $calendar->updated_at
        ];
    }

    /**
     * Format calendar details data
     *
     * @param  \App\Models\Calendar  $calendar
     * @return array
     */
    private function formatCalendarDetailsData($calendar)
    {
        return [
            'id' => $calendar->id,
            'name' => $calendar->name,
            'description' => $calendar->description,
            'color' => $calendar->color,
            'is_public' => $calendar->is_public,
            'is_default' => $calendar->is_default,
            'user' => [
                'id' => $calendar->user?->id,
                'name' => $calendar->user?->name,
                'email' => $calendar->user?->email
            ],
            'events_count' => $calendar->events->count(),
            'upcoming_events_count' => $calendar->events->filter(function ($event) {
                return $event->start_date >= now();
            })->count(),
            'events' => $calendar->events->map(function ($event) {
                return $this->formatEventData($event);
            }),
            'created_at' => $calendar->created_at,
            'updated_at' => $calendar->updated_at
        ];
    }

    /**
     * Format event data for response
     *
     * @param  \App\Models\CalendarEvent  $event
     * @return array
     */
    private function formatEventData($event)
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'start_date' => $event->start_date,
            'end_date' => $event->end_date,
            'start_time' => $event->start_time,
            'end_time' => $event->end_time,
            'location' => $event->location,
            'color' => $event->color,
            'is_all_day' => $event->is_all_day,
            'is_recurring' => $event->is_recurring,
            'recurrence_pattern' => $event->recurrence_pattern,
            'event_type' => $event->event_type,
            'status' => $event->status,
            'reminder_before' => $event->reminder_before,
            'reminder_unit' => $event->reminder_unit,
            'calendar' => [
                'id' => $event->calendar?->id,
                'name' => $event->calendar?->name,
                'color' => $event->calendar?->color
            ],
            'user' => [
                'id' => $event->user?->id,
                'name' => $event->user?->name,
                'email' => $event->user?->email
            ],
            'project' => $event->project ? [
                'id' => $event->project->id,
                'name' => $event->project->project_name
            ] : null,
            'task' => $event->task ? [
                'id' => $event->task->id,
                'title' => $event->task->heading
            ] : null,
            'attendees' => $event->attendees->map(function ($attendee) {
                return [
                    'id' => $attendee->id,
                    'name' => $attendee->name,
                    'email' => $attendee->email,
                    'status' => $attendee->pivot?->status ?? 'pending'
                ];
            }),
            'created_at' => $event->created_at,
            'updated_at' => $event->updated_at
        ];
    }
}

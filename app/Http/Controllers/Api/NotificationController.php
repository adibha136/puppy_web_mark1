<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Notifications\Notification;

class NotificationController extends Controller
{
    /**
     * Get all notifications for the authenticated user
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $perPage = $request->get('per_page', 20);
            $type = $request->get('type', 'unread'); // 'all', 'read', 'unread' - default to unread
            $recent = $request->get('recent', false); // Show only recent 6 unread (like web app)

            $query = $user->notifications();

            if ($type === 'unread') {
                $query->whereNull('read_at');
            } elseif ($type === 'read') {
                $query->whereNotNull('read_at');
            }

            if ($recent) {
                $notifications = $query->orderBy('created_at', 'desc')
                    ->limit(6)
                    ->get();
                
                return response()->json([
                    'status' => 'success',
                    'message' => 'Unread notifications retrieved successfully',
                    'data' => $notifications->map(function ($notification) {
                        return $this->formatNotification($notification);
                    }),
                ]);
            }

            $notifications = $query->orderBy('created_at', 'desc')
                ->paginate($perPage);

            return response()->json([
                'status' => 'success',
                'message' => 'Notifications retrieved successfully',
                'data' => $notifications->map(function ($notification) {
                    return $this->formatNotification($notification);
                }),
                'pagination' => [
                    'total' => $notifications->total(),
                    'per_page' => $notifications->perPage(),
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                    'from' => $notifications->firstItem(),
                    'to' => $notifications->lastItem(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve notifications',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get unread notifications count
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function unreadCount()
    {
        try {
            $user = Auth::user();
            $count = $user->unreadNotifications->count();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'unread_count' => $count,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve unread count',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark a single notification as read
     * 
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsRead($id)
    {
        try {
            $user = Auth::user();
            $notification = $user->notifications()->find($id);

            if (!$notification) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Notification not found',
                ], 404);
            }

            $notification->markAsRead();

            return response()->json([
                'status' => 'success',
                'message' => 'Notification marked as read',
                'data' => $this->formatNotification($notification->fresh()),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark notification as read',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark all notifications as read
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAllAsRead()
    {
        try {
            $user = Auth::user();
            $count = $user->unreadNotifications()->update(['read_at' => now()]);

            return response()->json([
                'status' => 'success',
                'message' => 'All notifications marked as read',
                'data' => [
                    'marked_count' => $count,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark all notifications as read',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a single notification
     * 
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $notification = $user->notifications()->find($id);

            if (!$notification) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Notification not found',
                ], 404);
            }

            $notification->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Notification deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete notification',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete all notifications
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroyAll()
    {
        try {
            $user = Auth::user();
            $count = $user->notifications()->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'All notifications deleted successfully',
                'data' => [
                    'deleted_count' => $count,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete notifications',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get notification detail by ID
     * 
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            $notification = $user->notifications()->find($id);

            if (!$notification) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Notification not found',
                ], 404);
            }

            if (!$notification->read_at) {
                $notification->markAsRead();
            }

            return response()->json([
                'status' => 'success',
                'data' => $this->formatNotification($notification->fresh()),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve notification',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Format notification for API response
     * 
     * @param \Illuminate\Notifications\DatabaseNotification $notification
     * @return array
     */
    private function formatNotification($notification)
    {
        $data = is_array($notification->data) ? $notification->data : json_decode($notification->data, true);
        $data = is_array($data) ? $data : [];

        $notificationType = class_basename($notification->type);
        $title = $this->getNotificationTitle($notificationType, $data);
        $message = $data['message'] ?? $data['description'] ?? $data['content'] ?? $data['heading'] ?? '';
        $url = $data['url'] ?? $data['action_url'] ?? '';

        return [
            'id' => $notification->id,
            'type' => $this->getNotificationTypeKey($notificationType),
            'type_label' => $title,
            'title' => $title,
            'message' => $message,
            'url' => $url,
            'avatar' => $data['avatar'] ?? $data['image'] ?? '',
            'action_text' => $data['action_text'] ?? 'View',
            'action_url' => $url,
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at,
            'created_at' => $notification->created_at->toIso8601String(),
            'time_ago' => $notification->created_at->diffForHumans(),
            'raw_data' => $data,
        ];
    }

    /**
     * Get notification type key (snake_case)
     * 
     * @param string $className
     * @return string
     */
    private function getNotificationTypeKey($className)
    {
        return \Illuminate\Support\Str::snake($className);
    }

    /**
     * Get human-readable notification title
     * 
     * @param string $className
     * @param array $data
     * @return string
     */
    private function getNotificationTitle($className, $data = [])
    {
        $titles = [
            'TaskUpdated' => 'Task updated',
            'TaskCompleted' => 'Task marked as complete',
            'TaskAssignee' => 'Task assigned',
            'SubTaskCompleted' => 'Sub-task completed',
            'SubTaskCreated' => 'Sub-task created',
            'TaskComment' => 'New comment on task',
            'TaskNote' => 'New note on task',
            'TaskMention' => 'You have been mentioned in task',
            'NewTask' => 'New task created',
            'NewProject' => 'New project created',
            'NewLead' => 'New lead created',
            'LeaveApplication' => 'Leave application received',
            'LeaveStatusApprove' => 'Leave approved',
            'LeaveStatusReject' => 'Leave rejected',
            'NewChat' => 'New message',
            'NewDiscussion' => 'New discussion',
            'NewDiscussionReply' => 'New discussion reply',
            'NewNotice' => 'New notice',
            'NewTicket' => 'New ticket created',
            'NewEstimate' => 'New estimate received',
            'InvoicePaymentReceived' => 'Invoice payment received',
            'NewInvoice' => 'New invoice created',
            'EventInvite' => 'Event invitation',
            'EventReminder' => 'Event reminder',
            'NewCreditNote' => 'New credit note',
            'NewExpenseAdmin' => 'New expense submitted',
            'NewContract' => 'New contract',
            'ContractSigned' => 'Contract signed',
            'ProposalSigned' => 'Proposal signed',
            'BirthdayReminder' => 'Birthday reminder',
            'AttendanceReminder' => 'Attendance reminder',
        ];

        return $titles[$className] ?? ucwords(\Illuminate\Support\Str::snake($className, ' '));
    }
}

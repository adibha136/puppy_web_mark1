<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLeaveRequest;
use App\Models\Leave;
use App\Models\LeaveFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CreateLeaveController extends Controller
{
    /**
     * Store a newly created leave request with simplified fields.
     */
    public function store(StoreLeaveRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $user = Auth::user();
            $data = $request->validated();

            $leave = Leave::create([
                'user_id' => $user->id,
                'leave_type_id' => $data['leave_type_id'],
                'duration' => $data['duration'],
                'leave_date' => $data['leave_date'],
                'reason' => $data['reason'],
                'half_day_type' => $data['half_day_type'] ?? null,
                'count' => $data['count'] ?? 1,
                'paid' => $data['paid'] ?? true,
                'status' => 'pending',
                'company_id' => $user->company_id,
                'unique_id' => Str::random(16),
            ]);

            if ($request->hasFile('files')) {
                $this->storeLeaveFiles($request, $leave, $user);
            }

            $leave->load(['user', 'type', 'files']);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Leave request submitted successfully',
                'data' => $this->formatLeaveData($leave),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Create leave error: '.$e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create leave request: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store files for a leave request (internal use).
     *
     * @param  \App\Models\User  $user
     */
    private function storeLeaveFiles(Request $request, Leave $leave, $user): void
    {
        if (! $request->hasFile('files')) {
            return;
        }

        $basePath = LeaveFile::FILE_PATH.'/'.$leave->id;

        foreach ($request->file('files') as $file) {
            $filename = $file->getClientOriginalName();
            $hashname = Str::random(20).'_'.$filename;
            $path = $file->storeAs($basePath, $hashname, 'local');

            LeaveFile::create([
                'leave_id' => $leave->id,
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'filename' => $filename,
                'hashname' => $hashname,
                'size' => $file->getSize(),
                'added_by' => $user->id,
            ]);
        }
    }

    /**
     * Upload files for a leave request via API endpoint.
     *
     * @param  int  $id
     */
    public function uploadFiles(Request $request, $id): JsonResponse
    {
        try {
            $leave = Leave::findOrFail($id);
            $user = Auth::user();

            if ($leave->user_id !== $user->id && ! $user->hasPermissionTo('manage_leaves')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized to upload files to this leave',
                ], 403);
            }

            $request->validate([
                'files' => 'required|array',
                'files.*' => 'file|max:10240',
            ]);

            if (! $request->hasFile('files')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No files provided',
                ], 422);
            }

            $uploadedFiles = [];
            $basePath = LeaveFile::FILE_PATH.'/'.$leave->id;

            foreach ($request->file('files') as $file) {
                $filename = $file->getClientOriginalName();
                $hashname = Str::random(20).'_'.$filename;
                $path = $file->storeAs($basePath, $hashname, 'local');

                $leaveFile = LeaveFile::create([
                    'leave_id' => $leave->id,
                    'user_id' => $user->id,
                    'company_id' => $user->company_id,
                    'filename' => $filename,
                    'hashname' => $hashname,
                    'size' => $file->getSize(),
                    'added_by' => $user->id,
                ]);

                $uploadedFiles[] = [
                    'id' => $leaveFile->id,
                    'file_name' => $leaveFile->filename,
                    'file_size' => $leaveFile->size,
                    'file_url' => $leaveFile->file_url,
                    'created_at' => $leaveFile->created_at,
                ];
            }

            return response()->json([
                'status' => 'success',
                'message' => count($uploadedFiles).' file(s) uploaded successfully',
                'data' => $uploadedFiles,
            ], 200);

        } catch (\Exception $e) {
            Log::error('Upload leave files error: '.$e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to upload files: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a file from a leave request.
     */
    public function deleteFile(Request $request, $leaveId, $fileId): JsonResponse
    {
        try {
            $leave = Leave::findOrFail($leaveId);
            $user = Auth::user();

            if ($leave->user_id !== $user->id && ! $user->hasPermissionTo('manage_leaves')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized to delete files from this leave',
                ], 403);
            }

            $file = LeaveFile::where('leave_id', $leaveId)->findOrFail($fileId);

            if ($file->hashname) {
                $filePath = LeaveFile::FILE_PATH.'/'.$leave->id.'/'.$file->hashname;
                if (\Storage::disk('local')->exists($filePath)) {
                    \Storage::disk('local')->delete($filePath);
                }
            }

            $file->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'File deleted successfully',
            ], 200);

        } catch (\Exception $e) {
            Log::error('Delete leave file error: '.$e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete file: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Format leave data for response.
     *
     * @param  \App\Models\Leave  $leave
     * @return array
     */
    private function formatLeaveData($leave)
    {
        return [
            'id' => $leave->id,
            'user_id' => $leave->user_id,
            'leave_type_id' => $leave->leave_type_id,
            'duration' => $leave->duration,
            'leave_date' => $leave->leave_date ? $leave->leave_date->format('Y-m-d') : null,
            'reason' => $leave->reason,
            'status' => $leave->status,
            'half_day_type' => $leave->half_day_type,
            'count' => $leave->count,
            'paid' => $leave->paid,
            'created_at' => $leave->created_at,
            'updated_at' => $leave->updated_at,
            'user' => $leave->user ? [
                'id' => $leave->user->id,
                'name' => $leave->user->name,
                'email' => $leave->user->email,
            ] : null,
            'type' => $leave->type ? [
                'id' => $leave->type->id,
                'type_name' => $leave->type->type_name,
                'days' => $leave->type->days,
            ] : null,
            'files' => $leave->files ? collect($leave->files)->map(function ($file) {
                return [
                    'id' => $file->id,
                    'file_name' => $file->filename,
                    'file_size' => $file->size,
                    'file_url' => $file->file_url,
                    'created_at' => $file->created_at,
                ];
            })->values()->all() : [],
        ];
    }
}

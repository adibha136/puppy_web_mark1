@extends('layouts.app')

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-white border-0 d-flex justify-content-between pt-4">
                    <h4 class="f-18 f-w-500 mb-0">
                        <i class="fa {{ $pageIcon }}"></i> {{ $pageTitle }}
                    </h4>
                </div>
                <div class="card-body">
                    @if($error)
                        <div class="alert alert-danger" role="alert">
                            <strong>Error:</strong> {{ $error }}
                        </div>
                    @else
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <a href="{{ route('microsoft-todo.show', $listId) }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-arrow-left"></i> {{ __('app.menu.backToTasks') }}
                                </a>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="card-title">{{ $task['title'] ?? 'Untitled' }}</h4>
                                        
                                        <div class="mt-3">
                                            <label class="font-weight-bold">Status:</label>
                                            <div class="mb-2">
                                                @if($task['status'] === 'completed')
                                                    <span class="badge badge-success badge-lg">{{ __('app.completed') }}</span>
                                                @elseif($task['status'] === 'notStarted')
                                                    <span class="badge badge-secondary badge-lg">{{ __('app.notStarted') }}</span>
                                                @else
                                                    <span class="badge badge-warning badge-lg">{{ $task['status'] }}</span>
                                                @endif
                                            </div>
                                            <div class="btn-group btn-group-sm" role="group">
                                                @if($task['status'] !== 'completed')
                                                    <form action="{{ route('microsoft-todo.mark-complete', [$listId, $task['id']]) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="fa fa-check"></i> Mark Complete
                                                        </button>
                                                    </form>
                                                @endif
                                                @if($task['status'] === 'completed')
                                                    <form action="{{ route('microsoft-todo.mark-incomplete', [$listId, $task['id']]) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-warning">
                                                            <i class="fa fa-undo"></i> Mark Incomplete
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>

                                        @php
                                            $notesContent = $task['bodyContent'] ?? $task['bodyPreview'] ?? null;
                                        @endphp
                                        @if($notesContent)
                                            <div class="mt-3">
                                                <label class="font-weight-bold">Notes:</label>
                                                <div class="border rounded p-2 bg-light" style="min-height: 80px; max-height: 200px; overflow-y: auto;">
                                                    <p>{{ $notesContent }}</p>
                                                </div>
                                            </div>
                                        @else
                                            <div class="mt-3">
                                                <label class="font-weight-bold">Notes:</label>
                                                <div class="border rounded p-2 bg-light" style="min-height: 80px; max-height: 200px; overflow-y: auto;">
                                                    <p class="text-muted">No notes available</p>
                                                </div>
                                            </div>
                                        @endif

                                        <div class="mt-3">
                                            <label class="font-weight-bold">Importance:</label>
                                            <div class="mb-2">
                                                @if(isset($task['importance']) && $task['importance'])
                                                    @if($task['importance'] === 'high')
                                                        <span class="badge badge-danger badge-lg">{{ __('app.high') }}</span>
                                                    @elseif($task['importance'] === 'low')
                                                        <span class="badge badge-info badge-lg">{{ __('app.low') }}</span>
                                                    @else
                                                        <span class="badge badge-warning badge-lg">{{ __('app.normal') }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </div>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <form action="{{ route('microsoft-todo.update-priority', [$listId, $task['id']]) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="priority" value="low">
                                                    <button type="submit" class="btn btn-sm btn-outline-info" title="Set Low Priority">
                                                        <i class="fa fa-arrow-down"></i> Low
                                                    </button>
                                                </form>
                                                <form action="{{ route('microsoft-todo.update-priority', [$listId, $task['id']]) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="priority" value="normal">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Set Normal Priority">
                                                        <i class="fa fa-minus"></i> Normal
                                                    </button>
                                                </form>
                                                <form action="{{ route('microsoft-todo.update-priority', [$listId, $task['id']]) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="priority" value="high">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Set High Priority">
                                                        <i class="fa fa-arrow-up"></i> High
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="card-title">Task Details</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="font-weight-bold">Due Date:</label>
                                            @php
                                                $dueDate = $task['dueDateTime'] ?? null;
                                                if (is_array($dueDate)) {
                                                    $dueDate = $dueDate['dateTime'] ?? null;
                                                }
                                            @endphp
                                            @if($dueDate)
                                                <p>{{ \Carbon\Carbon::parse($dueDate)->format('M d, Y h:i A') }}</p>
                                            @else
                                                <p class="text-muted">No due date</p>
                                            @endif
                                            <form action="{{ route('microsoft-todo.update-due-date', [$listId, $task['id']]) }}" method="POST" class="mt-2">
                                                @csrf
                                                @method('PATCH')
                                                <div class="form-group">
                                                    <input type="datetime-local" name="dueDateTime" class="form-control form-control-sm" required>
                                                </div>
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="fa fa-calendar"></i> Update Due Date
                                                </button>
                                            </form>
                                        </div>

                                        <div class="mb-3">
                                            <label class="font-weight-bold">Task ID:</label>
                                            <p><small>{{ $task['id'] }}</small></p>
                                        </div>

                                        <div class="mb-3">
                                            <label class="font-weight-bold">Created Date:</label>
                                            @if(isset($task['createdDateTime']) && $task['createdDateTime'])
                                                <p>{{ \Carbon\Carbon::parse($task['createdDateTime'])->format('M d, Y h:i A') }}</p>
                                            @else
                                                <p class="text-muted">-</p>
                                            @endif
                                        </div>

                                        <div class="mb-3">
                                            <label class="font-weight-bold">Last Modified:</label>
                                            @if(isset($task['lastModifiedDateTime']) && $task['lastModifiedDateTime'])
                                                <p>{{ \Carbon\Carbon::parse($task['lastModifiedDateTime'])->format('M d, Y h:i A') }}</p>
                                            @else
                                                <p class="text-muted">-</p>
                                            @endif
                                        </div>

                                        @if(isset($task['isReminderOn']) && $task['isReminderOn'])
                                            <div class="alert alert-info">
                                                <i class="fa fa-bell"></i> Reminder is enabled
                                            </div>
                                        @endif

                                        @if(isset($task['categories']) && count($task['categories']) > 0)
                                            <div class="mb-3">
                                                <label class="font-weight-bold">Categories:</label>
                                                <div>
                                                    @foreach($task['categories'] as $category)
                                                        <span class="badge badge-primary">{{ $category }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        @if(isset($task['recurrence']) && $task['recurrence'])
                                            <div class="mb-3">
                                                <label class="font-weight-bold">Recurrence:</label>
                                                <p>
                                                    <i class="fa fa-sync"></i>
                                                    @php
                                                        $pattern = $task['recurrence']['pattern']['type'] ?? 'Unknown';
                                                        echo ucfirst(strtolower($pattern));
                                                    @endphp
                                                </p>
                                            </div>
                                        @endif

                                        @if(isset($task['hasAttachments']) && $task['hasAttachments'])
                                            <div class="alert alert-success">
                                                <i class="fa fa-paperclip"></i> This task has attachments
                                            </div>
                                        @endif

                                        @if(isset($task['completedDateTime']) && $task['completedDateTime'])
                                            <div class="mb-3">
                                                <label class="font-weight-bold">Completed Date:</label>
                                                <p>{{ \Carbon\Carbon::parse($task['completedDateTime'])->format('M d, Y h:i A') }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

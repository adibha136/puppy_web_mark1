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
                                <a href="{{ route('microsoft-todo.lists') }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-arrow-left"></i> {{ __('app.menu.backToLists') }}
                                </a>
                            </div>
                        </div>

                        @if($taskCount > 0)
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <h5 class="card-title">Total Tasks: <span class="badge badge-primary">{{ $taskCount }}</span></h5>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>{{ __('app.title') }}</th>
                                                    <th>{{ __('app.status') }}</th>
                                                    <th>{{ __('app.dueDate') }}</th>
                                                    <th>{{ __('app.importance') }}</th>
                                                    <th>{{ __('app.action') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($tasks as $task)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $task['title'] ?? 'Untitled' }}</strong>
                                                            @if(isset($task['bodyPreview']) && $task['bodyPreview'])
                                                                <br>
                                                                <small class="text-muted">{{ substr($task['bodyPreview'], 0, 100) }}...</small>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($task['status'] === 'completed')
                                                                <span class="badge badge-success">{{ __('app.completed') }}</span>
                                                            @elseif($task['status'] === 'notStarted')
                                                                <span class="badge badge-secondary">{{ __('app.notStarted') }}</span>
                                                            @else
                                                                <span class="badge badge-warning">{{ $task['status'] }}</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if(isset($task['dueDateTime']) && $task['dueDateTime'])
                                                                @php
                                                                    $dueDate = $task['dueDateTime'];
                                                                    if (is_array($dueDate)) {
                                                                        $dueDate = $dueDate['dateTime'] ?? null;
                                                                    }
                                                                @endphp
                                                                @if($dueDate)
                                                                    <small>{{ \Carbon\Carbon::parse($dueDate)->format('M d, Y') }}</small>
                                                                @else
                                                                    <em class="text-muted">-</em>
                                                                @endif
                                                            @else
                                                                <em class="text-muted">-</em>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if(isset($task['importance']) && $task['importance'])
                                                                @if($task['importance'] === 'high')
                                                                    <span class="badge badge-danger">{{ __('app.high') }}</span>
                                                                @elseif($task['importance'] === 'low')
                                                                    <span class="badge badge-info">{{ __('app.low') }}</span>
                                                                @else
                                                                    <span class="badge badge-warning">{{ __('app.normal') }}</span>
                                                                @endif
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="btn-group btn-group-xs" role="group">
                                                                <a href="{{ route('microsoft-todo.detail', [$listId, $task['id']]) }}" 
                                                                   class="btn btn-xs btn-info">
                                                                    <i class="fa fa-eye"></i> {{ __('app.view') }}
                                                                </a>
                                                                @if($task['status'] !== 'completed')
                                                                    <form action="{{ route('microsoft-todo.mark-complete', [$listId, $task['id']]) }}" method="POST" style="display:inline;">
                                                                        @csrf
                                                                        <button type="submit" class="btn btn-xs btn-success" title="Mark Complete">
                                                                            <i class="fa fa-check"></i>
                                                                        </button>
                                                                    </form>
                                                                @else
                                                                    <form action="{{ route('microsoft-todo.mark-incomplete', [$listId, $task['id']]) }}" method="POST" style="display:inline;">
                                                                        @csrf
                                                                        <button type="submit" class="btn btn-xs btn-warning" title="Mark Incomplete">
                                                                            <i class="fa fa-undo"></i>
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info" role="alert">
                                {{ __('app.noRecordFound') }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

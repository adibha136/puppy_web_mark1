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
                                <a href="{{ route('microsoft-todo.index') }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-arrow-left"></i> {{ __('app.menu.backToTasks') }}
                                </a>
                            </div>
                        </div>

                        @if($listCount > 0)
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <h5 class="card-title">Total Lists: <span class="badge badge-primary">{{ $listCount }}</span></h5>
                                </div>
                            </div>

                            <div class="row mt-3">
                                @foreach($lists as $list)
                                    <div class="col-md-6 col-lg-4">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <i class="fa fa-folder"></i> {{ $list['displayName'] ?? 'Untitled List' }}
                                                </h6>
                                                <p class="card-text text-muted">
                                                    {{ $list['wellknownListName'] ?? 'Custom List' }}
                                                </p>
                                                <a href="{{ route('microsoft-todo.show', $list['id']) }}" class="btn btn-sm btn-info">
                                                    <i class="fa fa-arrow-right"></i> {{ __('app.view') }}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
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

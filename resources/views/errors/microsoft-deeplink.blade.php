@extends('layouts.public')

@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0">Authentication Error</h4>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-danger" role="alert">
                        <strong>{{ $error ?? 'Authentication Failed' }}</strong>
                    </div>

                    <p class="text-muted">
                        {{ $message ?? 'An error occurred during Microsoft authentication. Please try again.' }}
                    </p>

                    @if(isset($details))
                        <div class="alert alert-light border mt-3 small text-muted">
                            <strong>Error Details:</strong><br>
                            {{ $details }}
                        </div>
                    @endif

                    <div class="mt-4">
                        <p class="mb-3">
                            <strong>What you can do:</strong>
                        </p>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                                    ← Back to Login
                                </a>
                            </li>
                            <li class="mb-2">
                                <p class="small text-muted">Try signing in again with Microsoft</p>
                            </li>
                            <li>
                                <p class="small text-muted">If this error persists, please contact support</p>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="card-footer bg-light text-center">
                    <small class="text-muted">
                        Error Code: Microsoft OAuth Deeplink Handler
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .container {
        width: 100%;
    }
</style>
@endsection

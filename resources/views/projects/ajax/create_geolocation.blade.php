@extends('layouts.admin')

@section('page-title', __('modules.projectGeolocation.addGeolocation'))

@section('content')
<div class="modal-header">
    <h5 class="modal-title" id="exampleModalLabel">{{ __('modules.projectGeolocation.addGeolocation') }}</h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<div class="modal-body">
    <div class="row">
        <div class="col-md-12">
            <div class="table-responsive">
                <table class="table table-striped table-bordered" id="geolocationTable">
                    <thead>
                        <tr>
                            <th>{{ __('app.name') }}</th>
                            <th>{{ __('modules.projectGeolocation.latitude') }}</th>
                            <th>{{ __('modules.projectGeolocation.longitude') }}</th>
                            <th>{{ __('app.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($geolocations as $geolocation)
                        <tr data-id="{{ $geolocation->id }}">
                            <td>
                                <input type="text" class="form-control geolocation-name" value="{{ $geolocation->name }}" data-id="{{ $geolocation->id }}">
                            </td>
                            <td>
                                <input type="number" step="any" class="form-control geolocation-lat" value="{{ $geolocation->latitude }}" data-id="{{ $geolocation->id }}">
                            </td>
                            <td>
                                <input type="number" step="any" class="form-control geolocation-lng" value="{{ $geolocation->longitude }}" data-id="{{ $geolocation->id }}">
                            </td>
                            <td>
                                <button type="button" class="btn btn-danger btn-sm delete-geolocation" data-id="{{ $geolocation->id }}">
                                    {{ __('app.delete') }}
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center">{{ __('app.noDataFound') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">{{ __('modules.projectGeolocation.addNewGeolocation') }}</h5>
                    <form id="geolocationForm">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="geolocationName">{{ __('app.name') }}</label>
                                    <input type="text" class="form-control" id="geolocationName" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="geolocationLat">{{ __('modules.projectGeolocation.latitude') }}</label>
                                    <input type="number" step="any" class="form-control" id="geolocationLat" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="geolocationLng">{{ __('modules.projectGeolocation.longitude') }}</label>
                                    <input type="number" step="any" class="form-control" id="geolocationLng" required>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            {{ __('modules.projectGeolocation.addGeolocation') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('app.close') }}</button>
    <button type="button" class="btn btn-primary" id="saveGeolocations">{{ __('app.save') }}</button>
</div>

@endsection

@push('js')
<script>
$(document).ready(function() {
    // Handle form submission for new geolocation
    $('#geolocationForm').on('submit', function(e) {
        e.preventDefault();
        
        var name = $('#geolocationName').val();
        var lat = $('#geolocationLat').val();
        var lng = $('#geolocationLng').val();
        
        $.ajax({
            url: '{{ route("project-geolocations.store") }}',
            type: 'POST',
            data: {
                name: name,
                latitude: lat,
                longitude: lng,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    // Add new row to table
                    var newRow = `
                        <tr data-id="${response.data.id}">
                            <td>
                                <input type="text" class="form-control geolocation-name" value="${response.data.name}" data-id="${response.data.id}">
                            </td>
                            <td>
                                <input type="number" step="any" class="form-control geolocation-lat" value="${response.data.latitude}" data-id="${response.data.id}">
                            </td>
                            <td>
                                <input type="number" step="any" class="form-control geolocation-lng" value="${response.data.longitude}" data-id="${response.data.id}">
                            </td>
                            <td>
                                <button type="button" class="btn btn-danger btn-sm delete-geolocation" data-id="${response.data.id}">
                                    {{ __('app.delete') }}
                                </button>
                            </td>
                        </tr>
                    `;
                    $('#geolocationTable tbody').append(newRow);
                    
                    // Reset form
                    $('#geolocationForm')[0].reset();
                    
                    // Show success message
                    showNotification('{{ __('app.addedSuccessfully') }}', 'success');
                } else {
                    showNotification(response.message, 'error');
                }
            },
            error: function(xhr) {
                showNotification('{{ __('app.somethingWrong') }}', 'error');
            }
        });
    });
    
    // Handle delete geolocation
    $(document).on('click', '.delete-geolocation', function() {
        var id = $(this).data('id');
        var row = $(this).closest('tr');
        
        if (confirm('{{ __("app.deleteConfirm") }}')) {
            $.ajax({
                url: '{{ route("project-geolocations.destroy", ":id") }}'.replace(':id', id),
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        row.remove();
                        showNotification('{{ __('app.deletedSuccessfully') }}', 'success');
                    } else {
                        showNotification(response.message, 'error');
                    }
                },
                error: function(xhr) {
                    showNotification('{{ __('app.somethingWrong') }}', 'error');
                }
            });
        }
    });
    
    // Handle save geolocations (update existing)
    $('#saveGeolocations').on('click', function() {
        var geolocations = [];
        
        $('#geolocationTable tbody tr').each(function() {
            var id = $(this).data('id');
            var name = $(this).find('.geolocation-name').val();
            var lat = $(this).find('.geolocation-lat').val();
            var lng = $(this).find('.geolocation-lng').val();
            
            geolocations.push({
                id: id,
                name: name,
                latitude: lat,
                longitude: lng
            });
        });
        
        $.ajax({
            url: '{{ route("project-geolocations.update-all") }}',
            type: 'POST',
            data: {
                geolocations: geolocations,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    showNotification('{{ __('app.updatedSuccessfully') }}', 'success');
                    // Close modal and refresh parent dropdown
                    $('#addGeolocationModal').modal('hide');
                    refreshGeolocationDropdown();
                } else {
                    showNotification(response.message, 'error');
                }
            },
            error: function(xhr) {
                showNotification('{{ __('app.somethingWrong') }}', 'error');
            }
        });
    });
    
    function showNotification(message, type) {
        // Create a simple notification
        var notification = $('<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' + message + '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>');
        $('body').append(notification);
        
        setTimeout(function() {
            notification.alert('close');
        }, 3000);
    }
    
    function refreshGeolocationDropdown() {
        // This function will refresh the geolocation dropdown in the parent form
        // You can implement this based on your specific needs
        console.log('Refreshing geolocation dropdown...');
    }
});
</script>
@endpush
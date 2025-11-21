@php
    $deleteProjectGeolocationPermission = user()->permission('manage_project_geolocation');
@endphp

<div class="modal-header">
    <h5 class="modal-title" id="modelHeading">@lang('modules.projects.projectGeolocation')</h5>
    <button type="button"  class="close" data-dismiss="modal" aria-label="Close"><span
            aria-hidden="true">×</span></button>
</div>
<div class="modal-body">
    <x-table class="table-bordered" headType="thead-light">
        <x-slot name="thead">
            <th>#</th>
            <th>@lang('modules.projectGeolocation.locationName')</th>
            <th>@lang('modules.projectGeolocation.latitude')</th>
            <th>@lang('modules.projectGeolocation.longitude')</th>
            <th class="text-right">@lang('app.action')</th>
        </x-slot>

        @forelse($geolocations as $key=>$geolocation)
            <tr id="geo-{{ $geolocation->id }}">
                <td>{{ $key + 1 }}</td>
                <td data-row-id="{{ $geolocation->id }}" contenteditable="true">{{ $geolocation->location_name }}</td>
                <td data-lat-id="{{ $geolocation->id }}" contenteditable="true">{{ $geolocation->latitude }}</td>
                <td data-lng-id="{{ $geolocation->id }}" contenteditable="true">{{ $geolocation->longitude }}</td>
                <td class="text-right">
                    @if ($deleteProjectGeolocationPermission == 'all' || ($deleteProjectGeolocationPermission == 'added' && $geolocation->added_by == user()->id))
                        <x-forms.button-secondary data-geo-id="{{ $geolocation->id }}" icon="trash" class="delete-geolocation">
                            @lang('app.delete')
                        </x-forms.button-secondary>
                    @endif
            </tr>
        @empty
            <x-cards.no-record-found-list />
        @endforelse
    </x-table>

    <x-form id="createProjectGeolocation">
        <div class="row border-top-grey">
            <div class="col-sm-6">
                <x-forms.text fieldId="location_name" :fieldLabel="__('modules.projectGeolocation.locationName')"
                    fieldName="location_name" fieldRequired="true" :fieldPlaceholder="__('placeholders.locationName')">
                </x-forms.text>
            </div>
            <div class="col-sm-3">
                <x-forms.text fieldId="latitude" :fieldLabel="__('modules.projectGeolocation.latitude')"
                    fieldName="latitude" fieldRequired="false" :fieldPlaceholder="__('placeholders.latitude')">
                </x-forms.text>
            </div>
            <div class="col-sm-3">
                <x-forms.text fieldId="longitude" :fieldLabel="__('modules.projectGeolocation.longitude')"
                    fieldName="longitude" fieldRequired="false" :fieldPlaceholder="__('placeholders.longitude')">
                </x-forms.text>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-sm-12">
                <x-forms.textarea fieldId="description" :fieldLabel="__('modules.projectGeolocation.description')"
                    fieldName="description" fieldRequired="false" :fieldPlaceholder="__('placeholders.description')">
                </x-forms.textarea>
            </div>
        </div>
    </x-form>
</div>
<div class="modal-footer">
    <x-forms.button-cancel data-dismiss="modal" class="border-0 mr-3">@lang('app.close')</x-forms.button-cancel>
    <x-forms.button-primary id="save-geolocation" icon="check">@lang('app.save')</x-forms.button-primary>
</div>

<script>
    $('.delete-geolocation').click(function() {

        var id = $(this).data('geo-id');
        var url = "{{ route('projectGeolocation.destroy', ':id') }}";
        url = url.replace(':id', id);

        var token = "{{ csrf_token() }}";

        Swal.fire({
            title: "@lang('messages.sweetAlertTitle')",
            text: "@lang('messages.recoverRecord')",
            icon: 'warning',
            showCancelButton: true,
            focusConfirm: false,
            confirmButtonText: "@lang('messages.confirmDelete')",
            cancelButtonText: "@lang('app.cancel')",
            customClass: {
                confirmButton: 'btn btn-primary mr-3',
                cancelButton: 'btn btn-secondary'
            },
            showClass: {
                popup: 'swal2-noanimation',
                backdrop: 'swal2-noanimation'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.easyAjax({
                    type: 'POST',
                    url: url,
                    data: {
                        '_token': token,
                        '_method': 'DELETE'
                    },
                    success: function(response) {
                        if (response.status == 'success') {
                            $('#geo-' + id).fadeOut();
                            $('#project_geolocation_id').html(response.data);
                            $('#project_geolocation_id').selectpicker('refresh');
                        }
                    }
                });
            }
        });

    });

    $('#save-geolocation').click(function() {
        var url = "{{ route('projectGeolocation.store') }}";
        $.easyAjax({
            url: url,
            container: '#createProjectGeolocation',
            type: "POST",
            data: $('#createProjectGeolocation').serialize(),
            success: function(response) {
                if (response.status == 'success') {
                    $('#project_geolocation_id').html(response.data);
                    $('#project_geolocation_id').selectpicker('refresh');
                    $(MODAL_LG).modal('hide');
                }
            }
        })
    });

    $('[contenteditable=true]').focus(function() {
        $(this).data("initialText", $(this).html());
        let rowId = $(this).data('row-id');
    }).blur(function() {
        if ($(this).data("initialText") !== $(this).html()) {
            let id = $(this).data('row-id');
            let value = $(this).html();

            var url = "{{ route('projectGeolocation.update', ':id') }}";
            url = url.replace(':id', id);

            var token = "{{ csrf_token() }}";

            $.easyAjax({
                url: url,
                container: '#row-' + id,
                type: "POST",
                data: {
                    'location_name': value,
                    '_token': token,
                    '_method': 'PUT'
                },
                blockUI: true,
                success: function(response) {
                    if (response.status == 'success') {
                        $('#project_geolocation_id').html(response.data);
                        $('#project_geolocation_id').selectpicker('refresh');
                    }
                }
            })
        }
    });

    $('[contenteditable=true]').focus(function() {
        $(this).data("initialText", $(this).html());
        let latId = $(this).data('lat-id');
    }).blur(function() {
        if ($(this).data("initialText") !== $(this).html()) {
            let id = $(this).data('lat-id');
            let value = $(this).html();

            var url = "{{ route('projectGeolocation.update', ':id') }}";
            url = url.replace(':id', id);

            var token = "{{ csrf_token() }}";

            $.easyAjax({
                url: url,
                container: '#row-' + id,
                type: "POST",
                data: {
                    'latitude': value,
                    '_token': token,
                    '_method': 'PUT'
                },
                blockUI: true,
                success: function(response) {
                    if (response.status == 'success') {
                        $('#project_geolocation_id').html(response.data);
                        $('#project_geolocation_id').selectpicker('refresh');
                    }
                }
            })
        }
    });

    $('[contenteditable=true]').focus(function() {
        $(this).data("initialText", $(this).html());
        let lngId = $(this).data('lng-id');
    }).blur(function() {
        if ($(this).data("initialText") !== $(this).html()) {
            let id = $(this).data('lng-id');
            let value = $(this).html();

            var url = "{{ route('projectGeolocation.update', ':id') }}";
            url = url.replace(':id', id);

            var token = "{{ csrf_token() }}";

            $.easyAjax({
                url: url,
                container: '#row-' + id,
                type: "POST",
                data: {
                    'longitude': value,
                    '_token': token,
                    '_method': 'PUT'
                },
                blockUI: true,
                success: function(response) {
                    if (response.status == 'success') {
                        $('#project_geolocation_id').html(response.data);
                        $('#project_geolocation_id').selectpicker('refresh');
                    }
                }
            })
        }
    });

</script>
@extends('layouts.app')

@section('content')

    <!-- SETTINGS START -->
    <div class="w-100 d-flex ">

        @include('sections.setting-sidebar')

        <x-setting-card method="POST">
            <x-slot name="header">
                <div class="s-b-n-header" id="tabs">
                    <h2 class="mb-0 p-20 f-21 font-weight-normal  border-bottom-grey">
                        @lang('Outlook Calendar Settings')</h2>
                </div>
            </x-slot>

            <div class="col-lg-8 col-md-8 ntfcn-tab-content-left w-100 p-4">
                <div class="row">
                    <div class="col-lg-12">
                        <x-forms.checkbox :fieldLabel="__('app.status')" fieldName="status" fieldId="outlook_status"
                                          fieldValue="active" fieldRequired="true"
                                          :checked="($globalSetting->outlook_calendar_status === 'active')"/>
                    </div>
                </div>
                <div class="row outlook_details mt-3 @if ($globalSetting->outlook_calendar_status == 'inactive') d-none @endif">
                    <div class="col-lg-12 col-md-12">
                        <x-forms.text
                            :fieldLabel="__('Outlook Client ID')"
                            :fieldPlaceholder="__('placeholders.id')" fieldName="outlook_client_id"
                            fieldId="outlook_client_id"
                            :fieldValue="$globalSetting->outlook_client_id"
                            fieldRequired="true"/>
                    </div>

                    <div class="col-lg-12">
                        <x-forms.label class="mt-3" fieldId="outlook_client_secret"
                                       :fieldLabel="__('Outlook Client Secret')"
                                       fieldRequired="true">
                        </x-forms.label>
                        <x-forms.input-group>
                            <input type="password" name="outlook_client_secret" id="outlook_client_secret"
                                   class="form-control height-35 f-14" value="{{ $globalSetting->outlook_client_secret }}">
                            <x-slot name="preappend">
                                <button type="button" data-toggle="tooltip"
                                        data-original-title="@lang('app.viewPassword')"
                                        class="btn btn-outline-secondary border-grey height-35 toggle-password"><i
                                        class="fa fa-eye"></i></button>
                            </x-slot>
                        </x-forms.input-group>
                    </div>

                    <div class="col-lg-12 col-md-12 mt-3">
                        <x-forms.text
                            :fieldLabel="__('Outlook Tenant ID')"
                            :fieldPlaceholder="__('Enter tenant ID or leave empty for multi-tenant')" 
                            fieldName="outlook_tenant_id"
                            fieldId="outlook_tenant_id"
                            :fieldValue="$globalSetting->outlook_tenant_id"/>
                        <small class="form-text text-muted">Leave empty for multi-tenant applications or enter your specific tenant ID</small>
                    </div>

                    <div class="col-lg-12 mt-4">
                        <x-forms.label fieldId="" for="outlook_redirect_uri"
                                       :fieldLabel="__('Authorized Redirect URI')"
                                       :popover="__('Add this redirect URI to your Azure AD app registration')">
                        </x-forms.label>
                        <p class="text-bold"><span id="outlook-calendar-link-text">{{ route('outlook.callback') }}</span>
                            <a href="javascript:;" class="btn-copy btn-secondary f-12 rounded p-1 py-2 ml-1"
                               data-clipboard-target="#outlook-calendar-link-text">
                                <i class="fa fa-copy mx-1"></i>@lang('app.copy')</a>
                        </p>
                        <p class="text-primary">(Add this redirect URI to your Azure AD app registration)</p>
                    </div>

                </div>
            </div>

            <div class="col-xl-4 col-lg-12 col-md-12 ntfcn-tab-content-right border-left-grey p-4">
                <h4 class="f-16  f-w-500 text-dark-grey">@lang("Sync Settings")</h4>
                <div class="mb-3 d-flex">
                    <x-forms.checkbox :checked="$module->lead_status == '1'"
                                      :fieldLabel="__('app.menu.leads')"
                                      fieldName="lead_status" fieldId="lead_status" :fieldValue="$module->lead_status"/>
                </div>
                <div class="mb-3 d-flex">
                    <x-forms.checkbox :checked="$module->leave_status == '1'"
                                      :fieldLabel="__('app.menu.leaves')"
                                      fieldName="leave_status" fieldId="leave_status"
                                      :fieldValue="$module->leave_status"/>
                </div>
                <div class="mb-3 d-flex">
                    <x-forms.checkbox :checked="$module->invoice_status == '1'"
                                      :fieldLabel="__('app.menu.invoices')"
                                      fieldName="invoice_status" fieldId="invoice_status"
                                      :fieldValue="$module->invoice_status"/>
                </div>
                <div class="mb-3 d-flex">
                    <x-forms.checkbox :checked="$module->contract_status == '1'"
                                      :fieldLabel="__('app.menu.contracts')"
                                      fieldName="contract_status" fieldId="contract_status"
                                      :fieldValue="$module->contract_status"/>
                </div>
                <div class="mb-3 d-flex">
                    <x-forms.checkbox :checked="$module->task_status == '1'"
                                      :fieldLabel="__('app.menu.tasks')"
                                      fieldName="task_status" fieldId="task_status" :fieldValue="$module->task_status"/>
                </div>
                <div class="mb-3 d-flex">
                    <x-forms.checkbox :checked="$module->event_status == '1'"
                                      :fieldLabel="__('app.menu.events')"
                                      fieldName="event_status" fieldId="event_status"
                                      :fieldValue="$module->event_status"/>
                </div>
                <div class="mb-3 d-flex">
                    <x-forms.checkbox :checked="$module->holiday_status == '1'"
                                      :fieldLabel="__('app.menu.holiday')"
                                      fieldName="holiday_status" fieldId="holiday_status"
                                      :fieldValue="$module->holiday_status"/>
                </div>
            </div>

            <x-slot name="action">
                <!-- Buttons Start -->
                <div class="w-100 border-top-grey">
                    <x-setting-form-actions>
                        <x-forms.button-primary id="save-form" class="mr-3" icon="check">@lang('app.save')
                        </x-forms.button-primary>
                        @if (($globalSetting->outlook_calendar_status == 'active' && !empty($globalSetting->outlook_client_id) && !empty($globalSetting->outlook_client_secret)) && $setting && $setting->outlook_calendar_verification_status == 'non_verified')
                            <x-forms.button-secondary class="mr-3" id="verify-outlook-calendar">
                                @lang('app.verify')
                            </x-forms.button-secondary>
                        @endif

                        @if (($globalSetting->outlook_calendar_status == 'active' && !empty($globalSetting->outlook_client_id) && !empty($globalSetting->outlook_client_secret)) && $setting && $setting->outlook_calendar_verification_status == 'verified')
                            <x-forms.button-secondary id="disable-outlook-calendar" class="mr-3">
                                @lang('app.disable')
                            </x-forms.button-secondary>
                        @endif

                    </x-setting-form-actions>
                </div>
                <!-- Buttons End -->
            </x-slot>

        </x-setting-card>

    </div>
    <!-- SETTINGS END -->
@endsection

@push('scripts')

    <script>

        const clipboard = new ClipboardJS('.btn-copy');

        clipboard.on('success', function (e) {
            Swal.fire({
                icon: 'success',
                text: '@lang("app.webhookUrlCopied")',
                toast: true,
                position: 'top-end',
                timer: 3000,
                timerProgressBar: true,
                showConfirmButton: false,
                customClass: {
                    confirmButton: 'btn btn-primary',
                },
                showClass: {
                    popup: 'swal2-noanimation',
                    backdrop: 'swal2-noanimation'
                },
            })
        });

        $('#save-form').click(function () {
            $.easyAjax({
                url: "{{ route('outlook-calendar-settings.store') }}",
                container: '#editSettings',
                blockUI: true,
                type: "POST",
                file: true,
                data: $('#editSettings').serialize(),
                success: function (response) {
                    if (response.status == 'success') {
                        window.location.reload();
                    }
                }
            })
        });

        // Show/hide outlook calendar details
        $(document).on('change', '#outlook_status', function () {
            $('.outlook_details').toggleClass('d-none');
        });

        // Show/hide outlook calendar details
        $(document).on('change', '.form-check-input', function () {
            $(this).is(':checked') ? $(this).val('1') : $(this).val('0');
        });

        $(document).on('click', '#verify-outlook-calendar', function () {
            window.location.href = "{{ route('outlook.auth') }}";
        });

        // Disconnect outlook calendar
        $(document).on('click', '#disable-outlook-calendar', function () {
            Swal.fire({
                title: "@lang('messages.sweetAlertTitle')",
                text: "Are you sure you want to disconnect Outlook Calendar?",
                icon: 'warning',
                showCancelButton: true,
                focusConfirm: false,
                confirmButtonText: "Yes, Disconnect",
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
                    const url = "{{ route('outlook.destroy') }}";
                    const token = "{{ csrf_token() }}";

                    $.easyAjax({
                        type: 'POST',
                        url: url,
                        data: {
                            '_token': token,
                            '_method': 'DELETE'
                        },
                        success: function (response) {
                            if (response.status === "success") {
                                location.reload();
                            }
                        }
                    });
                }
            });
        });

    </script>
@endpush
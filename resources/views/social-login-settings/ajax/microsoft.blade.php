<div class="col-lg-12 col-md-12 ntfcn-tab-content-left w-100 p-20">
    @method('PUT')

    <input type="hidden" name="tab" value="microsoft">
    <div class="row">
        <div class="col-lg-12 mb-4">
            <x-forms.checkbox :fieldLabel="__('app.status')" fieldName="microsoft_status" fieldId="microsoftButton"
                fieldValue="enable" fieldRequired="true" :checked="$credentials->microsoft_status == 'enable'" />
        </div>

        <div class="col-lg-12 microsoftSection mb-3  @if ($credentials->microsoft_status !== 'enable') d-none @endif">
            <div class="row">
                <div class="col-lg-6">
                    <x-forms.text :fieldLabel="__('app.socialAuthSettings.microsoftClientId')"
                        fieldName="microsoft_client_id" fieldRequired="true" fieldId="microsoft_client_id"
                        :fieldValue="$credentials->microsoft_client_id"></x-forms.text>
                </div>
                <div class="col-lg-6">
                    <div class="form-group">
                        <x-forms.label class="mt-3" fieldId="password" fieldRequired="true"
                            :fieldLabel="__('app.socialAuthSettings.microsoftSecret')">
                        </x-forms.label>
                        <x-forms.input-group>
                            <input type="password" name="microsoft_secret_id" id="microsoft_secret_id"
                                class="form-control height-35 f-14"
                                value="{{ $credentials->microsoft_secret_id }}">

                            <x-slot name="preappend">
                                <button type="button" data-toggle="tooltip"
                                    data-original-title="{{ __('messages.viewKey') }}"
                                    class="btn btn-outline-secondary border-grey height-35 toggle-password"><i
                                        class="fa fa-eye"></i></button>
                            </x-slot>
                        </x-forms.input-group>
                    </div>
                </div>
                <div class="col-lg-6">
                    <x-forms.text :fieldLabel="__('app.socialAuthSettings.microsoftTenantId')"
                        fieldName="microsoft_tenant_id" fieldRequired="false" fieldId="microsoft_tenant_id"
                        :fieldValue="$credentials->microsoft_tenant_id"
                        :fieldHelp="__('app.socialAuthSettings.microsoftTenantHelp')"></x-forms.text>
                </div>
                <div class="col-md-12">
                    <div class="form-group my-3">
                        <label for="mail_from_name">@lang('app.callback')</label>
                        <p class="text-bold"><span
                                id="microsoft_webhook_link">{{ route('auth.microsoft.callback') }}</span>
                            <a href="javascript:;" class="btn-copy btn-secondary f-12 rounded p-1 py-2 ml-1"
                                data-clipboard-target="#microsoft_webhook_link">
                                <i class="fa fa-copy mx-1"></i>@lang('app.copy')</a>
                        </p>
                        <p class="text-primary">(@lang('messages.addMicrosoftCallback'))</p>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="alert alert-info">
                        <h6><i class="fa fa-info-circle"></i> @lang('app.socialAuthSettings.microsoftSetupInstructions')</h6>
                        <ol class="mb-0">
                            <li>@lang('app.socialAuthSettings.microsoftStep1')</li>
                            <li>@lang('app.socialAuthSettings.microsoftStep2')</li>
                            <li>@lang('app.socialAuthSettings.microsoftStep3')</li>
                            <li>@lang('app.socialAuthSettings.microsoftStep4')</li>
                            <li>@lang('app.socialAuthSettings.microsoftStep5')</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <!-- Buttons Start -->
        <div class="w-100 border-top-grey">
            <x-setting-form-actions>
                <x-forms.button-primary id="save_microsoft_data" class="mr-3" icon="check">@lang('app.save')
                </x-forms.button-primary>
            </x-setting-form-actions>
        </div>
        <!-- Buttons End -->
    </div>
</div>

<script>
    $('#microsoftButton').on('change', function() {
        $('.microsoftSection').toggleClass('d-none');
    });
</script>
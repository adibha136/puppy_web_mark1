<div class="modal-header">
    <h5 class="modal-title" id="modelHeading">@lang('modules.tasks.clientSignatureRequired')</h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">×</span>
    </button>
</div>
<div class="modal-body">
    <x-form id="task-signature-form">
        <input type="hidden" name="task_id" id="task_id">
        <input type="hidden" name="action_type" value="complete">
        
        <div class="row">
            <div class="col-sm-12 bg-grey p-4 signature">
                <x-forms.label fieldId="signature-pad" :fieldLabel="__('modules.tasks.signature')" :fieldRequired="true" />
                <div class="signature_wrap border-0 wrapper bg-grey form-control">
                    <canvas id="signature-pad" class="signature-pad rounded" width=400 height=150></canvas>
                </div>
            </div>
            <div class="col-sm-12 p-4 d-none upload-image">
                <x-forms.file 
                    allowedFileExtensions="png jpg jpeg svg bmp" 
                    class="mr-0 mr-lg-2 mr-md-2" 
                    :fieldLabel="__('modules.tasks.signature')" 
                    fieldName="signature_image"
                    fieldId="signature_image" 
                    :popover="__('messages.fileFormat.ImageFile')" 
                    :fieldRequired="true" 
                />
            </div>
            <div class="col-sm-12 mt-3">
                <x-forms.button-secondary id="undo-signature" class="signature">@lang('modules.tasks.undoSignature')</x-forms.button-secondary>
                <x-forms.button-secondary class="ml-2 signature" id="clear-signature">@lang('modules.tasks.clearSignature')</x-forms.button-secondary>
                <x-forms.button-secondary class="ml-2" id="toggle-pad-uploader">@lang('modules.tasks.uploadSignature')</x-forms.button-secondary>
            </div>
        </div>
    </x-form>
</div>
<div class="modal-footer">
    <x-forms.button-cancel data-dismiss="modal" class="border-0 mr-3">@lang('app.cancel')</x-forms.button-cancel>
    <x-forms.button-primary id="save-signature" icon="check">@lang('modules.tasks.completeTask')</x-forms.button-primary>
</div>
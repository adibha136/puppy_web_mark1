<x-cards.data :title="__('modules.attendance.clockInMethods')" class="mt-4">
    <div class="row">
        <div class="col-12">
            <p class="mb-3 text-dark-grey f-13">@lang('modules.attendance.selectAllowedClockInMethods')</p>
            
            <div class="clock-in-methods-container">
                <label class="form-check">
                    <input 
                        class="form-check-input clock-in-method-checkbox" 
                        type="checkbox" 
                        id="method_web" 
                        value="web"
                        @if(is_array($employee->employeeDetail?->allowed_clock_in_methods) && in_array('web', $employee->employeeDetail->allowed_clock_in_methods)) checked @endif
                        data-employee-id="{{ $employee->id }}"
                    >
                    <span class="form-check-label">
                        <i class="fa fa-globe"></i> @lang('modules.attendance.web')
                    </span>
                </label>

                <label class="form-check">
                    <input 
                        class="form-check-input clock-in-method-checkbox" 
                        type="checkbox" 
                        id="method_mobile" 
                        value="mobile"
                        @if(is_array($employee->employeeDetail?->allowed_clock_in_methods) && in_array('mobile', $employee->employeeDetail->allowed_clock_in_methods)) checked @endif
                        data-employee-id="{{ $employee->id }}"
                    >
                    <span class="form-check-label">
                        <i class="fa fa-mobile"></i> @lang('modules.attendance.mobileApp')
                    </span>
                </label>

                <label class="form-check">
                    <input 
                        class="form-check-input clock-in-method-checkbox" 
                        type="checkbox" 
                        id="method_desktop" 
                        value="desktop"
                        @if(is_array($employee->employeeDetail?->allowed_clock_in_methods) && in_array('desktop', $employee->employeeDetail->allowed_clock_in_methods)) checked @endif
                        data-employee-id="{{ $employee->id }}"
                    >
                    <span class="form-check-label">
                        <i class="fa fa-desktop"></i> @lang('modules.attendance.desktop')
                    </span>
                </label>

                <label class="form-check">
                    <input 
                        class="form-check-input clock-in-method-checkbox" 
                        type="checkbox" 
                        id="method_qr_scan" 
                        value="qr_scan"
                        @if(is_array($employee->employeeDetail?->allowed_clock_in_methods) && in_array('qr_scan', $employee->employeeDetail->allowed_clock_in_methods)) checked @endif
                        data-employee-id="{{ $employee->id }}"
                    >
                    <span class="form-check-label">
                        <i class="fa fa-qrcode"></i> @lang('modules.attendance.qrScan')
                    </span>
                </label>
            </div>

            <div class="alert alert-info mt-3 d-none" id="method-info-alert" style="display: none;">
                <i class="fa fa-info-circle"></i> 
                <span id="method-info-text">@lang('modules.attendance.noMethodsSelected')</span>
            </div>

            <div id="method-update-feedback" class="mt-2"></div>
        </div>
    </div>
</x-cards.data>

<style>
.clock-in-methods-container {
    padding: 15px 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.form-check {
    display: flex;
    align-items: center;
    padding: 12px 15px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    background-color: #f9f9f9;
    transition: all 0.3s ease;
    cursor: pointer;
}

.form-check:hover {
    background-color: #f0f7ff;
    border-color: #007bff;
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.1);
}

.form-check-input {
    cursor: pointer;
    width: 18px;
    height: 18px;
    margin-right: 12px;
    margin-top: 0;
    flex-shrink: 0;
    border: 2px solid #ccc;
    border-radius: 3px;
    transition: all 0.2s ease;
}

.form-check-input:checked {
    background-color: #007bff;
    border-color: #007bff;
}

.form-check-input:hover {
    border-color: #007bff;
}

.form-check-label {
    margin-bottom: 0;
    cursor: pointer;
    display: flex;
    align-items: center;
    font-size: 13px;
    font-weight: 500;
    color: #333;
    white-space: nowrap;
    user-select: none;
}

.form-check-label i {
    margin-right: 10px;
    width: 18px;
    text-align: center;
    font-size: 14px;
    color: #555;
}

.form-check-input:checked {
    accent-color: #007bff;
}

.form-check:has(.form-check-input:checked) {
    background-color: #e7f3ff;
    border-color: #0056b3;
}

.form-check:has(.form-check-input:checked) .form-check-label {
    color: #0056b3;
    font-weight: 600;
}

.form-check:has(.form-check-input:checked) .form-check-label i {
    color: #0056b3;
}

#method-update-feedback {
    min-height: 40px;
    display: flex;
    align-items: center;
}

.method-success {
    color: #155724;
    padding: 12px 15px;
    border-radius: 4px;
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    display: flex;
    align-items: center;
    gap: 10px;
}

.method-success i {
    font-size: 16px;
}

.method-error {
    color: #721c24;
    padding: 12px 15px;
    border-radius: 4px;
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
    display: flex;
    align-items: center;
    gap: 10px;
}

.method-error i {
    font-size: 16px;
}
</style>

@push('scripts')
<script>
    $(document).ready(function() {
        $('.clock-in-method-checkbox').on('change', function() {
            updateClockInMethods();
        });

        function updateClockInMethods() {
            const employeeId = '{{ $employee->id }}';
            const selectedMethods = [];

            $('.clock-in-method-checkbox:checked').each(function() {
                selectedMethods.push($(this).val());
            });

            const $feedbackDiv = $('#method-update-feedback');
            const $infoAlert = $('#method-info-alert');
            const $infoText = $('#method-info-text');

            if (selectedMethods.length === 0) {
                $infoAlert.removeClass('d-none').show();
                $infoText.text('@lang("modules.attendance.noMethodsSelected")');
            } else {
                $infoAlert.addClass('d-none').hide();
            }

            // Send update to server
            $.ajax({
                url: "{{ route('employees.update-clock-in-methods', ['employee' => 'EMPLOYEE_ID']) }}".replace('EMPLOYEE_ID', employeeId),
                type: 'POST',
                data: {
                    allowed_methods: selectedMethods,
                    _token: '{{ csrf_token() }}'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        $feedbackDiv.html(
                            '<div class="method-success">' +
                            '<i class="fa fa-check-circle"></i> ' +
                            '@lang("messages.recordSaved")' +
                            '</div>'
                        );
                        setTimeout(() => {
                            $feedbackDiv.fadeOut('slow', function() {
                                $(this).html('').show();
                            });
                        }, 2000);
                    }
                },
                error: function(xhr) {
                    $feedbackDiv.html(
                        '<div class="method-error">' +
                        '<i class="fa fa-times-circle"></i> ' +
                        '@lang("messages.recordNotSaved")' +
                        '</div>'
                    );
                }
            });
        }
    });
</script>
@endpush

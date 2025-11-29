<div {{ $attributes->merge(['class' => 'form-group my-3']) }}>
    <x-forms.label :fieldId="$fieldId" :fieldLabel="$fieldLabel" :fieldRequired="$fieldRequired" :popover="$popover ?? null">
    </x-forms.label>

    <div class="input-group date datetimepicker" id="group-{{ $fieldId }}" data-target-input="nearest">
        <input type="text" class="form-control date-time-picker height-35 f-14" 
            placeholder="{{ $fieldPlaceholder }}" value="{{ $fieldValue }}"
            id="display-{{ $fieldId }}" data-date-format="{{ $dateFormat ?? 'YYYY-MM-DD HH:mm' }}" data-target="#group-{{ $fieldId }}" autocomplete="off">
        <input type="hidden" name="{{ $fieldName }}" id="{{ $fieldId }}" value="{{ $fieldValue }}">
        <div class="input-group-append">
            <span class="input-group-text height-35 cursor-pointer calendar-trigger-{{ $fieldId }}" data-toggle="datetimepicker" data-target="#group-{{ $fieldId }}" style="pointer-events: all;">
                <i class="fa fa-calendar"></i>
            </span>
        </div>
    </div>

    @if ($fieldHelp ?? false)
        <small id="{{ $fieldId }}Help" class="form-text text-muted">{{ $fieldHelp }}</small>
    @endif
</div>

@push('scripts')
<script>
    window.initAllDateTimePickers = window.initAllDateTimePickers || function() {
        const timeFormat = "{{ (function_exists('companyOrGlobalSetting') && companyOrGlobalSetting()) ? (companyOrGlobalSetting()->time_format == 'h:i A' ? 'hh:mm A' : (companyOrGlobalSetting()->time_format == 'h:i a' ? 'hh:mm a' : 'HH:mm')) : 'HH:mm' }}";
        const displayFormat = 'YYYY-MM-DD ' + timeFormat;
        const storageFormat = 'YYYY-MM-DD HH:mm:ss';
        
        const config = {
            format: displayFormat,
            useCurrent: false,
            sideBySide: true,
            showClose: true,
            showClear: true,
            showTodayButton: true,
            collapse: false,
            icons: {
                time: 'fa fa-clock-o',
                date: 'fa fa-calendar',
                up: 'fa fa-chevron-up',
                down: 'fa fa-chevron-down',
                previous: 'fa fa-chevron-left',
                next: 'fa fa-chevron-right',
                today: 'fa fa-calendar-check-o',
                clear: 'fa fa-trash',
                close: 'fa fa-times'
            }
        };

        document.querySelectorAll('.datetimepicker').forEach(function(el) {
            const $container = jQuery(el);
            const fieldId = $container.attr('id').replace('group-', '');
            
            if ($container.data('DateTimePicker')) {
                return;
            }
            
            try {
                $container.datetimepicker(config);
                
                const $hiddenField = jQuery('#' + fieldId);
                const $displayField = jQuery('#display-' + fieldId);
                const initialValue = $hiddenField.val();
                
                if (initialValue && initialValue.trim()) {
                    try {
                        const parsed = moment(initialValue, [storageFormat, displayFormat, 'YYYY-MM-DD HH:mm', 'YYYY-MM-DD']);
                        if (parsed.isValid()) {
                            $container.data('DateTimePicker').date(parsed);
                            $displayField.val(parsed.format(displayFormat));
                        }
                    } catch (err) {
                        console.error('Date parsing error for field ' + fieldId + ':', err);
                    }
                }
                
                $container.on('change.datetimepicker', function(e) {
                    if (e.date && e.date.isValid()) {
                        $hiddenField.val(e.date.format(storageFormat));
                        $displayField.val(e.date.format(displayFormat));
                    } else {
                        $hiddenField.val('');
                        $displayField.val('');
                    }
                });
                
                document.querySelectorAll('[data-target="#' + el.id + '"]').forEach(function(trigger) {
                    trigger.addEventListener('click', function(e) {
                        e.preventDefault();
                        const picker = $container.data('DateTimePicker');
                        if (picker && picker.show) {
                            picker.show();
                        }
                    });
                });
                
                $displayField.on('click', function(e) {
                    e.preventDefault();
                    const picker = $container.data('DateTimePicker');
                    if (picker && picker.show) {
                        picker.show();
                    }
                });
            } catch (error) {
                console.error('Failed to initialize datetimepicker for field ' + fieldId + ':', error);
            }
        });
    };

    jQuery(function() {
        const maxAttempts = 50;
        let attempts = 0;
        
        function tryInitialize() {
            attempts++;
            
            if (typeof moment === 'undefined' || typeof jQuery === 'undefined') {
                if (attempts < maxAttempts) {
                    setTimeout(tryInitialize, 100);
                }
                return;
            }
            
            if (typeof jQuery.fn.datetimepicker === 'undefined') {
                if (attempts < maxAttempts) {
                    setTimeout(tryInitialize, 100);
                }
                return;
            }
            
            initAllDateTimePickers();
            
            jQuery(document).on('shown.bs.modal', function() {
                setTimeout(initAllDateTimePickers, 200);
            });
        }
        
        tryInitialize();
    });
</script>
@endpush

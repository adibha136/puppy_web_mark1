<div class="modal-header">
    <h5 class="modal-title">@lang('modules.tasks.clientSignature')</h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<div class="modal-body">
    <div class="signature-container">
        <p class="mb-3">@lang('modules.tasks.signatureRequiredMessage')</p>
        <canvas id="signature-pad" class="border rounded" width="500" height="200"></canvas>
        <div class="mt-3">
            <button type="button" class="btn btn-secondary btn-sm" id="clear-signature">
                <i class="fa fa-eraser"></i> @lang('modules.tasks.clearSignature')
            </button>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('app.cancel')</button>
    <button type="button" class="btn btn-primary" id="save-signature">
        <i class="fa fa-save"></i> @lang('modules.tasks.saveSignature')
    </button>
</div>

<style>
.signature-container {
    text-align: center;
}
#signature-pad {
    touch-action: none;
    cursor: crosshair;
}
</style>

<script>
$(document).on('shown.bs.modal', '#signatureModal', function() {
    // Initialize signature pad
    const canvas = document.getElementById('signature-pad');
    const ctx = canvas.getContext('2d');
    let isDrawing = false;
    let lastX = 0;
    let lastY = 0;

    // Set canvas size
    canvas.width = 500;
    canvas.height = 200;
    
    // Set drawing styles
    ctx.strokeStyle = '#000';
    ctx.lineWidth = 2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    // Remove existing event listeners to avoid duplicates
    canvas.removeEventListener('mousedown', startDrawing);
    canvas.removeEventListener('mousemove', draw);
    canvas.removeEventListener('mouseup', stopDrawing);
    canvas.removeEventListener('mouseout', stopDrawing);
    canvas.removeEventListener('touchstart', handleTouch);
    canvas.removeEventListener('touchmove', handleTouch);
    canvas.removeEventListener('touchend', stopDrawing);

    // Mouse events
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);

    // Touch events for mobile
    canvas.addEventListener('touchstart', handleTouch);
    canvas.addEventListener('touchmove', handleTouch);
    canvas.addEventListener('touchend', stopDrawing);

    function startDrawing(e) {
        isDrawing = true;
        const rect = canvas.getBoundingClientRect();
        lastX = e.clientX - rect.left;
        lastY = e.clientY - rect.top;
    }

    function draw(e) {
        if (!isDrawing) return;
        
        const rect = canvas.getBoundingClientRect();
        const currentX = e.clientX - rect.left;
        const currentY = e.clientY - rect.top;

        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        ctx.lineTo(currentX, currentY);
        ctx.stroke();

        lastX = currentX;
        lastY = currentY;
    }

    function stopDrawing() {
        isDrawing = false;
    }

    function handleTouch(e) {
        e.preventDefault();
        const touch = e.touches[0];
        const mouseEvent = new MouseEvent(e.type === 'touchstart' ? 'mousedown' : 
                                        e.type === 'touchmove' ? 'mousemove' : 'mouseup', {
            clientX: touch.clientX,
            clientY: touch.clientY
        });
        canvas.dispatchEvent(mouseEvent);
    }
});

$(document).off('click', '#clear-signature').on('click', '#clear-signature', function() {
    const canvas = document.getElementById('signature-pad');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
});

$(document).off('click', '#save-signature').on('click', '#save-signature', function() {
    const canvas = document.getElementById('signature-pad');
    const ctx = canvas.getContext('2d');
    const signatureData = canvas.toDataURL();
    
    // Check if signature is empty
    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const pixels = imageData.data;
    let isEmpty = true;
    
    for (let i = 0; i < pixels.length; i += 4) {
        if (pixels[i + 3] !== 0) { // Check alpha channel
            isEmpty = false;
            break;
        }
    }
    
    if (isEmpty) {
        Swal.fire({
            icon: 'warning',
            title: '@lang("messages.sweetAlertTitle")',
            text: '@lang("modules.tasks.signatureRequired")',
            customClass: {
                confirmButton: 'btn btn-primary'
            }
        });
        return;
    }
    
    // Save signature data to a hidden field
    $('#signature-data').val(signatureData);
    
    // Close modal
    $('#signatureModal').modal('hide');
    
    // Continue with task completion
    completeTaskWithSignature();
});
</script>
jQuery(document).ready(function($) {
    const $form = $('#wp-inventory-renamer-form');
    const $submitBtn = $('#wp-inventory-renamer-submit');
    const $spinner = $form.find('.spinner');
    const $statusText = $('#wp-inventory-renamer-status');

    $form.on('submit', function(e) {
        e.preventDefault();

        const fileInput = document.getElementById('inventory_csv');
        if (fileInput.files.length === 0) {
            alert('Please select a CSV file.');
            return;
        }

        $submitBtn.prop('disabled', true);
        $spinner.addClass('is-active');
        $statusText.text('Uploading and saving inventory...').css('color', 'black');

        const formData = new FormData(this);
        formData.append('action', 'wp_inventory_renamer_process_csv');

        $.ajax({
            url: wpInventoryRenamerData.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $statusText.text(response.data.message).css('color', 'green');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    $statusText.text('Error: ' + (response.data || 'Unknown error occurred.')).css('color', 'red');
                    $submitBtn.prop('disabled', false);
                    $spinner.removeClass('is-active');
                }
            },
            error: function() {
                $statusText.text('AJAX error during file upload.').css('color', 'red');
                $submitBtn.prop('disabled', false);
                $spinner.removeClass('is-active');
            }
        });
    });

    $('#wp-inventory-renamer-clear').on('click', function(e) {
        e.preventDefault();
        if ( ! confirm('Are you sure you want to clear the active inventory? The auto-renamer will stop working until you upload a new one.') ) {
            return;
        }

        const $btn = $(this);
        const $clearSpinner = $('.clear-spinner');
        
        $btn.prop('disabled', true);
        $clearSpinner.addClass('is-active');

        $.post(wpInventoryRenamerData.ajaxUrl, {
            action: 'wp_inventory_renamer_clear_inventory',
            nonce: $btn.data('nonce')
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Error clearing inventory.');
                $btn.prop('disabled', false);
                $clearSpinner.removeClass('is-active');
            }
        });
    });
});

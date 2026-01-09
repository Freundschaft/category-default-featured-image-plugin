jQuery(function ($) {
    function bindImageField($field) {
        var frame;

        $field.on('click', '.cdfi-upload-button', function (event) {
            event.preventDefault();

            if (frame) {
                frame.open();
                return;
            }

            frame = wp.media({
                title: 'Select default featured image',
                button: { text: 'Use this image' },
                multiple: false
            });

            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                $field.find('input[type="hidden"]').val(attachment.id);
                $field.find('.cdfi-preview').attr('src', attachment.url).addClass('is-set');
            });

            frame.open();
        });

        $field.on('click', '.cdfi-remove-button', function (event) {
            event.preventDefault();
            $field.find('input[type="hidden"]').val('');
            $field.find('.cdfi-preview').attr('src', '').removeClass('is-set');
        });
    }

    $('.cdfi-image-field').each(function () {
        bindImageField($(this));
    });
});

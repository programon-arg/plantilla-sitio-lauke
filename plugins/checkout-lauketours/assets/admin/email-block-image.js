(function ($) {
  'use strict';

  $(function () {
    $(document).on('click', '.lauke-block-image-select', function (e) {
      e.preventDefault();
      var $row = $(this).closest('.lauke-email-block');
      var frame = wp.media({
        title: 'Elegir imagen',
        button: { text: 'Usar esta imagen' },
        multiple: false,
      });
      frame.on('select', function () {
        var att = frame.state().get('selection').first().toJSON();
        $row.find('input[name*="[image_id]"]').val(att.id || '');
        if (att.alt) {
          $row.find('input[name*="[image_alt]"]').val(att.alt);
        }
        $row.find('.lauke-block-image-preview').show().find('img').attr('src', att.url || '');
        $row.find('.lauke-block-image-remove').show();
      });
      frame.open();
    });

    $(document).on('click', '.lauke-block-image-remove', function (e) {
      e.preventDefault();
      var $row = $(this).closest('.lauke-email-block');
      $row.find('input[name*="[image_id]"]').val('');
      $row.find('.lauke-block-image-preview').hide().find('img').attr('src', '');
      $(this).hide();
    });
  });
})(jQuery);

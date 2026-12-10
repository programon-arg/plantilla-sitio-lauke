(function ($) {
  'use strict';

  function reindexBlocksIn($panel) {
    var lang = $panel.data('lauke-lang');
    if (!lang) {
      return;
    }
    var prefix = 'lauke_email_blocks[' + lang + ']';
    $panel.find('.lauke-email-block').each(function (i) {
      $(this)
        .find('[name^="' + prefix + '"]')
        .each(function () {
          var n = $(this).attr('name');
          if (n) {
            $(this).attr(
              'name',
              n.replace(
                new RegExp('lauke_email_blocks\\[' + lang + '\\]\\[[0-9]+\\]'),
                prefix + '[' + i + ']'
              )
            );
          }
        });
    });
  }

  function syncBlockFields($row) {
    var kind = $row.find('.lauke-block-kind').val();
    var isImage = kind === 'image';
    $row.find('.lauke-block-fields-text').toggle(!isImage);
    $row.find('.lauke-block-fields-image').toggle(isImage);
    $row.find('.lauke-block-fields-width').toggle(isImage);
  }

  function bindPanel($panel) {
    $panel.find('.lauke-email-block').each(function () {
      syncBlockFields($(this));
    });
  }

  $(function () {
    $('#lauke-email-blocks-wrap .lauke-email-blocks').each(function () {
      bindPanel($(this));
    });

    $('#checkout-lauketours-email-form').on('submit', function () {
      var lang = $('#lauke-email-lang-selector').val();
      $('#lauke-email-admin-active-lang').val(lang);
    });

    $('#lauke-email-lang-apply').on('click', function (e) {
      e.preventDefault();
      var lang = $('#lauke-email-lang-selector').val() || 'es';
      var base =
        typeof window.checkoutLaukeEmailAdmin !== 'undefined' &&
        window.checkoutLaukeEmailAdmin.pageUrl
          ? String(window.checkoutLaukeEmailAdmin.pageUrl)
          : '';
      if (base) {
        var join = base.indexOf('?') === -1 ? '?' : '&';
        window.location.href = base + join + 'lauke_email_lang=' + encodeURIComponent(lang);
        return;
      }
      window.location.href =
        window.location.pathname +
        '?page=checkout-lauketours-email&lauke_tab=email&lauke_email_lang=' +
        encodeURIComponent(lang);
    });

    $('#lauke-email-blocks-wrap').on('change', '.lauke-block-kind', function () {
      syncBlockFields($(this).closest('.lauke-email-block'));
    });

    $('#lauke-email-blocks-wrap').on('click', '.lauke-block-move-up', function () {
      var $row = $(this).closest('.lauke-email-block');
      var $panel = $row.closest('.lauke-email-blocks');
      var $prev = $row.prev('.lauke-email-block');
      if ($prev.length) {
        $row.insertBefore($prev);
        reindexBlocksIn($panel);
      }
    });

    $('#lauke-email-blocks-wrap').on('click', '.lauke-block-move-down', function () {
      var $row = $(this).closest('.lauke-email-block');
      var $panel = $row.closest('.lauke-email-blocks');
      var $next = $row.next('.lauke-email-block');
      if ($next.length) {
        $row.insertAfter($next);
        reindexBlocksIn($panel);
      }
    });

    $('#lauke-email-blocks-wrap').on('click', '.lauke-block-remove', function () {
      var $row = $(this).closest('.lauke-email-block');
      var $panel = $row.closest('.lauke-email-blocks');
      $row.remove();
      reindexBlocksIn($panel);
    });

    $('#lauke-email-blocks-wrap').on('click', '.lauke-email-block-add', function () {
      var lang = $(this).data('lauke-lang');
      var $wrap = $('#lauke-email-blocks-wrap .lauke-email-blocks[data-lauke-lang="' + lang + '"]');
      var $proto = $wrap.children('.lauke-email-block').first();
      if (!$proto.length) {
        return;
      }
      var $clone = $proto.clone(true, true);
      $clone.find('input[type="text"], input[type="url"], textarea').val('');
      $clone.find('input[type="hidden"]').val('');
      $clone.find('.lauke-block-kind').prop('selectedIndex', 0);
      $clone.find('select[name*="[position]"]').prop('selectedIndex', 0);
      $clone.find('.lauke-block-image-preview').hide().find('img').attr('src', '');
      $clone.find('.lauke-block-image-remove').hide();
      $wrap.append($clone);
      reindexBlocksIn($wrap);
      syncBlockFields($clone);
    });
  });
})(jQuery);

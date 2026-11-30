(function ($) {
    'use strict';

    $(function () {
        if (typeof window.kintguSettings === 'undefined') {
            return;
        }

        function runChecksumRequest($btn, $status, $spinner, payload) {
            $btn.prop('disabled', true);
            $spinner.addClass('is-active');
            $status.text(window.kintguSettings.l10n.working);

            $.post(window.kintguSettings.ajaxUrl, payload)
                .done(function (resp) {
                    if (resp && resp.success && resp.data && resp.data.status) {
                        $status.text(resp.data.status);
                    } else {
                        $status.text(window.kintguSettings.l10n.error);
                    }
                })
                .fail(function () {
                    $status.text(window.kintguSettings.l10n.error);
                })
                .always(function () {
                    $btn.prop('disabled', false);
                    $spinner.removeClass('is-active');
                });
        }

        $(document).on('click', '.kintgu-generate', function () {
            var $btn = $(this);
            var file = $btn.data('plugin');
            var $row = $btn.closest('tr');
            var $status = $row.find('.kintgu-status');
            var $spin = $row.find('.spinner');

            runChecksumRequest($btn, $status, $spin, {
                action: 'kintgu_generate_checksum',
                nonce: window.kintguSettings.nonce,
                plugin_file: file
            });
        });

        $(document).on('click', '.kintgu-theme-generate', function () {
            var $btn = $(this);
            var theme = $btn.data('theme');
            var $row = $btn.closest('tr');
            var $status = $row.find('.kintgu-theme-status');
            var $spin = $row.find('.spinner');

            runChecksumRequest($btn, $status, $spin, {
                action: 'kintgu_generate_theme_checksum',
                nonce: window.kintguSettings.nonce,
                stylesheet: theme
            });
        });
    });
})(jQuery);

(function ($) {
    'use strict';

    $(function () {
        var $form = $('#ksplud-form');
        if (!$form.length) {
            return;
        }

        var field = function (name) {
            return $form.find('[name="ksplud_settings[' + name + ']"]');
        };

        var unsaved = false;

        /* タブ (読み込み直さずに切り替えるので、入力中の内容は消えない) */
        function showTab(tab) {
            $('.nav-tab-wrapper .nav-tab').each(function () {
                var on = $(this).data('tab') === tab;
                $(this).toggleClass('nav-tab-active', on);
                if (on) {
                    $(this).attr('aria-current', 'page');
                } else {
                    $(this).removeAttr('aria-current');
                }
            });
            $('.ksplud-panel').each(function () {
                this.hidden = $(this).data('panel') !== tab;
            });
            $('.ksplud-save').prop('hidden', tab === 'code');

            // 読み込み直しても、保存しても、同じタブに戻る
            var url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            url.searchParams.delete('settings-updated');
            window.history.replaceState(null, '', url.toString());
            $form.find('[name="_wp_http_referer"]').val(url.pathname + url.search);
        }

        $('.ksplud-wrap').on('click', 'a[data-tab]', function (e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey) {
                return;
            }
            e.preventDefault();
            showTab($(this).data('tab'));
            window.scrollTo(0, 0);
        });

        /* 項目の説明 */
        $('.ksplud-help').prop('hidden', true);
        $('.ksplud-tip').on('click', function () {
            var open = $(this).attr('aria-expanded') !== 'true';
            $(this).attr('aria-expanded', String(open));
            document.getElementById($(this).attr('aria-controls')).hidden = !open;
        });

        /* 表示位置 */
        field('display_position').on('change', function () {
            document.getElementById('ksplud-position-none').hidden = this.value !== 'none';
        });

        /* 投稿タイプの表 */
        var $body = $('.ksplud-types tbody');

        function refreshTypes() {
            $body.find('tr').each(function () {
                $(this).toggleClass('ksplud-off', !$(this).find('[data-col="on"]').prop('checked'));
            });
            $('.ksplud-all').each(function () {
                var $all = $body.find('input[type="checkbox"][data-col="' + $(this).data('col') + '"]');
                var checked = $all.filter(':checked').length;
                this.checked = checked > 0 && checked === $all.length;
                this.indeterminate = checked > 0 && checked < $all.length;
            });
            if ($body.find('[data-col="on"]:checked').length) {
                document.getElementById('ksplud-types-error').hidden = true;
            }
        }

        $('.ksplud-all').on('change', function () {
            $body.find('input[type="checkbox"][data-col="' + $(this).data('col') + '"]').prop('checked', this.checked);
            refreshTypes();
        });
        $body.on('change', 'input', refreshTypes);
        refreshTypes();

        /* 見本 */
        var $preview = $('#ksplud-preview');
        var $format = $('#ksplud-format');
        var $preset = $('#ksplud-format-preset');

        function refreshPreview(color) {
            var style = field('display_style').filter(':checked').val();
            var format = ($format.val().trim() || 'Y年n月j日') + (field('show_time').prop('checked') ? ' H:i' : '');

            $preview
                .removeClass('ksplud-pattern-badge ksplud-pattern-simple ksplud-pattern-box ksplud-pattern-line')
                .addClass('ksplud-pattern-' + field('design_pattern').filter(':checked').val());

            $.each({ published: field('published_text').val(), updated: field('updated_text').val() }, function (type, text) {
                var $date = $preview.find('.ksplud-date-' + type);
                var $label = $date.find('.ksplud-label');
                var $value = $date.find(type + '-date');

                $date.find('.ksplud-icon').toggle(style !== 'text_only');
                $label.text(text.trim() + ':').toggle(style !== 'icon_only' && text.trim() !== '').removeClass('ksplud-sr-only');
                $value.text(window.wp.date.dateI18n(format, $value.attr('datetime')));
            });

            if (typeof color === 'string') {
                $preview[0].style.setProperty('--ksplud-date-color', color);
            }
        }

        // PHP が出した見本に、いまの設定で隠れている部品 (アイコン・ラベル) が無いときは足す
        $preview.find('.ksplud-date').each(function () {
            var type = $(this).hasClass('ksplud-date-updated') ? 'updated' : 'published';
            if (!$(this).find('.ksplud-label').length) {
                $('<span class="ksplud-label"></span>').insertBefore($(this).find(type + '-date'));
            }
            if (!$(this).find('.ksplud-icon').length) {
                $(this).prepend($('#ksplud-icon-' + type).html());
            }
        });

        function refreshFormat() {
            var custom = $preset.val() === '';
            $format.toggle(custom);
            if (!custom) {
                $format.val($preset.val());
            }
        }

        $preset.on('change', function () {
            refreshFormat();
            if (this.value === '') {
                $format.trigger('focus');
            }
        });
        $preset.prop('hidden', false);
        refreshFormat();

        $('.color-picker').wpColorPicker({
            change: function (event, ui) {
                refreshPreview(ui.color.toString());
                markUnsaved();
            },
            clear: function () {
                refreshPreview('#0ea5e9');
                markUnsaved();
            }
        });

        $form.on('input change', function () {
            refreshPreview();
        });
        refreshPreview();

        /* 保存していない変更の知らせ */
        function markUnsaved() {
            unsaved = true;
            $('.ksplud-unsaved').text('保存していない変更があります');
        }

        $form.on('input change', markUnsaved);
        $(window).on('beforeunload', function (e) {
            if (unsaved) {
                e.preventDefault();
                return '';
            }
        });

        $form.on('submit', function (e) {
            if (!$body.find('[data-col="on"]:checked').length) {
                e.preventDefault();
                showTab('display');
                var error = document.getElementById('ksplud-types-error');
                error.hidden = false;
                error.scrollIntoView({ block: 'center' });
                return;
            }
            unsaved = false;
        });

        /* コピー */
        $('.ksplud-copy').on('click', function () {
            var button = this;
            var done = function (ok) {
                button.textContent = ok ? 'コピーしました' : 'コピーできません';
                setTimeout(function () {
                    button.textContent = 'コピー';
                }, 1600);
            };
            var copyOld = function () {
                var area = document.createElement('textarea');
                area.value = button.dataset.code;
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                var ok = false;
                try {
                    ok = document.execCommand('copy');
                } catch (err) {
                    ok = false;
                }
                area.remove();
                button.focus();
                done(ok);
            };
            // http のサイトでは navigator.clipboard が無い。あっても断られることがある
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(button.dataset.code).then(function () { done(true); }, copyOld);
            } else {
                copyOld();
            }
        });
    });
})(jQuery);

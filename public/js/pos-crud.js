window.PosUI = (function ($) {
    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function notify(message, type) {
        type = type || 'success';
        var icon = type === 'danger' ? 'fa-exclamation-circle' : 'fa-check-circle';
        var $container = $('#pos-alert-container');
        if (! $container.length) {
            $container = $('<div id="pos-alert-container" class="pos-alert-container" aria-live="polite"></div>').prependTo('.content');
        }

        var $alert = $(
            '<div class="alert alert-' + type + ' alert-dismissible">' +
            '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>' +
            '<i class="fa ' + icon + '"></i> ' + escapeHtml(message) +
            '</div>'
        );

        $container.empty().append($alert);
        if (type !== 'danger') {
            setTimeout(function () {
                $alert.fadeOut(250, function () { $(this).remove(); });
            }, 3500);
        }
    }

    function confirm(message, onConfirm, confirmLabel) {
        var $modal = $('#pos-confirm-modal');
        if (! $modal.length) {
            $modal = $(
                '<div class="modal fade" id="pos-confirm-modal" tabindex="-1" role="dialog" aria-labelledby="pos-confirm-title">' +
                    '<div class="modal-dialog modal-sm" role="document">' +
                        '<div class="modal-content">' +
                            '<div class="modal-header">' +
                                '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>' +
                                '<h4 class="modal-title" id="pos-confirm-title">Confirm Action</h4>' +
                            '</div>' +
                            '<div class="modal-body"><p class="pos-confirm-message" style="margin:0;"></p></div>' +
                            '<div class="modal-footer">' +
                                '<button type="button" class="btn btn-sm btn-default btn-flat" data-dismiss="modal">Cancel</button>' +
                                '<button type="button" class="btn btn-sm btn-danger btn-flat pos-confirm-accept"></button>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            ).appendTo('body');
        }

        $modal.find('.pos-confirm-message').text(message);
        $modal.find('.pos-confirm-accept')
            .text(confirmLabel || 'Delete')
            .off('click')
            .on('click', function () {
                $modal.modal('hide');
                if (typeof onConfirm === 'function') onConfirm();
            });

        $modal.modal('show');
    }

    function extractError(xhr, fallback) {
        if (xhr && xhr.responseJSON) {
            if (xhr.responseJSON.errors) {
                var keys = Object.keys(xhr.responseJSON.errors);
                if (keys.length && xhr.responseJSON.errors[keys[0]].length) {
                    return xhr.responseJSON.errors[keys[0]][0];
                }
            }
            if (xhr.responseJSON.message) {
                return xhr.responseJSON.message;
            }
            if (typeof xhr.responseJSON === 'string') {
                return xhr.responseJSON;
            }
        }
        return fallback || 'An unexpected error occurred.';
    }

    function showFormError($form, message) {
        var $err = $form.find('.pos-form-error');
        if (! $err.length) {
            $err = $('<div class="alert alert-danger pos-form-error" role="alert"></div>').prependTo($form.find('.modal-body'));
        }
        $err.text(message).show();
    }

    function clearFormError($form) {
        $form.find('.pos-form-error').hide().text('');
        $form.find('.form-group').removeClass('has-error has-danger');
        $form.find('.help-block.with-errors').empty();
    }

    function setLoading($btn, loading) {
        if (! $btn || ! $btn.length) return;
        if (loading) {
            $btn.data('orig-html', $btn.html());
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
        } else {
            var orig = $btn.data('orig-html');
            if (orig) $btn.html(orig);
            $btn.prop('disabled', false);
        }
    }

    function debounce(fn, wait) {
        var timer;
        return function () {
            var ctx = this;
            var args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () {
                fn.apply(ctx, args);
            }, wait);
        };
    }

    function initModalCrud(table, opts) {
        var $modal = $('#modal-form');
        var $form = $modal.find('form');

        $form.validator().on('submit', function (e) {
            if (! e.isDefaultPrevented()) {
                e.preventDefault();
                clearFormError($form);
                var $btn = $form.find('button[type="submit"], .modal-footer button:not([type="button"])').first();
                setLoading($btn, true);

                $.post($form.attr('action'), $form.serialize())
                    .done(function (res) {
                        $modal.modal('hide');
                        table.ajax.reload(null, false);
                        notify((res && res.message) || 'Saved successfully.');
                    })
                    .fail(function (xhr) {
                        showFormError($form, extractError(xhr, 'Unable to save data.'));
                    })
                    .always(function () {
                        setLoading($btn, false);
                    });
            }
        });

        window.addForm = function (url) {
            clearFormError($form);
            $form[0].reset();
            $form.attr('action', url);
            $form.find('[name=_method]').val('post');
            $modal.find('.modal-title').text(opts.addTitle || 'Add Record');
            if (opts.onAdd) opts.onAdd($form);
            $modal.modal('show');
            setTimeout(function () {
                $form.find('input:visible:not([readonly]), textarea:visible').first().focus();
            }, 250);
        };

        window.editForm = function (url) {
            clearFormError($form);
            $form[0].reset();
            $form.attr('action', url);
            $form.find('[name=_method]').val('put');
            $modal.find('.modal-title').text(opts.editTitle || 'Edit Record');
            if (opts.onEdit) opts.onEdit($form);
            $modal.modal('show');

            $.get(url)
                .done(function (response) {
                    if (opts.populate) opts.populate($form, response);
                    setTimeout(function () {
                        $form.find('input:visible:not([readonly]), textarea:visible').first().focus();
                    }, 250);
                })
                .fail(function (xhr) {
                    $modal.modal('hide');
                    notify(extractError(xhr, 'Unable to load record.'), 'danger');
                });
        };

        window.deleteData = function (url) {
            confirm('Are you sure you want to delete this record? This action cannot be undone.', function () {
                $.post(url, {
                    _token: $('[name=csrf-token]').attr('content'),
                    _method: 'delete'
                })
                    .done(function () {
                        table.ajax.reload(null, false);
                        notify('Record deleted.');
                    })
                    .fail(function (xhr) {
                        notify(extractError(xhr, 'Unable to delete record.'), 'danger');
                    });
            }, 'Delete');
        };
    }

    return {
        notify: notify,
        confirm: confirm,
        extractError: extractError,
        showFormError: showFormError,
        clearFormError: clearFormError,
        setLoading: setLoading,
        debounce: debounce,
        initModalCrud: initModalCrud
    };
})(jQuery);

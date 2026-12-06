/**
 * Admin v2 — hành vi cho các trang đã chuyển sang giao diện mới (body.adm-v2).
 * Mỗi module chỉ chạy khi tìm thấy data-attribute tương ứng nên an toàn cho trang cũ.
 */

function foldText(value) {
    return String(value || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/đ/g, 'd')
        .trim();
}

/* Lọc cây danh mục: tìm theo tên/URL + lọc trạng thái, giữ lại danh mục cha để không mất ngữ cảnh. */
function initListFilter() {
    var $bar = $('[data-adm-filter]');

    if (!$bar.length) {
        return;
    }

    var $input = $bar.find('[data-adm-filter-input]');
    var $buttons = $bar.find('[data-adm-filter-status]');
    var $note = $bar.find('[data-adm-filter-note]');
    var $rows = $('[data-adm-row]');
    var $empty = $('[data-adm-filter-empty]');
    var status = 'all';
    var byId = {};

    $rows.each(function () {
        var $row = $(this);
        byId[String($row.data('id'))] = $row;
        $row.data('fold', foldText($row.data('search')));
    });

    function apply() {
        var query = foldText($input.val());
        var visible = {};
        var matches = 0;

        $rows.each(function () {
            var $row = $(this);
            var okText = !query || $row.data('fold').indexOf(query) !== -1;
            var okStatus = status === 'all' || $row.data('status') === status;

            if (okText && okStatus) {
                matches++;
                visible[String($row.data('id'))] = true;

                var parentId = String($row.data('parent') || '');
                var guard = 0;
                while (parentId && byId[parentId] && guard < 20) {
                    visible[parentId] = visible[parentId] || 'context';
                    parentId = String(byId[parentId].data('parent') || '');
                    guard++;
                }
            }
        });

        $rows.each(function () {
            var $row = $(this);
            var state = visible[String($row.data('id'))];
            $row.prop('hidden', !state);
            $row.css('opacity', state === 'context' ? 0.55 : '');
        });

        var filtering = query || status !== 'all';
        $empty.toggle(filtering && matches === 0);
        $note.text(filtering ? matches + ' / ' + $rows.length + ' danh mục khớp' : '');
    }

    $input.on('input', apply);

    $buttons.on('click', function () {
        status = $(this).data('adm-filter-status');
        $buttons.attr('aria-pressed', 'false');
        $(this).attr('aria-pressed', 'true');
        apply();
    });

    $('[data-adm-filter-reset]').on('click', function () {
        $input.val('');
        $buttons.first().trigger('click');
        $input.trigger('focus');
    });

    $(document).on('keydown', function (event) {
        if (event.key === '/' && !$(event.target).is('input, textarea, select, [contenteditable]')) {
            event.preventDefault();
            $input.trigger('focus');
        }
    });
}

/* Bộ đếm ký tự cho trường SEO. */
function initCounters() {
    $('[data-adm-count]').each(function () {
        var $field = $(this);
        var max = parseInt($field.data('adm-count'), 10);
        var min = parseInt($field.data('adm-count-min'), 10) || 0;
        var $counter = $('[data-adm-counter-for="' + this.id + '"]');

        function render() {
            var length = ($field.val() || '').length;
            var hint = length === 0 ? 'Đang để trống' : (length > max ? 'Quá dài' : (length < min ? 'Hơi ngắn' : 'Độ dài tốt'));
            $counter
                .text(length + ' / ' + max + ' · ' + hint)
                .toggleClass('is-over', length > max)
                .toggleClass('is-good', length >= min && length <= max);
        }

        $field.on('input change', render);
        render();
    });
}

/* Xem trước kết quả Google từ tên, slug, danh mục cha và meta SEO. */
function initSerpPreview() {
    var $box = $('[data-adm-serp]');

    if (!$box.length) {
        return;
    }

    var parentUrls = $box.data('parent-urls') || {};
    var host = $box.data('host');
    var $name = $($box.data('name-input'));
    var $url = $($box.data('url-input'));
    var $parent = $($box.data('parent-input'));
    var $title = $($box.data('title-input'));
    var $desc = $($box.data('desc-input'));

    function render() {
        var slug = $url.val() || 'duong-dan';
        var parentSlug = parentUrls['c' + $parent.val()];
        var crumbs = [host].concat(parentSlug ? [parentSlug, slug] : [slug]);
        var title = $title.val() || $name.val() || 'Tiêu đề danh mục';
        var desc = $desc.val() || 'Chưa có mô tả SEO — Google sẽ tự trích một đoạn nội dung trên trang.';

        $box.find('[data-serp-url]').text(crumbs.join(' › '));
        $box.find('[data-serp-title]').text(title);
        $box.find('[data-serp-desc]').text(desc);
    }

    $name.add($url).add($parent).add($title).add($desc).on('input change keyup', render);
    render();
}

/* Ctrl/Cmd + S để lưu form. */
function initSaveShortcut() {
    var $submit = $('[data-adm-form] [data-adm-primary-submit]').first();

    if (!$submit.length) {
        return;
    }

    $(document).on('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && (event.key === 's' || event.key === 'S')) {
            event.preventDefault();
            $submit.trigger('click');
        }
    });
}

/* Đưa tên mục cần xoá vào modal xác nhận dùng chung. */
function initDeleteName() {
    $(document).on('submit', 'form[data-confirm-name]', function () {
        var target = $(this).data('confirm-target');

        if (target) {
            $(target).find('[data-confirm-name-slot]').text('“' + $(this).data('confirm-name') + '”');
        }
    });
}

/* Đếm số dòng đã chọn cho thanh thao tác hàng loạt (form[data-adm-bulk]). */
function initBulkCount() {
    $('[data-adm-bulk]').each(function () {
        var $form = $(this);
        var formId = $form.attr('id');
        var $count = $form.find('[data-adm-bulk-count]');

        function update() {
            var checked = $('[data-bulk-check][form="' + formId + '"]:checked').length;

            $count.text(checked);
            $form.toggleClass('has-selection', checked > 0);
        }

        $(document).on('change', '[data-bulk-check], [data-bulk-check-all]', function () {
            // admin.js cập nhật trạng thái "chọn tất cả" trong cùng sự kiện change
            window.setTimeout(update, 0);
        });

        update();
    });
}

/* Bộ lọc server-side: đổi select là lọc ngay; phím "/" để tới ô tìm kiếm. */
function initServerFilter() {
    $('[data-adm-autosubmit]').on('change', function () {
        var form = this.form;

        if (form) {
            form.submit();
        }
    });

    var $search = $('[data-adm-search-shortcut]').first();

    if (!$search.length) {
        return;
    }

    $(document).on('keydown', function (event) {
        if (event.key === '/' && !$(event.target).is('input, textarea, select, [contenteditable]')) {
            event.preventDefault();
            $search.trigger('focus');
        }
    });
}

/* Nút sao chép đường dẫn: [data-adm-copy="#input-id"] (delegated, chạy cả trong modal AJAX). */
function initCopyButtons() {
    $(document).on('click', '[data-adm-copy]', function () {
        var $btn = $(this);
        var $source = $($btn.attr('data-adm-copy'));
        var value = $source.val() || $source.text();

        if (!value) {
            return;
        }

        var done = function () {
            var original = $btn.data('admCopyLabel') || $btn.html();
            $btn.data('admCopyLabel', original);
            $btn.html('<i class="fa fa-check" aria-hidden="true"></i> Đã sao chép');
            window.clearTimeout($btn.data('admCopyTimer'));
            $btn.data('admCopyTimer', window.setTimeout(function () {
                $btn.html(original);
            }, 1600));
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(value).then(done, function () {
                $source.trigger('select');
            });
        } else {
            $source.trigger('focus').trigger('select');
            try {
                document.execCommand('copy');
                done();
            } catch (e) { /* để người dùng tự Ctrl+C */ }
        }
    });
}

$(function () {
    initCopyButtons();

    if (!document.body.classList.contains('adm-v2')) {
        return;
    }

    initListFilter();
    initCounters();
    initSerpPreview();
    initSaveShortcut();
    initDeleteName();
    initBulkCount();
    initServerFilter();
});

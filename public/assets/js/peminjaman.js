/**
 * JavaScript kecil untuk aplikasi Peminjaman Alat.
 * 1. Tombol modal dengan atribut data-fill / data-action mengisi form di dalam modal.
 * 2. Tabel .datatable memakai DataTables (pencarian + pagination).
 * 3. Tombol tampil/sembunyi password di halaman login.
 */
document.addEventListener('DOMContentLoaded', function () {
    // --- Switch tema gelap / cerah ---
    var themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        var themeIcon = themeToggle.querySelector('.material-icons-outlined');
        var root = document.documentElement;

        var applyTheme = function (theme, persist) {
            root.setAttribute('data-theme', theme);
            root.setAttribute('data-bs-theme', theme);

            if (persist) {
                localStorage.setItem('alton-theme', theme);
            }

            if (themeIcon) {
                themeIcon.textContent = theme === 'dark' ? 'light_mode' : 'dark_mode';
            }

            var label = theme === 'dark' ? 'Ganti ke tema cerah' : 'Ganti ke tema gelap';
            themeToggle.setAttribute('aria-label', label);
            themeToggle.setAttribute('title', label);
        };

        applyTheme(root.getAttribute('data-theme') === 'light' ? 'light' : 'dark', false);

        themeToggle.addEventListener('click', function () {
            applyTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark', true);
        });
    }

    if (window.feather) {
        feather.replace();
    }

    // --- Tabel dengan pencarian & pagination (gaya Material UI) ---
    if (window.jQuery && jQuery.fn.DataTable) {
        var muiPaginateIcon = function (icon) {
            return '<span class="material-icons-outlined" aria-hidden="true">' + icon + '</span>';
        };

        jQuery('table.datatable').each(function () {
            jQuery(this).DataTable({
                pageLength: 10,
                lengthMenu: [10, 25, 50],
                order: [],
                pagingType: 'simple_numbers',
                dom: "<'mui-table-toolbar'<'mui-table-length'l><'mui-table-search'f>>t<'mui-table-footer'<'mui-table-info'i><'mui-table-pagination'p>>",
                columnDefs: [{ orderable: false, targets: 'no-sort' }],
                language: {
                    emptyTable: 'Belum ada data.',
                    zeroRecords: 'Data tidak ditemukan.',
                    search: '',
                    searchPlaceholder: 'Cari data...',
                    lengthMenu: 'Baris per halaman _MENU_',
                    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                    infoEmpty: 'Menampilkan 0 dari 0 data',
                    infoFiltered: '(difilter dari _MAX_ total data)',
                    paginate: {
                        first: muiPaginateIcon('first_page'),
                        previous: muiPaginateIcon('chevron_left'),
                        next: muiPaginateIcon('chevron_right'),
                        last: muiPaginateIcon('last_page'),
                    },
                },
            });

            // Ikon pencarian MUI di dalam input bawaan DataTables.
            var $wrapper = jQuery(this).closest('.dataTables_wrapper');

            $wrapper
                .find('.dataTables_filter label')
                .addClass('mui-search-label')
                .prepend('<span class="material-icons-outlined mui-search-icon" aria-hidden="true">search</span>');

            $wrapper.find('.dataTables_filter input').attr('aria-label', 'Cari data');
        });
    }

    // --- Tombol password di halaman login ---
    var toggle = document.getElementById('togglePassword');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var input = document.getElementById('password');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            var toggleIcon = toggle.querySelector('.material-icons-outlined');
            if (toggleIcon) {
                toggleIcon.textContent = show ? 'visibility_off' : 'visibility';
            }
        });
    }
});

/**
 * Tombol pemicu modal:
 *   data-bs-toggle="modal" data-bs-target="#idModal"
 *   data-action="url form"       (opsional) mengisi action form modal
 *   data-method="POST|PUT"       (opsional) PUT mengaktifkan input _method
 *   data-title="Judul modal"     (opsional)
 *   data-fill='{"name":"..."}'   (opsional) mengisi input name="..." dan [data-fill-text="..."]
 */
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-bs-toggle="modal"]');
    if (!button) return;

    var modal = document.querySelector(button.getAttribute('data-bs-target'));
    var form = modal && modal.querySelector('form');
    if (!form) return;

    if (button.dataset.action) form.action = button.dataset.action;

    var method = form.querySelector('[name="_method"][data-toggle-method]');
    if (method) method.disabled = (button.dataset.method || 'POST') === 'POST';

    if (button.dataset.title) {
        var title = modal.querySelector('.modal-title');
        if (title) title.textContent = button.dataset.title;
    }

    if (button.hasAttribute('data-reset')) form.reset();

    var values = button.dataset.fill ? JSON.parse(button.dataset.fill) : {};
    Object.keys(values).forEach(function (key) {
        var value = values[key] === null ? '' : values[key];
        var field = form.querySelector('[name="' + key + '"]');
        if (field) field.value = value;
        modal.querySelectorAll('[data-fill-text="' + key + '"]').forEach(function (el) {
            el.textContent = value;
        });
    });
});

/**
 * Pratinjau foto alat sebelum disimpan (modal #photoModal).
 * Tombol pemicu memakai data-photo-url untuk foto saat ini.
 */
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('photoModal');
    if (!modal) return;

    var preview = modal.querySelector('[data-photo-preview]');
    var input = modal.querySelector('[data-photo-input]');
    if (!preview || !input) return;

    var objectUrl = null;
    var defaultSrc = preview.dataset.defaultSrc || preview.src;

    modal.addEventListener('show.bs.modal', function (event) {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        var trigger = event.relatedTarget;
        preview.src = trigger && trigger.dataset.photoUrl ? trigger.dataset.photoUrl : defaultSrc;
        input.value = '';
    });

    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) return;

        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
    });
});

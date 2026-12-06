/**
 * JavaScript kecil untuk aplikasi Peminjaman Alat.
 * 1. Tabel .datatable memakai DataTables (pencarian + pagination).
 * 2. Integrasi kecil dengan Alpine.js (lihat alpine-setup.js) untuk modal,
 *    validasi form, dan alert.
 */
document.addEventListener('DOMContentLoaded', function () {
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
    // (sekarang ditangani Alpine.js di login.blade.php)
});

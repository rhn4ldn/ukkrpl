/**
 * Setup Alpine.js untuk aplikasi Peminjaman Alat.
 *
 * File ini dimuat SEBELUM Alpine mulai berjalan agar listener `alpine:init`
 * sudah terdaftar.
 *
 * Isi:
 * 1. Store `theme` — tema gelap / cerah.
 * 2. Komponen `modalForm` — modal generik: data-fill, data-action, pratinjau foto.
 * 3. Komponen `loanRequestForm` — info stok & validasi tanggal pada modal pengajuan.
 * 4. Komponen `loanForm` — validasi stok/tanggal pada form tambah-ubah peminjaman.
 * 5. Komponen `autoDismissAlert` — alert sukses menutup sendiri, jeda saat di-hover.
 */
document.addEventListener('alpine:init', function () {
    // --- Tema gelap / cerah ---
    // Atribut awal sudah dipasang oleh inline script di <head> supaya tidak berkedip.
    Alpine.store('theme', {
        current: document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark',

        get icon() {
            return this.current === 'dark' ? 'light_mode' : 'dark_mode';
        },

        get label() {
            return this.current === 'dark' ? 'Ganti ke tema cerah' : 'Ganti ke tema gelap';
        },

        apply: function (theme, persist) {
            this.current = theme;
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);

            if (persist) {
                try {
                    localStorage.setItem('rentify-theme', theme);
                } catch (e) {
                    // localStorage bisa diblokir (mode privat); tema tetap berlaku untuk sesi ini.
                }
            }
        },

        toggle: function () {
            this.apply(this.current === 'dark' ? 'light' : 'dark', true);
        },
    });

    /**
     * Isi form modal dari tombol pemicu.
     * Kontrak atribut sama seperti sebelumnya:
     *   data-action, data-method, data-title, data-reset, data-fill, data-password-required.
     */
    function fillModalFromTrigger(modal, trigger) {
        if (!modal || !trigger) return;

        var form = modal.querySelector('form');
        if (!form) return;

        if (trigger.dataset.action) form.action = trigger.dataset.action;

        var method = form.querySelector('[name="_method"][data-toggle-method]');
        if (method) method.disabled = (trigger.dataset.method || 'POST') === 'POST';

        if (trigger.dataset.title) {
            var title = modal.querySelector('.modal-title');
            if (title) title.textContent = trigger.dataset.title;
        }

        // Tombol "Tambah Pengguna" mewajibkan password; tombol "Ubah" tidak.
        var password = form.querySelector('[name="password"]');
        if (password) {
            password.required = trigger.hasAttribute('data-password-required');
        }

        if (trigger.hasAttribute('data-reset')) form.reset();

        var values = trigger.dataset.fill ? JSON.parse(trigger.dataset.fill) : {};
        Object.keys(values).forEach(function (key) {
            var value = values[key] === null ? '' : values[key];
            var field = form.querySelector('[name="' + key + '"]');

            if (field) {
                field.value = value;
                // Beri tahu Alpine.js (x-model) bahwa nilai berubah.
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }

            modal.querySelectorAll('[data-fill-text="' + key + '"]').forEach(function (el) {
                el.textContent = value;
            });
        });
    }

    // --- Modal generik (hapus, tolak, konfirmasi, tambah/ubah) ---
    // config.photo = true menambahkan pratinjau foto sebelum diunggah (modal #photoModal).
    Alpine.data('modalForm', function (config) {
        config = config || {};

        return {
            objectUrl: null,

            init: function () {
                // Event Bootstrap memakai titik (show.bs.modal), jadi didaftarkan
                // lewat addEventListener, bukan direktif x-on.
                this._onShow = this.onShow.bind(this);
                this._onHidden = this.onHidden.bind(this);
                this.$el.addEventListener('show.bs.modal', this._onShow);
                this.$el.addEventListener('hidden.bs.modal', this._onHidden);
            },

            destroy: function () {
                this.$el.removeEventListener('show.bs.modal', this._onShow);
                this.$el.removeEventListener('hidden.bs.modal', this._onHidden);
                this.revoke();
            },

            onShow: function (event) {
                fillModalFromTrigger(this.$el, event.relatedTarget);

                if (!config.photo) return;

                var preview = this.$el.querySelector('[data-photo-preview]');
                var input = this.$el.querySelector('[data-photo-input]');
                if (!preview || !input) return;

                this.revoke();
                var trigger = event.relatedTarget;
                preview.src = trigger && trigger.dataset.photoUrl
                    ? trigger.dataset.photoUrl
                    : (preview.dataset.defaultSrc || preview.src);
                input.value = '';
            },

            onFileChange: function (event) {
                var file = event.target.files && event.target.files[0];
                if (!file) return;

                var preview = this.$el.querySelector('[data-photo-preview]');
                if (!preview) return;

                this.revoke();
                this.objectUrl = URL.createObjectURL(file);
                preview.src = this.objectUrl;
            },

            onHidden: function () {
                if (config.photo) this.revoke();
            },

            revoke: function () {
                if (this.objectUrl) {
                    URL.revokeObjectURL(this.objectUrl);
                    this.objectUrl = null;
                }
            },
        };
    });

    // --- Modal pengajuan peminjaman ---
    // config.stocks: { [toolId]: available_stock }
    Alpine.data('loanRequestForm', function (config) {
        config = config || {};

        return {
            stocks: config.stocks || {},
            toolId: config.toolId || '',
            quantity: config.quantity != null ? Number(config.quantity) : 1,
            loanDate: config.loanDate || '',
            dueDate: config.dueDate || '',

            get hasTool() {
                return this.toolId !== '' && this.toolId !== null;
            },

            get maxStock() {
                return this.hasTool ? Number(this.stocks[this.toolId] || 0) : 0;
            },

            get overStock() {
                return this.hasTool && Number(this.quantity) > this.maxStock;
            },

            init: function () {
                // Saat alat berubah (termasuk lewat data-fill), jaga jumlah tetap wajar.
                this.$watch('toolId', function () {
                    if (this.hasTool && Number(this.quantity) > this.maxStock) {
                        this.quantity = Math.max(1, this.maxStock);
                    }
                    if (this.hasTool && Number(this.quantity) < 1) {
                        this.quantity = 1;
                    }
                });

                // Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.
                this.$watch('loanDate', function () {
                    if (this.loanDate && this.dueDate && this.dueDate < this.loanDate) {
                        this.dueDate = this.loanDate;
                    }
                });
            },
        };
    });

    // --- Form tambah / ubah peminjaman (admin) ---
    // config.stocks: { [toolId]: available_stock }; config.locked: alat & jumlah tidak bisa diubah.
    Alpine.data('loanForm', function (config) {
        config = config || {};

        return {
            stocks: config.stocks || {},
            locked: !!config.locked,
            toolId: config.toolId || '',
            quantity: config.quantity != null ? Number(config.quantity) : 1,
            loanDate: config.loanDate || '',
            dueDate: config.dueDate || '',

            get hasTool() {
                return this.toolId !== '' && this.toolId !== null;
            },

            get maxStock() {
                return this.hasTool ? Number(this.stocks[this.toolId] || 0) : 0;
            },

            get overStock() {
                return !this.locked && this.hasTool && Number(this.quantity) > this.maxStock;
            },

            get dateInvalid() {
                return this.loanDate !== '' && this.dueDate !== '' && this.dueDate < this.loanDate;
            },

            get canSubmit() {
                return !this.overStock && !this.dateInvalid;
            },

            init: function () {
                this.$watch('loanDate', function () {
                    if (this.dateInvalid) this.dueDate = this.loanDate;
                });
            },
        };
    });

    // --- Alert yang menutup sendiri ---
    Alpine.data('autoDismissAlert', function (config) {
        config = config || {};

        return {
            timer: null,
            remaining: 0,
            startedAt: 0,

            init: function () {
                var delay = Number(config.delay || 0);
                if (delay > 0) this.start(delay);
            },

            start: function (delay) {
                this.remaining = delay;
                this.startedAt = Date.now();
                this.timer = setTimeout(this.close.bind(this), delay);
            },

            pause: function () {
                if (!this.timer) return;
                clearTimeout(this.timer);
                this.timer = null;
                this.remaining -= Date.now() - this.startedAt;
            },

            resume: function () {
                if (this.timer || this.remaining <= 0) return;
                this.start(this.remaining);
            },

            close: function () {
                if (window.bootstrap && window.bootstrap.Alert) {
                    window.bootstrap.Alert.getOrCreateInstance(this.$el).close();
                } else {
                    this.$el.remove();
                }
            },

            destroy: function () {
                if (this.timer) clearTimeout(this.timer);
            },
        };
    });
});

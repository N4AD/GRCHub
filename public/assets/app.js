/* Small progressive enhancements. All application data is saved by Laravel. */
(() => {
    'use strict';

    const sidebar = document.querySelector('#main-sidebar');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const overlay = document.querySelector('[data-sidebar-close]');
    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('open');
        sidebarToggle?.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('sidebar-is-open');
    };

    sidebarToggle?.addEventListener('click', () => {
        const opening = !sidebar.classList.contains('open');
        sidebar.classList.toggle('open', opening);
        overlay.classList.toggle('open', opening);
        sidebarToggle.setAttribute('aria-expanded', String(opening));
        document.body.classList.toggle('sidebar-is-open', opening);
        if (opening) sidebar.querySelector('a')?.focus();
    });
    overlay?.addEventListener('click', () => { closeSidebar(); sidebarToggle?.focus(); });
    document.addEventListener('keydown', (event) => {
        if (!sidebar?.classList.contains('open')) return;
        if (event.key === 'Escape') { closeSidebar(); sidebarToggle?.focus(); }
        if (event.key === 'Tab') {
            const controls = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
            const first = controls[0], last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        }
    });
    window.matchMedia('(min-width: 861px)').addEventListener('change', (event) => { if (event.matches) closeSidebar(); });

    document.querySelectorAll('[data-demo-email]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('email').value = button.dataset.demoEmail;
            document.getElementById('password').value = button.dataset.demoPassword;
            document.querySelectorAll('[data-demo-email]').forEach((item) => item.classList.toggle('selected', item === button));
            const message = document.querySelector('[data-demo-status]');
            if (message) message.textContent = `Akun ${button.dataset.demoEmail} sudah terisi. Klik Masuk ke workspace untuk melanjutkan.`;
            document.querySelector('.login-submit')?.focus();
        });
    });

    const attachments = document.querySelector('[data-attachments]');
    const previews = document.querySelector('[data-file-preview]');
    const fileError = document.querySelector('[data-file-error]');
    const updateFiles = () => {
        const files = [...attachments.files];
        const totalSize = files.reduce((total, file) => total + file.size, 0);
        let problem = '';
        if (files.length > 3) problem = 'Pilih maksimal 3 file.';
        else if (files.some((file) => file.size > 1024 * 1024)) problem = 'Ukuran setiap file maksimal 1 MB.';
        else if (totalSize > 2 * 1024 * 1024) problem = 'Ukuran seluruh lampiran maksimal 2 MB.';
        else if (files.some((file) => !/\.(pdf|png|jpe?g|txt)$/i.test(file.name))) problem = 'Gunakan file PDF, PNG, JPG, atau TXT.';
        attachments.setCustomValidity(problem);
        fileError.textContent = problem;
        previews.replaceChildren();
        files.forEach((file) => {
            const item = document.createElement('div');
            item.className = 'attachment-item';
            const details = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = file.name;
            const size = document.createElement('small');
            size.textContent = `${(file.size / 1024).toFixed(1)} KB · Siap dilampirkan`;
            details.append(name, size);
            item.append(details);
            previews.append(item);
        });
        if (files.length) {
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'text-link clear-files';
            clear.textContent = 'Hapus pilihan file';
            clear.addEventListener('click', () => { attachments.value = ''; updateFiles(); attachments.focus(); });
            previews.append(clear);
        }
    };
    attachments?.addEventListener('change', updateFiles);

    const statusSelect = document.querySelector('[data-status-select]');
    const resolution = document.querySelector('[data-resolution]');
    const updateResolution = () => {
        if (!statusSelect || !resolution) return;
        resolution.required = ['resolved', 'closed'].includes(statusSelect.value);
    };
    statusSelect?.addEventListener('change', updateResolution);
    updateResolution();

    document.querySelector('[data-validation-summary]')?.focus();
})();

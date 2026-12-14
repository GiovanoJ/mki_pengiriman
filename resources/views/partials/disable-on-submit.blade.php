<script>
(function () {
    const restore = (btn) => {
        btn.disabled = false;
        if (btn.dataset.originalText !== undefined) {
            btn.textContent = btn.dataset.originalText;
            delete btn.dataset.originalText;
        }
    };

    document.querySelectorAll('form[data-disable-on-submit]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const btn = e.submitter || form.querySelector('button[type="submit"], button:not([type="button"])');
            if (!btn || e.defaultPrevented) return;
            setTimeout(function () {
                btn.dataset.originalText = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Memproses...';
            }, 0);
        });
    });

    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.querySelectorAll('form[data-disable-on-submit] button[disabled]').forEach(restore);
        }
    });
})();
</script>
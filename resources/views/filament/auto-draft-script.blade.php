@if (! request()->routeIs('filament.*.auth.*'))
<div
    id="batani-draft-toast"
    style="display: none;"
    class="fixed bottom-4 right-4 z-50 flex items-center gap-3 rounded-xl border border-amber-300/80 bg-white/95 px-3.5 py-2 text-xs font-medium text-slate-700 shadow-lg backdrop-blur-md dark:border-amber-500/40 dark:bg-gray-900/95 dark:text-gray-200"
>
    <span id="batani-draft-label">Draft pengisian dipulihkan</span>
    <button
        id="batani-draft-clear"
        type="button"
        class="rounded-lg bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-700 transition hover:bg-amber-500/25 dark:text-amber-300"
    >
        Hapus Draft
    </button>
</div>

<script>
(() => {
    const STORAGE_PREFIX = 'batani:admin-draft:';
    const MAX_AGE_MS = 1000 * 60 * 60 * 24 * 3; // 3 hari

    let saveTimer = null;
    let isRestoring = false;
    let activePath = null;

    function getDraftKey(path = window.location.pathname) {
        return STORAGE_PREFIX + path;
    }

    function isFormPage() {
        const path = window.location.pathname;
        if (!path.startsWith('/admin') || path.includes('/login')) {
            return false;
        }
        return Boolean(document.querySelector('form[wire\\:submit], form.fi-form, .fi-fo-component-ctn'));
    }

    function getMainFormWire() {
        const form = document.querySelector('form[wire\\:submit], main form');
        if (!form) return null;
        const root = form.closest('[wire\\:id]');
        if (!root || typeof window.Livewire === 'undefined') return null;
        const wireId = root.getAttribute('wire:id');
        if (!wireId) return null;
        try {
            const wire = window.Livewire.find(wireId);
            if (!wire || typeof wire.get !== 'function') return null;
            const data = wire.get('data');
            return data && typeof data === 'object' ? { wire, form, wireId } : null;
        } catch {
            return null;
        }
    }

    function getExcludedKeys(form) {
        const excluded = new Set(['password', 'password_confirmation', 'current_password']);
        if (!form) return excluded;

        // Abaikan field FileUpload / FilePond dan input password.
        form.querySelectorAll('input[type="file"], input[type="password"], .filepond--root').forEach((el) => {
            const wrapper = el.closest('[data-field-wrapper], .fi-fo-field-wrp');
            if (!wrapper) return;
            const labelled = wrapper.querySelector('[id^="data."], [name^="data."]');
            if (labelled) {
                const raw = labelled.getAttribute('id') || labelled.getAttribute('name') || '';
                const key = raw.replace(/^data\./, '').split('.')[0];
                if (key) excluded.add(key);
            }
            const wireModelEl = wrapper.querySelector('[wire\\:model], [wire\\:model\\.live], [wire\\:model\\.blur]');
            if (wireModelEl) {
                const attr = Array.from(wireModelEl.attributes).find((a) => a.name.startsWith('wire:model'));
                if (attr?.value) {
                    const key = attr.value.replace(/^data\./, '').split('.')[0];
                    if (key) excluded.add(key);
                }
            }
        });

        return excluded;
    }

    function sanitizeData(data, excluded) {
        if (!data || typeof data !== 'object') return {};
        const clean = {};
        for (const [key, val] of Object.entries(data)) {
            if (excluded.has(key)) continue;
            // Lewati objek FileUpload berbasis UUID dari Livewire/Filament.
            if (
                val &&
                typeof val === 'object' &&
                !Array.isArray(val) &&
                Object.keys(val).some((k) => /^[0-9a-f-]{20,}$/i.test(k))
            ) {
                continue;
            }
            clean[key] = val;
        }
        return clean;
    }

    function showToast(text, showClear = true) {
        const toast = document.getElementById('batani-draft-toast');
        const label = document.getElementById('batani-draft-label');
        const clearBtn = document.getElementById('batani-draft-clear');
        if (!toast || !label || !clearBtn) return;
        label.textContent = text;
        clearBtn.style.display = showClear ? 'inline-flex' : 'none';
        toast.style.display = 'flex';
    }

    function hideToast() {
        const toast = document.getElementById('batani-draft-toast');
        if (toast) toast.style.display = 'none';
    }

    function clearDraft(path = window.location.pathname) {
        try {
            localStorage.removeItem(getDraftKey(path));
        } catch {}
    }

    function saveDraftNow() {
        if (isRestoring || !isFormPage()) return;
        const ctx = getMainFormWire();
        if (!ctx) return;

        const excluded = getExcludedKeys(ctx.form);
        const clean = sanitizeData(ctx.wire.get('data'), excluded);

        try {
            localStorage.setItem(
                getDraftKey(),
                JSON.stringify({
                    savedAt: Date.now(),
                    data: clean,
                }),
            );
        } catch {}
    }

    function scheduleSave() {
        if (isRestoring) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveDraftNow, 400);
    }

    function restoreDraftIfAny() {
        if (!isFormPage()) {
            hideToast();
            return;
        }

        const ctx = getMainFormWire();
        if (!ctx) return;

        let parsed = null;
        try {
            const raw = localStorage.getItem(getDraftKey());
            if (!raw) {
                hideToast();
                return;
            }
            parsed = JSON.parse(raw);
        } catch {
            clearDraft();
            return;
        }

        if (!parsed || !parsed.data || Date.now() - (parsed.savedAt || 0) > MAX_AGE_MS) {
            clearDraft();
            hideToast();
            return;
        }

        const excluded = getExcludedKeys(ctx.form);
        const currentData = ctx.wire.get('data') || {};
        let restoredCount = 0;

        isRestoring = true;
        try {
            for (const [key, savedVal] of Object.entries(parsed.data)) {
                if (excluded.has(key)) continue;
                const currVal = currentData[key];
                if (JSON.stringify(currVal) !== JSON.stringify(savedVal)) {
                    ctx.wire.set(`data.${key}`, savedVal, false);
                    restoredCount += 1;
                }
            }
        } finally {
            setTimeout(() => {
                isRestoring = false;
            }, 300);
        }

        if (restoredCount > 0) {
            showToast('Draft pengisian sebelumnya dipulihkan', true);
        }
    }

    function attachListeners() {
        activePath = window.location.pathname;
        if (!isFormPage()) {
            hideToast();
            return;
        }

        const ctx = getMainFormWire();
        if (!ctx) return;

        if (!ctx.form.dataset.bataniDraftBound) {
            ctx.form.dataset.bataniDraftBound = '1';
            ctx.form.addEventListener('input', scheduleSave, true);
            ctx.form.addEventListener('change', scheduleSave, true);
            ctx.form.addEventListener('trix-change', scheduleSave, true);
        }

        const clearBtn = document.getElementById('batani-draft-clear');
        if (clearBtn && !clearBtn.dataset.bound) {
            clearBtn.dataset.bound = '1';
            clearBtn.addEventListener('click', () => {
                clearDraft();
                hideToast();
                window.location.reload();
            });
        }

        restoreDraftIfAny();
    }

    // Hook saat submit berhasil / pindah halaman setelah create/save
    document.addEventListener('livewire:init', () => {
        if (window.Livewire && typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('commit', ({ component, succeed }) => {
                succeed(({ snapshot }) => {
                    const ctx = getMainFormWire();
                    if (!ctx || component.id !== ctx.wireId) return;

                    // Jika tidak ada error validasi setelah aksi save/create, bersihkan draft bila ada notifikasi sukses.
                    setTimeout(() => {
                        const hasValidationError = Boolean(
                            document.querySelector('[data-validation-error], .fi-fo-field-wrp-error-message'),
                        );
                        const hasSuccessNotification = Boolean(
                            document.querySelector('.fi-no-notification-status-success, [data-status="success"]'),
                        );
                        if (!hasValidationError && hasSuccessNotification) {
                            clearDraft(activePath || window.location.pathname);
                            hideToast();
                        }
                    }, 150);
                });
            });
        }
    });

    document.addEventListener('livewire:initialized', () => {
        setTimeout(attachListeners, 120);
    });

    document.addEventListener('livewire:navigated', () => {
        // Jika berpindah dari /create ke /edit setelah sukses simpan, hapus draft halaman create.
        if (activePath && activePath !== window.location.pathname && activePath.endsWith('/create')) {
            clearDraft(activePath);
        }
        setTimeout(attachListeners, 120);
    });

    // Simpan terakhir sebelum tab direfresh/ditutup.
    window.addEventListener('beforeunload', saveDraftNow);
})();
</script>
@endif

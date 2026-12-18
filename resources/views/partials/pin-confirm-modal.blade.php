{{-- Modal Konfirmasi PIN Keamanan 6 Digit (Global Reusable untuk Onboarding, Profil, Cuti, CAR & MPR) --}}
<div id="securityPinModal" class="hidden fixed inset-0 z-[80] bg-slate-950/65 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="pinModalTitle">
    <div class="bg-white dark:bg-slate-900 w-full max-w-md rounded-3xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-sky-700 to-cyan-700 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-base">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-widest text-cyan-200">Konfirmasi Keamanan</p>
                    <h3 id="pinModalTitle" class="text-sm sm:text-base font-extrabold leading-tight">Verifikasi PIN 6 Digit</h3>
                </div>
            </div>
            <button type="button" onclick="closeSecurityPinModal()" class="text-white/75 hover:text-white p-1.5 rounded-xl cursor-pointer" title="Tutup">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="p-6 space-y-5">
            <p id="pinModalSubtitle" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                Masukkan 6 digit angka PIN keamanan akun Anda untuk melanjutkan tindakan ini.
            </p>

            <div class="space-y-2">
                <label for="securityPinModalInput" class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    PIN Keamanan (6 Digit Angka) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="password"
                           id="securityPinModalInput"
                           inputmode="numeric"
                           pattern="\d{6}"
                           maxlength="6"
                           autocomplete="one-time-code"
                           placeholder="••••••"
                           class="w-full px-4 py-3.5 pr-11 text-center text-xl font-mono font-black tracking-[0.55em] bg-slate-50 dark:bg-slate-800 border-2 border-slate-200 dark:border-slate-700 rounded-2xl text-slate-900 dark:text-white focus:outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-500/15">
                    <button type="button"
                            onclick="toggleSecurityPinModalVisibility()"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-sky-600 cursor-pointer"
                            title="Tampilkan / Sembunyikan PIN">
                        <i id="securityPinModalEye" class="fa-solid fa-eye text-sm"></i>
                    </button>
                </div>
                <p id="securityPinModalError" class="hidden text-xs font-bold text-rose-600 dark:text-rose-400 pt-0.5"></p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button"
                        onclick="closeSecurityPinModal()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        id="securityPinConfirmBtn"
                        onclick="submitSecurityPinModal()"
                        class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white text-xs font-extrabold shadow-md shadow-sky-600/20 flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-check"></i>
                    <span>Verifikasi &amp; Lanjutkan</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        let pendingPinForm = null;
        let pendingPinSubmitter = null;

        const modal = document.getElementById('securityPinModal');
        const pinInput = document.getElementById('securityPinModalInput');
        const pinError = document.getElementById('securityPinModalError');
        const titleEl = document.getElementById('pinModalTitle');
        const subtitleEl = document.getElementById('pinModalSubtitle');
        const confirmBtn = document.getElementById('securityPinConfirmBtn');
        const eyeIcon = document.getElementById('securityPinModalEye');

        if (!modal || !pinInput) return;

        pinInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D+/g, '').slice(0, 6);
            if (pinError && !pinError.classList.contains('hidden')) {
                pinError.classList.add('hidden');
                pinError.textContent = '';
            }
        });

        pinInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                window.submitSecurityPinModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                window.closeSecurityPinModal();
            }
        });

        document.addEventListener('click', function (e) {
            const btn = e.target && e.target.closest ? e.target.closest('button[type="submit"], input[type="submit"]') : null;
            if (btn && btn.form && btn.form.dataset.pinConfirm === 'true') {
                pendingPinSubmitter = btn;
            }
        }, true);

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || !form.dataset || form.dataset.pinConfirm !== 'true') {
                return;
            }

            if (form.dataset.pinVerified === '1') {
                return;
            }

            e.preventDefault();
            e.stopImmediatePropagation();

            if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                return;
            }

            pendingPinForm = form;
            if (e.submitter) {
                pendingPinSubmitter = e.submitter;
            }

            if (titleEl) {
                titleEl.textContent = form.dataset.pinTitle || 'Verifikasi PIN 6 Digit';
            }
            if (subtitleEl) {
                subtitleEl.textContent = form.dataset.pinSubtitle || 'Masukkan 6 digit angka PIN keamanan akun Anda untuk melanjutkan tindakan ini.';
            }

            if (confirmBtn) {
                if (form.dataset.pinTone === 'danger') {
                    confirmBtn.className = 'px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white text-xs font-extrabold shadow-md shadow-rose-600/20 flex items-center gap-2 cursor-pointer';
                } else {
                    confirmBtn.className = 'px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white text-xs font-extrabold shadow-md shadow-sky-600/20 flex items-center gap-2 cursor-pointer';
                }
            }

            pinInput.value = '';
            pinInput.type = 'password';
            if (eyeIcon) eyeIcon.className = 'fa-solid fa-eye text-sm';
            if (pinError) {
                pinError.classList.add('hidden');
                pinError.textContent = '';
            }

            modal.classList.remove('hidden');
            setTimeout(function () {
                pinInput.focus();
            }, 40);
        });

        window.closeSecurityPinModal = function () {
            modal.classList.add('hidden');
            pendingPinForm = null;
            pendingPinSubmitter = null;
        };

        window.toggleSecurityPinModalVisibility = function () {
            if (!pinInput || !eyeIcon) return;
            if (pinInput.type === 'password') {
                pinInput.type = 'text';
                eyeIcon.className = 'fa-solid fa-eye-slash text-sm';
            } else {
                pinInput.type = 'password';
                eyeIcon.className = 'fa-solid fa-eye text-sm';
            }
        };

        window.submitSecurityPinModal = function () {
            if (!pendingPinForm) return;

            const pinValue = (pinInput.value || '').replace(/\D+/g, '');
            if (!/^\d{6}$/.test(pinValue)) {
                if (pinError) {
                    pinError.textContent = 'PIN keamanan harus terdiri dari tepat 6 digit angka.';
                    pinError.classList.remove('hidden');
                }
                pinInput.focus();
                return;
            }

            const existingPinField = pendingPinForm.querySelector('input[name="security_pin"][data-modal-injected="1"]');
            if (existingPinField) {
                existingPinField.remove();
            }

            const pinHidden = document.createElement('input');
            pinHidden.type = 'hidden';
            pinHidden.name = 'security_pin';
            pinHidden.value = pinValue;
            pinHidden.setAttribute('data-modal-injected', '1');
            pendingPinForm.appendChild(pinHidden);

            const existingSubmitterField = pendingPinForm.querySelector('input[data-modal-submitter="1"]');
            if (existingSubmitterField) {
                existingSubmitterField.remove();
            }

            if (pendingPinSubmitter && pendingPinSubmitter.name) {
                const subHidden = document.createElement('input');
                subHidden.type = 'hidden';
                subHidden.name = pendingPinSubmitter.name;
                subHidden.value = pendingPinSubmitter.value || '';
                subHidden.setAttribute('data-modal-submitter', '1');
                pendingPinForm.appendChild(subHidden);
            }

            const formToSubmit = pendingPinForm;
            formToSubmit.dataset.pinVerified = '1';
            modal.classList.add('hidden');
            pendingPinForm = null;
            pendingPinSubmitter = null;
            HTMLFormElement.prototype.submit.call(formToSubmit);
            setTimeout(function () {
                delete formToSubmit.dataset.pinVerified;
            }, 100);
        };
    })();
</script>

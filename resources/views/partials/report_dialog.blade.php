{{--
    One report dialog for the whole site (car ads, car part ads, Part Help posts
    and replies). Any button with data-report-url="..." opens it; the optional
    data-report-what="ad|post|reply" fills the heading. The report goes to the
    admin panel for review; nothing is hidden automatically.
    Guests never see a data-report-url button (they get a login link instead).
--}}
@auth('web')
    @once
        <div class="rpt-dlg" id="rpt-dlg" hidden>
            <div class="rpt-dlg__backdrop" data-rpt-close></div>
            <form class="rpt-dlg__card" id="rpt-dlg-form" novalidate role="dialog" aria-modal="true" aria-labelledby="rpt-dlg-title">
                <button type="button" class="rpt-dlg__x" data-rpt-close aria-label="Close">&times;</button>
                <h3 id="rpt-dlg-title">Report this <span data-rpt-what>post</span></h3>
                <p class="rpt-dlg__sub">Tell us what's wrong. Our team will review it &mdash; nothing is removed until an admin checks it.</p>
                <div class="rpt-dlg__reasons">
                    @foreach (['Spam or advertising', 'Scam or fraud', 'Offensive or abusive', 'Wrong or misleading information', 'Duplicate', 'Other'] as $rptReason)
                        <label class="rpt-dlg__reason"><input type="radio" name="reason" value="{{ $rptReason }}" required><span>{{ $rptReason }}</span></label>
                    @endforeach
                </div>
                <p class="rpt-dlg__error" data-rpt-error hidden>Please choose a reason.</p>
                <textarea name="details" class="rpt-dlg__details" rows="3" maxlength="5000" placeholder="Anything else the admin should know? (optional)"></textarea>
                <div class="rpt-dlg__buttons">
                    <button type="button" class="rpt-dlg__btn rpt-dlg__btn--ghost" data-rpt-close>Cancel</button>
                    <button type="submit" class="rpt-dlg__btn rpt-dlg__btn--primary">Send report</button>
                </div>
            </form>
        </div>
        <div class="rpt-dlg__toast" id="rpt-dlg-toast" role="status" aria-live="polite" hidden></div>

        <style>
            .rpt-dlg{position:fixed;inset:0;z-index:10050;display:flex;align-items:center;justify-content:center;padding:16px;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#111827}
            .rpt-dlg[hidden],.rpt-dlg__toast[hidden],.rpt-dlg__error[hidden]{display:none!important}
            .rpt-dlg__backdrop{position:absolute;inset:0;background:rgba(17,24,39,.45)}
            .rpt-dlg__card{position:relative;width:100%;max-width:420px;max-height:calc(100vh - 32px);overflow:auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 20px 50px rgba(0,0,0,.25);margin:0}
            .rpt-dlg__card h3{font-size:18px!important;font-weight:800!important;margin:0 36px 4px 0!important;color:#111827!important;line-height:1.3!important}
            .rpt-dlg__sub{font-size:13px!important;color:#6B7280!important;margin:0 0 14px!important;line-height:1.45!important}
            .rpt-dlg__x{position:absolute;top:12px;right:12px;width:32px;height:32px;border:0;border-radius:50%;background:#F3F4F6;font-size:20px;line-height:1;cursor:pointer;color:#374151;padding:0}
            .rpt-dlg__reasons{display:grid;gap:6px;margin-bottom:10px}
            .rpt-dlg__reason{display:flex!important;align-items:center;gap:10px;padding:9px 12px;border:1px solid #E5E7EB;border-radius:10px;font-size:14px;font-weight:500;cursor:pointer;margin:0!important;color:#111827}
            .rpt-dlg__reason:has(input:checked){border-color:#b60304;background:#fff7f7}
            .rpt-dlg__reason input{accent-color:#b60304;margin:0;width:16px;height:16px;flex:0 0 auto}
            .rpt-dlg__error{color:#dc2626!important;font-size:12px!important;margin:-4px 0 8px!important}
            .rpt-dlg__details{width:100%;border:1px solid #E5E7EB;border-radius:10px;padding:10px 12px;background:#F9FAFB;font-family:inherit;font-size:14px;box-sizing:border-box;resize:vertical;min-height:70px;color:#111827}
            .rpt-dlg__details:focus{outline:none;border-color:#b60304;background:#fff;box-shadow:0 0 0 3px rgba(182,3,4,.08)}
            .rpt-dlg__buttons{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}
            .rpt-dlg__btn{height:38px;padding:0 18px;border-radius:999px;border:1px solid transparent;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit}
            .rpt-dlg__btn--primary{background:#b60304;color:#fff}
            .rpt-dlg__btn--primary:hover{background:#930203}
            .rpt-dlg__btn--primary:disabled{opacity:.6;cursor:default}
            .rpt-dlg__btn--ghost{background:#fff;border-color:#E5E7EB;color:#374151}
            .rpt-dlg__toast{position:fixed;left:50%;bottom:28px;transform:translateX(-50%);z-index:10060;max-width:calc(100vw - 32px);background:#111827;color:#fff;padding:10px 20px;border-radius:10px;font-size:14px;box-shadow:0 8px 24px rgba(0,0,0,.25);font-family:Inter,system-ui,sans-serif}
            @media(max-width:575px){.rpt-dlg__buttons .rpt-dlg__btn{flex:1}}
        </style>

        <script>
        (function () {
            var modal = document.getElementById('rpt-dlg');
            var form = document.getElementById('rpt-dlg-form');
            var toast = document.getElementById('rpt-dlg-toast');
            if (!modal || !form) return;
            if (modal.parentNode !== document.body) document.body.appendChild(modal);
            if (toast && toast.parentNode !== document.body) document.body.appendChild(toast);
            var whatLabel = modal.querySelector('[data-rpt-what]');
            var errorEl = modal.querySelector('[data-rpt-error]');
            var submit = form.querySelector('button[type="submit"]');
            var csrf = @json(csrf_token());
            var loginUrl = @json(route('login'));
            var currentUrl = null;
            var toastTimer = null;

            function showToast(msg) {
                if (!toast) return;
                toast.textContent = msg;
                toast.hidden = false;
                clearTimeout(toastTimer);
                toastTimer = setTimeout(function () { toast.hidden = true; }, 3200);
            }
            function close() { modal.hidden = true; currentUrl = null; document.documentElement.style.overflow = ''; }

            // Delegated, so buttons added later (or inside Bootstrap modals) work too.
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-report-url]');
                if (!btn) return;
                e.preventDefault();
                currentUrl = btn.getAttribute('data-report-url');
                if (whatLabel) whatLabel.textContent = btn.getAttribute('data-report-what') || 'post';
                form.reset();
                if (errorEl) errorEl.hidden = true;
                submit.disabled = false;
                modal.hidden = false;
                document.documentElement.style.overflow = 'hidden';
            });
            modal.querySelectorAll('[data-rpt-close]').forEach(function (el) { el.addEventListener('click', close); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!currentUrl) return;
                if (!form.querySelector('input[name="reason"]:checked')) {
                    if (errorEl) errorEl.hidden = false;
                    return;
                }
                submit.disabled = true;
                var data = new FormData(form);
                data.append('_token', csrf);
                fetch(currentUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: data
                }).then(function (res) {
                    if (res.status === 401 || res.status === 419) { window.location.href = loginUrl; return null; }
                    return res.json().then(function (json) { return { ok: res.ok, json: json }; });
                }).then(function (result) {
                    if (!result) return;
                    if (result.ok) {
                        close();
                        showToast(result.json.message || 'Thanks. Your report has been sent for review.');
                    } else {
                        submit.disabled = false;
                        showToast((result.json && result.json.message) || 'Could not send the report. Please try again.');
                    }
                }).catch(function () {
                    submit.disabled = false;
                    showToast('Could not send the report. Please try again.');
                });
            });
        })();
        </script>
    @endonce
@endauth

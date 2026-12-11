{{-- AI Translation panel dùng chung cho Blog & CategoryBlog --}}
<style>
.entitySharedBox{display:flex;flex-direction:column;gap:.55rem;padding:.85rem 1rem;border:1px dashed #cbd5e1;border-radius:.55rem;background:#f8fafc;color:#334155;font-size:.85rem;margin-top:.75rem}
.entitySharedBox_head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap}
.entitySharedBox_title{display:inline-flex;align-items:center;gap:.4rem;font-weight:700;color:#1e293b;font-size:.82rem}
.entitySharedBox_link{font-size:.78rem;font-weight:600;color:#0174be;text-decoration:none}
.entitySharedBox_items{display:flex;flex-wrap:wrap;gap:.4rem .6rem}
.entitySharedBox_badge{display:inline-flex;align-items:center;gap:.3rem;padding:.2rem .55rem;border-radius:999px;background:#fff;border:1px solid #e2e8f0;font-size:.76rem}
.langUiModal{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:1rem}
.langUiModal[hidden]{display:none !important}
.langUiModal_backdrop{position:absolute;inset:0;background:rgba(15,23,42,.55)}
.langUiModal_dialog{position:relative;z-index:1;width:100%;max-width:680px;max-height:88vh;overflow:auto;background:#fff;border-radius:10px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
.langUiModal_header{display:flex;align-items:center;justify-content:space-between;padding:.9rem 1.15rem;border-bottom:1px solid #e2e8f0}
.langUiModal_title{margin:0;font-size:1rem;font-weight:700;color:#0f172a}
.langUiModal_close{border:0;background:transparent;font-size:1.1rem;cursor:pointer;color:#64748b}
.langUiModal_body{padding:1rem 1.15rem}
.langUiModal_footer{display:flex;justify-content:flex-end;gap:.5rem;padding:.8rem 1.15rem;border-top:1px solid #e2e8f0}
.langUiModal_label{display:block;font-size:.78rem;font-weight:700;color:#334155;margin:.6rem 0 .25rem}
.langUiModal_select{width:100%;padding:.45rem .65rem;border:1px solid #cbd5e1;border-radius:6px;font-size:.85rem}
.langUiModal_hint{font-size:.82rem;color:#475569;margin:0 0 .6rem}
.entityHoriTargets_bar{display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap;margin:.75rem 0 .4rem}
.entityHoriTargets_actions{display:flex;gap:.35rem}
.entityHoriTargets_quick{padding:.22rem .5rem;border-radius:5px;border:1px solid #cbd5e1;background:#fff;font-size:.74rem;font-weight:600;cursor:pointer}
.entityHoriTargets_grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:.4rem;max-height:14rem;overflow:auto;padding:.5rem;border:1px solid #e2e8f0;border-radius:.5rem;background:#f8fafc}
.entityHoriTargets_item{display:flex;align-items:center;gap:.35rem;padding:.28rem .45rem;border-radius:5px;background:#fff;border:1px solid #e2e8f0;font-size:.76rem;cursor:pointer}
.entityHoriTargets_item.is-done{border-color:#bbf7d0;background:#f0fdf4}
.langUiHorizontal_progressBar{height:8px;background:#e2e8f0;border-radius:999px;overflow:hidden;margin:.5rem 0}
.langUiHorizontal_progressFill{height:100%;background:#0174be;transition:width .25s ease}
.langUiHorizontal_table{width:100%;border-collapse:collapse;font-size:.82rem;margin-top:.65rem}
.langUiHorizontal_table th,.langUiHorizontal_table td{padding:.45rem .6rem;border:1px solid #e2e8f0;text-align:left}
.langUiToast{position:fixed;right:1.25rem;bottom:1.25rem;z-index:10000;max-width:420px;padding:.75rem 1rem;border-radius:8px;color:#fff;font-size:.84rem;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,.2)}
.langUiToast--ok{background:#15803d}
.langUiToast--err{background:#b91c1c}
</style>

@if (! empty($entityId))
    <div
        id="entityAiRoot"
        data-entity-type="{{ $entityType }}"
        data-entity-id="{{ $entityId }}"
        data-locale="{{ $locale }}"
        data-master-locale="{{ $masterLocale }}"
        data-is-master="{{ $isMaster ? '1' : '0' }}"
        data-ai-enabled="{{ ($aiEnabled ?? false) ? '1' : '0' }}"
        data-ai-config-url="{{ $aiConfigUrl }}"
        data-ai-field-url="{{ route('admin.entities.ai.translate') }}"
        data-ai-entity-url="{{ route('admin.entities.ai.translate-entity') }}"
        data-ai-horizontal-url="{{ route('admin.entities.ai.translate-horizontal') }}"
        data-google-field-url="{{ route('admin.entities.google.translate-field') }}"
        data-horizontal-targets="{{ json_encode($horizontalTargetLocales ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) }}"
        hidden
    ></div>

    <div class="langUiToast" id="langUiToast" role="status" aria-live="polite" hidden></div>

    @if ($isMaster)
        <div class="langUiModal" id="entityAiModal_horizontal" role="dialog" aria-modal="true" hidden>
            <div class="langUiModal_backdrop" data-entity-modal-close></div>
            <div class="langUiModal_dialog">
                <header class="langUiModal_header">
                    <h2 class="langUiModal_title"><i class="fa-solid fa-arrows-left-right"></i> Dịch ngang (AI) — #{{ $entityId }}</h2>
                    <button type="button" class="langUiModal_close" data-entity-modal-close aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button>
                </header>
                <div class="langUiModal_body">
                    <p class="langUiModal_hint">AI sẽ dịch toàn bộ nội dung &amp; SEO từ bản gốc <strong>VI</strong> sang các ngôn ngữ đã chọn và <strong>tự động lưu</strong> từng bản dịch.</p>
                    <label class="langUiModal_label" for="entityAiModal_horizontal_model">Mô hình AI</label>
                    <select id="entityAiModal_horizontal_model" class="langUiModal_select"></select>
                    <div class="entityHoriTargets_bar">
                        <span class="langUiModal_label" style="margin:0;">Ngôn ngữ đích (<span id="entityAi_selected_count">0</span>)</span>
                        <div class="entityHoriTargets_actions">
                            <button type="button" class="entityHoriTargets_quick" data-pick-targets="missing">Chỉ chưa dịch</button>
                            <button type="button" class="entityHoriTargets_quick" data-pick-targets="all">Chọn tất cả</button>
                            <button type="button" class="entityHoriTargets_quick" data-pick-targets="none">Bỏ chọn</button>
                        </div>
                    </div>
                    <div class="entityHoriTargets_grid" id="entityAi_targets_grid"></div>
                </div>
                <footer class="langUiModal_footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-entity-modal-close>Hủy</button>
                    <button type="button" class="btn btn-primary btn-sm" id="entityAiModal_horizontal_run">Bắt đầu dịch ngang</button>
                </footer>
            </div>
        </div>

        <div class="langUiModal" id="entityAiModal_progress" role="dialog" aria-modal="true" hidden>
            <div class="langUiModal_backdrop"></div>
            <div class="langUiModal_dialog">
                <header class="langUiModal_header">
                    <h2 class="langUiModal_title" id="entityAiModal_progress_title"><i class="fa-solid fa-spinner fa-spin"></i> Đang dịch ngang…</h2>
                    <button type="button" class="langUiModal_close" id="entityAiModal_progress_close" hidden aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button>
                </header>
                <div class="langUiModal_body">
                    <div class="langUiHorizontal_progressBar"><div class="langUiHorizontal_progressFill" id="entityAiModal_progress_fill" style="width:0%"></div></div>
                    <p id="entityAiModal_progress_status" style="font-size:.82rem;color:#475569;">Chuẩn bị…</p>
                    <div id="entityAiModal_summary" style="font-size:.82rem;font-weight:600;margin:.5rem 0;"></div>
                    <table class="langUiHorizontal_table">
                        <thead><tr><th>Locale</th><th>Trạng thái</th><th>Trường</th><th>Ghi chú</th></tr></thead>
                        <tbody id="entityAiModal_tbody"></tbody>
                    </table>
                </div>
                <footer class="langUiModal_footer">
                    <button type="button" class="btn btn-secondary btn-sm" id="entityAiModal_progress_cancel">Hủy</button>
                    <button type="button" class="btn btn-primary btn-sm" id="entityAiModal_progress_done" hidden>Đóng báo cáo</button>
                </footer>
            </div>
        </div>
    @endif

    @push('scriptCustom')
    <script>
    (function () {
        const root = document.getElementById('entityAiRoot');
        if (!root) return;
        const entityType = root.dataset.entityType;
        const entityId = parseInt(root.dataset.entityId, 10);
        const locale = root.dataset.locale;
        const isMaster = root.dataset.isMaster === '1';
        const aiEnabled = root.dataset.aiEnabled === '1';
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const toast = document.getElementById('langUiToast');
        const MODEL_KEY = 'entityAi_model_v1';
        const urls = {
            config: root.dataset.aiConfigUrl,
            entity: root.dataset.aiEntityUrl,
            horizontal: root.dataset.aiHorizontalUrl,
            googleField: root.dataset.googleFieldUrl,
        };
        let targetLocales = [];
        try { targetLocales = JSON.parse(root.dataset.horizontalTargets || '[]'); } catch (_) {}
        let aiConfig = null, abortFlag = false, running = false;

        function showToast(msg, ok) {
            if (!toast) return;
            toast.textContent = msg;
            toast.className = 'langUiToast langUiToast--' + (ok ? 'ok' : 'err');
            toast.hidden = false;
            clearTimeout(showToast._t);
            showToast._t = setTimeout(() => { toast.hidden = true; }, 6500);
        }
        function parseJson(res) {
            return res.text().then(t => {
                let j; try { j = JSON.parse(t); } catch (_) { throw new Error('HTTP ' + res.status); }
                if (!res.ok || j.success === false) throw new Error(j.message || ('HTTP ' + res.status));
                return j;
            });
        }
        function postJson(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(body),
            }).then(parseJson);
        }
        async function loadAiConfig(refresh) {
            if (aiConfig && !refresh) return aiConfig;
            const u = urls.config + (refresh ? (urls.config.includes('?') ? '&' : '?') + 'refresh=1' : '');
            const json = await fetch(u, { headers: { Accept: 'application/json' } }).then(parseJson);
            aiConfig = json.data || {};
            return aiConfig;
        }
        function fillModelSelect(sel, preferred) {
            if (!sel) return;
            const models = aiConfig?.models || [];
            const saved = preferred || localStorage.getItem(MODEL_KEY) || aiConfig?.default_model || '';
            sel.innerHTML = models.length ? models.map(m => '<option value="' + m + '">' + m + '</option>').join('') : '<option value="">—</option>';
            sel.disabled = !models.length || !aiEnabled;
            if (saved && models.includes(saved)) sel.value = saved;
            else if (aiConfig?.default_model && models.includes(aiConfig.default_model)) sel.value = aiConfig.default_model;
            else if (models[0]) sel.value = models[0];
        }
        function setVal(selectors, val) {
            for (const s of selectors) {
                const el = document.querySelector(s);
                if (el) { el.value = val ?? ''; el.dispatchEvent(new Event('input', { bubbles: true })); break; }
            }
        }

        const bannerSel = document.getElementById('langUiActions_ai_model');
        const refreshBtn = document.getElementById('langUiActions_ai_refresh');
        if (bannerSel) {
            loadAiConfig(false).then(() => {
                fillModelSelect(bannerSel);
                fillModelSelect(document.getElementById('entityAiModal_horizontal_model'));
            }).catch(() => {
                bannerSel.innerHTML = '<option value="openai:gpt-6-luna">openai:gpt-6-luna</option>';
                bannerSel.disabled = !aiEnabled;
            });
            bannerSel.addEventListener('change', () => { if (bannerSel.value) localStorage.setItem(MODEL_KEY, bannerSel.value); });
        }
        refreshBtn?.addEventListener('click', async () => {
            refreshBtn.disabled = true;
            try {
                await loadAiConfig(true);
                fillModelSelect(bannerSel, aiConfig?.default_model);
                fillModelSelect(document.getElementById('entityAiModal_horizontal_model'), aiConfig?.default_model);
                showToast('Đã làm mới model AI (' + (aiConfig?.models?.length || 0) + ').', true);
            } catch (e) { showToast(e.message, false); } finally { refreshBtn.disabled = false; }
        });

        if (!isMaster) {
            const aiAllBtn = document.getElementById('langUiActions_ai_all');
            const googleBtn = document.getElementById('entityAi_google_all');
            aiAllBtn?.addEventListener('click', async () => {
                if (running || !aiEnabled) return;
                running = true;
                const orig = aiAllBtn.innerHTML;
                aiAllBtn.disabled = true;
                aiAllBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang dịch AI…';
                try {
                    const res = await postJson(urls.entity, { entity_type: entityType, entity_id: entityId, to_locale: locale, model: bannerSel?.value || '' });
                    const m = res.data?.translated || {};
                    if (m.title) setVal(['#title', '[name="title"]'], m.title);
                    if (m.description) setVal(['#description', '[name="description"]'], m.description);
                    if (m.seo_slug) setVal(['#slug', '[name="slug"]'], m.seo_slug);
                    if (m.seo_title) setVal(['#seo_title', '[name="seo_title"]'], m.seo_title);
                    if (m.seo_description) setVal(['#seo_description', '[name="seo_description"]'], m.seo_description);
                    showToast('Đã dịch AI (' + (res.data?.model || '') + ') và tự lưu bản dịch ' + locale.toUpperCase() + '. Tải lại trang để xem nội dung mới.', true);
                } catch (e) { showToast('Lỗi dịch AI: ' + e.message, false); }
                finally { running = false; aiAllBtn.disabled = false; aiAllBtn.innerHTML = orig; }
            });
            googleBtn?.addEventListener('click', async () => {
                if (running) return;
                running = true;
                const orig = googleBtn.innerHTML;
                googleBtn.disabled = true;
                let ok = 0;
                for (const [f, sels] of [['title',['#title','[name="title"]']],['description',['#description','[name="description"]']],['seo_slug',['#slug','[name="slug"]']],['seo_title',['#seo_title','[name="seo_title"]']],['seo_description',['#seo_description','[name="seo_description"]']]]) {
                    try {
                        const r = await postJson(urls.googleField, { entity_type: entityType, entity_id: entityId, field: f, to_locale: locale });
                        if (r.text) { setVal(sels, r.text); ok++; }
                    } catch (_) {}
                }
                showToast('Đã dịch Google ' + ok + ' trường — kiểm tra rồi bấm Lưu.', true);
                running = false; googleBtn.disabled = false; googleBtn.innerHTML = orig;
            });
        }

        if (isMaster) {
            const openBtn = document.getElementById('entityAi_horizontal_open');
            const modalC = document.getElementById('entityAiModal_horizontal');
            const modalP = document.getElementById('entityAiModal_progress');
            const modalSel = document.getElementById('entityAiModal_horizontal_model');
            const grid = document.getElementById('entityAi_targets_grid');
            const countEl = document.getElementById('entityAi_selected_count');
            const runBtn = document.getElementById('entityAiModal_horizontal_run');
            const fill = document.getElementById('entityAiModal_progress_fill');
            const status = document.getElementById('entityAiModal_progress_status');
            const summary = document.getElementById('entityAiModal_summary');
            const tbody = document.getElementById('entityAiModal_tbody');
            const titleP = document.getElementById('entityAiModal_progress_title');
            const cancelP = document.getElementById('entityAiModal_progress_cancel');
            const doneP = document.getElementById('entityAiModal_progress_done');
            const closeP = document.getElementById('entityAiModal_progress_close');

            function updCount() {
                const n = grid?.querySelectorAll('input:checked').length || 0;
                if (countEl) countEl.textContent = String(n);
                if (runBtn) runBtn.disabled = n === 0;
            }
            function renderGrid() {
                if (!grid) return;
                grid.innerHTML = targetLocales.map(t => '<label class="entityHoriTargets_item ' + (t.has_translation ? 'is-done' : '') + '"><input type="checkbox" value="' + t.code + '" ' + (!t.has_translation ? 'checked' : '') + ' /><strong>' + t.code.toUpperCase() + '</strong></label>').join('');
                grid.querySelectorAll('input').forEach(cb => cb.addEventListener('change', updCount));
                updCount();
            }
            document.querySelectorAll('[data-pick-targets]').forEach(b => b.addEventListener('click', () => {
                const m = b.dataset.pickTargets;
                grid?.querySelectorAll('input').forEach(cb => {
                    const row = targetLocales.find(t => t.code === cb.value);
                    cb.checked = m === 'all' ? true : (m === 'none' ? false : !(row && row.has_translation));
                });
                updCount();
            }));
            document.querySelectorAll('[data-entity-modal-close]').forEach(el => el.addEventListener('click', () => { if (modalC) modalC.hidden = true; }));
            openBtn?.addEventListener('click', async () => {
                await loadAiConfig(false).catch(() => {});
                fillModelSelect(modalSel, bannerSel?.value || aiConfig?.default_model);
                renderGrid();
                if (modalC) modalC.hidden = false;
            });
            cancelP?.addEventListener('click', () => { abortFlag = true; });
            doneP?.addEventListener('click', () => { if (modalP) modalP.hidden = true; });
            closeP?.addEventListener('click', () => { if (modalP) modalP.hidden = true; });

            runBtn?.addEventListener('click', async () => {
                const chosen = Array.from(grid.querySelectorAll('input:checked')).map(c => c.value);
                if (!chosen.length) return;
                const model = modalSel?.value || bannerSel?.value || '';
                modalC.hidden = true; modalP.hidden = false; tbody.innerHTML = ''; summary.textContent = ''; fill.style.width = '0%';
                doneP.hidden = true; closeP.hidden = true; cancelP.hidden = false; abortFlag = false; running = true;
                let ok = 0, fail = 0;
                for (let i = 0; i < chosen.length; i++) {
                    if (abortFlag) break;
                    const code = chosen[i];
                    fill.style.width = Math.round((i / chosen.length) * 100) + '%';
                    status.textContent = 'Đang dịch ' + code.toUpperCase() + ' (' + (i + 1) + '/' + chosen.length + ')…';
                    const tr = document.createElement('tr');
                    try {
                        const r = await postJson(urls.horizontal, { entity_type: entityType, entity_id: entityId, target_locale: code, model });
                        ok++;
                        tr.innerHTML = '<td><strong>' + code.toUpperCase() + '</strong></td><td style="color:#15803d;font-weight:600;">Thành công</td><td>' + (r.data?.field_count || 0) + '</td><td><code>' + (r.data?.slug_full || '') + '</code></td>';
                    } catch (e) {
                        fail++;
                        tr.innerHTML = '<td><strong>' + code.toUpperCase() + '</strong></td><td style="color:#b91c1c;font-weight:600;">Lỗi</td><td>0</td><td>' + String(e.message).replace(/</g, '&lt;') + '</td>';
                    }
                    tbody.appendChild(tr);
                }
                running = false; fill.style.width = '100%'; cancelP.hidden = true; doneP.hidden = false; closeP.hidden = false;
                titleP.innerHTML = '<i class="fa-solid fa-circle-check"></i> Hoàn tất dịch ngang';
                status.textContent = 'Hoàn tất: ' + ok + ' thành công, ' + fail + ' lỗi.';
                summary.textContent = 'Model: ' + model + ' · Thành công: ' + ok + '/' + chosen.length;
            });
        }
    })();
    </script>
    @endpush
@endif

@php
    $masterCode = $masterLocale ?? 'vi';
    $isMaster = $isMaster ?? ($locale === $masterCode);
    $localeUrlBuilder = $localeUrlBuilder ?? null;
    $previewLabel = $previewLabel ?? 'Xem trang';
    $showMasterHorizontalBtn = (bool) ($showMasterHorizontalBtn ?? false);
@endphp
<style>
.langUiBanner{margin:.75rem 0 1rem;border-radius:10px;border:1px solid #e2e8f0;background:#fff;box-shadow:0 1px 3px rgba(15,23,42,.05);overflow:hidden}
.langUiBanner--origin{border-left:4px solid #0174be}
.langUiBanner--mode{border-left:4px solid #d97706}
.langUiBanner_inner{padding:.9rem 1.1rem;display:flex;flex-direction:column;gap:.75rem}
.langUiBanner_top{display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap}
.langUiBanner_left{display:flex;align-items:center;gap:.65rem}
.langUiBanner_icon{font-size:1.35rem;color:#0174be}
.langUiBanner_title{font-size:.92rem;color:#0f172a;display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.langUiBanner_subtext{font-size:.78rem;color:#475569;margin-top:.15rem}
.langUiBanner_btnPreview{display:inline-flex;align-items:center;gap:.35rem;padding:.4rem .75rem;border-radius:6px;border:1px solid #cbd5e1;background:#f8fafc;color:#0f172a;font-size:.78rem;font-weight:600;text-decoration:none}
.langUiBanner_btnPreview:hover{background:#f1f5f9}
.langUiBanner_bottom{display:flex;flex-direction:column;gap:.75rem;border-top:1px solid #f1f5f9;padding-top:.75rem}
.langUiBanner_switcher{display:flex;align-items:center;gap:.65rem;flex-wrap:wrap}
.langUiBanner_switcherLabel{font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
.langUiBanner_switcherList{display:flex;flex-wrap:wrap;gap:.35rem}
.langUiBanner_switcherItem{display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .6rem;border-radius:6px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:.78rem;font-weight:600;text-decoration:none}
.langUiBanner_switcherItem.is-active{background:#0174be;border-color:#0174be;color:#fff}
.langUiBanner_switcherItem.has-translation{border-color:#bbf7d0;background:#f0fdf4;color:#166534}
.langUiBanner_switcherCheck{font-size:.7rem;color:#16a34a}
.langUiActions{display:flex;flex-direction:column;gap:.45rem;padding:.7rem .85rem;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0}
.langUiActions_label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
.langUiActions_row{display:flex;align-items:flex-end;gap:.55rem;flex-wrap:wrap}
.langUiActions_field{display:flex;flex-direction:column;gap:.2rem;margin:0}
.langUiActions_fieldLabel{font-size:.72rem;color:#475569;font-weight:600}
.langUiActions_modelRow{display:flex;align-items:stretch;gap:.35rem}
.langUiActions_select{padding:.38rem .6rem;border-radius:6px;border:1px solid #cbd5e1;background:#fff;font-size:.8rem;min-width:210px}
.langUiActions_refresh{display:inline-flex;align-items:center;gap:.3rem;padding:.38rem .6rem;border-radius:6px;border:1px solid #cbd5e1;background:#fff;color:#0174be;font-size:.75rem;font-weight:600;cursor:pointer}
.langUiActions_btn{display:inline-flex;align-items:center;gap:.4rem;padding:.45rem .85rem;border-radius:6px;border:1px solid transparent;font-size:.8rem;font-weight:600;cursor:pointer}
.langUiActions_btn--primary{background:#0174be;color:#fff}
.langUiActions_btn--primary:hover:not(:disabled){background:#015f9c}
.langUiActions_btn--ghost{background:#fff;border-color:#cbd5e1;color:#334155}
.langUiActions_btn:disabled{opacity:.55;cursor:not-allowed}
.langUiActions_hint{margin:0;font-size:.75rem;color:#64748b}
</style>

<div class="langUiBanner {{ $isMaster ? 'langUiBanner--origin' : 'langUiBanner--mode' }}">
    <div class="langUiBanner_inner">
        <div class="langUiBanner_top">
            <div class="langUiBanner_left">
                <i class="fa-solid fa-language langUiBanner_icon" aria-hidden="true"></i>
                <div>
                    <div class="langUiBanner_title">
                        <span>{{ $isMaster ? 'Đang chỉnh sửa bản gốc:' : 'Đang chỉnh sửa bản dịch:' }}</span>
                        <strong>{{ strtoupper($locale) }} — {{ $currentLang['name_native'] ?? $locale }}</strong>
                    </div>
                    <div class="langUiBanner_subtext">
                        @if ($isMaster)
                            Tiếng Việt là <strong>chuẩn tham chiếu</strong> cho mọi ngôn ngữ khác.
                        @else
                            Chỉ chỉnh sửa nội dung &amp; SEO của bản dịch này. Các trường dùng chung (trạng thái, chuyên mục, thứ tự, ảnh đại diện…) <strong>tự động theo bản gốc VI</strong>.
                        @endif
                    </div>
                </div>
            </div>
            @if (! empty($publicPreviewUrl))
                <a href="{{ $publicPreviewUrl }}" class="langUiBanner_btnPreview" target="_blank" rel="noopener">
                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    <span>{{ $previewLabel }}</span>
                </a>
            @endif
        </div>

        <div class="langUiBanner_bottom">
            <div class="langUiBanner_switcher">
                <span class="langUiBanner_switcherLabel">Phiên bản</span>
                <div class="langUiBanner_switcherList" role="group" aria-label="Chọn ngôn ngữ">
                    @foreach ($languages as $code => $lang)
                        @php
                            $hasTrans = $statusMap[$code] ?? false;
                            $active = $locale === $code;
                            $stateClass = $active ? 'is-active' : ($hasTrans ? 'has-translation' : 'no-translation');
                            $switchHref = is_callable($localeUrlBuilder) ? $localeUrlBuilder($code) : '#';
                        @endphp
                        <a href="{{ $switchHref }}"
                           class="langUiBanner_switcherItem {{ $stateClass }}"
                           data-switcher-locale="{{ $code }}"
                           title="{{ ($lang['name_vi'] ?? '') ?: ($lang['name_native'] ?? $code) }}">
                            <span>{{ $lang['code_display'] ?? strtoupper($code) }}</span>
                            @if ($hasTrans && ! $active)
                                <i class="fa-solid fa-check langUiBanner_switcherCheck" aria-hidden="true"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            @if (! $isMaster)
                <div class="langUiActions" id="langUiActions">
                    <span class="langUiActions_label">Hành động AI / Dịch</span>
                    <div class="langUiActions_row">
                        <label class="langUiActions_field" for="langUiActions_ai_model">
                            <span class="langUiActions_fieldLabel">Mô hình AI</span>
                            <span class="langUiActions_modelRow">
                                <select id="langUiActions_ai_model" class="langUiActions_select" disabled>
                                    <option value="">Đang tải…</option>
                                </select>
                                <button type="button" class="langUiActions_refresh" id="langUiActions_ai_refresh" @if (! ($aiEnabled ?? false)) disabled @endif>
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                    <span>Làm mới</span>
                                </button>
                            </span>
                        </label>
                        <button type="button" class="langUiActions_btn langUiActions_btn--primary" id="langUiActions_ai_all" @if (! ($aiEnabled ?? false)) disabled @endif>
                            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                            Dịch tất cả (AI)
                        </button>
                        <button type="button" class="langUiActions_btn langUiActions_btn--ghost" id="entityAi_google_all">
                            <i class="fa-brands fa-google" aria-hidden="true"></i>
                            Google
                        </button>
                        <button type="button" class="langUiActions_btn langUiActions_btn--ghost" id="langUiActions_cancel" hidden>
                            Hủy
                        </button>
                    </div>
                    <p class="langUiActions_hint">Dịch tất cả (AI): dịch toàn bộ nội dung + SEO từ bản gốc <strong>VI</strong> và <strong>tự lưu</strong> bản dịch (không thay đổi trường dùng chung). Model mặc định: <code>gpt-6-luna</code>.</p>
                </div>
            @elseif ($showMasterHorizontalBtn)
                <div class="langUiActions" id="langUiActions">
                    <span class="langUiActions_label">Dịch đa ngôn ngữ</span>
                    <div class="langUiActions_row">
                        <label class="langUiActions_field" for="langUiActions_ai_model">
                            <span class="langUiActions_fieldLabel">Mô hình AI</span>
                            <span class="langUiActions_modelRow">
                                <select id="langUiActions_ai_model" class="langUiActions_select" disabled>
                                    <option value="">Đang tải…</option>
                                </select>
                                <button type="button" class="langUiActions_refresh" id="langUiActions_ai_refresh" @if (! ($aiEnabled ?? false)) disabled @endif>
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                    <span>Làm mới</span>
                                </button>
                            </span>
                        </label>
                        <button type="button" class="langUiActions_btn langUiActions_btn--primary" id="entityAi_horizontal_open" @if (! ($aiEnabled ?? false)) disabled @endif>
                            <i class="fa-solid fa-arrows-left-right" aria-hidden="true"></i>
                            Dịch ngang (AI)
                        </button>
                    </div>
                    <p class="langUiActions_hint">Dịch ngang: AI dịch nội dung + SEO từ bản gốc <strong>VI</strong> sang các ngôn ngữ đã chọn và <strong>tự lưu</strong> từng bản dịch. Model mặc định: <code>gpt-6-luna</code>.</p>
                </div>
            @endif
        </div>
    </div>
</div>

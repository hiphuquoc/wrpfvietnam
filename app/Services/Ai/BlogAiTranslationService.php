<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Http\Controllers\Admin\CategoryController;
use App\Models\Blog;
use App\Models\CategoryBlog;
use App\Models\RelationSeoBlogInfo;
use App\Models\RelationSeoCategoryBlog;
use App\Models\Seo;
use App\Services\LangUiGoogleTranslateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Dịch AI / Google chuẩn hoá cho Blog & CategoryBlog (mặc định openai:gpt-6-luna).
 * Luôn chạy chế độ translation_only: KHÔNG chạm status, outstanding, categories, flag_show, ordering, icon, sign.
 */
final class BlogAiTranslationService
{
    public const TYPE_ARTICLE = 'article';
    public const TYPE_CATEGORY = 'article_category';
    public const MASTER_LOCALE = 'vi';

    /** @var array<string, list<string>> */
    public const ALLOWED_FIELDS = [
        self::TYPE_ARTICLE => ['title', 'description', 'body', 'seo_slug', 'seo_title', 'seo_description'],
        self::TYPE_CATEGORY => ['title', 'description', 'seo_slug', 'seo_title', 'seo_description'],
    ];

    public function __construct(
        private readonly AiGatewayService $gateway,
        private readonly LangUiGoogleTranslateService $google,
    ) {}

    /** @return list<string> */
    public function allowedFields(string $entityType): array
    {
        return self::ALLOWED_FIELDS[$entityType] ?? [];
    }

    /**
     * @return array{text: string, translation_status: string, model: string}
     */
    public function translateField(
        string $entityType,
        int $entityId,
        string $field,
        string $fromLocale,
        string $toLocale,
        ?string $modelSpec = null,
    ): array {
        if (! in_array($field, $this->allowedFields($entityType), true)) {
            throw ValidationException::withMessages(['field' => 'Field không hỗ trợ dịch AI.']);
        }

        $model = $this->resolveEntity($entityType, $entityId);
        $sourceText = $this->extractSourceField($model, $field);
        if ($sourceText === '') {
            throw ValidationException::withMessages(['field' => 'Không có nội dung nguồn ('.$fromLocale.'.'.$field.').']);
        }

        $targetLabel = $this->localeLabel($toLocale);
        $rules = [
            'You are a professional Vietnamese-to-multilingual editorial translator.',
            "Translate accurately and naturally into {$targetLabel} (locale: {$toLocale}).",
            'Preserve proper nouns, dates, numbers, and factual meaning.',
            'Return ONLY the translated value with no markdown fences, quotes, or commentary.',
        ];
        if ($field === 'body') {
            $rules[] = 'The input is HTML. Preserve ALL HTML tags, attributes, links, tables, and structure exactly. Only translate visible text.';
        } elseif ($field === 'seo_slug') {
            $rules[] = 'Return a concise, SEO-friendly URL slug in lowercase ASCII hyphen-separated words.';
        }

        $result = $this->gateway->chat([
            ['role' => 'system', 'content' => implode(' ', $rules)],
            ['role' => 'user', 'content' => "Translate from {$fromLocale} to {$targetLabel} ({$toLocale}). Field: {$field}.\n\n".$sourceText],
        ], array_filter(['model' => $modelSpec]));

        $text = $this->sanitizeOutput((string) ($result['content'] ?? ''));
        if ($text === '') {
            throw new RuntimeException('AI trả về chuỗi rỗng.');
        }

        if ($field === 'seo_slug') {
            $text = Str::slug($text);
        }

        return [
            'text' => $text,
            'translation_status' => 'machine',
            'model' => (string) ($result['model'] ?? ''),
        ];
    }

    /**
     * Dịch toàn bộ trường dịch + SEO của Blog / CategoryBlog sang $toLocale và tự lưu (translation_only).
     *
     * @return array{locale: string, translated: array<string, string>, field_count: int, model: string, slug_full: ?string}
     */
    public function translateEntityAndPersist(
        string $entityType,
        int $entityId,
        string $toLocale,
        ?string $modelSpec = null,
        bool $debug = false,
    ): array {
        $toLocale = strtolower(trim($toLocale));
        if ($toLocale === self::MASTER_LOCALE) {
            throw ValidationException::withMessages(['to_locale' => 'Không dịch sang ngôn ngữ gốc (vi).']);
        }

        $validLocales = array_map(fn ($row) => strtolower((string) ($row['key'] ?? '')), (array) config('language', []));
        if (! in_array($toLocale, $validLocales, true)) {
            throw ValidationException::withMessages(['to_locale' => 'Locale đích không hợp lệ: '.$toLocale]);
        }

        $model = $this->resolveEntity($entityType, $entityId);
        $sourceSeo = $model->seo;
        if (! $sourceSeo) {
            throw ValidationException::withMessages(['entity' => 'Bản gốc VI chưa có dữ liệu SEO để dịch.']);
        }

        $sources = $this->collectSourceFields($model);
        if (empty($sources['title'])) {
            throw ValidationException::withMessages(['entity' => 'Bản gốc VI chưa có tiêu đề để dịch.']);
        }

        $targetLabel = $this->localeLabel($toLocale);
        $encoded = json_encode($sources, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $systemPrompt = implode("\n", [
            'You are a professional editorial translator.',
            "Translate the provided JSON object from Vietnamese (vi) into {$targetLabel} ({$toLocale}).",
            'Rules:',
            '- Return ONLY a valid JSON object with the EXACT same keys as the input. No markdown fences, no extra text.',
            '- Keep terminology consistent across title, description, body, seo_title, seo_description, and seo_slug.',
            '- For "body" (HTML): preserve ALL HTML tags, attributes, links, tables, and structure exactly; translate only visible text.',
            '- For "seo_slug": return a concise URL-friendly slug in lowercase ASCII with hyphens.',
        ]);

        $result = $this->gateway->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => "Target language: {$targetLabel} ({$toLocale})\n\nInput JSON:\n".$encoded],
        ], array_filter(['model' => $modelSpec, 'debug' => $debug]));

        $raw = $this->sanitizeOutput((string) ($result['content'] ?? ''));
        $decoded = $this->decodeJsonObject($raw);

        $translated = [];
        foreach (array_keys($sources) as $key) {
            $val = isset($decoded[$key]) && is_string($decoded[$key]) ? trim($decoded[$key]) : '';
            if ($val !== '') {
                $translated[$key] = $key === 'seo_slug' ? Str::slug($val) : $val;
            }
        }

        if (empty($translated['title'])) {
            throw new RuntimeException('AI không trả về trường title hợp lệ.');
        }

        $slug = ! empty($translated['seo_slug']) ? Str::slug($translated['seo_slug']) : Str::slug($translated['title']);
        $translated['seo_slug'] = $slug;
        $translated['seo_title'] = $translated['seo_title'] ?? $translated['title'];
        $translated['seo_description'] = $translated['seo_description'] ?? ($translated['description'] ?? '');

        $slugFull = DB::transaction(function () use ($model, $entityType, $sourceSeo, $toLocale, $translated, $slug) {
            $existingSeo = $this->findLocaleSeo($model, $toLocale);
            $parentId = $this->resolveTargetParentSeoId($sourceSeo, $toLocale);
            $parentSlugFull = $parentId > 0 ? (string) (Seo::query()->where('id', $parentId)->value('slug_full') ?? '') : '';
            $computedSlugFull = $parentSlugFull !== ''
                ? trim($parentSlugFull, '/').'/'.$slug
                : $toLocale.'/'.$slug;

            $seoPayload = [
                'title' => $translated['title'],
                'description' => $translated['description'] ?? null,
                'seo_title' => $translated['seo_title'],
                'seo_description' => $translated['seo_description'],
                'slug' => $slug,
                'slug_full' => $computedSlugFull,
                'language' => $toLocale,
                'parent' => $parentId,
                'level' => (int) ($sourceSeo->level ?? 1),
                'ordering' => (int) ($sourceSeo->ordering ?? 0),
                'type' => $entityType === self::TYPE_CATEGORY ? 'category_blog' : 'blog_info',
                'image' => $sourceSeo->image,
                'link_canonical' => $existingSeo?->link_canonical,
                'rating_author_name' => $sourceSeo->rating_author_name ?? 1,
                'rating_author_star' => $sourceSeo->rating_author_star ?? 5,
                'rating_aggregate_count' => $sourceSeo->rating_aggregate_count ?? 0,
                'rating_aggregate_star' => $sourceSeo->rating_aggregate_star ?? 0,
            ];

            if ($existingSeo) {
                $idSeo = (int) $existingSeo->id;
                if (! empty($translated['body'])) {
                    CategoryController::insertAndUpdateContents($idSeo, $translated['body']);
                }
                Seo::updateItem($idSeo, $seoPayload);
            } else {
                $idSeo = (int) Seo::insertItem($seoPayload, (int) $sourceSeo->id);
                if (! empty($translated['body'])) {
                    CategoryController::insertAndUpdateContents($idSeo, $translated['body']);
                }
            }

            if ($entityType === self::TYPE_ARTICLE) {
                $existsRel = RelationSeoBlogInfo::query()
                    ->where('seo_id', $idSeo)
                    ->where('blog_info_id', $model->id)
                    ->exists();
                if (! $existsRel) {
                    RelationSeoBlogInfo::insertItem(['seo_id' => $idSeo, 'blog_info_id' => $model->id]);
                }
            } else {
                $existsRel = RelationSeoCategoryBlog::query()
                    ->where('seo_id', $idSeo)
                    ->where('category_blog_id', $model->id)
                    ->exists();
                if (! $existsRel) {
                    RelationSeoCategoryBlog::insertItem(['seo_id' => $idSeo, 'category_blog_id' => $model->id]);
                }
            }

            return $computedSlugFull;
        });

        return [
            'locale' => $toLocale,
            'translated' => $translated,
            'field_count' => count($translated),
            'model' => (string) ($result['model'] ?? ''),
            'slug_full' => $slugFull,
        ];
    }

    public function googleTranslateField(
        string $entityType,
        int $entityId,
        string $field,
        string $toLocale,
    ): string {
        if (! in_array($field, $this->allowedFields($entityType), true)) {
            throw ValidationException::withMessages(['field' => 'Field không hỗ trợ dịch.']);
        }

        $model = $this->resolveEntity($entityType, $entityId);
        $sourceText = $this->extractSourceField($model, $field);
        if ($sourceText === '') {
            throw ValidationException::withMessages(['field' => 'Không có nội dung nguồn (vi.'.$field.').']);
        }

        $translated = trim($this->google->translate($sourceText, $toLocale));

        return $field === 'seo_slug' ? Str::slug($translated) : $translated;
    }

    /** @return array<string, string> */
    protected function collectSourceFields(Model $model): array
    {
        $out = [];
        foreach (['title', 'description', 'body', 'seo_slug', 'seo_title', 'seo_description'] as $f) {
            $v = $this->extractSourceField($model, $f);
            if ($v !== '') {
                $out[$f] = $v;
            }
        }

        return $out;
    }

    protected function extractSourceField(Model $model, string $field): string
    {
        $seo = $model->seo;
        if (! $seo) {
            return '';
        }

        return match ($field) {
            'title' => trim((string) ($seo->title ?? '')),
            'description' => trim((string) ($seo->description ?? '')),
            'body' => trim((string) ($seo->contents?->sortBy('ordering')->pluck('content')->implode("\n") ?? '')),
            'seo_slug' => trim((string) ($seo->slug ?? $seo->title ?? '')),
            'seo_title' => trim((string) ($seo->seo_title ?? $seo->title ?? '')),
            'seo_description' => trim((string) ($seo->seo_description ?? $seo->description ?? '')),
            default => '',
        };
    }

    protected function findLocaleSeo(Model $model, string $locale): ?Seo
    {
        foreach ($model->seos ?? [] as $rel) {
            if (! empty($rel->infoSeo) && strtolower((string) $rel->infoSeo->language) === $locale) {
                return $rel->infoSeo;
            }
        }

        return null;
    }

    protected function resolveTargetParentSeoId(Seo $sourceSeo, string $toLocale): int
    {
        $sourceParentId = (int) ($sourceSeo->parent ?? 0);
        if ($sourceParentId <= 0) {
            return 0;
        }

        // Tìm bản dịch của CategoryBlog cha ở $toLocale nếu có
        $parentCatRel = RelationSeoCategoryBlog::query()->where('seo_id', $sourceParentId)->first();
        if ($parentCatRel) {
            $sibling = RelationSeoCategoryBlog::query()
                ->where('category_blog_id', $parentCatRel->category_blog_id)
                ->with('infoSeo')
                ->get()
                ->first(fn ($r) => ! empty($r->infoSeo) && strtolower((string) $r->infoSeo->language) === $toLocale);
            if ($sibling?->infoSeo?->id) {
                return (int) $sibling->infoSeo->id;
            }
        }

        return $sourceParentId;
    }

    protected function resolveEntity(string $type, int $id): Model
    {
        $model = match ($type) {
            self::TYPE_ARTICLE => Blog::query()->with(['seo.contents', 'seos.infoSeo.contents'])->find($id),
            self::TYPE_CATEGORY => CategoryBlog::query()->with(['seo.contents', 'seos.infoSeo.contents'])->find($id),
            default => throw ValidationException::withMessages(['entity_type' => 'Chỉ hỗ trợ article và article_category.']),
        };

        if (! $model) {
            throw ValidationException::withMessages(['entity' => 'Entity không tồn tại.']);
        }

        return $model;
    }

    protected function localeLabel(string $code): string
    {
        $cfg = config('language.'.$code);
        if (is_array($cfg)) {
            $native = (string) ($cfg['name_by_language'] ?? '');
            $vi = (string) ($cfg['name'] ?? '');

            return $native !== '' ? $native : ($vi !== '' ? $vi : strtoupper($code));
        }

        return strtoupper($code);
    }

    protected function sanitizeOutput(string $raw): string
    {
        $text = trim($raw);
        if (preg_match('/^```(?:json|html)?\s*\n?([\s\S]*?)\n?```$/i', $text, $m) === 1) {
            $text = trim($m[1]);
        }

        return $text;
    }

    /** @return array<string, mixed> */
    protected function decodeJsonObject(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        throw new RuntimeException('AI trả về JSON không hợp lệ.');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Database\Eloquent\Model;

trait BuildsBlogLanguageContext
{
    /**
     * Tạo payload chuẩn cho localeBanner & _ai_translate_panel dùng chung.
     *
     * @return array{
     *   masterLocale: string,
     *   isMaster: bool,
     *   switcherLanguages: array<string, array<string, mixed>>,
     *   statusMap: array<string, bool>,
     *   currentLang: ?array<string, mixed>,
     *   horizontalTargetLocales: list<array{code: string, name: string, name_vi: string, flag: string, has_translation: bool}>,
     *   aiEnabled: bool,
     *   aiConfigUrl: string
     * }
     */
    protected function blogLanguageContext(?Model $item, string $locale): array
    {
        $masterLocale = 'vi';
        $locale = strtolower(trim($locale)) ?: $masterLocale;
        $isMaster = ($locale === $masterLocale);

        $switcherLanguages = [];
        foreach ((array) config('language', []) as $row) {
            $code = strtolower((string) ($row['key'] ?? ''));
            if ($code === '') {
                continue;
            }
            $switcherLanguages[$code] = [
                'code' => $code,
                'code_display' => strtoupper($code),
                'name_native' => (string) ($row['name_by_language'] ?? strtoupper($code)),
                'name_vi' => (string) ($row['name'] ?? ''),
                'flag' => '',
            ];
        }

        if (isset($switcherLanguages[$masterLocale])) {
            $vi = $switcherLanguages[$masterLocale];
            unset($switcherLanguages[$masterLocale]);
            $switcherLanguages = [$masterLocale => $vi] + $switcherLanguages;
        }

        $translatedMap = [];
        if ($item && ! empty($item->seos)) {
            foreach ($item->seos as $rel) {
                $lang = strtolower((string) ($rel->infoSeo->language ?? ''));
                if ($lang !== '' && filled($rel->infoSeo->title ?? null)) {
                    $translatedMap[$lang] = true;
                }
            }
        }

        $statusMap = [];
        $horizontalTargetLocales = [];
        foreach ($switcherLanguages as $code => $row) {
            $has = (bool) ($translatedMap[$code] ?? false);
            $statusMap[$code] = $has;
            if ($code !== $masterLocale) {
                $horizontalTargetLocales[] = [
                    'code' => $code,
                    'name' => $row['name_native'],
                    'name_vi' => $row['name_vi'],
                    'flag' => $row['flag'],
                    'has_translation' => $has,
                ];
            }
        }

        return [
            'masterLocale' => $masterLocale,
            'isMaster' => $isMaster,
            'switcherLanguages' => $switcherLanguages,
            'statusMap' => $statusMap,
            'currentLang' => $switcherLanguages[$locale] ?? null,
            'horizontalTargetLocales' => $horizontalTargetLocales,
            'aiEnabled' => (bool) config('ai.enabled', false),
            'aiConfigUrl' => route('admin.entities.ai.config'),
        ];
    }
}

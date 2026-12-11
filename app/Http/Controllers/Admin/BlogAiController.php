<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiModelCatalogService;
use App\Services\Ai\BlogAiTranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BlogAiController extends Controller
{
    public function __construct(
        private readonly BlogAiTranslationService $translator,
        private readonly AiModelCatalogService $catalog,
    ) {}

    public function config(Request $request): JsonResponse
    {
        $snap = $this->catalog->snapshot($request->boolean('refresh'));

        return response()->json([
            'success' => true,
            'data' => [
                'enabled' => (bool) config('ai.enabled', false),
                'models' => $snap['models'],
                'default_model' => $snap['default_model'],
                'source' => $snap['source'],
                'refreshed_at' => $snap['refreshed_at'],
            ],
        ]);
    }

    public function translateField(Request $request): JsonResponse
    {
        if (! config('ai.enabled', false)) {
            return $this->aiDisabled();
        }

        $data = $request->validate([
            'entity_type' => ['required', 'in:article,article_category'],
            'entity_id' => ['required', 'integer'],
            'field' => ['required', 'string', 'max:64'],
            'from_locale' => ['required', 'string', 'max:12'],
            'to_locale' => ['required', 'string', 'max:12'],
            'model' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $result = $this->translator->translateField(
                $data['entity_type'],
                (int) $data['entity_id'],
                $data['field'],
                strtolower($data['from_locale']),
                strtolower($data['to_locale']),
                $data['model'] ?? null,
            );
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }

        return response()->json([
            'success' => true,
            'text' => $result['text'],
            'translation_status' => $result['translation_status'],
            'model' => $result['model'],
        ]);
    }

    public function translateEntity(Request $request): JsonResponse
    {
        if (! config('ai.enabled', false)) {
            return $this->aiDisabled();
        }

        $data = $request->validate([
            'entity_type' => ['required', 'in:article,article_category'],
            'entity_id' => ['required', 'integer'],
            'to_locale' => ['required', 'string', 'max:12'],
            'model' => ['nullable', 'string', 'max:120'],
            'debug' => ['nullable', 'boolean'],
        ]);

        try {
            $out = $this->translator->translateEntityAndPersist(
                $data['entity_type'],
                (int) $data['entity_id'],
                strtolower($data['to_locale']),
                $data['model'] ?? null,
                (bool) ($data['debug'] ?? false),
            );
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }

        return response()->json(['success' => true, 'data' => $out]);
    }

    public function translateHorizontal(Request $request): JsonResponse
    {
        if (! config('ai.enabled', false)) {
            return $this->aiDisabled();
        }

        $data = $request->validate([
            'entity_type' => ['required', 'in:article,article_category'],
            'entity_id' => ['required', 'integer'],
            'target_locale' => ['required', 'string', 'max:12'],
            'model' => ['nullable', 'string', 'max:120'],
            'debug' => ['nullable', 'boolean'],
        ]);

        try {
            $out = $this->translator->translateEntityAndPersist(
                $data['entity_type'],
                (int) $data['entity_id'],
                strtolower($data['target_locale']),
                $data['model'] ?? null,
                (bool) ($data['debug'] ?? false),
            );
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }

        return response()->json(['success' => true, 'data' => $out]);
    }

    public function translateFieldGoogle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'entity_type' => ['required', 'in:article,article_category'],
            'entity_id' => ['required', 'integer'],
            'field' => ['required', 'string', 'max:64'],
            'to_locale' => ['required', 'string', 'max:12'],
        ]);

        try {
            $text = $this->translator->googleTranslateField(
                $data['entity_type'],
                (int) $data['entity_id'],
                $data['field'],
                strtolower($data['to_locale']),
            );
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }

        return response()->json(['success' => true, 'text' => $text]);
    }

    private function aiDisabled(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'AI chưa bật. Cấu hình AI_ENABLED=true và API key trong .env',
        ], 503);
    }
}

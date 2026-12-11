<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Ai\BlogAiTranslationService;
use PHPUnit\Framework\TestCase;

final class BlogMultilangContractTest extends TestCase
{
    public function test_allowed_translation_fields_exclude_shared_entity_fields(): void
    {
        $sharedForbidden = [
            'status',
            'outstanding',
            'categories',
            'category_ids',
            'primary_category_id',
            'parent',
            'parent_id',
            'ordering',
            'flag_show',
            'icon',
            'sign',
            'is_indexable',
        ];

        foreach (BlogAiTranslationService::ALLOWED_FIELDS as $type => $fields) {
            foreach ($sharedForbidden as $forbidden) {
                $this->assertNotContains(
                    $forbidden,
                    $fields,
                    "Shared field [{$forbidden}] must never be translatable for [{$type}]."
                );
            }
        }
    }

    public function test_ai_config_defaults_to_gpt_6_luna(): void
    {
        $config = require dirname(__DIR__, 2).'/config/ai.php';
        $this->assertContains('openai:gpt-6-luna', $config['models']);
        $this->assertSame('openai:gpt-6-luna', $config['default_model']);
        $this->assertSame('gpt-6-luna', $config['providers']['openai']['model']);
        $this->assertArrayHasKey('type_action', $config);
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Services;

use App\Application\Knowledge\Enums\KnowledgeInterest;

final readonly class KnowledgeSourceSelectionPolicy
{
    /**
     * @return list<string>
     */
    public function sourceTypesFor(KnowledgeInterest $interest): array
    {
        return match ($interest) {
            KnowledgeInterest::Bible => ['bible_chapter'],
            KnowledgeInterest::History => ['commentary', 'church_father', 'article'],
            KnowledgeInterest::Teachings => ['catechism', 'church_father', 'papal_document', 'council_document'],
            KnowledgeInterest::Study => [],
        };
    }

    /**
     * @return list<KnowledgeInterest>
     */
    public function studyComponents(KnowledgeInterest $interest): array
    {
        return match ($interest) {
            KnowledgeInterest::Bible => [KnowledgeInterest::Bible],
            KnowledgeInterest::History => [KnowledgeInterest::History],
            KnowledgeInterest::Teachings => [KnowledgeInterest::Teachings],
            KnowledgeInterest::Study => [KnowledgeInterest::Bible, KnowledgeInterest::History, KnowledgeInterest::Teachings],
        };
    }

    public function shouldRequest(KnowledgeInterest $requested, KnowledgeInterest $component): bool
    {
        return in_array($component, $this->studyComponents($requested), true);
    }
}

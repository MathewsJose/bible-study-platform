<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Contracts;

use App\Application\Knowledge\DTOs\KnowledgeServiceResult;

interface ReferenceResolutionContract
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function resolveReference(string $reference, array $filters = [], ?string $requestId = null): KnowledgeServiceResult;
}

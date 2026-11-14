<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Enums;

enum KnowledgeInterest: string
{
    case Bible = 'bible';
    case History = 'history';
    case Teachings = 'teachings';
    case Study = 'study';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $interest): string => $interest->value, self::cases());
    }

    public static function fromNullable(?string $interest, self $default): self
    {
        if ($interest === null || $interest === '') {
            return $default;
        }

        return self::from($interest);
    }
}

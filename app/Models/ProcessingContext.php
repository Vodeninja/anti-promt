<?php

declare(strict_types=1);

namespace App\Models;

final class ProcessingContext
{
    public int $injectedCount = 0;
    public int $phraseIndex = 0;
    /** @var string[]|null */
    public ?array $phraseChars = null;

    public function __construct(
        public readonly ProcessOptions $options,
    ) {
    }

    public function addInjectedCount(int $count = 1): void
    {
        $this->injectedCount += $count;
    }
}

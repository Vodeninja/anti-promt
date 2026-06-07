<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Constants;

final class ProcessOptions
{
    public function __construct(
        public readonly bool $onlyMarked = true,
        public readonly string $replyText = Constants::DEFAULT_REPLY_TEXT,
    ) {
    }
}

<?php

namespace App\Advisor;

use RuntimeException;

/** AI xizmati xato qaytardi. Xabarida faqat xato turi turadi, matni emas. */
final class ServiceFailure extends RuntimeException
{
    public function __construct(public readonly int $status, string $type)
    {
        parent::__construct($type);
    }
}

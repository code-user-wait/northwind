<?php

namespace App\Exceptions;

use App\Models\ArticleDraft;
use RuntimeException;

class StaleDraftException extends RuntimeException
{
    public function __construct(public readonly ArticleDraft $draft)
    {
        parent::__construct('The draft was changed in another window.');
    }
}

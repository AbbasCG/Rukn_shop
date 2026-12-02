<?php

namespace App\Support\Ai;

/**
 * An AI helper could not produce an answer. The message is a short code
 * (failed, busy, refused, unreadable, ...) that maps to a translated error.
 */
class AiException extends \RuntimeException
{
}

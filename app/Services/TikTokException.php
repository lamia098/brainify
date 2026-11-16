<?php

namespace App\Services;

class TikTokException extends PublishException
{
    public function __construct(string $message, public readonly string $tiktokCode = '')
    {
        parent::__construct($message);
    }
}

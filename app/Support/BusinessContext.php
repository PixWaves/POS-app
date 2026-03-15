<?php

namespace App\Support;

class BusinessContext
{
    public static function id(): ?int
    {
        return auth()->check() ? auth()->user()->business_id : null;
    }
}

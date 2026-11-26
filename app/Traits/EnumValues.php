<?php

namespace App\Traits;

use Illuminate\Support\Arr;

trait EnumValues
{
    public static function values(array $arr = []): array
    {
        return Arr::pluck($arr, 'value');
    }
}

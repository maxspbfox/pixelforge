<?php

namespace App\Enums;

use App\Traits\EnumValues;

enum TokenType: string
{
    use EnumValues;

    case OUTPUT = 'output_tokens';
    case REASONING = 'reasoning_tokens';
    case INPUT_TEXT = 'input_text_tokens';
    case INPUT_IMAGE = 'input_image_tokens';
}

<?php

namespace App\Http\Requests;

use App\Enums\Quality;
use App\Enums\Size;
use App\Enums\Status;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexImagesRequest extends FormRequest
{
    protected $redirectRoute = 'images.index';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(Status::class)],
            'quality' => ['nullable', Rule::enum(Quality::class)],
            'size' => ['nullable', Rule::enum(Size::class)],
        ];
    }

    /**
     * @return array{status: ?string, quality: ?string, size: ?string}
     */
    public function filters(): array
    {
        return [
            'status' => $this->validated('status'),
            'quality' => $this->validated('quality'),
            'size' => $this->validated('size'),
        ];
    }
}

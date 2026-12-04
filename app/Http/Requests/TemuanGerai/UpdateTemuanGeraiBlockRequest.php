<?php

namespace App\Http\Requests\TemuanGerai;

use App\Models\TemuanGeraiBlock;
use App\Services\TemuanGerai\TemuanGeraiService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTemuanGeraiBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $block = $this->route('block');
        if ($block instanceof TemuanGeraiBlock) {
            app(TemuanGeraiService::class)->authorizeBlock($block);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'keterangan' => 'nullable|string|max:5000',
        ];
    }
}

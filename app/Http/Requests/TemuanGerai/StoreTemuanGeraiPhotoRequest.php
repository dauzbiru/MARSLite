<?php

namespace App\Http\Requests\TemuanGerai;

use App\Services\TemuanGerai\TemuanGeraiService;
use Illuminate\Foundation\Http\FormRequest;

class StoreTemuanGeraiPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(TemuanGeraiService::class)->resolveReport(
            (string) $this->route('type'),
            (int) $this->route('report')
        );

        return true;
    }

    public function rules(): array
    {
        return [
            'foto' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'block_id' => 'nullable|integer',
        ];
    }
}

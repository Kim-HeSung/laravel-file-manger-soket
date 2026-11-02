<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFileRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file_name' => ['required', 'string', 'max:255'],
            'uploaded_file' => ['required', 'file', 'max:10240'], // 10MB = 10240KB
        ];
    }

    public function messages(): array
    {
        return [
            'file_name.required' => 'ファイル名を入力してください。',
            'uploaded_file.required' => 'ファイルを指定してください。',
            'uploaded_file.max' => 'ファイルサイズは10MB以下である必要があります。',
        ];
    }
}
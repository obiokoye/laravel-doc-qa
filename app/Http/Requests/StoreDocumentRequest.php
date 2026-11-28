<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => [
                'required', 'file',
                'max:'.config('docqa.uploads.max_kb'),
                'extensions:'.implode(',', config('docqa.uploads.mimes')),
                // Check the real content type too, not just the name.
                'mimetypes:application/pdf,text/plain,text/markdown,text/x-markdown',
            ],
            'title' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.extensions' => 'Upload a PDF, .txt or .md file.',
            'file.mimetypes' => 'That file does not look like a PDF or a text file.',
        ];
    }
}

<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreLeaveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'session_id' => ['required', 'integer', 'exists:class_sessions,id'],
            'type' => ['required', 'string', 'in:izin,sakit'],
            'alasan' => ['required', 'string'],
            'bukti' => [
                'nullable',
                'required_if:type,sakit',
                'file',
                'max:2048',
                // FR-IZ-02: Validate the detected content MIME, not the filename extension.
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getRealPath());

                    if (! in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
                        $fail('Bukti harus berformat PDF, JPG, atau PNG.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'session_id.required' => 'Sesi wajib dipilih.',
            'session_id.exists' => 'Sesi yang dipilih tidak ditemukan.',
            'type.required' => 'Jenis pengajuan wajib dipilih.',
            'type.in' => 'Jenis pengajuan harus izin atau sakit.',
            'alasan.required' => 'Alasan pengajuan wajib diisi.',
            'bukti.required_if' => 'Bukti surat wajib diunggah untuk pengajuan sakit.',
            'bukti.file' => 'Bukti harus berupa berkas.',
            'bukti.max' => 'Ukuran bukti maksimal 2 MB.',
        ];
    }
}

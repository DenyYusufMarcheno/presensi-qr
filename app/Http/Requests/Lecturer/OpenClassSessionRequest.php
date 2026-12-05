<?php

namespace App\Http\Requests\Lecturer;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class OpenClassSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schedule = $this->route('schedule');

        return $schedule instanceof Schedule
            && (int) $schedule->lecturer_id === (int) $this->user()?->id;
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response('Akses ditolak', 403));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'string', 'in:luring,daring,asinkron'],
            'toleransi_menit' => [
                'required',
                'integer',
                'min:'.config('presensi.minimum_tolerance_minutes'),
                'max:'.config('presensi.maximum_tolerance_minutes'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.required' => 'Mode sesi wajib dipilih.',
            'mode.in' => 'Mode sesi harus luring, daring, atau asinkron.',
            'toleransi_menit.required' => 'Toleransi menit wajib diisi.',
            'toleransi_menit.integer' => 'Toleransi menit harus berupa angka bulat.',
            'toleransi_menit.min' => 'Toleransi minimal :min menit.',
            'toleransi_menit.max' => 'Toleransi maksimal :max menit.',
        ];
    }
}

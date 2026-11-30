<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MasterDataImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class MasterDataImportController extends Controller
{
    public function create(): View
    {
        return view('master-data.imports.form', [
            'types' => [
                'ruang' => 'Ruang',
                'kelas' => 'Kelas',
                'mahasiswa' => 'Mahasiswa',
                'jadwal' => 'Jadwal',
                'peserta' => 'Peserta',
            ],
        ]);
    }

    public function store(Request $request, MasterDataImportService $importer): RedirectResponse
    {
        $file = $request->file('file');
        if ($file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_OK) {
            $errorCode = $file->getError();
            Log::warning('Master-data file upload failed before import.', ['upload_error_code' => $errorCode]);

            return back()->withErrors(['file' => $this->uploadErrorMessage($errorCode)]);
        }

        $fileRules = ['required', 'file', 'extensions:csv,xlsx', 'max:2048'];
        if ($file instanceof UploadedFile && strtolower($file->getClientOriginalExtension()) === 'xlsx') {
            $fileRules[] = 'mimes:xlsx';
        }

        $validated = $request->validate([
            'jenis' => ['required', 'in:ruang,kelas,mahasiswa,jadwal,peserta'],
            'file' => $fileRules,
        ], [
            'file.required' => 'Pilih berkas CSV atau XLSX untuk diimpor.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukuran dan konfigurasi upload PHP.',
            'file.extensions' => 'Format berkas harus CSV atau XLSX.',
            'file.mimes' => 'Isi berkas XLSX tidak valid.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        // FR-AD-01
        $result = $importer->import(
            $validated['jenis'],
            $request->file('file'),
            (int) $request->user()->id,
        );

        if ($result['errors'] !== []) {
            return back()
                ->with('import_errors', $result['errors'])
                ->with('status', 'Impor ditolak. Tidak ada data yang disimpan.');
        }

        return back()->with('status', "Impor berhasil. {$result['count']} baris disimpan.");
    }

    private function uploadErrorMessage(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE => 'Berkas melebihi batas upload PHP ('.ini_get('upload_max_filesize').').',
            UPLOAD_ERR_FORM_SIZE => 'Berkas melebihi batas ukuran formulir.',
            UPLOAD_ERR_PARTIAL => 'Berkas hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Pilih berkas CSV atau XLSX untuk diimpor.',
            UPLOAD_ERR_NO_TMP_DIR => 'Direktori sementara upload PHP tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan berkas sementara.',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh konfigurasi ekstensi PHP.',
            default => "Berkas gagal diunggah (kode PHP {$errorCode}).",
        };
    }
}

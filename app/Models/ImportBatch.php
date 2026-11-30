<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uploaded_by', 'jenis', 'nama_file', 'status', 'baris_gagal', 'created_at'])]
class ImportBatch extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'baris_gagal' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

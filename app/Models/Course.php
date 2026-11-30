<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'sks'])]
class Course extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
        ];
    }

    public function classes(): HasMany
    {
        return $this->hasMany(AcademicClass::class);
    }
}

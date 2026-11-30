<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case Dosen = 'dosen';
    case Mahasiswa = 'mahasiswa';
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Peran: string implements HasLabel
{
    case Admin = 'admin';
    case Editor = 'editor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Admin (kelola pengurus & pengaturan)',
            self::Editor => 'Editor (kelola konten)',
        };
    }
}

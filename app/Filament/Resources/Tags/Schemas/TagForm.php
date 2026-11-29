<?php

namespace App\Filament\Resources\Tags\Schemas;

use App\Filament\Support\Kolom;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Kolom::duaBahasa('Nama', fn (string $l) => TextInput::make("nama.{$l}")->maxLength(80), wajib: true),
                TextInput::make('slug')
                    ->helperText('Dikosongkan = dibuat otomatis dari nama.')
                    ->alphaDash()
                    ->unique(ignoreRecord: true),
            ]);
    }
}

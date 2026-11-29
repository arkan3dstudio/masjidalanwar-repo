<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->label('Peran')->badge()
                    ->formatStateUsing(fn (User $record): string => $record->isAdmin() ? 'Admin' : 'Editor'),
                TextColumn::make('created_at')->label('Dibuat')->date('d M Y'),
            ])
            ->recordActions([
                EditAction::make(),
                // Admin tidak bisa menghapus akunnya sendiri.
                DeleteAction::make()->hidden(fn (User $record): bool => $record->is(auth()->user())),
            ]);
    }
}

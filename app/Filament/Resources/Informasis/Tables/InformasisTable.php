<?php

namespace App\Filament\Resources\Informasis\Tables;

use App\Enums\Kategori;
use App\Enums\StatusKonten;
use App\Models\Informasi;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InformasisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                ImageColumn::make('gambar')->label('')->disk('uploads')->square()->imageSize(40),
                TextColumn::make('judul')
                    ->label('Judul')
                    ->formatStateUsing(fn (Informasi $record): string => tr($record->judul, 'id') ?? '—')
                    ->searchable(query: function (Builder $query, string $search): void {
                        $query->where(function (Builder $q) use ($search): void {
                            $q->whereRaw('LOWER(CAST(judul AS TEXT)) LIKE ?', ['%'.mb_strtolower($search).'%'])
                                ->orWhere('slug', 'like', '%'.$search.'%');
                        });
                    })
                    ->wrap()
                    ->limit(80),
                TextColumn::make('kategori')->badge()->sortable(),
                TextColumn::make('tanggal')->date('d M Y')->placeholder('—')->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                ToggleColumn::make('tampil_beranda')->label('Di beranda')->sortable(),
                TextColumn::make('updated_at')->label('Diubah')->since()->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kategori')->options(Kategori::class),
                SelectFilter::make('status')->options(StatusKonten::class),
                TernaryFilter::make('tampil_beranda')->label('Tampil di beranda'),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Informasi $record): string => $record->url('id'), shouldOpenInNewTab: true)
                    ->visible(fn (Informasi $record): bool => $record->status === StatusKonten::Published),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

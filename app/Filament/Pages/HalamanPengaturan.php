<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;

/**
 * Dasar halaman admin untuk data "satu halaman" (disimpan di tabel settings sebagai JSON).
 * Turunan cukup menentukan $kunci dan isi form().
 *
 * @property-read Schema $form
 */
abstract class HalamanPengaturan extends Page
{
    /** Kunci baris di tabel settings, mis. 'pengaturan'. */
    protected static string $kunci;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::ambil(static::$kunci));
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')
                            ->label('Simpan')
                            ->submit('simpan')
                            ->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function simpan(): void
    {
        Setting::simpan(static::$kunci, $this->form->getState());

        Notification::make()->title('Tersimpan')->success()->send();
    }
}

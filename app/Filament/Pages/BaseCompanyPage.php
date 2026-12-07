<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\Page as PageModel;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

abstract class BaseCompanyPage extends Page
{
    protected string $view = 'filament.pages.manage-company-page';

    public ?array $data = [];

    abstract protected static function pageKey(): string;

    abstract protected static function defaultTitle(): string;

    abstract protected static function defaultSlug(): string;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && Gate::forUser($user)->allows('viewAny', PageModel::class);
    }

    public function mount(): void
    {
        $record = $this->resolveRecord();

        $this->form->fill(
            PageForm::unpackStructuredPageData($record->toArray())
        );
    }

    public function form(Schema $schema): Schema
    {
        return PageForm::configure($schema)
            ->statePath('data')
            ->model($this->resolveRecord());
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $state['page_key'] = static::pageKey();
        $state['title'] = filled($state['title'] ?? null)
            ? $state['title']
            : static::defaultTitle();
        $state['slug'] = filled($state['slug'] ?? null)
            ? $state['slug']
            : static::defaultSlug();

        $payload = PageForm::packStructuredPageData($state);

        $record = $this->resolveRecord();
        $record->fill($payload);
        $record->save();

        Notification::make()
            ->title(static::defaultTitle() . ' berhasil disimpan.')
            ->body('Perubahan langsung tayang di website.')
            ->success()
            ->send();
    }

    protected function resolveRecord(): PageModel
    {
        return PageModel::query()->firstOrCreate(
            ['page_key' => static::pageKey()],
            [
                'title' => static::defaultTitle(),
                'slug' => static::defaultSlug(),
                'status' => 'published',
                'published_at' => now(),
            ]
        );
    }
}

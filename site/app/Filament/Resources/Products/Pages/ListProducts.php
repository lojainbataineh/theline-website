<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Js;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    /**
     * The search and filters the sections were last opened or closed for ('' when none are set).
     */
    public string $sectionsOpenedFor = '';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * Sections start closed. When a search or filter is set, every section left (the ones with matches) opens;
     * when they are cleared, the sections close again. Tapping a section in between is left alone.
     */
    public function rendering(): void
    {
        $filters = collect($this->tableFilters ?? [])
            ->map(fn (mixed $filter): array => array_filter((array) $filter, fn (mixed $value): bool => filled($value)))
            ->filter();
        $criteria = filled($this->tableSearch) || $filters->isNotEmpty()
            ? json_encode([$this->tableSearch, $filters])
            : '';

        if ($criteria === $this->sectionsOpenedFor) {
            return;
        }

        $this->sectionsOpenedFor = $criteria;
        $open = Js::from($criteria !== '');

        $this->js(<<<JS
            const table = \$wire.\$el.querySelector('.fi-ta');
            if (table) {
                Alpine.\$data(table).groupVisibility = {$open}
                    ? [...table.querySelectorAll('.fi-ta-group-header button[aria-label]')].map((button) => button.getAttribute('aria-label'))
                    : [];
            }
            JS);
    }
}

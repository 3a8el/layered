<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;

class ProductForm
{
    private static function isLegacyPath(string $path): bool
    {
        return str_starts_with($path, 'assets/') || str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }

    private static function previewHtml(array $paths): HtmlString
    {
        if ($paths === []) {
            return new HtmlString('<span style="color:#9ca3af;">None</span>');
        }

        $tags = collect($paths)->map(fn (string $path) => sprintf(
            '<img src="%s" style="height:80px;width:80px;object-fit:cover;border-radius:8px;margin-right:8px;display:inline-block;" />',
            e(Product::resolveImageUrl($path)),
        ))->implode('');

        return new HtmlString($tags);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->helperText('Used in the product URL — must be unique.'),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('EGP'),

                // Filament's FileUpload can only preview (and safely keep) a
                // file that exists on its own configured disk. Images from
                // before the uploader existed live on the *frontend's*
                // server instead, so it can't see them -- opening a form
                // like that and saving without re-uploading would silently
                // drop the value. The hidden fields below carry the
                // original value through the form's lifecycle untouched,
                // merged back in on save. The Placeholders are what
                // actually make it visible, using the same URL resolution
                // as the storefront's own API -- no dependency on the
                // backend being able to see the frontend's files at all.
                Hidden::make('legacy_image')->dehydrated(false),
                Placeholder::make('current_image_preview')
                    ->label('Current main image')
                    ->content(fn (?Product $record): HtmlString => self::previewHtml($record?->image ? [$record->image] : [])),
                FileUpload::make('image')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->maxSize(5120)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->afterStateHydrated(function (FileUpload $component, $state, callable $set): void {
                        if (is_string($state) && self::isLegacyPath($state)) {
                            $set('legacy_image', $state);
                            $component->state(null);
                        }
                    })
                    ->dehydrateStateUsing(fn ($state, callable $get) => filled($state) ? $state : $get('legacy_image'))
                    ->helperText('Drag and drop, or click to browse to replace the current photo shown above.'),

                Hidden::make('legacy_images')->default([])->dehydrated(false),
                Placeholder::make('current_gallery_preview')
                    ->label('Current gallery images')
                    ->content(fn (?Product $record): HtmlString => self::previewHtml($record?->images ?? [])),
                FileUpload::make('images')
                    ->label('Add gallery images')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->maxSize(5120)
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->afterStateHydrated(function (FileUpload $component, $state, callable $set): void {
                        $items = collect(Arr::wrap($state));
                        $set('legacy_images', $items->filter(fn (string $path): bool => self::isLegacyPath($path))->values()->all());
                        $component->state($items->reject(fn (string $path): bool => self::isLegacyPath($path))->values()->all());
                    })
                    ->dehydrateStateUsing(fn ($state, callable $get) => array_values(array_merge($get('legacy_images') ?? [], $state ?? [])))
                    ->helperText('Photos already in the gallery from before this uploader existed are shown above and stay untouched — new uploads here are added alongside them.'),

                Textarea::make('description')
                    ->required()
                    ->columnSpanFull()
                    ->helperText('HTML allowed — matches the storefront\'s existing product copy (e.g. <strong>).'),
                TextInput::make('allergens'),
                TextInput::make('servings')
                    ->required(),
                TextInput::make('days_in_advance')
                    ->label('Days in advance')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(30)
                    ->default(1),
                TextInput::make('last_order_time')
                    ->label('Last order time')
                    ->required()
                    ->helperText('e.g. 6:00 PM'),
                Toggle::make('is_active')
                    ->label('Active (visible on the storefront)')
                    ->default(true),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProductForm
{
    /**
     * Images from before the uploader existed live on the *frontend's*
     * server, not this disk -- fetchFileInformation(false) stops Filament
     * from checking `Storage::disk('public')->exists($path)` (which would
     * be false for those) and silently dropping them from the field. This
     * custom URL resolver is what makes them (and normal uploads) actually
     * previewable, removable, and reorderable through the same widget,
     * using the same URL resolution as the storefront's own API.
     */
    private static function resolveUploadedFile(FileUpload $component, string $file, string | array | null $storedFileNames): array
    {
        return [
            'name' => ($component->isMultiple() ? ($storedFileNames[$file] ?? null) : $storedFileNames) ?? basename($file),
            'size' => self::fileSize($file),
            'type' => null,
            'url' => Product::resolveImageUrl($file),
        ];
    }

    /**
     * The JS library behind this field (FilePond) treats a size of 0/unknown
     * as "still uploading" and shows a perpetual "waiting for size... tap to
     * cancel" spinner instead of the normal removable thumbnail. A legacy
     * path has no cheap way to know its real size (it lives on the
     * frontend's server), so it gets a placeholder value instead -- accuracy
     * doesn't matter here, only that it's non-zero.
     */
    private static function fileSize(string $file): int
    {
        try {
            return Storage::disk('public')->size($file) ?: 1;
        } catch (Throwable $e) {
            return 1;
        }
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('name_ar')
                    ->label('Name in Arabic')
                    ->extraInputAttributes(['dir' => 'rtl'])
                    ->helperText('Shown on the Arabic website. Empty = the English name.'),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->helperText('Used in the product URL — must be unique. For a mini, use the tray\'s slug with "mini-" in front (e.g. mini-halawa).'),
                Select::make('size')
                    ->label('Size')
                    ->options([
                        'full' => 'The Full Table (large tray)',
                        'mini' => 'The Mini (single serving)',
                    ])
                    ->default('full')
                    ->required()
                    ->helperText('The menu tab it shows under. A mini also shows on its tray\'s page, under the size switch.'),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('EGP'),

                FileUpload::make('image')
                    ->label('Main image')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->maxSize(5120)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->fetchFileInformation(false)
                    ->getUploadedFileUsing(self::resolveUploadedFile(...))
                    ->helperText('Drag and drop, or click to browse to replace the current photo.'),

                FileUpload::make('images')
                    ->label('Gallery images')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->maxSize(5120)
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->fetchFileInformation(false)
                    ->getUploadedFileUsing(self::resolveUploadedFile(...))
                    ->helperText('Drag to reorder, click the × to remove one, or add more.'),

                Textarea::make('description')
                    ->required()
                    ->columnSpanFull()
                    ->helperText('HTML allowed — matches the storefront\'s existing product copy (e.g. <strong>).'),
                Textarea::make('description_ar')
                    ->label('Description in Arabic')
                    ->extraInputAttributes(['dir' => 'rtl'])
                    ->columnSpanFull()
                    ->helperText('Shown on the Arabic website. Empty = the English description.'),
                TextInput::make('allergens')
                    ->helperText('In English, separated by commas. The Arabic website translates it by itself.'),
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
                    ->helperText('e.g. 9:00 PM'),
                Toggle::make('is_active')
                    ->label('Active (visible on the storefront)')
                    ->default(true),
                TextInput::make('stock')
                    ->label('How many are available')
                    ->integer()
                    ->minValue(0)
                    ->placeholder('Not counted')
                    ->helperText('Every order takes from this number, and a cancelled order gives it back. At 0 it turns sold out by itself. Leave it empty for no limit.'),
                Toggle::make('is_out_of_stock')
                    ->label('Out of stock')
                    ->helperText(fn (?Product $record): string => $record?->stock === 0
                        ? 'On because 0 are available. Raise the number to put it back on sale.'
                        : 'Stays on the menu with a "Sold out" badge, but can\'t be added to the cart.')
                    ->disabled(fn (?Product $record): bool => $record?->stock === 0)
                    ->default(false),
                Toggle::make('is_few_left')
                    ->label('Few left')
                    ->helperText('Shows a "Few left" badge. Still orderable as normal. "Out of stock" wins if both are on.')
                    ->default(false),
            ]);
    }
}

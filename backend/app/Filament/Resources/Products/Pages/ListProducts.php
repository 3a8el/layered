<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->kitchenAction(),
            CreateAction::make(),
        ];
    }

    /**
     * Kitchen-wide "fully booked" switch: blocks every delivery date before
     * the chosen one for every product, and shows the "kitchen's full"
     * notice above the storefront menu.
     */
    private function kitchenAction(): Action
    {
        return Action::make('kitchen')
            ->label(fn (): string => ($from = Setting::kitchenAvailableFrom())
                ? 'Kitchen full · orders from '.$from->format('D, M j')
                : 'Kitchen open')
            ->color(fn (): string => Setting::kitchenAvailableFrom() ? 'danger' : 'gray')
            ->modalHeading('Kitchen availability')
            ->modalSubmitActionLabel('Save')
            ->fillForm(fn (): array => [
                'kitchen_full' => Setting::get('kitchen_full') === '1',
                'available_from' => Setting::get('kitchen_available_from'),
            ])
            ->schema([
                Toggle::make('kitchen_full')
                    ->label('Kitchen is fully booked')
                    ->helperText('Shows a "The kitchen\'s full" notice above the menu and blocks earlier delivery dates at checkout.')
                    ->live(),
                DatePicker::make('available_from')
                    ->label('First available delivery date')
                    ->minDate(today()->addDay())
                    ->visible(fn (Get $get): bool => (bool) $get('kitchen_full'))
                    ->required(fn (Get $get): bool => (bool) $get('kitchen_full')),
            ])
            ->action(function (array $data): void {
                Setting::put('kitchen_full', $data['kitchen_full'] ? '1' : '0');
                if (! empty($data['available_from'])) {
                    Setting::put('kitchen_available_from', $data['available_from']);
                }

                Notification::make()->title('Kitchen availability saved')->success()->send();
            });
    }
}

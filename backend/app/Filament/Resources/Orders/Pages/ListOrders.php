<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\Setting;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Carbon;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->fullTimesAction(),
            $this->deliveryTimesAction(),
            $this->alertEmailAction(),
            CreateAction::make(),
        ];
    }

    /** Closes delivery times on one day, once they have enough orders. */
    private function fullTimesAction(): Action
    {
        return Action::make('fullTimes')
            ->label('Mark a time full')
            ->color(fn (): string => Setting::fullDeliveryTimes() ? 'danger' : 'gray')
            ->modalHeading('Mark a time full')
            ->modalDescription(fn (): string => $this->fullTimesSummary())
            ->modalSubmitActionLabel('Save')
            ->modalSubmitAction(fn (Action $action): Action => $action->color('primary'))
            ->fillForm(function (): array {
                $date = now('Africa/Cairo')->addDay()->toDateString();

                return ['date' => $date, 'full' => $this->fullOn($date)];
            })
            ->schema([
                DatePicker::make('date')
                    ->label('Day')
                    ->minDate(now('Africa/Cairo')->toDateString())
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('full', $state ? $this->fullOn($state) : [])),
                CheckboxList::make('full')
                    ->label('Tick the times that are full')
                    ->helperText('Customers can\'t pick a ticked time on this day. Untick it to open it again.')
                    ->options(fn (Get $get): array => $this->timesWithOrderCounts($get('date'))),
            ])
            ->action(function (array $data): void {
                Setting::markDeliveryTimesFull(Carbon::parse($data['date'])->toDateString(), $data['full'] ?? []);

                Notification::make()->title('Saved. Checkout is up to date.')->success()->send();
            });
    }

    /** Edits the list of times offered every day. */
    private function deliveryTimesAction(): Action
    {
        return Action::make('deliveryTimes')
            ->label('Delivery times')
            ->color('gray')
            ->modalHeading('Delivery times')
            ->modalDescription('The times customers can choose from, every day. Switch one off to stop offering it.')
            ->modalSubmitActionLabel('Save')
            ->fillForm(fn (): array => [
                'times' => array_map(fn (array $time): array => [...$time, 'original' => $time['label']], Setting::deliveryTimes()),
            ])
            ->schema([
                Repeater::make('times')
                    ->hiddenLabel()
                    ->schema([
                        Hidden::make('original'),
                        TextInput::make('label')
                            ->label('Time')
                            ->placeholder('7-9 PM')
                            ->required()
                            ->maxLength(40)
                            ->distinct(),
                        Toggle::make('on')
                            ->label('Offered')
                            ->inline(false)
                            ->default(true),
                    ])
                    ->columns(2)
                    ->minItems(1)
                    // With every time off, nobody could order.
                    ->rule(fn (): Closure => function (string $attribute, array $value, Closure $fail): void {
                        if (! collect($value)->contains(fn (array $time): bool => (bool) $time['on'])) {
                            $fail('Keep at least one time on. To stop orders for a while, use "Kitchen open" on the Products page.');
                        }
                    })
                    ->addActionLabel('Add a time'),
            ])
            ->action(function (array $data): void {
                Setting::saveDeliveryTimes(array_values($data['times']));

                Notification::make()->title('Delivery times saved')->success()->send();
            });
    }

    /** Where the "new order" emails go. */
    private function alertEmailAction(): Action
    {
        return Action::make('alertEmail')
            ->label('Order alerts')
            ->color('gray')
            ->modalHeading('Order alerts')
            ->modalDescription('Every new website order is emailed to this address.')
            ->modalSubmitActionLabel('Save')
            ->fillForm(fn (): array => ['email' => Setting::orderAlertEmail()])
            ->schema([
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->maxLength(255)
                    ->helperText('Leave it empty to stop the emails.'),
            ])
            ->action(function (array $data): void {
                Setting::put('order_alert_email', trim((string) ($data['email'] ?? '')));

                Notification::make()->title('Order alerts saved')->success()->send();
            });
    }

    private function fullOn(string $date): array
    {
        return array_values(array_intersect(Setting::fullDeliveryTimes()[$date] ?? [], Setting::offeredDeliveryTimes()));
    }

    /** ['3-5 PM' => '3-5 PM (2 orders)'] for the chosen day. */
    private function timesWithOrderCounts(?string $date): array
    {
        $counts = $date
            ? Order::whereDate('delivery_date', $date)->where('status', '!=', 'cancelled')->pluck('delivery_time_slot')->countBy()
            : collect();

        return collect(Setting::offeredDeliveryTimes())
            ->mapWithKeys(fn (string $time): array => [
                $time => $time.' ('.(($count = $counts->get($time, 0)) === 1 ? '1 order' : "{$count} orders").')',
            ])
            ->all();
    }

    private function fullTimesSummary(): string
    {
        $full = collect(Setting::fullDeliveryTimes())
            ->map(fn (array $times, string $date): string => Carbon::parse($date)->format('D, M j').': '.implode(', ', $times));

        return $full->isEmpty() ? 'Nothing is marked full right now.' : 'Full now: '.$full->implode(' · ');
    }
}

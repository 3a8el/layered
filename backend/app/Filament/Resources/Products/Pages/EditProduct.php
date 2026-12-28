<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** The number shown when the page was opened. */
    public ?int $openedWithStock = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->openedWithStock = $data['stock'] ?? null;

        return $data;
    }

    /**
     * Orders can come in while this page is open. If the number wasn't
     * edited, leave it out so saving can't undo what those orders took.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $stock = filled($data['stock'] ?? null) ? (int) $data['stock'] : null;

        if ($stock === $this->openedWithStock) {
            unset($data['stock']);
        } else {
            $this->openedWithStock = $stock;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

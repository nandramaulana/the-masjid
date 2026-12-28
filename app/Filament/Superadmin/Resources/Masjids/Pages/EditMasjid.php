<?php

namespace App\Filament\Superadmin\Resources\Masjids\Pages;

use App\Filament\Superadmin\Resources\Masjids\MasjidResource;
use Filament\Resources\Pages\EditRecord;

class EditMasjid extends EditRecord
{
    protected static string $resource = MasjidResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

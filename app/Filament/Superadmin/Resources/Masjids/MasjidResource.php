<?php

namespace App\Filament\Superadmin\Resources\Masjids;

use App\Filament\Superadmin\Resources\Masjids\Pages\CreateMasjid;
use App\Filament\Superadmin\Resources\Masjids\Pages\EditMasjid;
use App\Filament\Superadmin\Resources\Masjids\Pages\ListMasjids;
use App\Filament\Superadmin\Resources\Masjids\RelationManagers\UsersRelationManager;
use App\Models\Masjid;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MasjidResource extends Resource
{
    protected static ?string $model = Masjid::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create'
                        ? $set('slug', Str::slug((string) $state))
                        : null),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->alphaDash()
                    ->unique(ignoreRecord: true),
                TextInput::make('nomor_sk_upz')
                    ->label('Nomor SK UPZ')
                    ->maxLength(255)
                    ->nullable(),
                Toggle::make('aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nomor_sk_upz')
                    ->label('Nomor SK UPZ')
                    ->placeholder('-'),
                ToggleColumn::make('aktif')
                    ->sortable(),
                TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Anggota')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [
            UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasjids::route('/'),
            'create' => CreateMasjid::route('/create'),
            'edit' => EditMasjid::route('/{record}/edit'),
        ];
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }
}

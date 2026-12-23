<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SrmClientResource\Pages;
use App\Filament\Resources\SrmClientResource\RelationManagers;
use App\Models\SrmClient;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SrmClientResource extends Resource
{
    protected static ?string $model = SrmClient::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationGroup = 'Field Sales SRM';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Client Information')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Unique together with city'),
                    Forms\Components\Select::make('type')
                        ->label('Category / Type')
                        ->required()
                        ->options([
                            'PU College' => 'PU College',
                            'Degree College' => 'Degree College',
                            'Engineering College' => 'Engineering College',
                            'School' => 'School',
                            'NEET Coaching' => 'NEET Coaching',
                            'JEE Coaching' => 'JEE Coaching',
                            'Other' => 'Other',
                        ]),
                    Forms\Components\TextInput::make('city')->required()->maxLength(255),
                    Forms\Components\TextInput::make('town_area')->label('Town / Area')->maxLength(255),
                    Forms\Components\Textarea::make('address')->rows(2),
                ])->columns(3),
            Forms\Components\Section::make('Contacts')
                ->schema([
                    Forms\Components\TextInput::make('principal_director')->label('Principal / Director')->maxLength(255),
                    Forms\Components\TextInput::make('contact_person')->maxLength(255),
                    Forms\Components\TextInput::make('mobile')->tel()->maxLength(255),
                    Forms\Components\TextInput::make('email')->email()->maxLength(255),
                    Forms\Components\TextInput::make('student_strength')->label('Student Strength')->numeric(),
                    Forms\Components\Select::make('assigned_user_id')
                        ->label('Assigned Executive')
                        ->relationship('assignedUser', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('coordinator_id')
                        ->label('Coordinator')
                        ->relationship('coordinator', 'name')
                        ->searchable()
                        ->preload(),
                ])->columns(3),
            Forms\Components\Section::make('Details')
                ->schema([
                    Forms\Components\Textarea::make('products_interest')->label('Products of Interest')->rows(2),
                    Forms\Components\Textarea::make('notes')->rows(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->label('Client Name')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('type')->label('Category')->badge()->sortable(),
            Tables\Columns\TextColumn::make('city')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('town_area')->label('Town / Area'),
            Tables\Columns\TextColumn::make('assignedUser.name')->label('Assigned Executive')->searchable(),
            Tables\Columns\TextColumn::make('coordinator.name')->label('Coordinator'),
            Tables\Columns\TextColumn::make('mobile'),
            Tables\Columns\TextColumn::make('email'),
            Tables\Columns\TextColumn::make('created_at')->dateTime()->label('Added'),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Category')
                    ->options([
                        'PU College' => 'PU College',
                        'Degree College' => 'Degree College',
                        'Engineering College' => 'Engineering College',
                        'School' => 'School',
                        'NEET Coaching' => 'NEET Coaching',
                        'JEE Coaching' => 'JEE Coaching',
                        'Other' => 'Other',
                    ]),
                Tables\Filters\SelectFilter::make('city')
                    ->label('City')
                    ->options(fn () => \App\Models\SrmClient::query()->distinct()->pluck('city', 'city')),
                Tables\Filters\SelectFilter::make('assigned_user_id')
                    ->label('Assigned Executive')
                    ->relationship('assignedUser', 'name'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\VisitsRelationManager::class,
            RelationManagers\FollowupsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSrmClients::route('/'),
            'create' => Pages\CreateSrmClient::route('/create'),
            'view' => Pages\ViewSrmClient::route('/{record}'),
            'edit' => Pages\EditSrmClient::route('/{record}/edit'),
        ];
    }

    public static function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('import')
                ->label('Import Clients')
                ->icon('heroicon-o-arrow-up-tray')
                ->url(route('srm-admin.clients.import'))
                ->color('info'),
            \Filament\Actions\Action::make('export')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(route('srm-admin.export', ['resource' => 'clients']))
                ->color('gray'),
        ];
    }
}
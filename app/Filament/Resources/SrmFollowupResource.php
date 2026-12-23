<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SrmFollowupResource\Pages;
use App\Models\SrmClient;
use App\Models\SrmFollowup;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SrmFollowupResource extends Resource
{
    protected static ?string $model = SrmFollowup::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Field Sales SRM';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Follow-up Task')
                ->schema([
                    Forms\Components\Select::make('client_id')
                        ->label('Client')
                        ->required()
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('assigned_user_id')
                        ->label('Assigned To')
                        ->required()
                        ->relationship('assignedUser', 'name')
                        ->searchable()
                        ->preload()
                        ->default(auth()->id()),
                    Forms\Components\DatePicker::make('due_date')
                        ->label('Due Date')
                        ->required()
                        ->default(now()->addDays(1)),
                    Forms\Components\TextInput::make('task')
                        ->label('Task')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('source')
                        ->label('Source')
                        ->maxLength(255),
                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->required()
                        ->options([
                            'Pending' => 'Pending',
                            'Completed' => 'Completed',
                        ])
                        ->default('Pending'),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('client.name')->label('Client')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('assignedUser.name')->label('Assigned To')->searchable(),
            Tables\Columns\TextColumn::make('task')->searchable(),
            Tables\Columns\TextColumn::make('due_date')->date()->label('Due Date')->sortable(),
            Tables\Columns\BadgeColumn::make('status')
                ->colors(['warning' => 'Pending', 'success' => 'Completed']),
            Tables\Columns\TextColumn::make('source'),
            Tables\Columns\TextColumn::make('created_at')->dateTime()->label('Created'),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'Pending' => 'Pending',
                    'Completed' => 'Completed',
                ]),
                Tables\Filters\SelectFilter::make('source'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('markCompleted')
                    ->label('Mark Completed')
                    ->visible(fn ($record) => $record->status === 'Pending')
                    ->action(fn ($record) => $record->update(['status' => 'Completed']))
                    ->requiresConfirmation(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSrmFollowups::route('/'),
            'create' => Pages\CreateSrmFollowup::route('/create'),
            'view' => Pages\ViewSrmFollowup::route('/{record}'),
            'edit' => Pages\EditSrmFollowup::route('/{record}/edit'),
        ];
    }
}

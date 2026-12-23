<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SrmVisitResource\Pages;
use App\Models\SrmClient;
use App\Models\SrmVisit;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SrmVisitResource extends Resource
{
    protected static ?string $model = SrmVisit::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationGroup = 'Field Sales SRM';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Visit Details')
                ->schema([
                    Forms\Components\Select::make('client_id')
                        ->label('Client')
                        ->required()
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('user_id')
                        ->label('User / Executive')
                        ->required()
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->default(auth()->id()),
                    Forms\Components\DatePicker::make('visit_date')
                        ->label('Visit Date')
                        ->required()
                        ->default(now()),
                    Forms\Components\Select::make('kind')
                        ->label('Kind')
                        ->required()
                        ->options([
                            'Field Visit' => 'Field Visit',
                            'Telephonic Call' => 'Telephonic Call',
                            'WhatsApp' => 'WhatsApp',
                            'Email' => 'Email',
                        ]),
                    Forms\Components\Select::make('outcome')
                        ->label('Outcome')
                        ->required()
                        ->options([
                            'Connected' => 'Connected',
                            'Interested' => 'Interested',
                            'Quotation Requested' => 'Quotation Requested',
                            'Order Confirmed' => 'Order Confirmed',
                            'Not Interested' => 'Not Interested',
                            'No Response' => 'No Response',
                        ]),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('client.name')->label('Client')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('user.name')->label('User / Executive')->searchable(),
            Tables\Columns\TextColumn::make('visit_date')->date()->label('Visit Date')->sortable(),
            Tables\Columns\TextColumn::make('kind')->badge()->sortable(),
            Tables\Columns\TextColumn::make('outcome')->badge()->sortable(),
            Tables\Columns\TextColumn::make('next_follow_up_date')->date()->label('Next Follow-up'),
            Tables\Columns\TextColumn::make('created_at')->dateTime()->label('Logged'),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('kind')->options([
                    'Field Visit' => 'Field Visit',
                    'Telephonic Call' => 'Telephonic Call',
                    'WhatsApp' => 'WhatsApp',
                    'Email' => 'Email',
                ]),
                Tables\Filters\SelectFilter::make('outcome')->options([
                    'Connected' => 'Connected',
                    'Interested' => 'Interested',
                    'Quotation Requested' => 'Quotation Requested',
                    'Order Confirmed' => 'Order Confirmed',
                    'Not Interested' => 'Not Interested',
                    'No Response' => 'No Response',
                ]),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSrmVisits::route('/'),
            'create' => Pages\CreateSrmVisit::route('/create'),
            'view' => Pages\ViewSrmVisit::route('/{record}'),
            'edit' => Pages\EditSrmVisit::route('/{record}/edit'),
        ];
    }
}

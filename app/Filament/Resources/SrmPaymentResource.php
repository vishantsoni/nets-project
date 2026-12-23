<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SrmPaymentResource\Pages;
use App\Models\SrmClient;
use App\Models\SrmOrder;
use App\Models\SrmPayment;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SrmPaymentResource extends Resource
{
    protected static ?string $model = SrmPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'Field Sales SRM';

    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Payment Details')
                ->schema([
                    Forms\Components\Select::make('order_id')
                        ->label('Order')
                        ->required()
                        ->relationship('order', 'order_no')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('client_id')
                        ->label('Client')
                        ->required()
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\DatePicker::make('payment_date')
                        ->label('Payment Date')
                        ->required()
                        ->default(now()),
                    Forms\Components\TextInput::make('amount')
                        ->label('Amount')
                        ->required()
                        ->numeric(),
                    Forms\Components\Select::make('mode')
                        ->label('Mode')
                        ->required()
                        ->options([
                            'UPI' => 'UPI',
                            'Bank Transfer' => 'Bank Transfer',
                            'Cash' => 'Cash',
                            'Cheque' => 'Cheque',
                            'Other' => 'Other',
                        ]),
                    Forms\Components\TextInput::make('reference_no')->label('Reference No')->maxLength(255),
                    Forms\Components\DatePicker::make('next_collection_followup_date')
                        ->label('Next Collection Follow-up'),
                    Forms\Components\Textarea::make('notes')->rows(2),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('order.order_no')->label('Order No')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('client.name')->label('Client')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('payment_date')->date()->label('Payment Date')->sortable(),
            Tables\Columns\TextColumn::make('amount')->money('INR'),
            Tables\Columns\TextColumn::make('mode')->badge(),
            Tables\Columns\TextColumn::make('reference_no')->label('Reference No'),
            Tables\Columns\TextColumn::make('creator.name')->label('Created By'),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('mode')->options([
                    'UPI' => 'UPI',
                    'Bank Transfer' => 'Bank Transfer',
                    'Cash' => 'Cash',
                    'Cheque' => 'Cheque',
                    'Other' => 'Other',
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
            'index' => Pages\ListSrmPayments::route('/'),
            'create' => Pages\CreateSrmPayment::route('/create'),
            'view' => Pages\ViewSrmPayment::route('/{record}'),
            'edit' => Pages\EditSrmPayment::route('/{record}/edit'),
        ];
    }
}

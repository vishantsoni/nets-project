<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SrmOrderResource\Pages;
use App\Models\SrmClient;
use App\Models\SrmOrder;
use App\Models\SrmQuotation;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SrmOrderResource extends Resource
{
    protected static ?string $model = SrmOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationGroup = 'Field Sales SRM';

    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Order Details')
                ->schema([
                    Forms\Components\TextInput::make('order_no')
                        ->label('Order No')
                        ->readOnly(),
                    Forms\Components\Select::make('quotation_id')
                        ->label('Quotation')
                        ->relationship('quotation', 'quote_no')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('client_id')
                        ->label('Client')
                        ->required()
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\DatePicker::make('order_date')
                        ->label('Order Date')
                        ->required()
                        ->default(now()),
                    Forms\Components\Textarea::make('item_description')
                        ->label('Item Description')
                        ->required()
                        ->rows(2),
                    Forms\Components\TextInput::make('qty')
                        ->label('Qty')
                        ->required()
                        ->numeric()
                        ->default(1),
                    Forms\Components\TextInput::make('rate')
                        ->label('Rate')
                        ->required()
                        ->numeric(),
                    Forms\Components\TextInput::make('discount')
                        ->label('Discount')
                        ->numeric()
                        ->default(0),
                    Forms\Components\TextInput::make('total')
                        ->label('Total')
                        ->required()
                        ->numeric(),
                    Forms\Components\TextInput::make('paid_amount')
                        ->label('Paid Amount')
                        ->numeric()
                        ->default(0),
                    Forms\Components\DatePicker::make('delivery_due')
                        ->label('Delivery Due'),
                    Forms\Components\Textarea::make('notes')->rows(2),
                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->required()
                        ->options([
                            'Confirmed' => 'Confirmed',
                            'Partially Paid' => 'Partially Paid',
                            'Paid' => 'Paid',
                        ])
                        ->default('Confirmed'),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('order_no')->label('Order No')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('client.name')->label('Client')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('order_date')->date()->label('Order Date')->sortable(),
            Tables\Columns\TextColumn::make('item_description')->limit(50),
            Tables\Columns\TextColumn::make('total')->money('INR')->label('Total'),
            Tables\Columns\TextColumn::make('paid_amount')->money('INR')->label('Paid'),
            Tables\Columns\TextColumn::make('balance_due')->money('INR')->label('Balance Due')
                ->getStateUsing(fn ($record) => max(0, (float) $record->total - (float) $record->paid_amount)),
            Tables\Columns\BadgeColumn::make('status')
                ->colors(['warning' => 'Confirmed', 'info' => 'Partially Paid', 'success' => 'Paid']),
            Tables\Columns\TextColumn::make('creator.name')->label('Created By'),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'Confirmed' => 'Confirmed',
                    'Partially Paid' => 'Partially Paid',
                    'Paid' => 'Paid',
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('print')
                    ->label('Print / PDF')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('srm-admin.orders.print', $record->id))
                    ->openUrlInNewTab(),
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
            'index' => Pages\ListSrmOrders::route('/'),
            'create' => Pages\CreateSrmOrder::route('/create'),
            'view' => Pages\ViewSrmOrder::route('/{record}'),
            'edit' => Pages\EditSrmOrder::route('/{record}/edit'),
        ];
    }
}

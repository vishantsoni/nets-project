<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SrmQuotationResource\Pages;
use App\Models\SrmClient;
use App\Models\SrmQuotation;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SrmQuotationResource extends Resource
{
    protected static ?string $model = SrmQuotation::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Field Sales SRM';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Quotation Details')
                ->schema([
                    Forms\Components\TextInput::make('quote_no')
                        ->label('Quote No')
                        ->readOnly(),
                    Forms\Components\Select::make('client_id')
                        ->label('Client')
                        ->required()
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\DatePicker::make('quote_date')
                        ->label('Quote Date')
                        ->required()
                        ->default(now()),
                    Forms\Components\DatePicker::make('valid_until')
                        ->label('Valid Until')
                        ->required()
                        ->default(now()->addDays(15)),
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
                    Forms\Components\Textarea::make('notes')->rows(2),
                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->required()
                        ->options([
                            'Sent' => 'Sent',
                            'Approved' => 'Approved',
                            'Rejected' => 'Rejected',
                        ])
                        ->default('Sent'),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('quote_no')->label('Quote No')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('client.name')->label('Client')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('quote_date')->date()->label('Quote Date')->sortable(),
            Tables\Columns\TextColumn::make('valid_until')->date()->label('Valid Until'),
            Tables\Columns\TextColumn::make('item_description')->limit(50),
            Tables\Columns\TextColumn::make('total')->money('INR')->label('Total'),
            Tables\Columns\BadgeColumn::make('status')
                ->colors(['info' => 'Sent', 'success' => 'Approved', 'danger' => 'Rejected']),
            Tables\Columns\TextColumn::make('creator.name')->label('Created By'),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'Sent' => 'Sent',
                    'Approved' => 'Approved',
                    'Rejected' => 'Rejected',
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('print')
                    ->label('Print / PDF')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('srm-admin.quotations.print', $record->id))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('convert')
                    ->label('Convert to Order')
                    ->icon('heroicon-o-arrow-right')
                    ->url(fn ($record) => route('srm-admin.quotations.convert', $record->id))
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'Sent' && ! $record->order),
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
            'index' => Pages\ListSrmQuotations::route('/'),
            'create' => Pages\CreateSrmQuotation::route('/create'),
            'view' => Pages\ViewSrmQuotation::route('/{record}'),
            'edit' => Pages\EditSrmQuotation::route('/{record}/edit'),
        ];
    }
}

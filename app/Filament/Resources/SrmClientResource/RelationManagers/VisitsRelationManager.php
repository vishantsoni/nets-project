<?php

namespace App\Filament\Resources\SrmClientResource\RelationManagers;

use App\Models\SrmVisit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    protected static ?string $recordTitleAttribute = 'kind';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('visit_date')->required()->default(now()),
            Forms\Components\Select::make('kind')->required()->options([
                'Field Visit' => 'Field Visit',
                'Telephonic Call' => 'Telephonic Call',
                'WhatsApp' => 'WhatsApp',
                'Email' => 'Email',
            ]),
            Forms\Components\Select::make('outcome')->required()->options([
                'Connected' => 'Connected',
                'Interested' => 'Interested',
                'Quotation Requested' => 'Quotation Requested',
                'Order Confirmed' => 'Order Confirmed',
                'Not Interested' => 'Not Interested',
                'No Response' => 'No Response',
            ]),
            Forms\Components\Textarea::make('discussion_notes')->rows(2),
            Forms\Components\DatePicker::make('next_follow_up_date')->label('Next Follow-up Date'),
            Forms\Components\Textarea::make('next_follow_up_note')->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('visit_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('kind')->badge(),
                Tables\Columns\TextColumn::make('outcome')->badge(),
                Tables\Columns\TextColumn::make('next_follow_up_date')->date(),
                Tables\Columns\TextColumn::make('created_at')->dateTime(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
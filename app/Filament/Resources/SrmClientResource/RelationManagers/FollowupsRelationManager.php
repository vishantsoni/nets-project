<?php

namespace App\Filament\Resources\SrmClientResource\RelationManagers;

use App\Models\SrmFollowup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class FollowupsRelationManager extends RelationManager
{
    protected static string $relationship = 'followups';

    protected static ?string $recordTitleAttribute = 'task';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('due_date')->required()->default(now()->addDays(1)),
            Forms\Components\TextInput::make('task')->required()->maxLength(255),
            Forms\Components\TextInput::make('source')->maxLength(255),
            Forms\Components\Select::make('status')->required()->options([
                'Pending' => 'Pending',
                'Completed' => 'Completed',
            ])->default('Pending'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('due_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('task'),
                Tables\Columns\BadgeColumn::make('status')->colors(['warning' => 'Pending', 'success' => 'Completed']),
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
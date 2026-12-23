<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SrmAttendanceResource\Pages;
use App\Models\SrmAttendance;
use App\Models\User;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SrmAttendanceResource extends Resource
{
    protected static ?string $model = SrmAttendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationGroup = 'Field Sales SRM';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Attendance Record')
                ->schema([
                    Forms\Components\Select::make('user_id')
                        ->label('User')
                        ->required()
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->default(auth()->id()),
                    Forms\Components\DatePicker::make('date')
                        ->label('Date')
                        ->required()
                        ->default(now()),
                    Forms\Components\TimePicker::make('check_in_time')
                        ->label('Check-in Time'),
                    Forms\Components\TimePicker::make('check_out_time')
                        ->label('Check-out Time'),
                    Forms\Components\TextInput::make('min_visit_target')
                        ->label('Min Visit Target')
                        ->numeric()
                        ->default(6),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('user.name')->label('User')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('date')->date()->label('Date')->sortable(),
            Tables\Columns\TextColumn::make('check_in_time')->time()->label('Check-in'),
            Tables\Columns\TextColumn::make('check_out_time')->time()->label('Check-out'),
            Tables\Columns\TextColumn::make('min_visit_target')->label('Target')->default(6),
            Tables\Columns\TextColumn::make('created_at')->dateTime()->label('Created'),
        ])
            ->filters([])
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
            'index' => Pages\ListSrmAttendances::route('/'),
            'create' => Pages\CreateSrmAttendance::route('/create'),
            'view' => Pages\ViewSrmAttendance::route('/{record}'),
            'edit' => Pages\EditSrmAttendance::route('/{record}/edit'),
        ];
    }
}

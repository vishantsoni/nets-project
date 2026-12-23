<?php

namespace App\Filament\Resources\SrmPaymentResource\Pages;

use App\Filament\Resources\SrmPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSrmPayments extends ListRecords
{
    protected static string $resource = SrmPaymentResource::class;
}
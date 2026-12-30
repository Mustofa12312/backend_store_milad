<?php

namespace App\Filament\Forms;

use App\Support\Rupiah;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

class RupiahStateCast implements StateCast
{
    public function get(mixed $state): mixed
    {
        return Rupiah::parse($state);
    }

    public function set(mixed $state): mixed
    {
        return Rupiah::format($state);
    }
}

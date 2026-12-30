<?php

namespace App\Filament\Forms;

use App\Support\Rupiah;
use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

/** Rupiah field: shows 87.500 while typing, but reads, validates and saves 87500. */
class MoneyInput extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->numeric()
            ->type('text')
            ->prefix('Rp')
            ->mask(RawJs::make(Rupiah::MASK));
    }

    public function getDefaultStateCasts(): array
    {
        return [app(RupiahStateCast::class)];
    }

    public function mutateStateForValidation(mixed $state): mixed
    {
        return parent::mutateStateForValidation(Rupiah::parse($state));
    }

    public function mutatesStateForValidation(): bool
    {
        return true;
    }
}

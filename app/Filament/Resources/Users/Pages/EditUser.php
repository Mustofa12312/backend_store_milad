<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (User $record) => ! $record->is(auth()->user()) && ! $record->isLastActiveSuperAdmin()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $role = $data['role'] ?? null;
        $role = $role instanceof UserRole ? $role : UserRole::tryFrom((string) $role);
        $losesSuperAdmin = $role !== UserRole::SUPER_ADMIN || ! ($data['is_active'] ?? false);

        if ($losesSuperAdmin && $this->getRecord()->isLastActiveSuperAdmin()) {
            Notification::make()
                ->title('Super Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya')
                ->danger()
                ->send();

            $this->halt();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->getRecord()->wasChanged(['password', 'role', 'is_active'])) {
            $this->getRecord()->tokens()->delete();
        }
    }
}

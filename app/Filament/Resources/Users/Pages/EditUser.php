<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** Man sperrt sich nicht selbst aus und degradiert nicht den letzten Administrator. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = $this->getRecord();
        $demotes = $user->isAdmin() && (($data['role'] ?? 'admin') !== 'admin' || ! ($data['active'] ?? true));
        if ($demotes && \App\Models\User::where('role', 'admin')->where('active', true)->count() <= 1) {
            \Filament\Notifications\Notification::make()->danger()->title('Der letzte Administrator muss Administrator und aktiv bleiben.')->send();
            $data['role'] = 'admin';
            $data['active'] = true;
        }

        return $data;
    }
}

<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('carhub:admin {email}', function (): void {
    $user = User::where('email', $this->argument('email'))->first();
    if (! $user) {
        $this->error('Előbb regisztrálj ezzel az e-mail-címmel a weboldalon.');

        return;
    }
    $user->is_admin = true;
    $user->save();
    $this->info('Az adminisztrátori jogosultságot beállítottuk.');
})->purpose('Meglévő fiók adminisztrátorrá tétele helyi parancsból.');

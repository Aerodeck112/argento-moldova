<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeUser extends Command
{
    protected $signature = 'argento:make-user {email} {name} {role=admin} {--password=} {--company=}';

    protected $description = 'Creează sau actualizează un utilizator (rol: '.'customer|b2b_buyer|b2b_admin|agent|accountant|admin)';

    public function handle(): int
    {
        if (! isset(User::ROLES[$this->argument('role')])) {
            $this->error('Rol necunoscut.');

            return self::FAILURE;
        }
        $password = $this->option('password') ?: $this->secret('Parolă (minimum 10 caractere)');
        if (strlen((string) $password) < 10) {
            $this->error('Parola trebuie să aibă cel puțin 10 caractere.');

            return self::FAILURE;
        }
        $u = User::query()->firstOrNew(['email' => $this->argument('email')]);
        $u->fill(['name' => $this->argument('name'), 'password' => $password]);
        $u->role = $this->argument('role');
        $u->company_id = $this->option('company') ?: $u->company_id;
        $u->is_active = true;
        $u->save();
        $this->info("Utilizator #{$u->id} ({$u->role}) salvat.");

        return self::SUCCESS;
    }
}

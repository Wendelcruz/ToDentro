<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** Substitui o antigo install.php: php artisan todentro:admin */
class CreateAdmin extends Command
{
    protected $signature = 'todentro:admin {--name=} {--email=} {--password=}';

    protected $description = 'Cria (ou promove) o usuário administrador';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nome');
        $email = strtolower($this->option('email') ?: $this->ask('E-mail'));
        $password = $this->option('password') ?: $this->secret('Senha (mínimo 10 caracteres)');

        $v = Validator::make(compact('name', 'email', 'password'), [
            'name' => 'required|min:2',
            'email' => 'required|email',
            'password' => 'required|min:10',
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], [
            'role' => 'admin',
            'name' => $name,
            'password' => $password,
            'city_id' => City::value('id'),
            'status' => 'active',
            'terms_accepted_at' => now(),
        ]);
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
        $this->info("Administrador pronto: {$user->email}");

        return self::SUCCESS;
    }
}

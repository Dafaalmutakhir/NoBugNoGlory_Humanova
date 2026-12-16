<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('app:create-war-cuti-admin')]
#[Description('Create the initial War Cuti administrator using interactive credentials')]
class CreateWarCutiAdmin extends Command
{
    public function handle(): int
    {
        if (User::query()->where('role', 'admin')->exists()) {
            $this->components->error('An administrator already exists. No account was changed.');

            return self::FAILURE;
        }

        $name = trim($this->ask('Administrator full name') ?? '');
        $email = mb_strtolower(trim($this->ask('Administrator email') ?? ''));
        $password = $this->secret('Administrator password (minimum 12 characters)');
        $passwordConfirmation = $this->secret('Confirm administrator password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails() || $password !== $passwordConfirmation) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            if ($password !== $passwordConfirmation) {
                $this->components->error('The administrator passwords do not match.');
            }

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->components->info('Administrator account created. Keep the credentials secure.');

        return self::SUCCESS;
    }
}

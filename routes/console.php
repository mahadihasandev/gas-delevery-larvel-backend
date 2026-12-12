<?php

use App\Models\User;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Tracking\Models\RiderLocation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/*
| Create a dashboard admin safely in production (no hard-coded credentials).
| Usage: php artisan gd:create-admin
*/
Artisan::command('gd:create-admin', function () {
    $name = text('Name', required: true);
    $email = text('Email', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email.');
    $secret = password('Password (min 8, mixed case + number)', required: true);

    $validator = Validator::make(
        ['email' => $email, 'password' => $secret],
        ['email' => ['unique:users,email'], 'password' => [Password::defaults()]]
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    User::create([
        'name' => $name,
        'email' => $email,
        'password' => $secret,
        'role' => UserRole::Admin,
    ]);

    $this->info("Admin {$email} created.");

    return 0;
})->purpose('Create a dashboard admin account');

// Keep the GPS trail table small and fast
Schedule::command('model:prune', ['--model' => [RiderLocation::class]])->daily();

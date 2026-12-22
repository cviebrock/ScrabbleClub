<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin
    {email? : The administrator\'s email address}
    {--name= : Their name (new users only)}
    {--password= : Their password (prompted for when omitted)}')]
#[Description('Create an administrator, or set a new password for an existing one')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email') ?? text('Email address', required: true);
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $name = $this->option('name') ?? text('Name', required: true);
        }

        $password = $this->option('password') ?? password('Password', required: true);

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['email'], 'password' => [Password::defaults()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if ($user === null) {
            User::create(['name' => $name, 'email' => $email, 'password' => $password]);
            $this->info("Administrator {$email} created.");
        } else {
            $user->update(['password' => $password]);
            $this->info("Password for {$email} updated.");
        }

        return self::SUCCESS;
    }
}

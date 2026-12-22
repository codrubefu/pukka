<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('user:create {--name= : Full name} {--email= : E-mail address used to log in}')]
#[Description('Create an API user (the password is always prompted for)')]
class CreateUser extends Command
{
    /**
     * The password is deliberately not an option: it would end up in the shell
     * history and in the process list.
     */
    public function handle(): int
    {
        $validator = Validator::make([
            'name' => $this->option('name') ?? $this->ask('Name'),
            'email' => mb_strtolower(trim((string) ($this->option('email') ?? $this->ask('E-mail')))),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Confirm password'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create($validator->safe()->only(['name', 'email', 'password']));

        $this->info("User {$user->email} created.");

        return self::SUCCESS;
    }
}

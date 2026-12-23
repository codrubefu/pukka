<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('user:create {--name= : Unique name used to log in} {--email= : E-mail address}')]
#[Description('Create an API user (prompts for the details and suggests a password)')]
class CreateUser extends Command
{
    /**
     * The password is deliberately not an option: it would end up in the shell
     * history and in the process list.
     */
    public function handle(): int
    {
        $name = trim((string) ($this->option('name') ?? $this->ask('Name')));
        $email = mb_strtolower(trim((string) ($this->option('email') ?? $this->ask('E-mail'))));
        [$password, $passwordConfirmation] = $this->promptForPassword();

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255', Rule::unique(User::class, 'name')],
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

        $this->info("User {$user->name} created.");

        return self::SUCCESS;
    }

    /**
     * An empty answer accepts the suggested password, which needs no confirmation
     * because it is visible on screen.
     *
     * @return array{0: string, 1: ?string}
     */
    private function promptForPassword(): array
    {
        $suggestedPassword = Str::password(20, symbols: false);

        $this->line("Suggested password: {$suggestedPassword}");
        $this->line('Press Enter to use it, or type your own.');

        $password = (string) $this->secret('Password');

        if ($password === '') {
            return [$suggestedPassword, $suggestedPassword];
        }

        return [$password, $this->secret('Confirm password')];
    }
}

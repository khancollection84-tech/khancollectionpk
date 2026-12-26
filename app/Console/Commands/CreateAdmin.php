<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Interactive admin bootstrap: the password is typed hidden at run time and never stored in code, seeders or .env. */
class CreateAdmin extends Command
{
    protected $signature = 'kc:create-admin';

    protected $description = 'Create an admin user (or explicitly promote an existing customer) interactively';

    public function handle(): int
    {
        $email = strtolower(text(
            label: 'Admin email',
            required: true,
            validate: fn (string $value) => Validator::make(['email' => $value], ['email' => 'email:rfc|max:150'])->errors()->first('email') ?: null,
        ));

        $existing = User::query()->where('email', $email)->first();

        if ($existing?->is_admin) {
            $this->components->error("{$email} is already an admin. Nothing changed.");

            return self::FAILURE;
        }

        if ($existing) {
            $this->components->warn("{$email} is an existing CUSTOMER account ({$existing->name}).");

            if (! confirm('Promote this customer to admin? Their password stays unchanged.', default: false)) {
                $this->components->info('Cancelled. Nothing changed.');

                return self::FAILURE;
            }

            $existing->forceFill(['is_admin' => true])->save();
            $this->components->info("{$email} is now an admin.");

            return self::SUCCESS;
        }

        $name = text(label: 'Full name', required: true, validate: fn (string $v) => mb_strlen(trim($v)) < 2 ? 'Enter at least 2 characters.' : null);

        $plain = $this->askPassword('Password (hidden)', validate: true);
        $again = $this->askPassword('Confirm password');

        if (! hash_equals($plain, $again)) {
            $this->components->error('Passwords did not match. Nothing was created.');

            return self::FAILURE;
        }

        $user = new User(['name' => trim($name), 'email' => $email, 'password' => $plain]);   // hashed by the model cast
        $user->forceFill(['is_admin' => true])->save();

        $this->components->info("Admin created: {$email}");

        return self::SUCCESS;
    }

    /** Hidden input (typed at run time; never echoed, stored in code, seeders or .env). */
    protected function askPassword(string $label, bool $validate = false): string
    {
        return password(
            label: $label,
            required: true,
            validate: $validate ? fn (string $value) => $this->validatePassword($value) : null,
            hint: $validate ? 'Minimum 10 characters with upper & lower case, a number and a symbol.' : '',
        );
    }

    public function validatePassword(string $value): ?string
    {
        $v = Validator::make(['password' => $value], ['password' => [Password::min(10)->letters()->mixedCase()->numbers()->symbols(), 'max:100']]);

        return $v->fails() ? $v->errors()->first('password') : null;
    }
}

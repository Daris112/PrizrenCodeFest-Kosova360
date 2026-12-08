<?php

namespace App\Console\Commands;

use App\Models\SuperAdminAudit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProvisionSuperAdmin extends Command
{
    protected $signature = 'platform:provision-super-admin {username} {email} {name}';

    protected $description = 'Create the initial active Super Administrator account.';

    public function handle(): int
    {
        $username = (string) $this->argument('username');
        $email = (string) $this->argument('email');
        $name = (string) $this->argument('name');

        if (! preg_match('/^[A-Za-z0-9_-]{3,40}$/', $username)) {
            $this->error('Username must be 3–40 characters and use letters, numbers, underscores, or hyphens.');

            return self::FAILURE;
        }

        $existing = User::query()->where('username', $username)->orWhere('email', $email)->first();
        if ($existing) {
            if ($existing->role === 'super_admin' && $existing->username === $username && $existing->email === $email) {
                SuperAdminAudit::firstOrCreate([
                    'actor_user_id' => $existing->id,
                    'target_user_id' => $existing->id,
                    'action' => 'super_admin_account_provisioned',
                ]);
                $this->info("Super Administrator {$username} already exists; no credentials were changed.");

                return self::SUCCESS;
            }

            $this->error('The username or email is already in use. No account was changed.');

            return self::FAILURE;
        }

        $password = $this->secret('Enter the initial password:');
        if (! is_string($password) || strlen($password) < 8) {
            $this->error('Password must contain at least 8 characters.');

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($username, $email, $name, $password): User {
            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'preferred_locale' => app()->getLocale(),
            ]);
            $user->forceFill(['role' => 'super_admin', 'municipality_id' => null, 'is_active' => true])->save();
            SuperAdminAudit::create([
                'actor_user_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => 'super_admin_account_provisioned',
            ]);

            return $user;
        });

        $this->info("Super Administrator {$user->username} created and enabled.");

        return self::SUCCESS;
    }
}

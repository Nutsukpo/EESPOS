<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('app:grant-platform-admin {email}')]
#[Description('Grant EES POS platform administrator access to an existing user')]
class GrantPlatformAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (!$user) {
            $this->error("No existing EES POS account was found for {$email}.");
            $this->line('Create the user account first, then run this command again.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user): void {
            PlatformAdmin::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'is_active' => true,
                    'granted_at' => now(),
                    'revoked_at' => null,
                    'granted_by' => null,
                    'notes' => 'Provisioned through the secure Artisan command.',
                ]
            );
        });

        $this->info("Platform administrator access granted to {$user->email}.");

        return self::SUCCESS;
    }
}

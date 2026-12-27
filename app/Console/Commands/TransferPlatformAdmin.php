<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use App\Models\PlatformStaff;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('app:transfer-platform-admin {email}')]
#[Description('Transfer an existing Platform Admin identity into independent EES Tech GH staff authentication')]
class TransferPlatformAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if ($email === '') {
            $this->error('An email address is required.');

            return self::FAILURE;
        }

        try {
            $result = DB::transaction(function () use ($email): string {
                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if (!$user) {
                    throw new \RuntimeException(
                        'No matching EES POS user account was found.'
                    );
                }

                $legacyAdmin = PlatformAdmin::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (
                    !$legacyAdmin
                    || !$legacyAdmin->is_active
                    || $legacyAdmin->revoked_at !== null
                ) {
                    throw new \RuntimeException(
                        'The EES POS account does not have active, non-revoked Platform Admin access.'
                    );
                }

                $existingStaff = PlatformStaff::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($existingStaff) {
                    if (!hash_equals(
                        (string) $existingStaff->getAuthPassword(),
                        (string) $user->getAuthPassword()
                    )) {
                        throw new \RuntimeException(
                            'A staff account already exists with a different password hash. No changes were made.'
                        );
                    }

                    if (!$existingStaff->is_active) {
                        throw new \RuntimeException(
                            'A matching staff account exists but is inactive. No changes were made.'
                        );
                    }

                    return 'already_transferred';
                }

                // Insert directly so Eloquent's hashed cast cannot re-hash
                // the existing password hash during this identity transfer.
                DB::table('platform_staff')->insert([
                    'name' => $user->name,
                    'email' => $user->email,
                    'password' => $user->getAuthPassword(),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return 'transferred';
            });
        } catch (\RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($result === 'already_transferred') {
            $this->info('The matching active EES Tech GH staff account already exists.');
            $this->line('No account or password changes were made.');

            return self::SUCCESS;
        }

        $this->info('The EES Tech GH staff account was created successfully.');
        $this->line('The existing EES POS user and Platform Admin record were preserved.');
        $this->line('The existing password hash was copied without modification.');

        return self::SUCCESS;
    }
}

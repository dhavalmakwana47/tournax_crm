<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $avatars = User::defaultAvatars();
        if ($avatars === []) {
            return;
        }

        User::query()
            ->where(function ($query): void {
                $query->whereNull('avatar')
                    ->orWhere('avatar', '');
            })
            ->select(['id', 'avatar'])
            ->chunkById(200, function ($users) use ($avatars): void {
                foreach ($users as $user) {
                    $random = $avatars[array_rand($avatars)];
                    User::query()
                        ->where('id', $user->id)
                        ->update(['avatar' => $random]);
                }
            });
    }

    public function down(): void
    {
        // Non-destructive backfill; leave user avatars intact.
    }
};


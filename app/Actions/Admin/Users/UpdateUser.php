<?php

namespace App\Actions\Admin\Users;

use App\Models\User;

final class UpdateUser
{
    /** @param array{name:string,email:string} $data */
    public function execute(User $user, array $data): void
    {
        $user->fill($data);
        $changed = $user->isDirty('email');
        if ($changed) {
            $user->email_verified_at = null;
        }
        $user->save();
        if ($changed) {
            $user->sendEmailVerificationNotification();
        }
    }
}

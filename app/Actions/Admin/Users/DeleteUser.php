<?php

namespace App\Actions\Admin\Users;

use App\Models\User;

final class DeleteUser
{
    public function execute(User $user): void
    {
        $user->delete();
    }
}

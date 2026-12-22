<?php

namespace App\Actions\Admin\Users;

use App\Models\User;
use Illuminate\Auth\Events\Registered;

final class CreateUser
{
    /** @param array{name:string,email:string,password:string} $data */
    public function execute(array $data): User
    {
        $user = User::create($data);
        event(new Registered($user));

        return $user;
    }
}

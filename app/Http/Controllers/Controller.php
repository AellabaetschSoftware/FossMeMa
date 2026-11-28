<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * The signed-in user. Routes using it sit behind the `auth` middleware, so a missing user can only
     * mean a misconfigured route: answer 401 instead of failing on null.
     */
    protected function actor(?Request $request = null): User
    {
        return ($request ?? request())->user() ?? abort(401);
    }
}

<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;

class User extends FirestoreModel implements Authenticatable
{
    use AuthenticatableTrait;

    protected static $collection = 'utilisateurs';
}

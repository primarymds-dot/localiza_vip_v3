<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AllPolicy
{

    public function verificarCredenciado(User $user, Model $model)
    {
        return $user->credenciado_id === $model->credenciado_id;
    }


}

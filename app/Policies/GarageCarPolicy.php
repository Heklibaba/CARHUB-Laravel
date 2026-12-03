<?php

namespace App\Policies;

use App\Models\GarageCar;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GarageCarPolicy
{
    public function view(User $user, GarageCar $garageCar): Response
    {
        return $user->id === $garageCar->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, GarageCar $garageCar): Response
    {
        return $this->view($user, $garageCar);
    }

    public function delete(User $user, GarageCar $garageCar): Response
    {
        return $this->view($user, $garageCar);
    }
}

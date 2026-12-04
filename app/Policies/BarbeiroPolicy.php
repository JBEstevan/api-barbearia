<?php

namespace App\Policies;

use App\Models\Barbeiro;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BarbeiroPolicy
{
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function view(User $user, Barbeiro $barbeiro): Response
    {
        return Response::allow();
    }

    public function create(User $user): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('Acesso negado. Apenas usuários com perfil ADMINISTRADOR podem gerenciar barbeiros.');
    }

    public function update(User $user, Barbeiro $barbeiro): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('Acesso negado. Apenas usuários com perfil ADMINISTRADOR podem gerenciar barbeiros.');
    }

    public function delete(User $user, Barbeiro $barbeiro): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('Acesso negado. Apenas usuários com perfil ADMINISTRADOR podem gerenciar barbeiros.');
    }
}

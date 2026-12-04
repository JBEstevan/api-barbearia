<?php

namespace App\Policies;

use App\Models\Servico;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ServicoPolicy
{
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function view(User $user, Servico $servico): Response
    {
        return Response::allow();
    }

    public function create(User $user): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('Acesso negado. Apenas usuários com perfil ADMINISTRADOR podem gerenciar serviços.');
    }

    public function update(User $user, Servico $servico): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('Acesso negado. Apenas usuários com perfil ADMINISTRADOR podem gerenciar serviços.');
    }

    public function delete(User $user, Servico $servico): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('Acesso negado. Apenas usuários com perfil ADMINISTRADOR podem gerenciar serviços.');
    }
}

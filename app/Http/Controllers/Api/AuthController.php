<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $user = User::create([
            'name' => $dados['name'],
            'email' => $dados['email'],
            'password' => $dados['password'],
            'perfil' => $dados['perfil'] ?? 'RECEPCIONISTA',
            'ativo' => true,
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Usuário cadastrado com sucesso.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $dados = $request->validated();
        $throttleKey = Str::transliterate(Str::lower($dados['email']).'|'.$request->ip());

        // Bloqueia após 5 tentativas incorretas para o mesmo e-mail + IP
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return $this->errorResponse(
                "Muitas tentativas de login incorretas. Tente novamente em {$seconds} segundos.",
                429
            );
        }

        $user = User::where('email', $dados['email'])->first();

        if (!$user || !Hash::check($dados['password'], $user->password) || !$user->ativo) {
            RateLimiter::hit($throttleKey, 60);

            return $this->errorResponse('Credenciais inválidas ou usuário inativo.', 401);
        }

        RateLimiter::clear($throttleKey);

        $tokenName = $dados['device_name'] ?? 'api-token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Autenticação realizada com sucesso.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse($request->user(), 'Dados do usuário autenticado.');
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $dados = $request->validated();
        $user = $request->user();

        if (!Hash::check($dados['current_password'], $user->password)) {
            return $this->errorResponse('A senha atual está incorreta.', 422, [
                'current_password' => ['A senha atual está incorreta.'],
            ]);
        }

        $user->update(['password' => $dados['password']]);

        return $this->successResponse(null, 'Senha alterada com sucesso.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(null, 'Logout realizado e token revogado com sucesso.');
    }
}

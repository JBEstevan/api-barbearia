<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Barbeiro;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BarbeariaApiTest extends TestCase
{
    use RefreshDatabase;

    private function criarUsuarioEToken(string $email = 'admin@barbearia.com'): array
    {
        $user = User::create([
            'name' => 'Administrador',
            'email' => $email,
            'password' => Hash::make('password'),
            'perfil' => 'ADMINISTRADOR',
            'ativo' => true,
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => 'password',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonMissingPath('data.user.password');

        return [$user, $loginResponse->json('data.token')];
    }

    public function test_rotas_protegidas_bloqueiam_acesso_sem_token(): void
    {
        $response = $this->getJson('/api/barbeiros');

        $response->assertStatus(401)
            ->assertJsonPath('status', 'error');
    }

    public function test_cadastro_login_consulta_e_logout_com_sanctum(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Parceiro Externo',
            'email' => 'parceiro@barbearia.com',
            'password' => 'SenhaForte123',
            'password_confirmation' => 'SenhaForte123',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['status', 'message', 'data' => ['user', 'token', 'token_type']])
            ->assertJsonMissingPath('data.user.password');

        $token = $registerResponse->json('data.token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'parceiro@barbearia.com');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_crud_completo_de_barbeiros_e_validacao(): void
    {
        [, $token] = $this->criarUsuarioEToken();
        $headers = ['Authorization' => 'Bearer ' . $token];

        // Validação 422 (telefone inválido)
        $this->withHeaders($headers)
            ->postJson('/api/barbeiros', [
                'nome' => 'Carlos',
                'telefone' => '12345',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors' => ['telefone']]);

        // Criação (POST)
        $create = $this->withHeaders($headers)
            ->postJson('/api/barbeiros', [
                'nome' => 'Carlos Silva',
                'telefone' => '(42) 98888-1111',
                'email' => 'carlos@barbearia.com',
                'especialidade' => 'Degradê e Barba',
                'ativo' => true,
            ]);
        $create->assertStatus(201)->assertJsonPath('data.nome', 'Carlos Silva');
        $id = $create->json('data.id');

        // Listagem e detalhe (GET)
        $this->withHeaders($headers)->getJson('/api/barbeiros')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->withHeaders($headers)->getJson("/api/barbeiros/{$id}")->assertStatus(200)->assertJsonPath('data.id', $id);

        // Atualização (PUT)
        $this->withHeaders($headers)
            ->putJson("/api/barbeiros/{$id}", [
                'nome' => 'Carlos Silva Jr',
                'telefone' => '(42) 98888-2222',
                'email' => 'carlos@barbearia.com',
                'especialidade' => 'Barboterapia',
                'ativo' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.nome', 'Carlos Silva Jr');

        // Remoção (DELETE)
        $this->withHeaders($headers)->deleteJson("/api/barbeiros/{$id}")->assertStatus(200);
        $this->withHeaders($headers)->getJson("/api/barbeiros/{$id}")->assertStatus(404);
    }

    public function test_crud_completo_de_servicos_e_validacao(): void
    {
        [, $token] = $this->criarUsuarioEToken();
        $headers = ['Authorization' => 'Bearer ' . $token];

        // Validação 422 (preço negativo e duração acima de 180)
        $this->withHeaders($headers)
            ->postJson('/api/servicos', [
                'nome' => 'Corte',
                'preco' => -5,
                'duracao' => 250,
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['preco', 'duracao']]);

        // Criação (POST)
        $create = $this->withHeaders($headers)
            ->postJson('/api/servicos', [
                'nome' => 'Corte Tradicional',
                'preco' => 40.00,
                'duracao' => 30,
                'status' => true,
            ]);
        $create->assertStatus(201)->assertJsonPath('data.nome', 'Corte Tradicional');
        $id = $create->json('data.id');

        // Listagem e detalhe (GET)
        $this->withHeaders($headers)->getJson('/api/servicos')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->withHeaders($headers)->getJson("/api/servicos/{$id}")->assertStatus(200);

        // Atualização (PUT)
        $this->withHeaders($headers)
            ->putJson("/api/servicos/{$id}", [
                'nome' => 'Corte Degradê',
                'preco' => 50.00,
                'duracao' => 40,
                'status' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.preco', 50);

        // Remoção (DELETE)
        $this->withHeaders($headers)->deleteJson("/api/servicos/{$id}")->assertStatus(200);
        $this->assertDatabaseMissing('servicos', ['id' => $id]);
    }

    public function test_crud_agendamentos_com_regra_de_conflito_de_horario(): void
    {
        [, $token] = $this->criarUsuarioEToken();
        $headers = ['Authorization' => 'Bearer ' . $token];

        $barbeiro = Barbeiro::create([
            'nome' => 'Lucas Santos',
            'telefone' => '(42) 97777-2222',
            'email' => 'lucas@barbearia.com',
            'especialidade' => 'Corte Clássico',
            'ativo' => true,
        ]);

        $servico = Servico::create([
            'nome' => 'Combo Cabelo + Barba',
            'preco' => 65.00,
            'duracao' => 50,
            'status' => true,
        ]);

        $dataHora = '2026-12-20 15:00:00';

        // 1. Cria agendamento válido (POST)
        $create = $this->withHeaders($headers)
            ->postJson('/api/agendamentos', [
                'cliente_nome' => 'Marcos Pereira',
                'cliente_telefone' => '(42) 99123-4567',
                'barbeiro_id' => $barbeiro->id,
                'servico_id' => $servico->id,
                'data_hora' => $dataHora,
                'observacoes' => 'Cliente pontual',
            ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.barbeiro.nome', 'Lucas Santos')
            ->assertJsonPath('data.servico.nome', 'Combo Cabelo + Barba');

        $agendamentoId = $create->json('data.id');

        // 2. Tenta criar outro agendamento para o mesmo barbeiro e horário -> 409 Conflict
        $this->withHeaders($headers)
            ->postJson('/api/agendamentos', [
                'cliente_nome' => 'Outro Cliente',
                'cliente_telefone' => '(42) 99999-0000',
                'barbeiro_id' => $barbeiro->id,
                'servico_id' => $servico->id,
                'data_hora' => $dataHora,
            ])
            ->assertStatus(409)
            ->assertJsonPath('status', 'error');

        // 3. Atualiza o próprio agendamento mantendo o mesmo horário -> 200 OK (sem falso conflito)
        $this->withHeaders($headers)
            ->putJson("/api/agendamentos/{$agendamentoId}", [
                'cliente_nome' => 'Marcos Pereira Silva',
                'cliente_telefone' => '(42) 99123-4567',
                'barbeiro_id' => $barbeiro->id,
                'servico_id' => $servico->id,
                'data_hora' => $dataHora,
                'observacoes' => 'Telefone confirmado',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.cliente_nome', 'Marcos Pereira Silva');

        // 4. Listagem (GET) e remoção (DELETE)
        $this->withHeaders($headers)->getJson('/api/agendamentos')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->withHeaders($headers)->deleteJson("/api/agendamentos/{$agendamentoId}")->assertStatus(200);
        $this->assertEquals(0, Agendamento::count());
    }

    public function test_autorizacao_policy_restringe_recepcionista_em_barbeiros_e_servicos_mas_permite_agendamentos(): void
    {
        [, $adminToken] = $this->criarUsuarioEToken('admin.policy@barbearia.com');

        $barbeiro = Barbeiro::create([
            'nome' => 'Carlos Silva',
            'telefone' => '(42) 98888-1111',
            'email' => 'carlos.policy@barbearia.com',
            'especialidade' => 'Degradê',
            'ativo' => true,
        ]);

        $servico = Servico::create([
            'nome' => 'Corte Tradicional',
            'preco' => 40.00,
            'duracao' => 30,
            'status' => true,
        ]);

        User::create([
            'name' => 'Recepcionista',
            'email' => 'recepcionista@barbearia.com',
            'password' => Hash::make('password'),
            'perfil' => 'RECEPCIONISTA',
            'ativo' => true,
        ]);

        $loginRecep = $this->postJson('/api/auth/login', [
            'email' => 'recepcionista@barbearia.com',
            'password' => 'password',
        ]);
        $loginRecep->assertStatus(200);
        $recepHeaders = ['Authorization' => 'Bearer ' . $loginRecep->json('data.token')];

        // Recepcionista pode listar e agendar
        $this->withHeaders($recepHeaders)->getJson('/api/barbeiros')->assertStatus(200);
        $this->withHeaders($recepHeaders)->getJson('/api/servicos')->assertStatus(200);
        $this->withHeaders($recepHeaders)->postJson('/api/agendamentos', [
            'cliente_nome' => 'Cliente Recepção',
            'cliente_telefone' => '(42) 99111-2222',
            'barbeiro_id' => $barbeiro->id,
            'servico_id' => $servico->id,
            'data_hora' => '2026-12-22 10:00:00',
        ])->assertStatus(201);

        // Recepcionista NÃO pode criar, atualizar ou excluir barbeiros (403 Forbidden)
        $this->withHeaders($recepHeaders)->postJson('/api/barbeiros', [
            'nome' => 'Novo Barbeiro',
            'telefone' => '(42) 98888-3333',
        ])->assertStatus(403)->assertJsonPath('status', 'error');

        $this->withHeaders($recepHeaders)->putJson("/api/barbeiros/{$barbeiro->id}", [
            'nome' => 'Carlos Alterado',
            'telefone' => '(42) 98888-1111',
        ])->assertStatus(403)->assertJsonPath('status', 'error');

        $this->withHeaders($recepHeaders)->deleteJson("/api/barbeiros/{$barbeiro->id}")
            ->assertStatus(403)->assertJsonPath('status', 'error');

        // Recepcionista NÃO pode criar, atualizar ou excluir serviços (403 Forbidden)
        $this->withHeaders($recepHeaders)->postJson('/api/servicos', [
            'nome' => 'Novo Serviço',
            'preco' => 35.00,
            'duracao' => 30,
        ])->assertStatus(403)->assertJsonPath('status', 'error');

        $this->withHeaders($recepHeaders)->putJson("/api/servicos/{$servico->id}", [
            'nome' => 'Corte Alterado',
            'preco' => 45.00,
            'duracao' => 30,
        ])->assertStatus(403)->assertJsonPath('status', 'error');

        $this->withHeaders($recepHeaders)->deleteJson("/api/servicos/{$servico->id}")
            ->assertStatus(403)->assertJsonPath('status', 'error');

        // Administrador continua autorizado normalmente
        $this->app['auth']->forgetGuards();

        $this->withHeaders(['Authorization' => 'Bearer ' . $adminToken])
            ->postJson('/api/servicos', [
                'nome' => 'Barba Completa',
                'preco' => 30.00,
                'duracao' => 25,
            ])->assertStatus(201);
    }

    public function test_login_throttling_bloqueia_apos_cinco_tentativas_incorretas(): void
    {
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@barbearia.com',
            'password' => Hash::make('password'),
            'perfil' => 'ADMINISTRADOR',
            'ativo' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'bloqueio@barbearia.com',
                'password' => 'senha_errada',
            ])->assertStatus(401)->assertJsonPath('status', 'error');
        }

        // 6ª tentativa excede o limite -> 429 Too Many Requests
        $this->postJson('/api/auth/login', [
            'email' => 'bloqueio@barbearia.com',
            'password' => 'senha_errada',
        ])->assertStatus(429)->assertJsonPath('status', 'error');

        // Outro usuário válido continua conseguindo autenticar normalmente
        $this->postJson('/api/auth/login', [
            'email' => 'admin@barbearia.com',
            'password' => 'password',
        ])->assertStatus(200)->assertJsonPath('status', 'success');
    }
}

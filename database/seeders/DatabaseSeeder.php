<?php

namespace Database\Seeders;

use App\Models\Agendamento;
use App\Models\Barbeiro;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Popula o banco de dados com registros iniciais para testes.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@barbearia.com'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('password'),
                'perfil' => 'ADMINISTRADOR',
                'ativo' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'recepcionista@barbearia.com'],
            [
                'name' => 'Recepcionista',
                'password' => Hash::make('password'),
                'perfil' => 'RECEPCIONISTA',
                'ativo' => true,
            ]
        );

        $carlos = Barbeiro::updateOrCreate(
            ['email' => 'carlos@barbearia.com'],
            [
                'nome' => 'Carlos Silva',
                'telefone' => '(42) 98888-1111',
                'especialidade' => 'Degradê e Barba',
                'ativo' => true,
            ]
        );

        $lucas = Barbeiro::updateOrCreate(
            ['email' => 'lucas@barbearia.com'],
            [
                'nome' => 'Lucas Santos',
                'telefone' => '(42) 97777-2222',
                'especialidade' => 'Corte Clássico',
                'ativo' => true,
            ]
        );

        $corte = Servico::updateOrCreate(
            ['nome' => 'Corte Tradicional'],
            [
                'preco' => 40.00,
                'duracao' => 30,
                'status' => true,
            ]
        );

        Servico::updateOrCreate(
            ['nome' => 'Barba Completa'],
            [
                'preco' => 30.00,
                'duracao' => 25,
                'status' => true,
            ]
        );

        $combo = Servico::updateOrCreate(
            ['nome' => 'Combo Cabelo + Barba'],
            [
                'preco' => 65.00,
                'duracao' => 50,
                'status' => true,
            ]
        );

        $hoje = now()->format('Y-m-d');

        Agendamento::updateOrCreate(
            [
                'barbeiro_id' => $carlos->id,
                'data_hora' => "{$hoje} 14:00:00",
            ],
            [
                'cliente_nome' => 'Marcos Pereira',
                'cliente_telefone' => '(42) 99123-4567',
                'servico_id' => $corte->id,
                'observacoes' => 'Cliente pontual',
            ]
        );

        Agendamento::updateOrCreate(
            [
                'barbeiro_id' => $lucas->id,
                'data_hora' => "{$hoje} 15:30:00",
            ],
            [
                'cliente_nome' => 'Gabriel Souza',
                'cliente_telefone' => '(42) 99234-5678',
                'servico_id' => $combo->id,
                'observacoes' => 'Primeira vez',
            ]
        );
    }
}

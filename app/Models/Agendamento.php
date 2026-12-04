<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agendamento extends Model
{
    use HasFactory;

    protected $table = 'agendamentos';

    protected $fillable = [
        'cliente_nome',
        'cliente_telefone',
        'barbeiro_id',
        'servico_id',
        'data_hora',
        'observacoes',
    ];

    protected $casts = [
        'barbeiro_id' => 'integer',
        'servico_id' => 'integer',
        'data_hora' => 'datetime:Y-m-d H:i:s',
    ];

    public function barbeiro(): BelongsTo
    {
        return $this->belongsTo(Barbeiro::class, 'barbeiro_id');
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class, 'servico_id');
    }
}

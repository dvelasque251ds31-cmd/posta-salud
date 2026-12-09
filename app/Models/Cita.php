<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Cita extends Model
{
    use HasFactory;

    protected $fillable = [
        'paciente_id',
        'personal_medico_id',
        'fecha_hora',
        'fecha_hora_fin',
        'motivo',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora'     => 'datetime',
            'fecha_hora_fin' => 'datetime',
        ];
    }

    public const DURACION_MINUTOS = 30;      // RN02
    public const INICIO_JORNADA   = '08:00';
    public const FIN_JORNADA      = '12:00';

    public const ESTADOS = ['pendiente', 'confirmada', 'atendida', 'cancelada'];
    public const ACTIVAS = ['pendiente', 'confirmada'];

    // De qué estado a cuáles se puede pasar (RF12, RN05, RN06)
    public const TRANSICIONES = [
        'pendiente'  => ['confirmada', 'cancelada'],
        'confirmada' => ['cancelada'],
        'atendida'   => [],
        'cancelada'  => [],
    ];

    public const ACCIONES = [
        'confirmada' => 'Confirmar',
        'cancelada'  => 'Cancelar cita',
    ];

    public static function turnos(): array
    {
        $turnos = [];
        $hora = Carbon::createFromTimeString(self::INICIO_JORNADA);
        $fin  = Carbon::createFromTimeString(self::FIN_JORNADA);

        while ($hora->lt($fin)) {
            $turnos[] = $hora->format('H:i');
            $hora->addMinutes(self::DURACION_MINUTOS);
        }

        return $turnos;
    }

    public function esEditable(): bool            // RN06
    {
        return in_array($this->estado, self::ACTIVAS, true);
    }

    public function transicionesPermitidas(): array
    {
        return self::TRANSICIONES[$this->estado] ?? [];
    }

    public function scopeActivas(Builder $consulta): void
    {
        $consulta->whereIn('estado', self::ACTIVAS);
    }

    public function scopeDelDia(Builder $consulta, CarbonInterface $dia): void
    {
        $consulta->whereBetween('fecha_hora', [
            $dia->copy()->startOfDay(),
            $dia->copy()->endOfDay(),
        ]);
    }

    // Citas que ocupan el intervalo [$inicio, $fin) (RN02)
    public function scopeQueSeCruzan(Builder $consulta, $inicio, $fin): void
    {
        $consulta->where('estado', '!=', 'cancelada')
                 ->where('fecha_hora', '<', $fin)
                 ->where('fecha_hora_fin', '>', $inicio);
    }

    // Un médico solo ve sus citas; los demás roles ven todas
    public function scopeVisiblesPara(Builder $consulta, User $usuario): void
    {
        if ($usuario->tieneRol('personal_medico')) {
            $consulta->where('personal_medico_id',
                             $usuario->personalMedico?->id ?? 0);
        }
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function personalMedico(): BelongsTo
    {
        return $this->belongsTo(PersonalMedico::class);
    }

    public function atencion(): HasOne
    {
        return $this->hasOne(Atencion::class);
    }
}
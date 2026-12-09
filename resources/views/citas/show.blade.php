@extends('layouts.app')

@section('titulo', 'Detalle de cita #' . $cita->id)

@section('contenido')
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
        <div>
            <h1 style="margin:0;">Cita #{{ $cita->id }}</h1>
            <p class="texto-suave" style="margin:.25rem 0 0;">
                Estado actual: <x-estado-cita :estado="$cita->estado" />
            </p>
        </div>
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <a href="{{ route('citas.index') }}" role="button" class="secondary outline">← Volver</a>
            @if ($cita->esEditable() && auth()->user()->tieneRol('administrador', 'recepcion'))
                <a href="{{ route('citas.edit', $cita) }}" role="button" class="contrast">Reprogramar</a>
            @endif
        </div>
    </div>

    <article class="tarjeta">
        <div class="grid">
            <div>
                <small class="texto-suave">Paciente</small>
                <p style="margin:.2rem 0 1rem;">
                    <strong>{{ $cita->paciente->apellidos }}, {{ $cita->paciente->nombres }}</strong><br>
                    DNI: {{ $cita->paciente->dni }}
                    @if ($cita->paciente->telefono)
                        · Tel: {{ $cita->paciente->telefono }}
                    @endif
                </p>
            </div>

            <div>
                <small class="texto-suave">Médico asignado</small>
                <p style="margin:.2rem 0 1rem;">
                    <strong>{{ $cita->personalMedico->apellidos }}, {{ $cita->personalMedico->nombres }}</strong><br>
                    Especialidad: {{ $cita->personalMedico->especialidad }}
                </p>
            </div>
        </div>

        <div class="grid">
            <div>
                <small class="texto-suave">Fecha y horario</small>
                <p style="margin:.2rem 0 1rem;">
                    <strong>{{ $cita->fecha_hora->format('d/m/Y') }}</strong> ·
                    {{ $cita->fecha_hora->format('H:i') }} a {{ $cita->fecha_hora_fin->format('H:i') }}
                    ({{ \App\Models\Cita::DURACION_MINUTOS }} min)
                </p>
            </div>

            <div>
                <small class="texto-suave">Registrada</small>
                <p style="margin:.2rem 0 1rem;">{{ $cita->created_at->format('d/m/Y H:i') }}</p>
            </div>
        </div>

        <div>
            <small class="texto-suave">Motivo de consulta</small>
            <p style="margin:.2rem 0 0;">{{ $cita->motivo }}</p>
        </div>
    </article>

    @if (auth()->user()->tieneRol('administrador', 'recepcion') && count($cita->transicionesPermitidas()) > 0)
        <article class="tarjeta" style="margin-top:1rem;">
            <h3 style="margin-top:0;">Acciones sobre la cita</h3>
            <div style="display:flex; gap:.75rem; flex-wrap:wrap;">
                @foreach ($cita->transicionesPermitidas() as $nuevoEstado)
                    <form method="POST" action="{{ route('citas.estado', $cita) }}"
                          onsubmit="return confirm('¿Confirma cambiar el estado de la cita a {{ $nuevoEstado }}?');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $nuevoEstado }}">
                        <button type="submit" class="{{ $nuevoEstado === 'cancelada' ? 'secondary' : '' }}">
                            {{ \App\Models\Cita::ACCIONES[$nuevoEstado] ?? ucfirst($nuevoEstado) }}
                        </button>
                    </form>
                @endforeach
            </div>
        </article>
    @endif
@endsection
@extends('layouts.app')

@section('titulo', 'Citas médicas')

@section('contenido')
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
        <div>
            <h1 style="margin:0;">Citas médicas</h1>
            <p class="texto-suave" style="margin:.25rem 0 0;">Agenda y seguimiento de atenciones programadas</p>
        </div>
        @if (auth()->user()->tieneRol('administrador', 'recepcionista'))
            <a href="{{ route('citas.create') }}" role="button">+ Nueva cita</a>
        @endif
    </div>

    <form method="GET" action="{{ route('citas.index') }}" class="tarjeta" style="margin-bottom:1rem;">
        <div class="grid">
            <label>
                Fecha
                <input type="date" name="fecha" value="{{ request('fecha') }}">
            </label>

            <label>
                Estado
                <select name="estado">
                    <option value="">Todos</option>
                    @foreach (\App\Models\Cita::ESTADOS as $est)
                        <option value="{{ $est }}" @selected(request('estado') === $est)>
                            {{ ucfirst($est) }}
                        </option>
                    @endforeach
                </select>
            </label>

            @if (! auth()->user()->tieneRol('personal_medico'))
                <label>
                    Médico
                    <select name="personal_medico_id">
                        <option value="">Todos</option>
                        @foreach ($medicos as $medico)
                            <option value="{{ $medico->id }}" @selected((string) request('personal_medico_id') === (string) $medico->id)>
                                {{ $medico->apellidos }}, {{ $medico->nombres }} ({{ $medico->especialidad }})
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif

            <label>
                Paciente (DNI o nombre)
                <input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Ej. 45891234 o Pérez">
            </label>
        </div>

        <div style="display:flex; gap:.5rem; justify-content:flex-end;">
            <a href="{{ route('citas.index') }}" role="button" class="secondary outline">Limpiar</a>
            <button type="submit">Filtrar</button>
        </div>
    </form>

    @if ($citas->isEmpty())
        <article>
            <p class="texto-suave" style="margin:0;">No se encontraron citas con los filtros seleccionados.</p>
        </article>
    @else
        <figure>
            <table>
                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Paciente</th>
                        <th>Médico</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($citas as $cita)
                        <tr>
                            <td>
                                <strong>{{ $cita->fecha_hora->format('d/m/Y') }}</strong><br>
                                <small class="texto-suave">{{ $cita->fecha_hora->format('H:i') }} – {{ $cita->fecha_hora_fin->format('H:i') }}</small>
                            </td>
                            <td>
                                {{ $cita->paciente->apellidos }}, {{ $cita->paciente->nombres }}<br>
                                <small class="texto-suave">DNI: {{ $cita->paciente->dni }}</small>
                            </td>
                            <td>
                                {{ $cita->personalMedico->apellidos }}, {{ $cita->personalMedico->nombres }}<br>
                                <small class="texto-suave">{{ $cita->personalMedico->especialidad }}</small>
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($cita->motivo, 45) }}</td>
                            <td><x-estado-cita :estado="$cita->estado" /></td>
                            <td style="white-space:nowrap;">
                                <a href="{{ route('citas.show', $cita) }}">Ver</a>
                                @if ($cita->esEditable() && auth()->user()->tieneRol('administrador', 'recepcionista'))
                                    · <a href="{{ route('citas.edit', $cita) }}">Editar</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </figure>

        {{ $citas->links() }}
    @endif
@endsection
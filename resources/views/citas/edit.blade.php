@extends('layouts.app')

@section('titulo', 'Reprogramar cita #' . $cita->id)

@section('contenido')
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
        <div>
            <h1 style="margin:0;">Reprogramar cita #{{ $cita->id }}</h1>
            <p class="texto-suave" style="margin:.25rem 0 0;">
                Paciente: <strong>{{ $cita->paciente->apellidos }}, {{ $cita->paciente->nombres }}</strong>
                (DNI: {{ $cita->paciente->dni }})
            </p>
        </div>
        <a href="{{ route('citas.show', $cita) }}" role="button" class="secondary outline">← Volver</a>
    </div>

    <form method="POST" action="{{ route('citas.update', $cita) }}" class="tarjeta">
        @csrf
        @method('PUT')

        <label>
            Médico tratante *
            <select name="personal_medico_id" id="campo-medico" required>
                @foreach ($medicos as $medico)
                    <option value="{{ $medico->id }}" @selected((string) old('personal_medico_id', $cita->personal_medico_id) === (string) $medico->id)>
                        {{ $medico->apellidos }}, {{ $medico->nombres }} ({{ $medico->especialidad }})
                    </option>
                @endforeach
            </select>
            @error('personal_medico_id')
                <small style="color:#b3261e;">{{ $message }}</small>
            @enderror
        </label>

        <div class="grid">
            <label>
                Nueva fecha *
                <input type="date" name="fecha" id="campo-fecha"
                       min="{{ now()->toDateString() }}"
                       value="{{ old('fecha', $cita->fecha_hora->toDateString()) }}" required>
                @error('fecha')
                    <small style="color:#b3261e;">{{ $message }}</small>
                @enderror
            </label>

            <label>
                Nuevo turno *
                @php $horaActual = old('hora', $cita->fecha_hora->format('H:i')); @endphp
                <select name="hora" id="campo-hora" required>
                    <option value="">Seleccione un turno...</option>
                    @foreach ($turnos as $turno)
                        @php $estaOcupado = in_array($turno, $ocupados, true); @endphp
                        <option value="{{ $turno }}"
                                @selected($horaActual === $turno)
                                @disabled($estaOcupado)>
                            {{ $turno }}{{ $estaOcupado ? ' (Ocupado)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('hora')
                    <small style="color:#b3261e;">{{ $message }}</small>
                @enderror
            </label>
        </div>

        <label>
            Motivo de la consulta *
            <textarea name="motivo" rows="3" maxlength="500" required>{{ old('motivo', $cita->motivo) }}</textarea>
            @error('motivo')
                <small style="color:#b3261e;">{{ $message }}</small>
            @enderror
        </label>

        <div style="display:flex; gap:.5rem; justify-content:flex-end; margin-top:1rem;">
            <a href="{{ route('citas.show', $cita) }}" role="button" class="secondary outline">Cancelar</a>
            <button type="submit">Guardar cambios</button>
        </div>
    </form>

    <script>
        (function () {
            const selectMedico = document.getElementById('campo-medico');
            const inputFecha   = document.getElementById('campo-fecha');
            const selectHora   = document.getElementById('campo-hora');
            const urlBase      = "{{ route('citas.disponibilidad') }}";
            const ignorarId    = "{{ $cita->id }}";

            async function actualizarTurnos() {
                const medicoId = selectMedico.value;
                const fecha    = inputFecha.value;
                if (!medicoId || !fecha) return;

                const resp = await fetch(`${urlBase}?personal_medico_id=${medicoId}&fecha=${fecha}&ignorar=${ignorarId}`);
                if (!resp.ok) return;
                const data = await resp.json();
                const ocupados = new Set(data.ocupados || []);

                for (const opt of selectHora.options) {
                    if (!opt.value) continue;
                    const ocupado = ocupados.has(opt.value);
                    opt.disabled = ocupado;
                    opt.textContent = ocupado ? `${opt.value} (Ocupado)` : opt.value;
                    if (ocupado && opt.selected) opt.selected = false;
                }
            }

            selectMedico.addEventListener('change', actualizarTurnos);
            inputFecha.addEventListener('change', actualizarTurnos);
        })();
    </script>
@endsection
@extends('layouts.app')

@section('titulo', 'Nueva cita médica')

@section('contenido')
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
        <div>
            <h1 style="margin:0;">Nueva cita médica</h1>
            <p class="texto-suave" style="margin:.25rem 0 0;">Horario de atención: 08:00 a 12:00 (turnos de 30 min)</p>
        </div>
        <a href="{{ route('citas.index') }}" role="button" class="secondary outline">← Volver</a>
    </div>

    <form method="POST" action="{{ route('citas.store') }}" class="tarjeta">
        @csrf

        <div class="grid">
            <label>
                Paciente *
                <select name="paciente_id" required>
                    <option value="">Seleccione un paciente...</option>
                    @foreach ($pacientes as $paciente)
                        <option value="{{ $paciente->id }}" @selected((string) old('paciente_id') === (string) $paciente->id)>
                            {{ $paciente->apellidos }}, {{ $paciente->nombres }} — DNI: {{ $paciente->dni }}
                        </option>
                    @endforeach
                </select>
                @error('paciente_id')
                    <small style="color:#b3261e;">{{ $message }}</small>
                @enderror
            </label>

            <label>
                Médico tratante *
                <select name="personal_medico_id" id="campo-medico" required>
                    <option value="">Seleccione un médico...</option>
                    @foreach ($medicos as $medico)
                        <option value="{{ $medico->id }}" @selected((string) old('personal_medico_id', $medicoSeleccionado) === (string) $medico->id)>
                            {{ $medico->apellidos }}, {{ $medico->nombres }} ({{ $medico->especialidad }})
                        </option>
                    @endforeach
                </select>
                @error('personal_medico_id')
                    <small style="color:#b3261e;">{{ $message }}</small>
                @enderror
            </label>
        </div>

        <div class="grid">
            <label>
                Fecha de la cita *
                <input type="date" name="fecha" id="campo-fecha"
                       min="{{ now()->toDateString() }}"
                       value="{{ old('fecha', $fechaSeleccionada) }}" required>
                @error('fecha')
                    <small style="color:#b3261e;">{{ $message }}</small>
                @enderror
            </label>

            <label>
                Turno disponible *
                <select name="hora" id="campo-hora" required>
                    <option value="">Seleccione un turno...</option>
                    @foreach ($turnos as $turno)
                        @php $estaOcupado = in_array($turno, $ocupados, true); @endphp
                        <option value="{{ $turno }}"
                                @selected(old('hora') === $turno)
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
            <textarea name="motivo" rows="3" maxlength="500" required
                      placeholder="Describa brevemente el motivo de la atención...">{{ old('motivo') }}</textarea>
            @error('motivo')
                <small style="color:#b3261e;">{{ $message }}</small>
            @enderror
        </label>

        <div style="display:flex; gap:.5rem; justify-content:flex-end; margin-top:1rem;">
            <a href="{{ route('citas.index') }}" role="button" class="secondary outline">Cancelar</a>
            <button type="submit">Registrar cita</button>
        </div>
    </form>

    <script>
        (function () {
            const selectMedico = document.getElementById('campo-medico');
            const inputFecha   = document.getElementById('campo-fecha');
            const selectHora   = document.getElementById('campo-hora');
            const urlBase      = "{{ route('citas.disponibilidad') }}";

            async function actualizarTurnos() {
                const medicoId = selectMedico.value;
                const fecha    = inputFecha.value;
                if (!medicoId || !fecha) return;

                const resp = await fetch(`${urlBase}?personal_medico_id=${medicoId}&fecha=${fecha}`);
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
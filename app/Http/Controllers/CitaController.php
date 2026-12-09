<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Paciente;
use App\Models\PersonalMedico;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class CitaController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();

        $consulta = Cita::with(['paciente', 'personalMedico'])
            ->visiblesPara($usuario);

        if ($request->filled('fecha')) {
            $consulta->whereDate('fecha_hora', $request->input('fecha'));
        }

        if ($request->filled('estado') && in_array($request->input('estado'), Cita::ESTADOS, true)) {
            $consulta->where('estado', $request->input('estado'));
        }

        if ($request->filled('personal_medico_id') && ! $usuario->tieneRol('personal_medico')) {
            $consulta->where('personal_medico_id', $request->integer('personal_medico_id'));
        }

        if ($request->filled('buscar')) {
            $termino = trim($request->input('buscar'));
            $consulta->whereHas('paciente', function ($q) use ($termino) {
                $q->where('dni', 'ilike', "%{$termino}%")
                  ->orWhere('nombres', 'ilike', "%{$termino}%")
                  ->orWhere('apellidos', 'ilike', "%{$termino}%");
            });
        }

        $citas = $consulta
            ->orderByDesc('fecha_hora')
            ->paginate(12)
            ->withQueryString();

        $medicos = PersonalMedico::where('activo', true)
            ->orderBy('apellidos')
            ->get();

        return view('citas.index', compact('citas', 'medicos'));
    }

    public function create(Request $request)
    {
        $pacientes = Paciente::orderBy('apellidos')->get();
        $medicos   = PersonalMedico::where('activo', true)->orderBy('apellidos')->get();
        $turnos    = Cita::turnos();

        $fechaSeleccionada  = $request->input('fecha', now()->toDateString());
        $medicoSeleccionado = $request->integer('personal_medico_id') ?: null;
        $ocupados           = $this->horasOcupadas($medicoSeleccionado, $fechaSeleccionada);

        return view('citas.create', compact(
            'pacientes',
            'medicos',
            'turnos',
            'fechaSeleccionada',
            'medicoSeleccionado',
            'ocupados'
        ));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'paciente_id'        => ['required', 'exists:pacientes,id'],
            'personal_medico_id' => [
                'required',
                Rule::exists('personal_medico', 'id')->where('activo', true),
            ],
            'fecha'              => ['required', 'date', 'after_or_equal:today'],
            'hora'               => ['required', Rule::in(Cita::turnos())],
            'motivo'             => ['required', 'string', 'max:500'],
        ], [
            'fecha.after_or_equal' => 'La fecha de la cita no puede ser anterior a hoy.',
            'hora.in'              => 'Seleccione un turno válido dentro del horario de atención.',
        ]);

        $inicio = Carbon::parse($datos['fecha'] . ' ' . $datos['hora']);
        $fin    = $inicio->copy()->addMinutes(Cita::DURACION_MINUTOS);

        if ($inicio->isPast()) {
            return back()
                ->withInput()
                ->withErrors(['hora' => 'El turno seleccionado ya pasó. Elija una hora futura.']);
        }

        $cruceMedico = Cita::where('personal_medico_id', $datos['personal_medico_id'])
            ->queSeCruzan($inicio, $fin)
            ->exists();

        if ($cruceMedico) {
            return back()
                ->withInput()
                ->withErrors(['hora' => 'El médico ya tiene una cita programada en ese turno.']);
        }

        $crucePaciente = Cita::where('paciente_id', $datos['paciente_id'])
            ->queSeCruzan($inicio, $fin)
            ->exists();

        if ($crucePaciente) {
            return back()
                ->withInput()
                ->withErrors(['paciente_id' => 'El paciente ya tiene otra cita en ese mismo horario.']);
        }

        $cita = Cita::create([
            'paciente_id'        => $datos['paciente_id'],
            'personal_medico_id' => $datos['personal_medico_id'],
            'fecha_hora'         => $inicio,
            'fecha_hora_fin'     => $fin,
            'motivo'             => $datos['motivo'],
            'estado'             => 'pendiente',
        ]);

        return redirect()
            ->route('citas.show', $cita)
            ->with('exito', 'Cita registrada correctamente.');
    }

    public function show(Request $request, Cita $cita)
    {
        $usuario = $request->user();

        if ($usuario->tieneRol('personal_medico')
            && $cita->personal_medico_id !== ($usuario->personalMedico?->id ?? 0)) {
            abort(403, 'No tiene permiso para ver esta cita.');
        }

        $cita->load(['paciente', 'personalMedico', 'atencion']);

        return view('citas.show', compact('cita'));
    }

    public function edit(Cita $cita)
    {
        if (! $cita->esEditable()) {
            return redirect()
                ->route('citas.show', $cita)
                ->with('error', 'Solo se pueden reprogramar citas pendientes o confirmadas.');
        }

        $medicos  = PersonalMedico::where('activo', true)->orderBy('apellidos')->get();
        $turnos   = Cita::turnos();
        $ocupados = $this->horasOcupadas(
            $cita->personal_medico_id,
            $cita->fecha_hora->toDateString(),
            $cita->id
        );

        return view('citas.edit', compact('cita', 'medicos', 'turnos', 'ocupados'));
    }

    public function update(Request $request, Cita $cita)
    {
        if (! $cita->esEditable()) {
            return redirect()
                ->route('citas.show', $cita)
                ->with('error', 'Esta cita ya no puede modificarse.');
        }

        $datos = $request->validate([
            'personal_medico_id' => [
                'required',
                Rule::exists('personal_medico', 'id')->where('activo', true),
            ],
            'fecha'              => ['required', 'date', 'after_or_equal:today'],
            'hora'               => ['required', Rule::in(Cita::turnos())],
            'motivo'             => ['required', 'string', 'max:500'],
        ], [
            'fecha.after_or_equal' => 'La fecha de la cita no puede ser anterior a hoy.',
            'hora.in'              => 'Seleccione un turno válido dentro del horario de atención.',
        ]);

        $inicio = Carbon::parse($datos['fecha'] . ' ' . $datos['hora']);
        $fin    = $inicio->copy()->addMinutes(Cita::DURACION_MINUTOS);

        if ($inicio->isPast()) {
            return back()
                ->withInput()
                ->withErrors(['hora' => 'El turno seleccionado ya pasó. Elija una hora futura.']);
        }

        $cruceMedico = Cita::where('personal_medico_id', $datos['personal_medico_id'])
            ->where('id', '!=', $cita->id)
            ->queSeCruzan($inicio, $fin)
            ->exists();

        if ($cruceMedico) {
            return back()
                ->withInput()
                ->withErrors(['hora' => 'El médico ya tiene otra cita programada en ese turno.']);
        }

        $crucePaciente = Cita::where('paciente_id', $cita->paciente_id)
            ->where('id', '!=', $cita->id)
            ->queSeCruzan($inicio, $fin)
            ->exists();

        if ($crucePaciente) {
            return back()
                ->withInput()
                ->withErrors(['hora' => 'El paciente ya tiene otra cita en ese mismo horario.']);
        }

        $cita->update([
            'personal_medico_id' => $datos['personal_medico_id'],
            'fecha_hora'         => $inicio,
            'fecha_hora_fin'     => $fin,
            'motivo'             => $datos['motivo'],
        ]);

        return redirect()
            ->route('citas.show', $cita)
            ->with('exito', 'Cita reprogramada correctamente.');
    }

    public function cambiarEstado(Request $request, Cita $cita)
    {
        $permitidas = $cita->transicionesPermitidas();

        $datos = $request->validate([
            'estado' => ['required', Rule::in($permitidas)],
        ], [
            'estado.in' => 'No se puede cambiar la cita al estado seleccionado.',
        ]);

        $cita->update(['estado' => $datos['estado']]);

        $mensaje = $datos['estado'] === 'confirmada'
            ? 'Cita confirmada correctamente.'
            : 'Cita cancelada.';

        return redirect()
            ->route('citas.show', $cita)
            ->with('exito', $mensaje);
    }

    public function disponibilidad(Request $request)
    {
        $medicoId = $request->integer('personal_medico_id');
        $fecha    = $request->input('fecha');
        $ignorar  = $request->integer('ignorar') ?: null;

        if (! $medicoId || ! $fecha) {
            return response()->json(['ocupados' => []]);
        }

        return response()->json([
            'ocupados' => $this->horasOcupadas($medicoId, $fecha, $ignorar),
        ]);
    }

    private function horasOcupadas(?int $medicoId, ?string $fecha, ?int $ignorarCitaId = null): array
    {
        if (! $medicoId || ! $fecha) {
            return [];
        }

        $dia = Carbon::parse($fecha);

        $consulta = Cita::where('personal_medico_id', $medicoId)
            ->where('estado', '!=', 'cancelada')
            ->delDia($dia);

        if ($ignorarCitaId) {
            $consulta->where('id', '!=', $ignorarCitaId);
        }

        return $consulta->get()
            ->map(fn (Cita $c) => $c->fecha_hora->format('H:i'))
            ->values()
            ->all();
    }
}
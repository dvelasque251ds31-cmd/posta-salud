<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\PersonalMedico;
use Illuminate\Http\Request;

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
}
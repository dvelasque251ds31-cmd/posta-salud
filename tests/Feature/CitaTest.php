<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Paciente;
use App\Models\PersonalMedico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitaTest extends TestCase
{
    use RefreshDatabase;

    private function crearEntornoBase(): array
    {
        $recepcion = User::factory()->create(['rol' => 'recepcion']);
        $userMedico = User::factory()->create(['rol' => 'personal_medico']);

        $medico = PersonalMedico::create([
            'user_id'      => $userMedico->id,
            'nombres'      => 'Rosa',
            'apellidos'    => 'Huamán Quispe',
            'dni'          => '41234567',
            'especialidad' => 'Medicina general',
            'colegiatura'  => 'CMP-12345',
            'activo'       => true,
        ]);

        $paciente = Paciente::create([
            'nombres'          => 'Alejandro',
            'apellidos'        => 'Barraza Rosas',
            'dni'              => '60129027',
            'fecha_nacimiento' => '1995-05-10',
            'sexo'             => 'M',
            'telefono'         => '966140557',
        ]);

        return [$recepcion, $userMedico, $medico, $paciente];
    }

    public function test_recepcion_puede_agendar_cita_y_se_bloquea_cruce_de_horario(): void
    {
        [$recepcion, , $medico, $paciente] = $this->crearEntornoBase();
        $fecha = now()->addDays(2)->toDateString();

        // Agendar primera cita en turno 09:00
        $respuesta = $this->actingAs($recepcion)->post(route('citas.store'), [
            'paciente_id'        => $paciente->id,
            'personal_medico_id' => $medico->id,
            'fecha'              => $fecha,
            'hora'               => '09:00',
            'motivo'             => 'Consulta general de control',
        ]);

        $cita = Cita::first();
        $this->assertNotNull($cita);
        $respuesta->assertRedirect(route('citas.show', $cita));
        $this->assertEquals('pendiente', $cita->estado);

        // Intentar agendar otra cita en el mismo turno (RN02) debe fallar
        $otroPaciente = Paciente::create([
            'nombres'          => 'María',
            'apellidos'        => 'Quispe Torres',
            'dni'              => '71234568',
            'fecha_nacimiento' => '1990-03-15',
            'sexo'             => 'F',
        ]);

        $cruce = $this->actingAs($recepcion)->post(route('citas.store'), [
            'paciente_id'        => $otroPaciente->id,
            'personal_medico_id' => $medico->id,
            'fecha'              => $fecha,
            'hora'               => '09:00',
            'motivo'             => 'Dolor de cabeza',
        ]);

        $cruce->assertSessionHasErrors('hora');
        $this->assertDatabaseCount('citas', 1);
    }

    public function test_transiciones_de_estado_y_bloqueo_de_edicion_al_cancelar(): void
    {
        [$recepcion, , $medico, $paciente] = $this->crearEntornoBase();
        $inicio = now()->addDays(3)->setTime(10, 0);

        $cita = Cita::create([
            'paciente_id'        => $paciente->id,
            'personal_medico_id' => $medico->id,
            'fecha_hora'         => $inicio,
            'fecha_hora_fin'     => $inicio->copy()->addMinutes(30),
            'motivo'             => 'Evaluación médica',
            'estado'             => 'pendiente',
        ]);

        // Confirmar cita
        $this->actingAs($recepcion)
            ->patch(route('citas.estado', $cita), ['estado' => 'confirmada'])
            ->assertRedirect(route('citas.show', $cita));

        $this->assertEquals('confirmada', $cita->fresh()->estado);

        // Cancelar cita
        $this->actingAs($recepcion)
            ->patch(route('citas.estado', $cita), ['estado' => 'cancelada'])
            ->assertRedirect(route('citas.show', $cita));

        $this->assertEquals('cancelada', $cita->fresh()->estado);
        $this->assertFalse($cita->fresh()->esEditable());
    }

    public function test_medico_solo_ve_sus_propias_citas_y_no_puede_crear(): void
    {
        [, $userMedico, $medico, $paciente] = $this->crearEntornoBase();

        $otroMedico = PersonalMedico::create([
            'nombres'      => 'Sebastián',
            'apellidos'    => 'Rivas Quesada',
            'dni'          => '42223334',
            'especialidad' => 'Enfermería',
            'colegiatura'  => 'CEP-99887',
            'activo'       => true,
        ]);

        $inicio = now()->addDays(4)->setTime(8, 30);

        $citaPropia = Cita::create([
            'paciente_id'        => $paciente->id,
            'personal_medico_id' => $medico->id,
            'fecha_hora'         => $inicio,
            'fecha_hora_fin'     => $inicio->copy()->addMinutes(30),
            'motivo'             => 'Cita del médico logueado',
            'estado'             => 'confirmada',
        ]);

        $citaAjena = Cita::create([
            'paciente_id'        => $paciente->id,
            'personal_medico_id' => $otroMedico->id,
            'fecha_hora'         => $inicio->copy()->addHour(),
            'fecha_hora_fin'     => $inicio->copy()->addHour()->addMinutes(30),
            'motivo'             => 'Cita de otro médico',
            'estado'             => 'confirmada',
        ]);

        $this->actingAs($userMedico)
            ->get(route('citas.show', $citaPropia))
            ->assertOk();

        $this->actingAs($userMedico)
            ->get(route('citas.show', $citaAjena))
            ->assertForbidden();

        $this->actingAs($userMedico)
            ->get(route('citas.create'))
            ->assertForbidden();
    }
}
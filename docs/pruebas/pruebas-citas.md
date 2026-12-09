# Registro de pruebas — Módulo de Citas (Guía N° 06)

## 1. Reglas de negocio y alcance verificado
- **RF08 / RN02:** Registro de citas en turnos de 30 minutos (`08:00` a `11:30`), validando disponibilidad en tiempo real y bloqueando cruces de horario para el médico y para el paciente.
- **RF09 / RN06:** Reprogramación de citas únicamente mientras se encuentren en estado `pendiente` o `confirmada`.
- **RF10 / RF12 / RN05:** Transiciones de estado controladas (`pendiente -> confirmada / cancelada`, `confirmada -> cancelada`; `atendida` y `cancelada` son estados finales).
- **RF11 / RF03:** Listado paginado con filtros combinados (fecha, estado, médico, DNI/nombre de paciente) y visibilidad restringida al médico asignado cuando inicia sesión un usuario con rol `personal_medico`.

## 2. Casos probados
| Caso | Rol | Acción ejecutada | Resultado esperado | Estado |
| :--- | :--- | :--- | :--- | :--- |
| Registro válido | `recepcion` | Crear cita con médico activo, paciente y turno libre | Redirige al detalle en estado `pendiente` | OK |
| Cruce de horario (RN02) | `recepcion` | Intentar agendar en un turno ya ocupado | Rechaza con error de validación y bloquea turno en formulario | OK |
| Confirmación y cancelación | `recepcion` | Cambiar estado `pendiente -> confirmada -> cancelada` | Actualiza estado y deshabilita botones de edición al cancelar | OK |
| Visibilidad por rol | `personal_medico` | Consultar listado y detalle de cita propia vs. ajena | Accede solo a sus citas; `403` en citas de otro médico o rutas de creación | OK |
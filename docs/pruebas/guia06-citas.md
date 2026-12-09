# Pruebas del módulo Citas (Guía 06)

Fecha: 09/12/2026 · Responsable: Dino Velasque Peralta

| Caso | Resultado | Observación |
|------|-----------|-------------|
| CP01 | OK | Listado paginado y filtro por fecha de hoy funcionando |
| CP02 | OK | Filtros combinados por estado y profesional funcionando |
| CP03 | OK | Búsqueda por apellido o DNI del paciente funcionando |
| CP04 | OK | Médico visualiza únicamente sus citas, sin filtro de profesional ni botón Programar |
| CP05 | OK | Validación de campos requeridos con mensajes en español |
| CP06 | OK | Rechaza fechas pasadas (RN03) |
| CP07 | OK | Rechaza horas fuera de la cuadrícula de 30 min (RN02) |
| CP08 | OK | Rechaza profesionales inactivos (RN04) |
| CP09 | OK | Registra cita válida en estado Pendiente con duración de 30 minutos |
| CP10 | OK | Rechaza cruce de horario para el mismo profesional (RF11, RN02) |
| CP11 | OK | Rechaza cruce de horario para el mismo paciente (RF11, RN02) |
| CP12 | OK | Permite citas contiguas (ej. 09:00–09:30 y 09:30–10:00) |
| CP13 | OK | Cancelar cita libera el horario para nuevas reservas |
| CP14 | OK | Confirmación cambia estado de Pendiente a Confirmada |
| CP15 | OK | Cancelación cambia estado a Cancelada y oculta acciones de edición |
| CP16 | OK | Acceso directo a /citas/ID/edit en cita cancelada redirige con aviso (RN06) |
| CP17 | OK | Editar cita sin cambiar horario actualiza sin falso cruce |
| CP18 | OK | Médico confirma cita propia desde su ficha sin botón Editar |
| CP19 | OK | Médico recibe 403 al intentar acceder a cita de otro profesional |
| CP20 | OK | Médico recibe 403 al intentar abrir /citas/create |
| CP21 | OK | Médico consulta su propia agenda en /agenda ignorando parámetro ?medico |
| CP22 | OK | Recepción cambia profesional y fecha en /agenda |
| CP23 | OK | Enlace Programar en turno libre precarga profesional, fecha y hora |
| CP24 | OK | Selector de edición solo permite profesionales activos (RN04) |
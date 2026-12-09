# Sistema web de la Posta de Salud Comunitaria

Proyecto integrador de DS1406 Tecnología Backend (Laravel + PostgreSQL).

## Requisitos
- PHP 8.3 o superior con pdo_pgsql
- Composer 2 y PostgreSQL

## Instalación
1. git clone https://github.com/ktorre251ds28-collab/posta-salud..git
2. cd posta-salud
3. composer install
4. copy .env.example .env
5. php artisan key:generate (y completar DB_PASSWORD)
6. Crear la base de datos posta_salud en PostgreSQL
7. php artisan migrate
8. php artisan serve

Autor: KELLY IDANIA TORRE MAMANI
## Datos de prueba
Comando: php artisan migrate:fresh --seed

| Usuario              | Rol             | Contraseña |
|----------------------|-----------------|------------|
| admin@posta.test     | administrador   | password   |
| medico@posta.test    | personal_medico | password   |
| recepcion@posta.test | recepcion       | password   |

## Módulo de Citas y Agenda (Guía 06)

### Matriz de permisos por rol
| Acción | Administrador | Personal médico | Recepción |
| :--- | :---: | :---: | :---: |
| Ver citas (listado y ficha) | Todas | Solo las suyas | Todas |
| Programar y editar citas | Sí | No | Sí |
| Confirmar o cancelar | Todas | Solo las suyas | Todas |
| Consultar agenda del día (`/agenda`) | Cualquier profesional | La suya | Cualquier profesional |

### Reglas de negocio implementadas
- **RN02:** Duración fija de 30 minutos por turno (`08:00` a `11:30`) y rechazo de cruces de horario tanto para el profesional como para el paciente.
- **RN03:** Prohibición de programar o reprogramar citas en fechas u horas pasadas (`APP_TIMEZONE=America/Lima`).
- **RN04:** Solo los profesionales activos (`activo = true`) pueden recibir o reasignarse citas.
- **RN06:** Las citas en estado `atendida` o `cancelada` no pueden editarse ni cambiar de estado.
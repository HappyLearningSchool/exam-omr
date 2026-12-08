# exam-omr

## Fase 1 · Núcleo Laravel e integración académica

Laravel ejecuta la autenticación, la autorización y la persistencia académica. El módulo `InstitutionalAccess` conserva las instituciones y los vínculos con docentes. `AcademicIntegration` consulta a Cuaderno de Notas por HTTPS y conserva fotografías históricas del padrón en PostgreSQL. Esta fase ofrece una pantalla mínima de acceso y operaciones JSON protegidas por sesión. Vue/Inertia y Flutter podrán consumir funciones propias de Laravel en sus respectivas fases.

## Arranque local

Requisitos: PHP 8.4 con `pdo_pgsql` y `pdo_sqlite` (pruebas), Composer y Docker Desktop con Compose. Sigue la [guía de PostgreSQL en Docker](docs/postgresql-docker.md) para iniciar la base persistente y preparar los roles antes de iniciar Laravel.

```powershell
composer install
if (-not (Test-Path -LiteralPath .env)) {
    Copy-Item -LiteralPath .env.example -Destination .env
}
```

Completa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env`. Después configura:

| Variable | Valor |
|---|---|
| `CUADERNO_API_URL` | Base HTTPS terminada en `/api`. |
| `CUADERNO_OMR_TOKEN` | Token completo `ID\|secreto` con permiso `integration.omr.read`, almacenado en Laravel. |
| `CUADERNO_INSTITUTION_CODE` | Código local de la institución a la que corresponde esa credencial. Una instancia atiende una sola institución de origen. |

En un despliegue HTTPS, usa `APP_ENV=production`, `APP_DEBUG=false`, el `APP_URL` HTTPS y `SESSION_SECURE_COOKIE=true`. Configura los secretos en el entorno del servidor. Ninguna variable de Cuaderno comparte el prefijo de compilación del frontend.

```powershell
.\scripts\start-local.ps1
php artisan test
```

Las pruebas de la aplicación usan SQLite en memoria y respuestas HTTP simuladas. Para verificar el esquema en PostgreSQL, usa `php artisan migrate` con una base de ensayo vacía.

## Alta de un vínculo docente

Un operador autorizado crea el registro local de la institución una sola vez. Usa el código configurado y el nombre institucional confirmado. En `php artisan tinker`:

```php
App\Modules\InstitutionalAccess\Institution::create([
    'code' => config('cuaderno.institution_code'),
    'name' => 'NOMBRE_INSTITUCIONAL_CONFIRMADO',
]);
```

En la terminal, usa los datos verificados de la cuenta y el docente. El primer comando solicita la contraseña de forma interactiva, exige un correo de `happylearningschool.net` y deja la cuenta pendiente. Antes de crear un vínculo, sigue el procedimiento institucional para autorizar la cuenta y, si corresponde, designar al primer administrador.

```powershell
php artisan exam-omr:create-user "<correo>" "<nombre>"
php artisan cuaderno:link-teacher "<id_operador>" "<id_usuario_local>" "<teacher_id>"
php artisan cuaderno:link-teacher "<id_operador>" "<id_usuario_local>" "<teacher_id>" --revoke
```

Antes de ejecutar el comando de vínculos, carga la credencial de `exam_omr_admin` en una terminal administrativa según el [procedimiento administrativo](docs/vinculacion-docente.md). El comando autentica al operador y exige el permiso institucional `teacher-links.manage`. Solicita las referencias del registro oficial de CuadernoNota y la confirmación del colegio, además del motivo. La base reserva la identidad externa incluso después de revocar el vínculo.

## Operaciones locales

Inicia sesión en `/login`. Las operaciones JSON usan la cookie de sesión y `Accept: application/json`. Los POST requieren además el token CSRF de la sesión.

| Método y ruta | Comportamiento |
|---|---|
| `GET /academic/assignments` | Devuelve las asignaciones activas del docente asociado tras validar todas las páginas. |
| `GET /academic/offers/{offering}/roster` | Revalida la asignación activa y devuelve el padrón de la oferta autorizada. |
| `POST /academic/offers/{offering}/roster-snapshots` | Con `Idempotency-Key` estable, guarda una fotografía completa y devuelve su ID. Devuelve 201 al crear y 200 al repetir una operación autorizada. Reutilizar la clave con otra oferta o asignación devuelve 409. |
| `POST /logout` | Termina la sesión local. |

El cliente de Cuaderno realiza únicamente GET a los dos endpoints autorizados, con un máximo de tres intentos para fallos transitorios, 3 s para conectar y 10 s por intento. Los rechazos 401 y 403 de Cuaderno se traducen en errores de integración 502 con códigos diferenciados, para distinguirlos del acceso local. La ausencia de un recurso se comunica como 404, un conflicto de integridad como 409 y un fallo transitorio agotado como 503.

Cada fotografía conserva la asignación, la oferta, `roster_generated_at` y las filas recibidas una vez validadas. `student_id` identifica al estudiante, `enrollment_id` identifica la matrícula y `enrollment_no` conserva su forma textual. El estado de la matrícula se conserva por separado del estado del expediente. Laravel guarda la fotografía y sus filas en una sola transacción. Un bloqueo sobre el vínculo docente y una restricción única por vínculo y clave serializan la persistencia de reintentos. La autorización se vuelve a verificar antes de repetir una operación. El ID de la fotografía queda disponible para vincularse a una aplicación por sección cuando exista ese módulo.

## Contrato de Cuaderno y validaciones pendientes

El adaptador sigue las capturas sintéticas del proveedor documentadas en `docs/OMR_JSON_CONTRACT_EXAMPLES.md` de Cuaderno Nota para el commit `08a48b5`. Las asignaciones llegan en `data[]`, con `meta.page`, `meta.per_page` y `meta.has_more`. El padrón llega en una sola respuesta con `data.course_offering.id`, `data.roster_generated_at`, `data.students[]` y `data.meta.total`. Una lista vacía con total cero y contexto válido representa un padrón completo. Se conservan las fechas `enrolled_at` y `ended_at` y el motivo `end_reason`.

El padrón refleja el estado de matrícula informado por Cuaderno, incluso cuando la fecha de inicio es posterior al instante de generación. La elegibilidad para una aplicación de examen se definirá en ese flujo. Se requiere una matrícula textual conforme al esquema actual del proveedor. Si el entorno desplegado devuelve `null` según la posibilidad descrita en su guía general, Laravel rechaza el padrón y debe revisarse el contrato antes de admitirlo.

Quedan pendientes la validación de migraciones y concurrencia en PostgreSQL, el ensayo con Cuaderno en un entorno autorizado y la designación institucional de quienes verificarán vínculos y administrarán correcciones de identidad.

Consulta el [procedimiento de validación de la Fase 1.1](docs/validacion-fase-1-1.md) para ejecutar la prueba concurrente con PostgreSQL y el ensayo HTTPS autorizado.

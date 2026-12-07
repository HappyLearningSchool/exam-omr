# Fase 1.3 · Validación de la integración con CuadernoNota

**Fecha:** 2026-12-07. **Estado:** autenticación y asignaciones confirmadas por HTTPS. Padrón y persistencia real pendientes.

## Arranque persistente de Laravel

La validación de arranque quedó cerrada. El [lanzador local](postgresql-docker.md#roles-y-esquema) cargó la misma clave privada en dos procesos nuevos y ambos respondieron HTTP 200 en `/login`. Se comprobó que los permisos del archivo están limitados a la cuenta de Windows y a `SYSTEM`, y que la caché de configuración estaba desactivada. Laravel se conectó a PostgreSQL 16.16 en Docker como `exam_omr_runtime` y las cinco migraciones coincidieron con el repositorio. El GET real repitió HTTP 200, 53 asignaciones, página 1 y sin páginas adicionales. La revisión del diagnóstico y del registro local no encontró la clave ni el token.

## Reintento HTTPS

El cliente HTTP existente envió el token como Bearer y solicitó JSON. Para este proceso se añadió `/api` a la base HTTPS que Laravel leyó del entorno. La respuesta fue **HTTP 200**, con **53 asignaciones**, **página 1** y **`has_more: false`**. Se comprobó la estructura de la paginación y se conservaron únicamente esos datos agregados.

La consulta fue un diagnóstico del token institucional. Para probar el padrón se requiere un vínculo docente local verificado y una asignación activa del mismo docente. El reintento no incluyó consultas de padrón, pruebas negativas remotas ni creación de fotografías.

En una operación separada se inició PostgreSQL local en `127.0.0.1:5432` y se creó la base `exam_omr`. Laravel confirmó la conexión. Se configuró únicamente la contraseña de esa base en el `.env` local. El esquema sigue vacío porque no se ejecutaron migraciones.

## Preparación local para el padrón

Se guardó la URL HTTPS con el sufijo `/api` en `.env` y se confirmó que Laravel la cargó. Antes de migrar se comprobó en el servidor que la conexión activa era PostgreSQL en `127.0.0.1:5432` y que la base era `exam_omr`. Allí se ejecutaron las cuatro migraciones con éxito.

La institución `colegio_principal` aún no tiene registro local. El flujo se detuvo antes de consultar asignaciones docentes o padrones. Queda pendiente que un operador autorizado registre la institución y verifique el vínculo entre una cuenta local y el `teacher_id` real de CuadernoNota mediante el mecanismo existente. La base contiene cero fotografías.

## Comprobaciones del intento inicial

| Comprobación | Resultado |
|---|---|
| `CUADERNO_API_URL` | Laravel leyó una URL HTTPS del despliegue de Render. El valor apunta a la raíz del host y carece del sufijo `/api`. El cliente rechaza esa configuración antes de enviar una petición. |
| `CUADERNO_OMR_TOKEN` | Laravel leyó un valor con el formato completo esperado. Su vigencia y permiso `integration.omr.read` siguen pendientes de comprobación remota. |
| `CUADERNO_INSTITUTION_CODE` | El valor leído coincide con `colegio_principal`. |
| PostgreSQL de exam-omr | Falló la conexión al consultar la institución y sus vínculos docentes. No fue posible determinar si existe un vínculo verificado y vigente. |

El cliente inspeccionado envía únicamente GET, exige HTTPS, mantiene la verificación TLS y desactiva redirecciones. El servicio resuelve el docente desde el vínculo local y exige una asignación activa para consultar el padrón. Se detuvo el ensayo real antes de enviar solicitudes a Cuaderno. No se hicieron migraciones, escrituras de padrón ni cambios al entorno local o al código de producción.

## Pruebas simuladas

La suite `AcademicIntegrationTest` pasó con **22 pruebas y 104 aserciones** en SQLite, usando respuestas simuladas y bloqueando las solicitudes externas accidentales. Cubre asignaciones paginadas, validación del docente y de la oferta, el contrato del padrón, la persistencia transaccional y la repetición con la misma clave.

| Estado simulado de Cuaderno | Respuesta local esperada |
|---|---|
| 401 | 502 con `cuaderno_credentials_rejected` |
| 403 | 502 con `cuaderno_access_denied` |
| 404 | 404 con `cuaderno_resource_missing` |
| 409 | 409 con `cuaderno_integrity_conflict` |

Estos casos verifican la traducción de errores en Laravel y la ausencia de persistencia tras esos fallos.

## Pruebas reales pendientes

1. Configurar la base HTTPS en la forma `https://<host-de-Render>/api` y habilitar el acceso al PostgreSQL existente de exam-omr. Confirmar un vínculo docente local verificado y vigente para la institución, sin asignar una identidad por suposición.
2. Consultar todas las páginas de asignaciones para ese docente mediante el cliente existente. Registrar solo estados y conteos. Con una asignación activa autorizada, consultar su padrón y validar identidad de oferta, contexto académico, fecha, cantidad declarada y campos de matrícula.
3. Crear una fotografía con una clave exclusiva de la validación y repetir el mismo POST local con esa clave. Comprobar HTTP 201 y 200, el mismo ID y una sola fotografía. Registrar resultados agregados sin nombres, matrículas ni cuerpos de respuesta.
4. Coordinar casos de error de solo lectura con el proveedor. Usar una solicitud sin token para 401, una credencial de ensayo sin el permiso requerido para 403, una referencia inexistente confirmada por el proveedor para 404 y un conflicto preexistente y autorizado para 409. Si faltan estas condiciones, conservar los casos como pendientes de validación real.

La Constitución v1.0.0 conserva el SHA-256 `BB4FB0D61F27089E627D9EF37EB1AFE20233D01736982D557E258A28971BD73B`.

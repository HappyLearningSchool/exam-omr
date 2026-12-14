# Validación técnica de la Fase 1.1

## Alcance de la auditoría

Se revisaron las migraciones de acceso institucional y padrones, los modelos, el cliente de Cuaderno, las rutas, la autorización y el manejo de errores. La Constitución v1.0.0 conserva el SHA-256 `BB4FB0D61F27089E627D9EF37EB1AFE20233D01736982D557E258A28971BD73B`.

| Control | Resultado de la revisión |
|---|---|
| Identidad y relaciones | La institución y el usuario referenciados deben existir. Hay un vínculo por usuario y un ID docente externo por institución. El vínculo referenciado por una fotografía no se puede borrar mediante la clave foránea. El comando de revocación conserva el vínculo y su historia. |
| Padrones y cardinalidad | La clave de operación es única por vínculo. Los identificadores de estudiante y matrícula son únicos por fotografía. Matrículas como `00042` se almacenan como texto. La fecha de generación usa precisión de microsegundos. |
| Claves distintas | Cada clave identifica una captura explícita independiente. Una nueva fotografía puede contener el mismo estudiante porque la unicidad se aplica dentro de cada fotografía. Una repetición debe conservar su clave original. |
| Concurrencia | El camino de persistencia bloquea el vínculo, comprueba otra vez la clave y guarda el encabezado y las filas en la misma transacción. La verificación real de contención requiere PostgreSQL. SQLite no reproduce el bloqueo por fila de `FOR UPDATE`. |
| Revocación | Un vínculo revocado impide nuevas consultas y repeticiones y conserva las fotografías. Laravel vuelve a comprobar el vínculo tras consultar asignaciones o padrón y cuando toma el bloqueo para persistir. |
| Secretos y datos académicos | Se bloquean redirecciones upstream y se excluyen cuerpos remotos de los errores locales. Un error SQL capturado en la operación académica devuelve un código genérico y se registra sin SQL, enlaces ni datos del padrón. Las respuestas académicas llevan `Cache-Control: no-store, private`. |
| Diferencias de motor | SQLite puede representar JSON y fechas como texto y carece de las mismas garantías para longitud de cadenas, columnas JSON y tipos temporales. PostgreSQL valida tipos y convierte `timestamptz` según la sesión. Se fijó UTC para la conexión PostgreSQL. |

Las fotografías solo tienen operaciones de creación y repetición en la API. El acceso directo con permisos de escritura a la base puede modificar datos y el borrado de una fotografía propaga el borrado a sus filas. La operación normal debe usar la aplicación y limitar los privilegios de mantenimiento. La autorización de asignaciones refleja el estado consultado en Cuaderno. Los dos GET del proveedor carecen de una transacción compartida, por lo que un cambio remoto posterior a la consulta puede observarse en la siguiente operación.

## Resultados de la Fase 1.1

- SQLite en memoria con HTTP simulado. 22 pruebas aprobadas y 104 aserciones. Laravel Pint aprobado.
- El generador de Laravel compiló el DDL académico con la gramática PostgreSQL. Se comprobaron las claves foráneas, las restricciones únicas, el tipo JSON y `timestamp(6) with time zone` en el SQL generado. Esta comprobación se ejecutó sin conexión.
- PostgreSQL real. Una prueba omitida por falta de una instancia de ensayo. El puerto local no estaba disponible y el motor de Docker estaba detenido.
- Cuaderno desplegado. El procedimiento queda preparado para ejecutarse después de confirmar entorno, autorización y credenciales.

## Resultados de la Fase 1.2

**Validación PostgreSQL aprobada el 2026-12-07.** La suite terminó con **23 pruebas aprobadas y 146 aserciones** en PostgreSQL **16.16** real sobre Windows. Se aplicaron desde cero en esquemas aislados las cuatro migraciones del repositorio: usuarios y sesiones, caché, trabajos e integración académica. También se repitió la suite SQLite: 22 pruebas y 104 aserciones, con la prueba específica de PostgreSQL omitida como corresponde. Laravel Pint pasó.

| Escenario | Resultado observado |
|---|---|
| Solicitudes simultáneas con la misma clave | HTTP 201 y 200, mismo ID, una fotografía y una fila. |
| Solicitudes simultáneas con claves distintas | Dos HTTP 201 con IDs diferentes. Cada fotografía conservó su propia fila, docente, oferta, microsegundos y matrícula textual. |
| Revocación durante una solicitud | Se observó la espera de bloqueo en `pg_stat_activity`. La revocación confirmó primero y la solicitud devolvió 403. Las tres fotografías anteriores conservaron sus tres filas. |
| Restricciones y rollback | PostgreSQL devolvió `23505` para claves duplicadas y `23503` para una referencia inexistente. La prueba de fallo a mitad del padrón verificó que no quedaron ni el encabezado ni sus filas. |

Docker Desktop tenía instalado el cliente y Compose, pero el motor no arrancó. Se validó la sintaxis de `compose.postgres-test.yml` y se ejecutó la suite contra binarios portátiles verificados por SHA-256, en un clúster temporal con SCRAM y escucha en `127.0.0.1:15432`. Se creó la base de ensayo con PDO porque el paquete portátil carecía de `psql`. Se apagó la instancia al terminar. Las correcciones quedaron en el arnés de pruebas y la configuración del ensayo.

Los registros del servidor PostgreSQL pueden contener valores de claves cuando falla una restricción. El ensayo usó identificadores sintéticos. La política de acceso y retención de esos registros debe comprobarse antes de operar con datos académicos reales. La validación HTTPS de Cuaderno sigue pendiente.

## Ensayo PostgreSQL seguro

Usa una instancia de ensayo exclusivamente local y desechable con la base y el usuario `exam_omr_audit`. El arnés verifica el controlador PDO, crea un esquema aleatorio `omr_audit_...` para cada prueba y lo elimina al terminar. Ejecuta todas las migraciones desde cero en ese esquema. La URL se pasa solo mediante la variable de entorno del proceso `OMR_PG_AUDIT_URL`. Si se omite, la suite de integración usa SQLite y omite explícitamente la prueba de concurrencia PostgreSQL.

Los roles globales fijos `exam_omr_runtime` y `exam_omr_admin` pertenecen al clúster, no al esquema. El arnés los asegura de forma idempotente al abrir la prueba, conserva sus nombres reales y no los elimina por prueba. Cada esquema aleatorio se elimina al finalizar su prueba.

Condiciones operativas:
- Cada ejecución de pruebas PostgreSQL debe usar un clúster desechable fresco y destruirlo al finalizar.
- No ejecutes simultáneamente distintas suites ni procesos PHPUnit contra el mismo clúster.
- No reutilices un clúster cuyos roles o ACL hayan sido modificados previamente.
- La preparación idempotente de roles está garantizada para ejecución secuencial, no para inicializaciones concurrentes sobre el mismo clúster.

Con Docker Desktop operativo, desde la raíz del repositorio ejecuta en PowerShell:

```powershell
$env:OMR_TEST_PG_PASSWORD = [guid]::NewGuid().ToString('N')
$env:OMR_TEST_PG_PORT = '15432'
$env:OMR_PG_AUDIT_URL = "pgsql://exam_omr_audit:${env:OMR_TEST_PG_PASSWORD}@127.0.0.1:${env:OMR_TEST_PG_PORT}/exam_omr_audit"
$composeArgs = @('--env-file', 'NUL', '-f', 'compose.postgres-test.yml', '-p', "exam-omr-pg-audit-${PID}")
try {
    docker compose @composeArgs up -d --wait
    if ($LASTEXITCODE) { throw 'PostgreSQL no arrancó.' }
    php artisan test
    if ($LASTEXITCODE) { throw 'La suite PostgreSQL falló.' }
} finally {
    docker compose @composeArgs down
    Remove-Item Env:OMR_PG_AUDIT_URL,Env:OMR_TEST_PG_PASSWORD,Env:OMR_TEST_PG_PORT -ErrorAction SilentlyContinue
}
```

Compose publica el puerto solo en loopback, almacena los datos en memoria temporal y evita leer el `.env` de la aplicación mediante `--env-file NUL`. Si el puerto está ocupado, escoge otro puerto local disponible. Para repetir solo la prueba concurrente durante el ensayo, usa `php artisan test --filter=PostgresRosterConcurrencyTest`.

La prueba concurrente usa procesos separados y respuestas sintéticas. Espera 201 y 200 para peticiones con la misma clave e ID y una sola fotografía. Con dos claves distintas espera dos respuestas 201 y matrículas independientes vinculadas al mismo docente y oferta. Verifica los códigos PostgreSQL `23503` y `23505`, y que una revocación que ya tiene el bloqueo haga que la petición que espera devuelva 403 sin insertar filas. La suite de integración comprueba el rollback de una inserción fallida a mitad del padrón.

## Procedimiento HTTPS con Cuaderno desplegado

1. Obtén autorización para un entorno de integración, su hostname exacto, una credencial institucional con `integration.omr.read` y un docente de prueba verificado. Usa una base local aislada y datos sintéticos o autorizados. Carga el secreto por el mecanismo del servidor. Evita pegarlo en comandos, informes o registros.
2. Comprueba en el entorno autorizado el certificado y el nombre del host, que la base termina en `/api`, que `APP_DEBUG=false` y que las respuestas no quedan almacenadas en caché. Usa la aplicación para emitir las dos solicitudes GET. Registra solo ruta parametrizada, estado, número de páginas, oferta de prueba y conteos.
3. Valida paginación real y filtrado por docente. Confirma que una sesión sin vínculo, un vínculo revocado, una asignación inactiva y una oferta ajena quedan denegados en Laravel. Comprueba que no se solicita el padrón de una oferta denegada.
4. Valida padrones normal y vacío, contexto de oferta, total de filas, fecha UTC con microsegundos, matrícula textual y expediente inactivo con matrícula activa. Tras una alta válida, repite la misma clave y coteja el ID. Registra estados y conteos sin guardar nombres ni cuerpos de respuesta.
5. Coordina con el proveedor casos seguros para 401, 403, 404 y 409. Para 409 usa un conflicto de datos preparado por el proveedor en el entorno de ensayo. Simula fallos de red mediante infraestructura de prueba. Comprueba que los fallos no agregan fotografías ni cambian las anteriores.
6. Revisa respuestas, registros de aplicación, proxy y trazas de observabilidad para descartar tokens, cabeceras de autorización y datos de estudiantes. Registra quién autorizó la ejecución, fecha, versión, evidencias redaccionadas y aceptación de los responsables.

La validación local de PostgreSQL queda cerrada. El cierre de la integración desplegada requiere las evidencias del ensayo HTTPS con Cuaderno.

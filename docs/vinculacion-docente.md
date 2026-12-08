# Administración de vínculos docentes

En `colegio_principal`, la autoridad institucional designa al Administrador institucional de exam-omr. Solo una cuenta con la concesión activa `teacher-links.manage` en esa institución puede crear o revocar vínculos. El comando pide la contraseña de esa cuenta sin mostrarla, comprueba el permiso y rechaza operaciones sobre la propia cuenta. El correo puede usarse para iniciar sesión en exam-omr. El vínculo y el comando usan los IDs de las cuentas.

## Inicialización del primer administrador

1. La autoridad institucional documenta la designación con el ID de la cuenta local existente, la institución, el permiso, el aprobador y una referencia al acto de autorización. Si falta la cuenta, debe provisionarse mediante el procedimiento normal de cuentas y verificarse antes de conceder el permiso.
2. Antes de operar, comprueba la migración de acceso, las ACL efectivas y la existencia de `colegio_principal`. Si falta una cuenta o la institución, detén el bootstrap hasta contar con la autorización y los datos oficiales. El alta local normal deja la cuenta pendiente y exige un correo del dominio `happylearningschool.net`. Las cuentas existentes también quedan pendientes al migrar. Antes de activar una cuenta existente debe tener el correo almacenado en forma normalizada y carecer de tokens de «recordarme» heredados. Cualquier corrección del correo o invalidación se autoriza por separado.
3. Un custodio distinto del beneficiario coteja la designación, la identidad, el control del correo y la separación de personas. La identidad PostgreSQL de custodia restringe quién ejecuta el comando. Las referencias documentan la comprobación institucional y no son una verificación automática de personas ni de documentos.
4. Desde una terminal privada de custodia local, con la conexión de mantenimiento de PostgreSQL y la institución configurada, ejecuta:

```powershell
php artisan exam-omr:authorize-account ID_USUARIO_LOCAL bootstrap-admin
```

Registra las referencias del aprobador, del custodio independiente y del acto de autorización con verificación de identidad, además del motivo. El comando exige una cuenta elegible, impide repetir la primera concesión y registra en una sola transacción la activación, la concesión y el evento en `institutional_account_audits`. Un fallo revierte los cambios. Antes de reintentar, comprueba el incidente y el resultado sin alterar la evidencia. Verifica después la cuenta activa, la concesión en la institución correcta y su evento sin mostrar hashes ni credenciales.

La primera concesión se identifica con `is_initial`. Una restricción de base de datos reserva ese marcador para `teacher-links.manage`. Un índice único parcial en la institución impide una segunda concesión inicial, incluso si pertenece a otra cuenta o la primera fue revocada. Las concesiones ordinarias quedan fuera del índice. El comando admite explícitamente `READ COMMITTED` y `REPEATABLE READ` para bootstrap. Cuando la vista de una transacción no incluye una concesión simultánea, PostgreSQL comprueba igualmente la unicidad y el comando devuelve un fallo sin activar la segunda cuenta ni escribir otro evento.

Para decisiones posteriores sobre una cuenta, el custodio usa el mismo comando con `activate`, `suspend` o `revoke` y evidencia de la autorización correspondiente. Solo se activa a docentes y administradores cuya identidad y función haya confirmado el colegio. Revocar conserva la cuenta y su historial, elimina sesiones persistidas y retira el permiso de administración docente vigente. Una cuenta suspendida no puede iniciar sesión ni administrar vínculos mientras dure la suspensión. El permiso inicial del administrador se limita a `teacher-links.manage`. CuadernoNota mantiene su función académica de solo lectura.

### Concurrencia y recuperación

Los estados admitidos por la base son `pending`, `active`, `suspended` y `revoked`. La restricción se incorpora en la migración de acceso porque todavía no se ha ejecutado en desarrollo. Las cuentas preexistentes empiezan en `pending`.

Laravel vuelve a leer la cuenta y el vínculo tras consultar CuadernoNota y antes de devolver el resultado. Para persistir un snapshot, establece `READ COMMITTED`, toma el bloqueo transaccional por cuenta, vuelve a comprobar el estado y toma el bloqueo del vínculo. Las transiciones ordinarias de cuenta también establecen `READ COMMITTED` y siguen el orden institución, bloqueo por cuenta, fila de usuario y concesión. Esto permite que la operación que esperaba el bloqueo lea el estado confirmado por la anterior. El bloqueo coordina la autorización con la escritura y no es una restricción de unicidad. Si el cambio de estado se confirma primero, la operación se rechaza. Si el snapshot confirma primero, queda en el historial. Una revocación no puede retirar datos que el servidor ya envió.

La migración admite reversión ordinaria solo si todas las cuentas siguen pendientes y no hay concesiones ni auditorías. En PostgreSQL comprueba estas condiciones bajo bloqueo antes de eliminar objetos. Ante un rechazo, conserva el esquema y la evidencia. La recuperación posterior a una concesión requiere intervención custodial y respaldo verificado de estados, concesiones y auditorías. Usa una corrección hacia delante o un procedimiento de restauración aprobado que preserve las tres fuentes de evidencia.

Al crear la auditoría, la migración elimina de la tabla y su secuencia los permisos de terceros que se hayan copiado de las ACL por defecto, incluidos `PUBLIC` y roles intermediarios. En PostgreSQL 16, `pg_has_role(..., 'SET')` comprueba si se puede asumir un rol y `pg_has_role(..., 'USAGE')` comprueba si sus privilegios están disponibles por herencia. Para la autoridad de conceder membresías, la migración busca las filas de `pg_auth_members` con `ADMIN OPTION` cuyo titular sea accesible por herencia desde un rol alcanzable. PostgreSQL puede usar a ese titular como otorgante aunque no admita asumirlo con `SET ROLE`. El recorrido vuelve a evaluar cada rol que podría habilitarse mediante una nueva concesión.

Para cada rol alcanzable, PostgreSQL calcula los derechos efectivos de tabla, columna y secuencia. La migración aborta si encuentra escritura, acceso a un propietario o una identidad con `CREATEROLE` o `SUPERUSER`. El mensaje identifica el rol de origen y el rol alcanzable que motivaron el rechazo. La evaluación se realiza con las membresías y ACL existentes al migrar. No cambia las membresías ni las ACL por defecto del clúster. Antes de operar, vuelve a comprobar los permisos y las rutas de membresía. Un cambio posterior puede invalidar esa comprobación.

Las pruebas ejecutan el comando custodial y las solicitudes académicas en procesos independientes. Un bloqueo de ensayo detiene al custodio en la inserción de su evento, permite observar la espera de un snapshot y comprueba que la cuenta y su auditoría se confirman juntas. Otra prueba induce un fallo al eliminar sesiones tras modificar el estado y la concesión, y comprueba desde otra conexión que se preservan cuenta, sesiones, concesión y auditoría.

Las credenciales de mantenimiento deben quedar bajo custodia. Revocar un permiso se hace con `revoked_at` mediante un cambio de mantenimiento autorizado sobre la misma fila de concesión. La autorización del comando se comprueba y bloquea dentro de la transacción mediante el procedimiento PostgreSQL descrito en la [guía de privilegios](privilegios-postgresql.md). El runtime puede leer los vínculos pero la escritura del vínculo y su auditoría corresponde al rol CLI `exam_omr_admin`.

## Registrar o revocar un vínculo

El administrador consulta el registro oficial de CuadernoNota para obtener el `teacher_id` y coteja con el colegio que el ID de usuario local corresponde a esa persona. Guarda únicamente referencias opacas a ambas evidencias y un motivo sin datos personales innecesarios. El comando registra esas referencias y el operador. La comprobación de la fuente es un paso humano institucional.

Ejecuta el comando desde la cuenta Windows operativa dedicada. Completa primero el [aislamiento Windows](aislamiento-windows.md). El lanzador lee el archivo privado, inyecta la contraseña de PostgreSQL en el proceso CLI y comprueba la ACL. El comando seguirá solicitando la contraseña de la cuenta Laravel del operador.

```powershell
.\scripts\start-teacher-admin.ps1 -Check
.\scripts\start-teacher-admin.ps1 -OperatorId ID_OPERADOR -UserId ID_USUARIO_LOCAL -TeacherId TEACHER_ID
# Para revocar, añade -Revoke.
```

El conector lee el secreto solo desde el proceso CLI y comprueba que PostgreSQL autenticó al rol esperado. El lanzador web elimina la variable de su entorno. En un entorno compartido, ejecuta web y CLI con cuentas del sistema distintas y da acceso al archivo solo a la cuenta operativa autorizada. Compartir una cuenta del sistema no aísla archivos privados frente a ejecución arbitraria bajo esa misma cuenta.

Cada cambio exitoso agrega un evento con el vínculo, operador, usuario afectado, institución, `teacher_id`, acción, referencias, motivo y fecha. El cambio y su evento se confirman juntos. La revocación conserva el vínculo, sus eventos y sus fotografías anteriores. Si se necesita volver a habilitar una identidad revocada, se requiere un procedimiento específico con nueva evidencia y auditoría. El comando actual rechaza la reutilización.

# Administración de vínculos docentes

En `colegio_principal`, la autoridad institucional designa al Administrador institucional de exam-omr. Solo una cuenta con la concesión activa `teacher-links.manage` en esa institución puede crear o revocar vínculos. El comando pide la contraseña de esa cuenta sin mostrarla, comprueba el permiso y rechaza operaciones sobre la propia cuenta. El correo puede usarse para iniciar sesión en exam-omr. El vínculo y el comando usan los IDs de las cuentas.

## Inicialización del primer administrador

1. La autoridad institucional documenta la designación con el ID de la cuenta local existente, la institución, el permiso, el aprobador y una referencia al acto de autorización. Si falta la cuenta, debe provisionarse mediante el procedimiento normal de cuentas y verificarse antes de conceder el permiso.
2. El custodio autorizado de PostgreSQL ejecuta las migraciones en el entorno expresamente autorizado y comprueba la institución `colegio_principal`. Si falta, la registra con el código y el nombre oficial conforme al README.
3. Un custodio de base de datos distinto de la cuenta beneficiaria verifica la designación y registra su referencia. La concesión se crea mediante el acceso privilegiado de mantenimiento, fuera del comando de vínculos. Confirma que la sentencia devuelve exactamente una fila y conserva el cambio en el registro administrativo de la base.

Ejemplo de concesión en `psql`. Establece las variables `operator_id` y `approval_reference` con los valores del acto aprobado.

```sql
INSERT INTO institutional_permission_grants
    (institution_id, user_id, permission, approval_reference, granted_at)
SELECT i.id, u.id, 'teacher-links.manage', :'approval_reference', CURRENT_TIMESTAMP
FROM institutions i
JOIN users u ON u.id = :'operator_id'::bigint
WHERE i.code = 'colegio_principal'
  AND length(trim(:'approval_reference')) BETWEEN 1 AND 200
RETURNING institution_id, user_id, permission;
```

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

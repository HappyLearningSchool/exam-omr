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

Las credenciales de mantenimiento deben quedar bajo custodia. En un despliegue, separa el propietario del esquema del rol de ejecución de Laravel. La tabla de concesiones solo requiere lectura y, para el bloqueo de fila PostgreSQL, privilegio `UPDATE` limitado a la columna `id`. Concede a Laravel inserción en la auditoría y uso de su secuencia. Reserva la actualización, el borrado y la administración de ambas tablas al custodio. Revocar un permiso se hace con `revoked_at` mediante un cambio de mantenimiento autorizado, sobre la misma fila de concesión. La autorización del comando se comprueba dentro de la transacción.

## Registrar o revocar un vínculo

El administrador consulta el registro oficial de CuadernoNota para obtener el `teacher_id` y coteja con el colegio que el ID de usuario local corresponde a esa persona. Guarda únicamente referencias opacas a ambas evidencias y un motivo sin datos personales innecesarios. El comando registra esas referencias y el operador. La comprobación de la fuente es un paso humano institucional.

```powershell
php artisan cuaderno:link-teacher <id_operador> <id_usuario_local> <teacher_id>
php artisan cuaderno:link-teacher <id_operador> <id_usuario_local> <teacher_id> --revoke
```

Cada cambio exitoso agrega un evento con el vínculo, operador, usuario afectado, institución, `teacher_id`, acción, referencias, motivo y fecha. El cambio y su evento se confirman juntos. La revocación conserva el vínculo, sus eventos y sus fotografías anteriores. Si se necesita volver a habilitar una identidad revocada, se requiere un procedimiento específico con nueva evidencia y auditoría. El comando actual rechaza la reutilización.

# Aplicación de privilegios docentes por el custodio

Las nuevas ACL todavía están pendientes de aplicar en la base de desarrollo `exam_omr`. Solo el custodio autorizado debe aplicarlas. Coordinar una ventana de mantenimiento y suspender temporalmente las operaciones administrativas.

La prueba [PostgresPasswordCustodyTest](../tests/Feature/PostgresPasswordCustodyTest.php) pasó con 28 aserciones en un PostgreSQL descartable, con credenciales y datos sintéticos. Verificó el cambio de hash, la invalidación de sesiones y tokens y la reversión ante un fallo. La prueba se ejecutó fuera de `exam_omr`.

1. Desde el contenedor PostgreSQL local, abrir una sesión TCP a `127.0.0.1:5432` como custodio `exam_omr`. Confirmar `SELECT current_database(), current_user, inet_server_addr(), inet_server_port();`. Comprobar que existen ambas funciones de bloqueo y que el migrador es propietario de los objetos. Revisar atributos y membresías directas y transitivas de runtime y admin. Si alguna permite recuperar permisos de escritura o asumir un rol privilegiado, resolverlo antes de aplicar.
2. Crear un respaldo privado con `pg_dump -Fc` y comprobar su catálogo con `pg_restore --list`. Conservar también la salida previa de `\du+`, `\l+ exam_omr`, `\dn+ public`, `\dp public.*` y `\df+ public.lock_*`. Registrar los privilegios de tabla, columna, secuencia y función afectados. Preparar y revisar la reversión de esas ACL antes de ejecutar. Mantener el respaldo fuera del repositorio y acceder a PostgreSQL mediante credenciales privadas.
3. Ejecutar en esa sesión `\i /ruta/privada/teacher-admin-role.sql` para comprobar el rol o crearlo si falta. Si se crea, provisionar su contraseña por un canal privado mediante `\password exam_omr_admin`. Después ejecutar `\i /ruta/privada/teacher-admin-privileges.sql`. El segundo script aplica los privilegios en una transacción y puede repetirse. Si falta algún objeto, detenerse y revisar el esquema.
4. Verificar con `has_table_privilege`, `has_column_privilege`, `has_schema_privilege` y `has_function_privilege`. Runtime debe conservar lectura de vínculos y ejecución exclusiva de `lock_active_teacher_link` frente a admin y PUBLIC. Debe carecer de escrituras administrativas y de `UPDATE` sobre `users.password`. Admin debe poder insertar vínculos y auditorías, actualizar únicamente las columnas de revocación autorizadas y ejecutar `lock_teacher_link_grant`. Debe carecer de escritura sobre concesiones y contraseñas. Comprobar en `pg_proc` con `aclexplode` que ninguna función concede `EXECUTE` a PUBLIC (beneficiario cero). Revisar también permisos efectivos sobre todas las columnas de vínculos, auditorías y concesiones, y verificar que ni runtime ni admin pueden crear objetos en `public`. Ejecutar el diagnóstico CLI y comprobar el login web.
5. Si falla alguna verificación, mantener suspendidas las operaciones afectadas. Antes del commit del script un error revierte la transacción. Después del commit, restaurar únicamente las ACL previas mediante los comandos de reversión revisados, en una transacción como custodio, y repetir las verificaciones. No restaurar datos sobre la base activa para revertir permisos. Si se creó el rol en esta ventana, deshabilitar su inicio de sesión mientras se decide su destino.
6. Conservar fecha, ejecutor, identidad del servidor y la base, revisión de Git y hashes de los scripts, referencia y checksum del respaldo, matriz de permisos antes y después y resultados del diagnóstico o de la reversión. Excluir contraseñas, tokens, datos personales y contenido del respaldo del informe.

## Comprobación de sesiones recordadas

Antes de aplicar, consultar únicamente el conteo de cuentas con token heredado:

```sql
SELECT count(*) AS cuentas_con_token
FROM public.users
WHERE remember_token IS NOT NULL AND remember_token <> '';
```

El flujo HTTP actual omite «recordarme». Con cero tokens heredados, conserva la prohibición de actualizar `remember_token` y verifica el logout normal con una cuenta de ensayo. Si el conteo es mayor que cero, detener la aplicación de las ACL hasta autorizar y ejecutar la invalidación custodial de esos tokens y sesiones. Un logout ordinario también intenta rotar el token si la cuenta tiene uno, aunque el login de esa sesión se haya hecho sin «recordarme». No habilitar «recordarme» mediante un permiso general de actualización al runtime. Si se necesita más adelante, requiere un diseño separado que vincule la revocación a una sesión autenticada.

Reproducir el logout de una sesión recordada exclusivamente en el PostgreSQL descartable, con un token sintético. Con las ACL nuevas, la rotación debe recibir SQLSTATE `42501`. Comprobar también que un login con «recordarme» sin token intenta escribir y recibe `42501`, mientras que con token previo puede reutilizarlo. Tras invalidar el token mediante el comando custodial, verificar el login y logout ordinarios y la eliminación de sesiones persistidas y tokens de recuperación. Conservar el conteo previo y posterior, resultados y códigos SQLSTATE, sin valores de tokens.

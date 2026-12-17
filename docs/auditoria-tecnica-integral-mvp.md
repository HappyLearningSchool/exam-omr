# Auditoría técnica integral y preparación del MVP

**Fecha:** 2026-12-15  
**Repositorio:** `exam-omr`  
**Estado de la auditoría:** completada sobre el código y documentación presentes en el árbol de trabajo.  
**Resultado general:** **no apto para operar con datos académicos reales**. Existe una base técnica sólida para la Fase 1 (acceso institucional e integración de lectura con Cuaderno de Notas), pero el MVP funcional completo descrito en la especificación todavía no está implementado y varias decisiones institucionales siguen abiertas.\
**Actualización posterior a la auditoría:** 2026-12-15. Se registró DP-09: el examen se crea directamente y el banco privado se alimenta solo con «Guardar en mi banco». Esta decisión acota el alcance inicial descrito en la auditoría y genera la contradicción A-06 con DP-05. El diagnóstico original se conserva; las recomendaciones y el plan afectados se ajustan más abajo.

**Nota posterior al diagnóstico:** el [registro GOV-01](gov-01-aprobacion-institucional.md) documenta la aprobación de la especificación, las definiciones D-01 a D-10 y la resolución de proyecto A-06. Las referencias al borrador y a la necesidad de elegir entre DP-05 y DP-09 describen el estado anterior al registro.

## 1. Resumen ejecutivo

### 1.1 Conclusión

El repositorio contiene un núcleo Laravel funcional para:

- autenticación local restringida al dominio institucional;
- activación/suspensión/revocación custodial de cuentas;
- administración de vínculos docentes con permiso `teacher-links.manage`;
- consulta de asignaciones y padrones de Cuaderno de Notas por HTTPS;
- persistencia transaccional e idempotente de fotografías de padrón;
- separación de privilegios PostgreSQL y verificaciones de concurrencia sobre clúster desechable.

Ese núcleo está cubierto por pruebas y por documentación operativa detallada. Sin embargo, **no constituye todavía el MVP**: no hay módulos de banco de preguntas, exámenes, emisión de hojas/QR, captura móvil, servicio OMR, calificación, confirmación/publicación de notas ni informes. Tampoco están cerradas las decisiones institucionales D-01 a D-10 ni el perfil técnico del piloto OMR.

### 1.2 Semáforo de readiness

| Ámbito | Estado | Justificación breve |
|---|---|---|
| Gobernanza y especificación | Rojo | `spec.md` continúa en borrador; revisión institucional pendiente; checklist con criterios abiertos. |
| Arquitectura prevista | Ámbar | Monolito modular y PostgreSQL coherentes; Vue/Inertia, Flutter y servicio OMR aún no implementados. |
| Núcleo Laravel implementado | Verde para Fase 1 | Módulos, rutas, migraciones, comandos y pruebas coherentes entre sí. |
| Seguridad de acceso y custodia | Ámbar-verde | Controles fuertes y probados; queda la operación real de roles/ACL en el entorno autorizado y la designación institucional. |
| Integración Cuaderno | Ámbar | Cliente y validaciones sólidos; autenticación/asignaciones reales documentadas, padrón real y casos negativos coordinados pendientes. |
| PostgreSQL | Verde en ensayo, ámbar en producción | Suite completa verificada en clúster desechable; la base de desarrollo está activa pero no se intervino. |
| Cobertura de pruebas | Ámbar | 32 pruebas SQLite y Pint pasan; 17 pruebas PostgreSQL/sensibles a credencial se omiten sin entorno de ensayo. |
| MVP funcional completo | Rojo | La mayoría de los requisitos funcionales FR-001 a FR-030 no tiene implementación en código; FR-030 incorpora el flujo examen-first con guardado optativo. |

### 1.3 Bloqueos críticos para usar con datos reales

1. **Aprobación institucional pendiente.** La especificación, las políticas de calificación, destinatarios, custodia, piloto y excepciones no están aprobadas.
2. **Primer administrador no designado formalmente.** `exam-omr:authorize-account` no debe ejecutarse sin acta de autorización, custodio independiente y verificación de identidad.
3. **Fase 1.3 incompleta.** Falta ensayo real de padrón con vínculo docente verificado, repetición con clave idempotente y casos 401/403/404/409 coordinados con el proveedor.
4. **Funcionalidad MVP ausente.** No existen los módulos académicos y de evaluación que la especificación declara necesarios.
5. **Piloto OMR sin resultados.** No hay métricas aprobadas de precisión, atribución, recuperación ni disponibilidad.

## 2. Alcance y metodología

### 2.1 Alcance de la revisión

Se revisaron:

- Constitución v1.0.0 y su hash vigente;
- especificación general, arquitectura, decisiones pendientes, cierre funcional, revisión institucional y checklist;
- documentación operativa de PostgreSQL, roles, Cuaderno, vínculos docentes y validaciones;
- código Laravel de Fase 1: controladores, middleware, modelos, módulos, comandos, migraciones, configuración y rutas;
- scripts SQL de privilegios;
- suite de pruebas y arnés de PostgreSQL desechable;
- estado de Git y resultados de verificaciones locales seguras.

### 2.2 Restricciones respetadas

No se modificaron `.env`, contraseñas, roles, ACL, base de desarrollo ni contenedores. No se ejecutaron migraciones, ni `exam-omr:authorize-account`, ni comandos que creen usuarios, concesiones, vínculos o fotografías. No se usaron datos de estudiantes. No se hicieron commits, merges ni cambios en la constitución. El único archivo creado por esta auditoría es el presente informe.

### 2.3 Criterio de evidencia

Se distinguen tres niveles:

- **Evidencia verificada en esta sesión:** comandos ejecutados y resultados observados.
- **Evidencia histórica documentada:** resultados registrados en `docs/` y puntos de commit ya integrados.
- **Afirmación pendiente:** requisitos previstos en specs que no tienen implementación o prueba real.

## 3. Auditoría de arquitectura

### 3.1 Alineación con la constitución

La Constitución exige un monolito modular Laravel, con Vue 3 + Inertia en web, Flutter en móvil, PostgreSQL, Redis/trabajadores, almacenamiento privado y servicio OMR separado. El código actual respeta el monolito modular en Laravel y usa PostgreSQL, pero las demás piezas todavía no aparecen en el repositorio.

| Componente constitucional | Estado observado | Brecha |
|---|---|---|
| Backend Laravel modular | Implementado parcialmente | Solo módulos `InstitutionalAccess` y `AcademicIntegration`; faltan los módulos de negocio del MVP. |
| Frontend Vue 3 + Inertia | No implementado | Hay `package.json` con Vite/Tailwind, pero no hay páginas Inertia ni dependencias Vue/Inertia; solo vistas Blade mínimas. |
| Aplicación Flutter | No implementada | No hay proyecto Android/Flutter en el repositorio. |
| Servicio OMR Python/FastAPI/OpenCV | No implementado | No hay código ni contrato ejecutable de reconocimiento. |
| PostgreSQL | Configurado | Conexiones `pgsql` y `pgsql_migrator`, UTC y separación_documentada de roles. |
| Redis y workers | Configurados por framework | No hay evidencia de despliegue real ni flujos de cola propios del MVP. |
| Almacenamiento privado | No implementado en el ámbito auditado | Faltan originales, derivados y política de retención del piloto. |

### 3.2 Modelo de datos implementado

Las migraciones cubren instituciones, usuarios, vínculos docentes, concesiones, auditorías, fotografías de padrón y sus filas. Este modelo es coherente con la Fase 1, pero no cubre entidades necesarias del MVP: bancos privados, preguntas, revisiones, versiones, variantes, aplicaciones por sección, hojas, QR, respuestas, rúbricas, revisiones oficiales, publicaciones ni eventos de auditoría académica. Las colecciones compartidas no son necesarias en el alcance inicial definido por DP-09.

### 3.3 Contraste con la especificación

La especificación define 30 identificadores `FR-001` a `FR-030`; el último se añadió después de la auditoría para hacer explícito el flujo examen-first con guardado optativo. La implementación visible cubre sustancialmente `FR-028` en su componente de lectura de padrón y las condiciones de acceso relacionadas, pero no hay código para la mayoría de los requisitos restantes. Por tanto, **la arquitectura está preparada para la Fase 1, no para el cierre del MVP**.

## 4. Auditoría por módulos

### 4.1 `InstitutionalAccess`

**Estado:** correcto para el alcance implementado.

- `Institution` y `TeacherLink` modelan unicidad por institución/usuario e identificador docente externo.
- `InstitutionalEmail::allows()` restringe el dominio a `@happylearningschool.net` y valida formato; `normalize()` aplica minúsculas y recorte.
- `User::hasInstitutionalAccess()` exige estado `active` y correo institucional válido.
- `RequireInstitutionalAccess` devuelve 403 antes de permitir rutas académicas.
- `TeacherLinkAdministration` exige permiso vigente, institución correcta, no autoservicio, evidencia y auditoría transaccional.
- El comando `cuaderno:link-teacher` usa una conexión CLI separada, autentica al operador y rechaza reutilizar identidades revocadas, preservando historial.

**Observaciones:**

- La identidad humana del `teacher_id` y del usuario local depende de comprobación institucional; el sistema solo almacena referencias opacas. Esto es intencional y debe permanecer así.
- SQLite permite simulación de locking, pero las garantías reales de `FOR UPDATE` y ACL se Confirmaron en PostgreSQL desechable.

### 4.2 `AcademicIntegration`

**Estado:** correcto y defensivo dentro de su alcance.

- `CuadernoClient` exige HTTPS, URL terminada en `/api`, token con formato `ID|secreto`, sin redirecciones, paginación estricta y respuestas JSON tipadas.
- Valida identidades de 1–40 dígitos, contexto de oferta, fecha UTC con microsegundos, matrícula textual, total declarado y duplicados de estudiante/matrícula.
- Traduce 401/403 a 502 con códigos diferenciados; 404, 409 y errores transitorios tienen mapeo propio.
- `AcademicIntegration` filtra asignaciones activas, autoriza la oferta solicitada, vuelve a verificar cuenta/vínculo tras la consulta remota y serializa la persistencia con bloqueo por cuenta y vínculo.
- `RosterSnapshot` y `RosterSnapshotEntry` conservan contexto, fecha, matrícula textual y datos de origen. La repetición con la misma clave devuelve el mismo ID; una clave reutilizada con otra oferta/asignación produce 409.

**Observaciones:**

- El contrato real del proveedor fue documentado para el commit `08a48b5`; la validación definitiva contra el despliegue autorizado sigue pendiente.
- El cliente no admite `enrollment_no` nulo; si el entorno desplegado lo devuelve, debe revisarse el contrato antes de ampliar el adaptador.
- La consulta de asignaciones puede recorrer hasta 1000 páginas de 100 filas; conviene monitorizar latencia y volumen real en el ensayo.

### 4.3 Controladores y rutas

**Estado:** coherente y minimalista.

- Solo hay rutas de login/logout y tres operaciones académicas protegidas por sesión.
- El middleware exige autenticación y acceso institucional.
- `AcademicController` valida `Idempotency-Key` con regex de 1–100 caracteres alfanuméricos, guion o guion bajo.
- Las respuestas académicas llevan `Cache-Control: no-store, private`.
- Los errores SQL se registran como `academic_storage_failure` sin bindings; los cuerpos remotos no se filtran al cliente.

**Brecha:** no hay UI funcional más allá de `/login`; las operaciones son JSON para una futura capa Vue/Inertia.

### 4.4 Comandos custodiales

| Comando |Estado| Observación |
|---|---|---|
| `exam-omr:create-user` | Implementado | Alta local, dominio institucional, cuenta `pending`. |
| `cuaderno:link-teacher` | Implementado | Requiere operador con permiso y conexión CLI `exam_omr_admin`. |
| `exam-omr:reset-local-password` | Implementado | Solicita contraseña dos veces, revoca sesiones/tokens y es transaccional. |
| `exam-omr:authorize-account` | Implementado, no ejecutado | Se analiza en la sección 7. |

## 5. Auditoría de seguridad

### 5.1 Controles verificados

- Login normaliza correo y usa `attemptWhen()` para exigir estado y dominio.
- No hay ruta `/register`.
- Throttle de 10 intentos por minuto en login.
- Regeneración de sesión al iniciar y al cerrar sesión.
- Autorización por permiso institucional vigente para administrar vínculos.
- Bloqueo explícito de autoservicio: el operador no puede vincularse a sí mismo.
- Auditorías de vínculo y cuenta con referencias, motivo y fecha.
- Separación de privilegios PostgreSQL: runtime sin DDL ni escritura administrativa; CLI con permisos mínimos; custodio/migrador fuera del proceso web.
- Política de credenciales: runtime puede insertar solo las cinco columnas permitidas en `users`; no puede actualizar `password` ni `remember_token`.
- Intentos de actualización automática de hash desactivados para no elevar privilegios SQL del runtime.
- Respuestas académicas sin caché y errores sin datos de estudiantes ni SQL bindings.

### 5.2 Riesgos y debilidades

| ID | Severidad | Hallazgo | Mitigación recomendada |
|---|---|---|---|
| S-1 | Media | El bootstrap de roles en el arnés PostgreSQL tiene una ventana TOCTOU si dos procesos crean el mismo rol simultáneamente; la documentación exige ejecución secuencial. | Mantener clúster fresco por ejecución y una sola suite PHPUnit a la vez; automatizar un guardia que detecte concurrencia. |
| S-2 | Media | `LocalPasswordCustody` fija host `127.0.0.1`, puerto `5432`, rol y base `exam_omr`; es deliberado para entorno local, pero no sirve para despliegue remoto sin revisión. | Formalizar el entorno de custodia permitido antes de producción. |
| S-3 | Media | La verificación de identidad institucional es humana y externa al sistema; las referencias no prueban documentos ni personas. | Exigir acta, custodio independiente y doble control antes de cada concesión. |
| S-4 | Baja | Las respuestas de error exponen códigos internos del adaptador; son útiles para diagnóstico y no contienen datos personales. | Revisar si se desean códigos aún más genéricos en producción. |
| S-5 | Baja | La política de retención de logs de PostgreSQL puede contener claves en mensajes de restricción. | Usar identificadores sintéticos en ensayos y confirmar política de logs antes de datos reales. |

### 5.3 Hallazgo sobre el hash constitucional

El hash SHA-256 calculado de `.specify/memory/constitution.md` en esta sesión es:

`BB4FB0D61F27089E627D9EF37EB1AFE20233D01736982D557E258A28971BD73B`

Coincide con el registrado en la documentación. No se modificó la constitución.

## 6. Auditoría PostgreSQL

### 6.1 Diseño

El proyecto define:

- `pgsql` como conexión de aplicación con `DB_USERNAME`/`DB_PASSWORD`, `search_path=public` y `timezone=UTC`;
- `pgsql_migrator` para migraciones con credenciales separadas;
- roles `exam_omr`, `exam_omr_migrator`, `exam_omr_runtime` y `exam_omr_admin` con responsabilidades distintas;
- funciones `lock_active_teacher_link` y `lock_teacher_link_grant` con `SECURITY DEFINER`, `search_path=pg_catalog` y nombres calificados;
- ACL explícitas y verificaciones de ausencia de `PUBLIC`/membresías peligrosas.

### 6.2 Resultados históricos verificados documentalmente

`docs/validacion-fase-1-1.md` registra que, tras el fix `9c4ea45`, en un clúster PostgreSQL 16.16 desechable y fresco se obtuvo:

- `InstitutionalAccessTest`: 19 pruebas, 182 aserciones.
- `PostgresRosterConcurrencyTest`: 1 prueba, 74 aserciones.
- `PostgresTeacherAdministrationTest`: 1 prueba y 1 omitida, 84 aserciones.
- `PostgresPasswordCustodyTest`: 1 prueba, 28 aserciones.
- `AcademicIntegrationTest`: 26 pruebas, 145 aserciones.
- Suite completa: **48 aprobadas, 1 omitida, 513 aserciones**.

El fix ya está integrado en `main` mediante el merge `2ed0106`; el checkpoint previo que lo situaba fuera de `main` quedó superado.

### 6.3 Estado observado en esta sesión

- `docker info` respondió `29.10.1`.
- `docker ps` mostró `exam-omr-web-web-1` y `exam-omr-dev-postgres-1` activos; PostgreSQL publicado en `127.0.0.1:5432`.
- No se consultó el contenido de esa base ni se ejecutó `migrate:status`, para evitar interferir con el entorno de desarrollo.
- PHP tiene extensiones `pdo_pgsql` y `pdo_sqlite`.

### 6.4 Condiciones operativas críticas

El arnés exige un clúster desechable por ejecución, sin suites PHPUnit concurrentes sobre el mismo clúster, sin reutilización de clúster con roles/ACL modificados, roles fijos conservados durante la ejecución y esquemas aleatorios eliminados al finalizar. Estas condiciones son obligatorias para reproducibility y para evitar colisiones de roles globales.

## 7. `exam-omr:authorize-account`: qué hace y por qué no se ejecutó

### 7.1 Función

El comando es el mecanismo custodial para registrar decisiones institucionales sobre cuentas locales. No es un comando de administración ordinario ni una herramienta de prueba.

Operaciones admitidas:

- `bootstrap-admin`: activa una cuenta y concede `teacher-links.manage` como primer administrador;
- `activate`: activa una cuenta pendiente o suspendida;
- `suspend`: suspende una cuenta activa;
- `revoke`: revoca la cuenta y su concesión vigente.

### 7.2 Controles internos

- Solo CLI interactiva.
- Comprueba que la conexión cumpla `LocalPasswordCustody` (custodio local PostgreSQL).
- Solicita cuatro evidencias: referencia del aprobador, referencia del custodio independiente, referencia de autorización/verificación de identidad y motivo.
- Valida longitud de las referencias y del motivo.
- Verifica institución configurada, cuenta existente y transiciones legales.
- Exige correo institucional normalizado, sin token de “recordarme” heredado para activación.
- Para bootstrap exige `READ COMMITTED` o `REPEATABLE READ`, verifica que no exista concesión inicial y aplica unicidad de base mediante `is_initial`.
- Adquiere bloqueo advisory por cuenta, bloquea fila de usuario y concesión, actualiza estado, revoca sesiones y escribe auditoría en una sola transacción.
- Si falla cualquier escritura, revierte cuenta, concesión y auditoría; las pruebas cubren este caso.

### 7.3 Por qué no se ejecutó

Ejecutarlo cambiaría estado de cuenta, concesiones y auditoría, y requiere autoridad institucional formal. La documentación exige acta de designación, aprobador, custodio distinto del beneficiario, verificación de identidad y referencia al acto. Ninguna de esas condiciones fue aportada en esta sesión. Por ello el comando fue **auditado en código y pruebas, pero no ejecutado**.

### 7.4 Secuencia segura cuando la institución lo autorice

1. Documentar el acta con ID de cuenta, institución, permiso, aprobador, custodio y referencia.
2. Verificar migración de acceso, ACL efectivas, existencia de `colegio_principal`, correo normalizado y ausencia de tokens heredados.
3. Comprobar que no exista ya una concesión inicial.
4. Ejecutar desde terminal privada de custodia:
   `php artisan exam-omr:authorize-account ID_USUARIO_LOCAL bootstrap-admin`
5. Registrar evidencia sin hashes ni credenciales y verificar cuenta, concesión y evento.

## 8. Auditoría de integración con Cuaderno de Notas

### 8.1 Estado real documentado

- Se comprobó una URL HTTPS terminada en `/api` y un token con el formato esperado, sin mostrar secretos.
- Se obtuvo HTTP 200 con 53 asignaciones, página 1 y `has_more: false`.
- No se consultó padrón real ni se crearon fotografías en ese ensayo.
- La base local pasó a PostgreSQL en `127.0.0.1:5432` y ejecutó cuatro migraciones en un paso documental previo; en esta sesión no se repitió.

### 8.2 Pendiente para cerrar Fase 1.3

1. Confirmar vínculo docente local verificado y vigente para el mismo `teacher_id` real, sin asignar identidad por suposición.
2. Consultar todas las páginas de asignaciones y una oferta activa autorizada.
3. Validar padrón normal y vacío: contexto de oferta, total, fecha UTC con microsegundos, matrícula textual y expediente inactivo con matrícula activa.
4. Crear fotografía con clave exclusiva de validación y repetir POST: esperar 201 y 200, mismo ID, una sola fotografía.
5. Coordinar con el proveedor casos 401, 403, 404 y 409 reales; simular fallos de red mediante infraestructura de ensayo.
6. Revisar aplicaciones, proxy y observabilidad para descartar token, cabeceras y datos de estudiantes en logs.

### 8.3 Riesgo principal

El riesgo no es de código, sino de autoridad y contrato: sin un docente de prueba verificado y un entorno autorizado, cualquier consulta de padrón real sería inapropiada. La documentación ya lo bloquea correctamente.

## 9. Auditoría de pruebas

### 9.1 Resultados de esta sesión

| Comando | Resultado |
|---|---|
| `git status -sb` | `## main...origin/main`, árbol limpio. |
| `git log --oneline -5` | `2ed0106`, `9c4ea45`, `b0bb73d`, `5d13c3f`, `82126fc`. |
| `php artisan test --compact` | **32 aprobadas, 17 omitidas, 193 aserciones**, 201.44 s. |
| `./vendor/bin/pint --test` | Aprobado. |
| `php -v` | PHP 8.4.22. |
| `php -m` | `pdo_pgsql` y `pdo_sqlite` presentes. |
| `composer --version` | Composer 2.10.1. |
| `docker info` | Server 29.10.1. |
| `docker ps` | Web y PostgreSQL de desarrollo activos. |
| `Get-FileHash` constitución | Hash coincidente con documentación. |

Las 17 omisiones corresponden a pruebas que requieren `OMR_PG_AUDIT_URL` o la credencial custodial local; no se configuraron variables ni se usó la base de desarrollo para levantarlas.

### 9.2 Cobertura cualitativa

Las pruebas cubren:

- dominio y estado de cuenta en login;
- denegación sin vínculo, con vínculo revocado o de otra institución;
- paginación y filtrado por docente;
- contrato de padrón y errores simulados;
- idempotencia y rollback;
- administración de vínculos y auditoría;
- bootstrap custodial, races concurrentes y reversión;
- ACL de auditoría y delegación de roles;
- política de credenciales y denegación de updates;
- cadena de custodia de contraseña y revocación de sesiones.

### 9.3 Limite de cobertura

La cobertura es alta para Fase 1, pero nula para los módulos aún no implementados del MVP. Los resultados PostgreSQL históricos son válidos como evidencia del commit integrado, pero cualquier cambio futuro en migraciones/ACL exige repetir el ensayo en clúster desechable.

## 10. Bloqueos y decisiones pendientes

### 10.1 Bloqueos institucionales

| ID | Pendiente | Impacto |
|---|---|---|
| B-1 | Aprobar `spec.md` y cerrar D-01 a D-10. | Sin esto no puede iniciarse la planificación/implementación formal del MVP. |
| B-2 | Designar formalmente al primer administrador y custodio independiente. | Bloquea `exam-omr:authorize-account` y administración de vínculos. |
| B-3 | Confirmar acceso, permiso `integration.omr.read`, estabilidad de IDs y contingencia de Cuaderno. | Bloquea padrón real y emisión a participantes. |
| B-4 | Aprobar escala, redondeo, destinatarios, reglas de ausencias/exclusiones y corrección. | Bloquea confirmación y publicación de notas oficiales. |
| B-5 | Designar responsable del piloto, equipos, formatos y umbrales. | Bloquea aceptación técnica de OMR y uso con calificaciones reales. |
| B-6 | Definir custodia, retención, alojamiento, conectividad y recuperación. | Bloquea operación con expedientes reales. |
| B-7 | Resolver A-06: confirmar que DP-09 sustituye o difiere DP-05 para el alcance inicial. | No bloquea el examen directo ni el banco privado con datos sintéticos; bloquea cualquier publicación o colección compartida. |

### 10.2 Pendiente técnica sin bloqueo institucional

- Completar ensayo HTTPS de padrón y casos negativos coordinados, cuando haya autorización y vínculo verificado.
- Repetir suite PostgreSQL desechable tras cualquier cambio en migraciones o ACL.
- Reducir o documentar el riesgo TOCTOU del arnés de roles.
- Instrumentar métricas de latencia/paginación del cliente Cuaderno.
- Preparar diseño de módulos MVP y su plan de implementation.

## 11. Riesgos consolidados

| Riesgo | Probabilidad | Impacto | Contención |
|---|---|---|---|
| Operar con identidad docente asumida | Media | Alto | Verificación humana y referencias opacas; prohibido inferir vínculo. |
| Reutilización de roles/ACL entre ensayos | Media | Alto | Clúster desechable por ejecución; no reutilizar; suite secuencial. |
| Padrón desactualizado o contrato cambiante | Media | Alto | Validación estricta y ensayo real pendiente. |
| Exceso de privilegios en web | Baja | Alto | Roles separados y pruebas de denegación ya implementadas. |
| Pérdida de evidencia por fallo parcial | Baja | Alto | Transacciones, auditoría y rollback probados; requiere respaldos verificados. |
| Confusión entre Fase 1 y MVP completo | Alta | Alto | Este informe y plan por fases; no habilitar calificaciones reales. |
| Piloto OMR sin umbrales aceptados | Alta | Alto | Bloqueo explícito hasta medir y aprobar. |
| Banco como etapa previa o guardado automático | Alta | Medio | FR-030: opción desactivada por defecto, acción explícita, confirmación visible del resultado e idempotencia; pruebas de banco vacío, pregunta no guardada y fallo sin afirmar guardado. |
| Alcance de banco contradictorio | Alta | Alto | A-06 resuelve DP-05 frente a DP-09; BNK-03 permanece fuera del alcance hasta la decisión documental. |

## 12. Evidencias

### 12.1 Archivos inspectados

**Constitución y specs**

- `.specify/memory/constitution.md`
- `specs/001-gestion-examenes-omr/spec.md`
- `specs/001-gestion-examenes-omr/architecture.md`
- `specs/001-gestion-examenes-omr/decisiones-pendientes.md`
- `specs/001-gestion-examenes-omr/cierre-mvp.md`
- `specs/001-gestion-examenes-omr/revision-aprobacion-institucional.md`
- `specs/001-gestion-examenes-omr/checklists/requirements.md`

**Documentación operativa**

- `README.md`
- `docs/validacion-fase-1-1.md`
- `docs/validacion-integracion-cuaderno.md`
- `docs/vinculacion-docente.md`
- `docs/postgresql-docker.md`
- `docs/privilegios-postgresql.md`

**Código Laravel**

- `routes/web.php`
- `config/cuaderno.php`
- `config/database.php`
- `composer.json`
- `package.json`
- `phpunit.xml`
- `app/Http/Controllers/AcademicController.php`
- `app/Http/Controllers/SessionController.php`
- `app/Http/Middleware/RequireInstitutionalAccess.php`
- `app/Models/User.php`
- `app/Console/Commands/AuthorizeInstitutionalAccount.php`
- `app/Console/Commands/ResetLocalPassword.php`
- `app/Modules/AcademicIntegration/AcademicIntegration.php`
- `app/Modules/AcademicIntegration/CuadernoClient.php`
- `app/Modules/AcademicIntegration/CuadernoFailure.php`
- `app/Modules/AcademicIntegration/RosterSnapshot.php`
- `app/Modules/AcademicIntegration/RosterSnapshotEntry.php`
- `app/Modules/InstitutionalAccess/AccountAccessLock.php`
- `app/Modules/InstitutionalAccess/Institution.php`
- `app/Modules/InstitutionalAccess/InstitutionalEmail.php`
- `app/Modules/InstitutionalAccess/LocalPasswordCustody.php`
- `app/Modules/InstitutionalAccess/TeacherAdminConnection.php`
- `app/Modules/InstitutionalAccess/TeacherLink.php`
- `app/Modules/InstitutionalAccess/TeacherLinkAdministration.php`
- todas las migraciones en `database/migrations/`

**Pruebas y scripts**

- `tests/Feature/AcademicIntegrationTest.php`
- `tests/Feature/InstitutionalAccessTest.php`
- `tests/Feature/PostgresPasswordCustodyTest.php`
- `tests/Feature/PostgresRosterConcurrencyTest.php`
- `tests/Feature/PostgresTeacherAdministrationTest.php`
- `tests/Support/PostgresAuditSchema.php`
- `scripts/teacher-admin-privileges.sql`
- `scripts/user-credential-policy.sql`

### 12.2 Comandos ejecutados

```powershell
git status -sb
git branch --show-current
git log --oneline -5
git rev-parse HEAD
php artisan test --compact
./vendor/bin/pint --test
php -v
php -m
composer --version
docker info --format '{{.ServerVersion}}'
docker ps --format '{{.Names}} {{.Image}} {{.Ports}} {{.Status}}'
Get-NetTCPConnection -LocalPort 5432 -State Listen
Get-FileHash -Algorithm SHA256 .specify/memory/constitution.md
```

### 12.3 Resultados reales

- Rama `main`, sin cambios locales, alineada con `origin/main`.
- HEAD `2ed0106c657d5cf5d9ea41a7aebb4aab33d2ac18`.
- `php artisan test --compact`: 32 aprobadas, 17 omitidas, 193 aserciones.
- Pint: aprobado.
- PHP 8.4.22; Composer 2.10.1; Docker 29.10.1.
- PostgreSQL de desarrollo escuchando en loopback; no se consultó ni modificó.
- Hash constitucional coincidente.

## 13. Recomendaciones prioritarias

### P0 — Antes de cualquier dato real

1. Obtener aprobación institucional de la especificación y de las decisiones D-01 a D-10.
2. Designar formalmente primer administrador y custodio independiente; solo entonces ejecutar `authorize-account`.
3. Cerrar Fase 1.3 con padrón real autorizado y casos negativos coordinados.
4. Confirmar ACL/roles en el entorno autorizado antes de habilitar procesos web/CLI.

### P1 — Para iniciar el MVP técnico

5. Crear plan y tareas derivadas de la especificación aprobada.
6. Implementar la creación directa de exámenes y un banco privado alimentado solo por guardado optativo e individual; resolver A-06 antes de reactivar la compartición.
7. Implementar versión fija, cuadernillo/hojas y QR con identidad estable.
8. Definir contrato de captura móvil/carga web y outbox de recuperación.

### P2 — Para evaluación y resultados

9. Implementar servicio OMR separado y su protocolo de resultados/revisiones.
10. Implementar calificación automática/manual/mixta con evidencia y reglas versionadas.
11. Implementar confirmación, publicación y corrección puntual con auditoría.
12. Implementar informes internos y acceso restringido al docente responsable.

### P3 — Para aceptación operativa

13. Ejecutar piloto con corpus autorizado y métricas por equipo/formato.
14. Validar respaldos, restauración, retención y recuperación de envíos.
15. Registrar aceptación técnica e institucional por separado.

## 14. Plan priorizado hacia el MVP

| Prioridad | Trabajo | Dependencia | Criterio de salida |
|---|---|---|---|
| P0 | Aprobación institucional y política | Institución | Fichas aprobadas y spec actualizada. |
| P0 | Bootstrap custodial | Acta de designación | Cuenta activa, concesión y auditoría verificadas. |
| P0 | Cierre Cuaderno real | Token, vínculo y oferta autorizados | Padrón/idempotencia y negativos validados sin datos sensibles en logs. |
| P0 | Seguridad PostgreSQL operativa | Entorno autorizado | ACL verificadas y pruebas de denegación repetidas. |
| P1 | Plan/tasks del MVP | Spec aprobada | Plan y tareas trazables a FR. |
| P1 | Examen directo, preguntas nuevas y banco privado progresivo | Spec aprobada con FR-030 y A-06 resuelta | Banco vacío válido, guardado optativo, propiedad, versiones, instantáneas y auditoría. |
| P1 | Emisión y hojas | D-03 aprobado | QR estable, reimpresión y reposición probadas. |
| P2 | Captura y OMR | D-04/D-07/D-10 | Recuperación idempotente y resultados auditables. |
| P2 | Evaluación y nota oficial | D-05/D-06 | Concurrencia, regla versionada e historial. |
| P2 | Informes | D-08 | Solo docente responsable y sin exportación. |
| P3 | Piloto y aceptación | Todas las anteriores | Métricas aprobadas y acta de aceptación. |

## 15. Tabla de seguimiento

| ID | Elemento | Estado actual | Responsable | Próxima acción | Bloqueo |
|---|---|---|---|---|---|
| AUD-01 | Constitución/hash | Verificado | Tecnología | Conservar sin cambios | Ninguno |
| AUD-02 | Spec institucional | Borrador | Institución | Aprobar D-01 a D-10 | B-1 |
| AUD-03 | Arquitectura Fase 1 | Implementada | Tecnología | Mantener | Ninguno |
| AUD-04 | MVP completo | No implementado | Tecnología | Planificar tras aprobación | B-1 |
| AUD-05 | Acceso institucional | Implementado/probado | Tecnología | Operar solo con designación | B-2 |
| AUD-06 | `authorize-account` | Auditado, no ejecutado | Custodio | Ejecutar con acta | B-2 |
| AUD-07 | Cuaderno asignaciones | Validadas históricamente | Tecnología/Institución | Repetir en entorno autorizado | B-3 |
| AUD-08 | Cuaderno padrón real | Pendiente | Tecnología/Institución | Ensayo con vínculo verificado | B-3 |
| AUD-09 | PostgreSQL desechable | Verde | Tecnología | Repetir tras cambios | Ninguno |
| AUD-10 | PostgreSQL desarrollo | Activo, no intervenido | Custodio | Verificar ACL antes de uso | B-6 |
| AUD-11 | Pruebas SQLite/Pint | Verdes | Tecnología | Ampliar con nuevos módulos | Ninguno |
| AUD-12 | Piloto OMR | Sin ejecutar | Institución/Tecnología | Preparar corpus y métricas | B-5 |
| AUD-13 | Custodia/retención | Documentada, pendiente de aprobación | Institución | Aprobar política | B-6 |
| AUD-14 | Riesgo TOCTOU roles | Medio, mitigado por procedimiento | Tecnología | Guardia anti-concurrencia | Ninguno |

## 16. Plan por fases Fase 0–8

### Fase 0 — Gobernanza y autorización

**Objetivo:** convertir la spec en baseline aprobado y designar autoridades.  
**Entrada:** documentos actuales.  
**Tareas:** responder fichas A–F, aprobar D-01 a D-10, registrar aprobador/custodio/responsable de piloto, actualizar `spec.md`.  
**Salida:** spec aprobada, actas y políticas de escala/custodia/contrato.  
**Bloquea:** todas las fases posteriores con datos reales.

### Fase 1 — Consolidación de acceso e integración

**Objetivo:** cerrar la Fase 1 técnica y operativa.  
**Tareas:** bootstrap custodial autorizado, verificación de ACL, ensayo real de asignaciones/padrón/idempotencia/negativos, repetición de suite PostgreSQL si cambia algo.  
**Salida:** evidencia redaccionada y aceptación de Fase 1.3.  
**Dependencias:** Fase 0, token, vínculo y oferta autorizados.

### Fase 2 — Examen directo y banco privado progresivo

**Objetivo:** iniciar por la creación del examen; el banco privado crece solo si el docente guarda preguntas de forma individual.  
**Tareas:** modelos/migraciones, editor de preguntas nuevas, guardado optativo, propiedad, clasificación, búsqueda, retirada/archivo, instantáneas y auditoría. Sin publicación ni colecciones compartidas.  
**Salida:** examen creado con banco vacío, guardado confirmado y pruebas de propiedad e integridad histórica.  
**Dependencias:** spec aprobada con FR-030 y A-06 resuelta; no depende de una matriz de compartición.

### Fase 3 — Versión y emisión

**Objetivo:** exámenes reutilizables, variante fija, cuadernillos y hojas.  
**Tareas:** modelo de aplicación/versión/participación, generación PDF/QR, reimpresión y reposición atómica.  
**Salida:** emisión reproducible y pruebas de identidad/QR.  
**Dependencias:** D-03 y vínculo con padrón.

### Fase 4 — Captura y recuperación

**Objetivo:** Flutter/carga web en línea con reintento seguro.  
**Tareas:** contrato de envío, copia temporal protegida, outbox/estado remoto, purga y carga web.  
**Salida:** reenvío idempotente y evidencia preservada.  
**Dependencias:** D-07, F-03 y conectividad validada.

### Fase 5 — Servicio OMR

**Objetivo:** reconocimiento separado de la validación Laravel.  
**Tareas:** Python/FastAPI/OpenCV, plantillas, regiones, QR, puntuaciones crudas y derivación a revisión.  
**Salida:** resultados reproducibles por versión de plantilla/equipo.  
**Dependencias:** corpus autorizado y criterios del piloto.

### Fase 6 — Evaluación y nota oficial

**Objetivo:** calificación automática/manual/mixta, confirmación y publicación.  
**Tareas:** reglas versionadas, rúbricas, concurrencia, auditoría, corrección puntual.  
**Salida:** una nota oficial vigente por estudiante/aplicación, historial consultable.  
**Dependencias:** D-05 y D-06 aprobados.

### Fase 7 — Informes y operación

**Objetivo:** consulta interna y preparación de despliegue.  
**Tareas:** informes individuales/por sección/por pregunta, control de acceso, logs sin datos sensibles, respaldos y monitoreo.  
**Salida:** operación segura sin exportaciones ni portales externos.  
**Dependencias:** D-08, custodia y retención aprobadas.

### Fase 8 — Piloto y cierre MVP

**Objetivo:** demostrar capacidad técnica y aceptación institucional.  
**Tareas:** probar Letter/A4, equipos, capturas normales/difíciles, interrupciones, restauración y concurrencia; proponer umbrales; registrar aceptación.  
**Salida:** MVP listo para el ámbito aprobado o bloqueo explícito de funciones que no superen el piloto.  
**Dependencias:** Fases 0–7 y acta de aceptación.

## 17. Cierre

La auditoría confirma que **la Fase 1 está técnicamente bien construida y documentada**, con una corrección relevante ya integrada sobre el ciclo de vida de roles PostgreSQL. También confirma que **el MVP no puede declararse listo**: faltan decisiones institucionales, validación real de padrón y, sobre todo, la mayor parte de los módulos funcionales y del piloto OMR.

El trabajo puede continuar técnicamente en paralelo solo hasta el diseño y la implementación aislada con datos sintéticos. Cualquier uso con cuentas reales, vínculos docentes, padrones, calificaciones o ejecución de `exam-omr:authorize-account` depende de autorización institucional formal.

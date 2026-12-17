# Implementation Plan: EXM-01A · Borradores propios de exámenes

**Branch (Spec Kit)**: `001-gestion-examenes-omr` | **Date**: 2026-12-15 | **Spec**: [Especificación aprobada](spec.md)

**Input**: `specs/001-gestion-examenes-omr/spec.md`, escenario P1 «Docente autor prepara un examen reutilizable», exclusivamente su tramo de borrador. Contexto Git de preparación: `main`.

**Estado del plan técnico:** aprobado el 15/12/2026 por el solicitante para generar las tareas de EXM-01A. Evidencia: respuesta «Aprobar plan y continuar» en la revisión de este plan. No es una aprobación institucional adicional ni cierra GOV-01.

## Summary

Primer incremento funcional: crear y editar un examen propio para una asignatura y un curso, agregar preguntas directamente, revisar su orden, guardar y recuperar el conjunto con el banco vacío. El ítem pertenece solo al borrador. El flujo termina al volver a abrir el borrador; no hay emisión.

[GOV-01](../../docs/gov-01-aprobacion-institucional.md) permanece abierto. La aprobación institucional de la especificación y el [registro de proyecto](decisiones-pendientes.md) de A-06 y D-01 a D-10 son distintos. A-06 adopta DP-09 y difiere DP-05. El [plan del MVP, §1](../../docs/plan-implementacion-mvp.md) permite A aislado tras la aprobación de este plan, preparación de tareas y revisión de consistencia. Las autorizaciones y pruebas operativas se exigen en sus hitos, según la [auditoría](../../docs/auditoria-prerrequisitos-exm-01a.md), antes de acceder a datos reales, integrar, pilotar u operar.

### Criterios de este incremento

Estas etiquetas locales desglosan P1; no añaden requisitos a la especificación.

| Caso | Acción y resultado verificable | Trazabilidad |
|---|---|---|
| A1 | Docente de prueba elige curso y asignatura permitidos, crea un borrador y lo recupera desde su lista sin banco ni consultas externas. | DA-01, EVX-01, FR-007, FR-030 |
| A2 | Agrega dos preguntas, edita su contenido, invierte el orden y guarda. Al reabrir conserva campos, orden y propietario sin altas en banco ni emisión. | FR-004, FR-007, FR-030, BP-01, BP-10 |
| A3 | Rechazar contexto inválido, forma mal construida o ítem ajeno. Un error de escritura no deja cambios parciales. | EVX-01, RNF-001, principio III |
| A4 | Visitante, cuenta revocada, usuario sin vínculo, otro docente u otra institución no pueden leer ni modificar recursos ajenos. | FR-029, RNF-001, DA-01 |
| A5 | El editor muestra errores por campo, conserva la edición fallida y solo confirma un guardado correcto. El contrato web y la interfaz se prueban juntos. | EVX-01, RNF-002, RNF-004 |

Cobertura parcial: EXM-01B/BNK-02 validará claves, tipos, rúbricas y máximos; EXM-01C/BNK-01 ofrecerá «Guardar en mi banco», búsqueda y reutilización; EXM-01D/BNK-04 congelará instantáneas e historial. No son prerrequisitos de A. Se difieren adjuntos, emisión, plantillas, padrón, QR, móvil, OMR y notas. FR-002 y BNK-03 no pertenecen al MVP inicial.

## Technical Context

- **Language/Version:** PHP ^8.3, Laravel ^13, JavaScript, Vue 3.
- **Primary Dependencies:** Inertia.js y Vite 7; incorporación web mínima según [research.md](research.md). Laravel conserva reglas y autorización. Flutter consumirá REST; Python/FastAPI/OpenCV solo reconocerá documentos, sin acceso directo a PostgreSQL ni autoridad académica. No se invocan en A.
- **Storage:** PostgreSQL objetivo; SQLite `:memory:` para pruebas aisladas. Ninguna base persistente ni cambios en migraciones existentes.
- **Testing:** PHPUnit 12, contrato Inertia, Vitest y Vue Test Utils, Pint y compilación Vite. [Guía de validación](quickstart.md).
- **Target Platform / Project Type:** navegador en línea con Laravel, monolito modular. Sin dependencia de conectividad con Cuaderno de Notas.
- **Performance Goals:** guardar el conjunto en una transacción sin llamadas externas. No extrapolar objetivos de rendimiento de producción a este ensayo.
- **Constraints / Scale:** datos sintéticos, contextos de prueba autorizados, dos docentes y al menos dos ítems para verificar aislamiento y orden. Sin permisos reales ni servicios externos.

## Constitution Check

Control inicial previo a investigación y revisión posterior al diseño, [versión 1.0.0](../../.specify/memory/constitution.md):

| Principio | Entrada | Verificación del diseño |
|---|---|---|
| I–II | Responsabilidad única | Exámenes en Laravel; Vue/Inertia presenta; móvil y OMR no participan. |
| III | Integridad y recuperación | [Modelo](data-model.md): claves, transacción y recuperación documentada antes de aplicar cambios. |
| IV | Identidad y mínimo privilegio | Sesión, ámbito docente vigente, política por recurso y pruebas negativas; sin secretos ni QR. |
| V | Interfaz coordinada | [Contrato web](contracts/exam-drafts.md) con entradas, salidas, fallos y permisos. Sin cambios REST/OMR. |
| VI–VII | Convenciones y pruebas | PHPUnit, contrato, UI y calidad por separado. Exigir regresión para defectos reproducibles. |
| VIII–IX | Separar reconocimiento y nota | No hay documentos ni efectos académicos oficiales en A. |
| X | Especificación aprobada y criterios verificables | A1–A5 trazados. Antes de implementar: aprobar plan, preparar tareas y revisar consistencia. Actualizar artefactos antes de cambiar alcance, regla o contrato; al revisar, cotejar requisitos, implementación y pruebas. |

Sin excepciones constitucionales de diseño. Este control no acredita ejecución de pruebas ni autoriza uso real.

## Project Structure

### Documentation (this feature)

`specs/001-gestion-examenes-omr/`: `spec.md` → `plan.md` → fase 0 `research.md` → fase 1 `data-model.md`, `contracts/exam-drafts.md`, `quickstart.md` → fase 2 `tasks.md` mediante `speckit-tasks`.

### Source Code (repository root)

Rutas previstas, no creadas por la planificación:

```text
app/Modules/Exams/                 dominio, políticas y persistencia
app/Http/Controllers/              adaptador Inertia
app/Http/Requests/                 validación de entrada
database/migrations/               nuevas migraciones aditivas
routes/web.php                     rutas protegidas
resources/js/Pages/Exams/          lista y editor
resources/views/                   raíz de Inertia
tests/Unit/Exams/                  estructura y orden
tests/Feature/Exams/               persistencia, permisos y contrato
tests/Frontend/Exams/              interacción Vue
```

**Structure Decision:** seguir `app/Modules` y los controladores HTTP existentes; reutilizar InstitutionalAccess. El contexto académico simulado solo se enlaza en pruebas. No introducir un segundo sistema de cuentas ni un banco mínimo ficticio.

### Dependencias y riesgos

Primero aislamiento y soporte web; después modelo y autorización; finalmente flujo completo y pruebas. Si falta contexto autorizado, denegar en lugar de usar datos ficticios fuera de pruebas. Si la conexión efectiva no es efímera, abortar antes de preparar el esquema. La falta de adaptadores web se resuelve en las tareas de A, sin adelantar el panel completo. SQLite no acredita bloqueos ni privilegios de PostgreSQL.

# Decisión de diseño: examen primero y banco privado progresivo

**Fecha:** 2026-12-15  
**Estado:** Decisión de producto registrada por el propietario. No constituye una aprobación institucional ni modifica la decisión aprobada DP-05.  
**Alcance:** alcance inicial del MVP de `exam-omr`.  
**Decisión de referencia:** DP-09 en [decisiones pendientes](../specs/001-gestion-examenes-omr/decisiones-pendientes.md).  
**Resolución A-06:** Jheinel Brown, responsable del proyecto, registró el 15/12/2026 la adopción de DP-09 para el MVP y el aplazamiento de DP-05. Ver [GOV-01](gov-01-aprobacion-institucional.md).

## 1. Problema

El diseño anterior describía un flujo en el que el docente debía construir primero un banco de preguntas y después elegir de él para crear un examen. FR-001 a FR-009 y BNK-01 a BNK-05 trataban la existencia previa del banco como acceso natural a la elaboración de exámenes. Además, DP-05, FR-002, BP-02 a BP-05 y las fichas B-01 a B-03 daban por incluida una compartición institucional que depende de permisos, publicación, retirada, administración y custodia aún no aprobados.

Ese enfoque tiene tres inconvenientes para el MVP:

1. Retrasa la creación del examen hasta que exista un banco suficiente.
2. Favorece el guardado masivo de preguntas que el docente quizá no quiere conservar.
3. Introduce un banco institucional condicionado por decisiones que siguen pendientes.

## 2. Decisión

1. El profesor **crea el examen directamente**, indicando asignatura y curso, sin necesitar preguntas guardadas previamente.
2. Durante la elaboración del examen puede **agregar preguntas nuevas** o **recuperar preguntas de su propio banco privado**.
3. Cada pregunta nueva ofrece la opción **«Guardar en mi banco»**, desactivada por defecto. El guardado es **opcional, individual y explícito**; no existe guardado automático masivo.
4. El guardado solo ocurre tras acción explícita del profesor. El sistema solicita confirmación cuando corresponda, procesa la operación de forma idempotente y muestra confirmación visible del resultado. Si falla, informa el error sin afirmar que la pregunta fue guardada. Si no se activa, la pregunta pertenece **solo al examen**; si se activa y se confirma correctamente, se crea una pregunta privada con el profesor como propietario y autor inicial.
5. El banco es **privado por profesor**. Solo su propietario puede buscarlo, filtrarlo, consultarlo, editarlo, retirarlo, archivarlo y reutilizarlo. Otro docente no accede aunque conozca una referencia directa o un adjunto.
6. La compartición institucional, las colecciones compartidas y la reutilización entre docentes **quedan fuera del alcance inicial**. DP-05 se conserva como antecedente y eventual fase posterior; reactivarlo exige una nueva decisión de alcance.
7. Toda pregunta incorporada al examen, estuviera o no guardada, conserva una **instantánea inmutable** de enunciado, opciones, respuesta correcta, tipo, puntuación, configuración de evaluación, rúbrica o criterios, adjuntos necesarios y procedencia protegida cuando exista.
8. Editar, retirar o archivar una pregunta guardada crea o conserva revisiones e historial, pero **no altera exámenes anteriores** ni sus referencias históricas.
9. La interfaz permite agregar, seleccionar, activar o desactivar el guardado, mostrar el estado «guardada», buscar y filtrar, evitar duplicados y mostrar confirmación visible del resultado. La acción de guardar la realiza el profesor; la confirmación visible es la respuesta del sistema tras procesar la operación.

## 3. Justificación

- El valor inmediato del MVP es preparar, emitir y calificar exámenes; el banco es una herramienta de reutilización, no un prerrequisito.
- Guardar solo lo que el docente elige reduce datos innecesarios y evita tratar cada pregunta de un borrador como contenido reutilizable.
- La propiedad por profesor permite construir el banco sin esperar una matriz institucional de publicación ni designar administradores de colecciones.
- La instantánea separa la edición futura de la fuente de la reproducibilidad del examen ya emitido.
- FR-030 hace explícito el nuevo flujo sin borrar la trazabilidad de FR-001, FR-004, FR-007 y FR-009.

## 4. Flujo previsto

1. El profesor abre un examen nuevo y define asignatura y curso.
2. El examen queda como borrador aunque su banco esté vacío.
3. El profesor agrega una pregunta nueva: enunciado, tipo, opciones o criterios, clave, clasificación, dificultad opcional, puntos sugeridos, explicación opcional y adjuntos cuando correspondan.
4. El editor muestra «Guardar en mi banco» desactivado por defecto. Si el profesor la activa explícitamente, el sistema solicita confirmación cuando corresponda y procesa el guardado; solo tras éxito muestra confirmación visible y crea la pregunta privada con su revisión inicial. Si falla, muestra error y no afirma guardado. Si no se activa, la pregunta solo pertenece al examen.
5. Para reutilizar contenido, el profesor abre el panel de su banco, busca y filtra por asignatura, curso, unidad o tema, tipo y dificultad.
6. Al seleccionar una pregunta guardada, el examen toma una instantánea de la revisión elegida; no se crea otra pregunta en el banco.
7. El profesor fija orden, puntuación y reglas de evaluación por pregunta. Esa configuración queda congelada en la versión del examen.
8. Si el profesor marca de nuevo una pregunta ya guardada, la operación es idempotente: la interfaz la muestra como guardada y no crea un duplicado. No se confunde la acción del usuario con la confirmación visible del sistema.
9. Tras emitir, las ediciones, retiradas o archivos posteriores de la fuente no cambian la instantánea ni los adjuntos necesarios para reproducir el examen.
10. Solo el propietario puede usar sus preguntas guardadas en exámenes futuros; los demás docentes no pueden consultarlas ni incorporarlas.

## 5. Reglas de diseño

### 5.1 Creación y guardado

- Banco vacío es un estado válido.
- La opción de guardado está desactivada por defecto y se aplica por pregunta.
- El guardado requiere acción explícita del profesor; el sistema puede solicitar confirmación cuando corresponda.
- El sistema procesa el guardado de forma idempotente y muestra confirmación visible de éxito o error.
- Si falla, la interfaz no afirma que la pregunta fue guardada.
- Guardar una pregunta no modifica la instantánea tomada por el examen.
- Marcar repetidamente una pregunta ya guardada es idempotente.
- Una coincidencia de enunciado no fusiona preguntas ni autorías.

### 5.2 Propiedad y privacidad

- Toda pregunta guardada registra `owner_user_id` y autor inicial.
- La autorización se resuelve siempre por propiedad del recurso.
- No se conceden derechos adicionales por pertenencia a agrupaciones ni por poseer una URL o referencia directa.
- La desvinculación o revocación impide al docente consultar y reutilizar su banco; los exámenes emitidos conservan sus instantáneas.

### 5.3 Clasificación

Toda pregunta guardada debe registrar:

- asignatura;
- curso;
- unidad o tema;
- tipo de pregunta;
- dificultad opcional.

La búsqueda y los filtros funcionan sobre esos datos. La corrección de unidad o tema genera una revisión. Cambiar asignatura o curso después de guardar o incorporar la pregunta por primera vez exige una nueva pregunta con procedencia.

### 5.4 Instantánea e integridad histórica

**Contrato conceptual mínimo compartido (EXM/BNK):** la instantánea conserva enunciado, tipo, opciones o estructura de respuesta, respuestas correctas o clave esperada, puntuación asignada, configuración de evaluación, rúbrica y criterios, adjuntos necesarios, e identificación de origen y revisión cuando corresponda.

EXM y BNK no deben definir modelos de instantánea paralelos: EXM consume este contrato al incorporar/fijar una pregunta; BNK lo usa al versionar preguntas guardadas. El **mínimo para comenzar EXM-01D/EXM-04** es capturar y congelar estos campos. El **ciclo completo de BNK-04** agrega revisiones sucesivas, reclasificación, retiro/archivo y auditoría.

La fuente puede evolucionar; la instantánea no. El borrado físico de adjuntos referenciados por una versión emitida debe impedirse hasta que no exista esa referencia.

### 5.5 Ciclo de vida y auditoría

- Editar una pregunta guardada crea una revisión nueva y conserva la anterior.
- Retirar impide incorporarla en exámenes nuevos.
- Archivar es eliminación lógica y la retira de selecciones activas.
- Retirada y archivo no eliminan historia, autoría, revisiones ni instantáneas usadas.
- Se registran actor, fecha, operación, recurso y cambios relevantes, incluidos guardado, edición, reclasificación, retirada y archivo.
- Una edición obsoleta exige revisar la versión vigente antes de guardar.

### 5.6 Interfaz

El editor debe permitir con pocas acciones: agregar una pregunta nueva, abrir el banco privado, buscar y filtrar, seleccionar una pregunta guardada, activar o desactivar «Guardar en mi banco», ver cuáles ya están guardadas y recibir confirmación visible del resultado del guardado. No se muestra ninguna operación de publicación, colección compartida o reutilización por otro docente.

### 5.7 Separación de responsabilidades

- **Editor/flujo de examen (EXM):** crea borradores y preguntas nuevas, valida mediante el servicio compartido y puede funcionar sin preguntas guardadas.
- **Reglas de dominio (BNK-02):** valida tipo, respuesta, clave, rúbrica, criterios y puntuación; no se duplica en EXM.
- **Persistencia de banco privado (BNK-01/BNK-04):** guarda, versiona y controla propiedad solo cuando el profesor lo solicita.

## 6. Impacto documental y funcional

| Ámbito | Cambio |
|---|---|
| `spec.md` | D-02 y BP-01 a BP-10 pasan a describir banco privado progresivo; FR-001, FR-003, FR-004, FR-007 y FR-009 se ajustan; FR-002 queda marcado como fuera de alcance; se añade FR-030; P1 y EVX-01 reflejan el nuevo flujo. |
| `decisiones-pendientes.md` | Se registra DP-09 y la resolución A-06 sin borrar DP-05. |
| `architecture.md` | El módulo Banco pasa a ser privado; el modelo incorpora procedencia opcional de `ITEM_SNAPSHOT` y elimina la compartición del alcance inicial. |
| `cierre-mvp.md` | El examen directo y el banco privado son incluidos y necesarios; el banco compartido queda fuera del alcance inicial. |
| `revision-aprobacion-institucional.md` | Las fichas B-01 a B-03 conservan las respuestas originales y añaden la dirección de producto vigente con A-06 resuelta por el responsable del proyecto. |
| `checklists/requirements.md` | La cuenta de requisitos pasa a 30 y se añade la validación de A-06. |
| `docs/auditoria-tecnica-integral-mvp.md` | Las recomendaciones y fases quedan alineadas con examen-first y banco privado progresivo. |
| `docs/plan-implementacion-mvp.md` | EXM-01 se descompone en EXM-01A-D; GOV-01 incluye D-01 a D-10 y A-06; BNK-02 se define como validación compartida; BNK-01 como guardado optativo/idempotente; BNK-04 como ciclo completo de instantáneas; BNK-03 queda fuera del alcance. |

### Requisitos y tareas afectados

- **Nuevo:** FR-030 y BP-10.
- **Modificados:** FR-001, FR-002, FR-003, FR-004, FR-007, FR-009 y BP-01, BP-03 a BP-09; escenarios P1 y EVX-01.
- **Tareas modificadas:** GOV-01, BNK-01, BNK-02, BNK-04, BNK-05 y EXM-01 (descompuesto en EXM-01A-D); dependencias y orden de las primeras cinco tareas.
- **Tarea fuera de alcance inicial:** BNK-03.
- **Registro GOV-01:** A-06 y D-01 a D-10 están documentadas. FR-002 y BNK-03 siguen excluidas del MVP inicial.

## 7. Riesgos

| Riesgo | Mitigación documentada |
|---|---|
| El banco vuelva a tratarse como etapa previa o se guarden todas las preguntas | FR-030 exige opción desactivada por defecto, acción explícita, confirmación visible del resultado e idempotencia; las pruebas cubren banco vacío, pregunta no guardada y fallo sin afirmar guardado. |
| Pérdida de reproducibilidad por editar o retirar la fuente | Instantánea inmutable, revisiones, retención de adjuntos referenciados y pruebas de examen anterior. |
| Exposición entre docentes | Autorización por `owner_user_id`, denegación por referencia directa y ausencia de operaciones de compartición. |
| Duplicados por reintentos | Identidad estable de la pregunta guardada e idempotencia del guardado y de la incorporación. |
| Contradicción normativa con DP-05 | A-06 queda explícita; no se inventa aprobación institucional ni se implementa la compartición. |
| Custodia y retención del banco privado sin definir | Registradas como pendientes; no bloquean pruebas con datos sintéticos, pero sí el uso con datos reales. |

## 8. Decisiones pendientes

1. Si se propone una fase posterior de compartición, definir su alcance, permisos y responsables antes de reactivar FR-002 o BNK-03.
2. Definir custodia, retención y responsable del banco privado cuando el docente pierde acceso.
3. Validar con datos sintéticos el banco vacío, el guardado individual y confirmado, la búsqueda, los filtros, la idempotencia y la conservación de la instantánea.

## 9. Límite de esta actualización

Este cambio es documental y de diseño. No modifica la Constitución, no aprueba la especificación, no ejecuta migraciones, no crea cuentas ni permisos, no altera base de datos o `.env` y no programa funcionalidad. Las tareas del plan siguen preparatorias hasta completar la compuerta GOV-01.

# EXM-01A · Modelo del borrador

| Entidad | Datos y relaciones | Invariantes |
|---|---|---|
| Contexto docente | Usuario, institución y vínculo local vigentes; pares de referencias curso/asignatura autorizados por el servidor. | Reutilizar identidad existente. Simular pares en pruebas, sin padrón ni catálogo institucional nuevo. |
| Borrador | ID, institución, propietario, referencia de curso y asignatura, instrucciones, fecha y duración informativas opcionales, marcas de creación y edición. | Propietario e institución derivados de sesión y contexto, nunca del formulario. Un profesor puede tener varios borradores. |
| Ítem editable | ID, referencia obligatoria al borrador, posición, enunciado, tipo, dificultad, opciones, clave o respuesta esperada, criterios, puntuación sugerida y configurada, configuración y explicación opcional. | Solo un borrador por ítem; posición única por borrador. Sin ID de banco, revisión, instantánea ni expediente. |

## Diccionario para implementación

### Persistencia y recuperación T013

`exam_drafts` referencia usuario e institución y almacena la cabecera. `draft_items` conserva identidad y posición única por borrador; `content` es el objeto JSON de campos editables sin ID ni posición. `exam_draft_events` registra solo borrador, actor, operación y fecha. Las claves externas restringen eliminaciones. Al reordenar se desplazan las posiciones previas fuera del rango final dentro de la misma transacción. Si falla cualquier paso, se revierte también el evento. La reversión del esquema se permite solo con tablas vacías; en pruebas se descarta la conexión en memoria. No aplicar esta migración en entornos persistentes durante EXM-01A.

- `Context.actor`, `Context.institution`, `Context.link`: identidad, institución y vínculo local verificados y vigentes. `Context.pairs`: pares autorizados para ese ámbito.
- `Draft.id`, `Draft.owner`, `Draft.institution`: identidad generada y referencias obligatorias del servidor. `Draft.course`, `Draft.subject`: par obligatorio de `Context.pairs`.
- `Draft.instructions`, `Draft.date`, `Draft.duration`: texto, fecha y duración numérica opcionales. `Draft.createdAt`, `Draft.updatedAt`: marcas gestionadas por Laravel. `Draft.items`: lista ordenada, admite cero elementos.
- `Item.id`: generado al crear y estable al editar. `Item.draft`: referencia obligatoria al único padre. `Item.position`: consecutiva, única dentro del padre. `Item.prompt`, `Item.type`: texto no vacío.
- `Item.difficulty`, `Item.explanation`: texto opcional. `Item.options`, `Item.criteria`: listas opcionales de textos. `Item.answer`: texto o lista opcional. `Item.suggestedPoints`, `Item.points`: numéricos opcionales. `Item.settings`: objeto opcional.

**Ciclo:** inexistente → borrador guardado → borrador editado. Admitir cabecera sin preguntas y contenido aún incompleto para evaluación. Al incorporar una pregunta exigir enunciado y tipo; los campos específicos pueden quedar sin configurar. Validar estructura de listas, referencias y valores numéricos presentes; no evaluar corrección de claves, reglas de tipo ni suma de puntos. No hay transición a emitido.

**Escritura:** Laravel revalida permisos y referencias en la transacción. Conserva identidad de los ítems existentes, asigna ID a nuevos y deriva posiciones consecutivas del orden enviado sin colisiones temporales. Rechaza IDs repetidos, ajenos o ausentes respecto del conjunto previo; no hay borrado implícito. Registrar actor, operación, recurso y fecha sin volcar claves o contenido en logs. Un fallo revierte la operación completa.

**Recuperación:** diseñar migraciones nuevas sin alterar datos existentes, con claves externas y unicidad de posición. Documentar recuperación de fallos y conservación de borradores antes de aplicar: revertir la transacción fallida; en ensayo, desechar únicamente la base efímera y reconstruir con fixtures. No eliminar tablas con datos existentes como recuperación automática. Una futura aplicación persistente requiere respaldo y restauración verificada por separado.

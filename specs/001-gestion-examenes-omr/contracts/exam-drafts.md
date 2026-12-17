# EXM-01A · Contrato web Laravel–Inertia–Vue

Propuesta interna coordinada con `resources/js/Pages/Exams/`. Sesión web, `auth`, `RequireInstitutionalAccess`, vínculo docente vigente, permiso por operación e institución y propiedad del borrador. CSRF en escrituras. Sin API pública, llamadas a Cuaderno ni exponer rutas de ensayo con datos ficticios fuera de pruebas.

| Solicitud | Entrada | Resultado |
|---|---|---|
| `GET /exams/drafts` | Sesión | `Exams/Index`, prop `drafts` con resúmenes propios: id, curso, asignatura, última edición. |
| `GET /exams/drafts/create` | Sesión | `Exams/Edit`, `draft: null`, `contexts` con pares autorizados y etiquetas. |
| `POST /exams/drafts` | Formulario nuevo | Guardar y redirigir a la edición propia. |
| `GET /exams/drafts/{draft}/edit` | Identidad del borrador | `Exams/Edit`, `contexts` y `draft` con ID y formulario persistido en orden. |
| `PUT /exams/drafts/{draft}` | Formulario completo | Actualizar atómicamente y redirigir a edición mediante 303. |

**Formulario:** `course`, `subject` (referencias del mismo par permitido), `instructions`, `date`, `duration` opcionales, `items` lista ordenada, inicialmente vacía. Cada ítem incluye `id` solo si ya existe, `prompt` y `type` no vacíos. Campos opcionales: `difficulty`, `options` (lista de textos), `answer` (texto o lista), `criteria` (lista de textos), `suggestedPoints`, `points` (numéricos), `settings` (objeto de configuración), `explanation`. No aceptar campos de propiedad, estado, banco ni puntuación oficial. Aplicar las [reglas del modelo](../data-model.md).

**Fallos:** visitante → redirección al login; falta de acceso o contexto docente → 403; borrador inexistente o fuera del ámbito → 404 sin revelar contenido. Entrada inválida → redirección con errores Inertia por campo, por ejemplo `items.0.prompt`; conservar edición local. Fallo transaccional → error genérico sin éxito ni datos parciales. Solo tras persistir mostrar confirmación de borrador. Un reenvío de edición no debe crear otro examen.

**Interfaz:** lista vacía válida, acción crear, selección del contexto, edición de campos y preguntas, agregar, mover, revisar, guardar y reabrir. Sin controles de publicación, banco ni emisión. Verificar componentes, props, errores y reordenación al cambiar cualquiera de los dos consumidores.

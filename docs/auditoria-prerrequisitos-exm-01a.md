# Auditoría de prerrequisitos de EXM-01A — GOV-01

**Fecha:** 15/12/2026 · **Método:** revisión documental y estática del repositorio.

**Dictamen:** puede comenzar la preparación de EXM-01A. El borrador es técnicamente viable con datos sintéticos, pero **todavía no corresponde iniciar la programación**. Faltan el plan y las tareas de Spec Kit y debe aclararse la condición de entrada del plan vigente. Ninguna de las validaciones operativas de D-01 a D-10 es, por sí misma, una dependencia técnica del borrador.

## 1. Estado de GOV-01

- Federico Esteve, Encargado de TI, comunicó la aprobación de la especificación completa. No concedió con ello accesos, permisos ni autorización de infraestructura.
- Jheinel Brown registró D-01 a D-10 y resolvió A-06 como responsable del proyecto: DP-09 rige el MVP, DP-05 se difiere y FR-002/BNK-03 quedan fuera. No hace falta repetir esa elección ni presentar las definiciones como aprobaciones institucionales individuales.
- **GOV-01 sigue abierto.** Faltan validaciones y evidencias específicas. El [registro GOV-01, §§ 1–4](gov-01-aprobacion-institucional.md), las [decisiones, líneas 55–84](../specs/001-gestion-examenes-omr/decisiones-pendientes.md) y la [lista de calidad, líneas 10–23 y 41–43](../specs/001-gestion-examenes-omr/checklists/requirements.md) distinguen registro de aceptación. El diagnóstico previo de la [auditoría técnica](auditoria-tecnica-integral-mvp.md) se interpreta con su nota posterior de la línea 9.

## 2. Clasificación de pendientes

Cada fila identifica el primer hito que requiere esa evidencia. Cuando una decisión abarca diseño, ensayo y aceptación, se clasifican por separado. La clasificación es una recomendación técnica; no modifica el orden aprobado ni los estados del registro.

| Categoría | Pendiente y referencia | Justificación y evidencia exigible |
|---|---|---|
| 1 · Inicio | Plan y tareas de Spec Kit (principio X) | Preparar `plan.md` y `tasks.md` con alcance, dependencias y pruebas de EXM-01A. El plan preparatorio no sustituye estos artefactos. |
| 1 · Inicio | Condición de entrada GOV-01 → EXM-01A (plan §§ 1, 6, 7, 8 y 14) | Aclarar formalmente si se admite el incremento aislado con GOV-01 abierto. Mientras siga vigente «tras GOV-01», no presumir la excepción. |
| 1 · Inicio | Aislamiento de la ejecución | Antes de cualquier prueba con escritura, comprobar entorno de pruebas, conexión efímera y ausencia de servicios externos reales. Hay configuración de soporte; no se verificó en ejecución. |
| 2 · Incremento | EXM-01A · FR-007, FR-030, EVX-01 | Demostrar persistencia, orden, propiedad y cero altas en el banco. Capturar datos de preguntas no equivale a validar toda la evaluación. |
| 2 · Incremento | D-02 · EXM-01B/C/D | Probar reglas por tipo, guardado individual idempotente, autorización de adjuntos e historial inmutable en sus respectivos incrementos. No exigirlos para guardar el primer borrador. |
| 2 · Incremento | D-01/D-03 · EXM-03/04 y hojas | Simular asignación revocada, curso o asignatura incompatibles, versión, QR y reposición. El padrón interviene al aplicar o emitir, no al redactar. |
| 2 · Incremento | D-04/D-10 · SH-01 y OMR-01 | Probar plantilla versionada, geometría, contrato, correlación por intento y rechazo de datos incompatibles con hojas ficticias. Separar lectura dudosa de captura inutilizable. |
| 2 · Incremento | D-05/D-06 · excepciones, evaluación y expediente | Con reglas `TEST`, probar bloqueo sin autoridad, ausencia sin cero automático, avance consecutivo, cálculo, corrección 60→70 con historial y una revisión vigente por estudiante y aplicación. No fijar valores oficiales. |
| 2 · Incremento | D-07/D-09 · captura y recuperación | Probar reintentos, no duplicación, preservación de originales ante caída OMR y recuperación de envíos iniciados en línea. Definir duración, claves, reinicio, estado incierto y purga segura de copias temporales antes de completar el flujo móvil. |
| 2 · Incremento | D-08 · informes | Probar visibilidad solo para el docente autorizado, denominadores y ausencia de exportación o escritura automática en Cuaderno. |
| 3 · Integración real | D-01 · Cuaderno de Notas, GOV-02 y fase 1.3 | Antes de conectar: autorización de solo lectura, responsables, cuenta y vínculo verificados, permisos mínimos y contingencia. En el ensayo autorizado verificar IDs, filtros, paginación, matrícula y asignaciones antes de emitir. |
| 3 · Integración real | D-02/D-05/D-08 · custodia y retención | Antes de incorporar información real, documentar responsable, plazos, acceso, desvinculación y conservación de preguntas, adjuntos, originales, revisiones e informes. El banco vacío no requiere custodiar expedientes reales. |
| 3 · Integración real | D-09 · entorno para datos reales | Autorizar alojamiento, residencia, presupuesto, acceso y almacenamiento privado; comprobar separación de privilegios y protección de evidencias antes de transferir datos. No se necesita infraestructura productiva para probar borradores. |
| 4 · Piloto | D-03/D-04 · aplicación y plantilla | Preparar formatos candidatos Letter/A4, perfiles versionados, equipos, procedimiento de cotejo y reposición. Para ensayos multisección, validar equivalencia y alcance de aplicación antes de agrupar ofertas reales. |
| 4 · Piloto | D-07/D-09 · conectividad y recuperación | Identificar dispositivos y redes permitidos, entorno, responsables y escenarios reproducibles de interrupción, reenvío y restauración. Las mediciones de campo se obtienen durante el piloto. |
| 4 · Piloto | D-04/D-10 · diseño del ensayo OMR | Aprobar uso de muestras, preparar corpus anotado, métricas separadas de lectura y atribución, protocolos de revisión humana y responsables de aceptación. No exigir resultados antes de medir. |
| 5 · Producción | D-03/D-05/D-06 · autoridad y expediente | Antes de cualquier oficialización real, incluso anticipada, aprobar unidad de confirmación/publicación, escala, conversión, redondeo, participación, correcciones, plazos y conciliación. Designar autoridades y evidencia admisible para excepciones; sin ellas bloquear el caso afectado. |
| 5 · Producción | D-08 · informes reales | Antes de exponer resultados, validar campos, grupos pequeños, comparabilidad y permisos efectivos. Aplicar la custodia ya exigida al incorporar datos. |
| 5 · Producción | D-04/D-10 · calidad y aceptación OMR | Con resultados del piloto, validar papel, perfiles, tolerancias, umbrales, errores de identidad, carga de revisión y desempeño. Registrar aceptación técnica y decisión académica y operativa por separado. |
| 5 · Producción | D-07/D-09 · continuidad | Acreditar conectividad efectiva, capacidad, disponibilidad, monitorización, restauración coordinada de base y objetos y cumplimiento de objetivos de recuperación medidos. |

## 3. Bloqueos reales de inicio

El [principio X, líneas 115–122](../.specify/memory/constitution.md) exige especificación aprobada con criterios verificables y preparación previa del plan y las tareas de Spec Kit. La especificación y los criterios del borrador existen; en `specs/001-gestion-examenes-omr/` no se encontraron `plan.md` ni `tasks.md`. El [plan preparatorio](plan-implementacion-mvp.md) reconoce su límite en la línea 13. El registro de decisiones indica la secuencia de planificación, aprobación del plan, generación de tareas y análisis de consistencia.

El mismo plan permite implementación sintética tras aprobar la especificación (líneas 15–16, 84 y 252–268), pero mantiene GOV-01 abierto y sitúa EXM-01A después de él (líneas 110–111, 144 y 372–373). Exigir el piloto completo para empezar produciría una dependencia circular: el piloto necesita captura y reconocimiento implementados.

**Recomendación de planificación:** documentar y validar una condición de entrada específica para EXM-01A: especificación aprobada, decisiones registradas, artefactos Spec Kit preparados, criterios verificables y aislamiento comprobable. Mantener las validaciones restantes asociadas a sus hitos, sin cerrar GOV-01 por inferencia. Si no se formaliza esta separación, rige la secuencia actual.

## 4. Límites funcionales

La [especificación](../specs/001-gestion-examenes-omr/spec.md) (EVX-01, FR-007 y FR-030), la [arquitectura](../specs/001-gestion-examenes-omr/architecture.md) (módulos Banco privado y Exámenes y emisión, líneas 136–137) y el plan (líneas 176–180) permiten separar:

| Incremento | Entrega verificable |
|---|---|
| EXM-01A · Base | Crear, editar, ordenar, guardar y recuperar un borrador propio con curso, asignatura y preguntas nuevas, sin banco previo. Capturar enunciado, tipo, opciones o criterios, clave o respuesta esperada, puntos y configuración. Sin emisión. |
| EXM-01B · BNK-02 | Aplicar reglas compartidas de tipo, respuesta, puntuación, máximos y rúbricas. No duplicarlas en el editor. |
| EXM-01C · BNK-01 | Búsqueda y reutilización privada; opción individual desactivada por defecto, guardado idempotente con revisión inicial y resultado visible. |
| EXM-01D · BNK-04 | Congelar la instantánea independiente, con origen opcional, y preservar historial y adjuntos aunque cambie la fuente. |

El borrador debe admitir preguntas sin referencia al banco. Completar A no acredita B–D, EXM-01 completo, versión emitida ni calificación.

## 5. Comprobaciones sintéticas propuestas

**Viabilidad estática.** [phpunit.xml](../phpunit.xml) fuerza SQLite `:memory:` y `DB_URL` vacío (líneas 23–25). [AcademicIntegrationTest.php](../tests/Feature/AcademicIntegrationTest.php) muestra usuarios de prueba, `actingAs`, simulación HTTP y bloqueo de solicitudes imprevistas. La auditoría técnica (líneas 113, 318 y 580) distingue pruebas aisladas de garantías de PostgreSQL. Son antecedentes, no resultados de EXM-01A.

| Prueba futura | Resultado esperado |
|---|---|
| Unitaria: construir y reordenar dos preguntas sintéticas de un borrador | Se conservan datos y orden sin ID de banco, padrón, estudiante ni documento. |
| Funcional: docente de prueba, curso y asignatura ficticios, banco vacío | Guardar, recargar en otra petición y editar conserva el borrador. Cero escrituras en el banco, incluso al repetir el guardado. |
| Funcional negativa: segundo usuario de prueba y visitante | No pueden leer ni alterar el borrador por referencia directa. Probar autorización con identidades simuladas, sin concesiones institucionales reales. |
| Independencia: bloquear tráfico externo, usar contexto académico simulado | El flujo local no llama a Cuaderno, OMR ni servicios de emisión. No requiere originales, QR ni archivos reales. |
| Persistencia aislada | Verificar la conexión efectiva antes de escribir y abortar si apunta a desarrollo. Si se necesitan garantías específicas de PostgreSQL, usar un clúster desechable independiente. |

La configuración actual solo descubre `tests/Feature` (líneas 6–10 de `phpunit.xml`). Al preparar las tareas, prever la ejecución explícita de las pruebas unitarias o su inclusión en la suite; comprobar que ambas clases de pruebas se ejecuten. No se ejecutaron pruebas, migraciones ni operaciones de base de datos en esta auditoría.

## 6. Paso a los hitos posteriores

- **Integración real:** exigir categoría 3 y las autorizaciones de GOV-01/GOV-02 y fase 1.3 previstas para `0.3.0`. Distinguir permiso previo de conexión de la evidencia que solo se obtiene en la prueba de integración.
- **Piloto:** exigir categoría 4 y contratos probados. Un ensayo sintético no habilita expedientes reales. Si se usan muestras reales, aplicar primero las condiciones de acceso y custodia de categoría 3, aunque el piloto anteceda a la integración con Cuaderno.
- **Producción:** exigir categoría 5, evidencias de las fases aplicables y aceptación institucional de uso real. No trasladar políticas `TEST` al expediente oficial.

## 7. Recomendación final

**Preparar EXM-01A ahora; programar cuando se satisfaga la categoría 1.** No es necesario poblar un banco, disponer de credenciales reales, elegir una escala oficial ni presentar resultados OMR para desarrollar el borrador aislado. El siguiente paso es formalizar el alcance de inicio en la planificación de Spec Kit y resolver la discrepancia del plan. Esta auditoría no autoriza la implementación ni declara cerrada ninguna validación pendiente.

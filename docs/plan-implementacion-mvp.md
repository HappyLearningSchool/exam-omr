# Plan de implementación funcional del MVP de exam-omr

**Fecha:** 2026-12-15  
**Punto de partida:** `docs/auditoria-tecnica-integral-mvp.md`  
**Fuentes de autoridad:** Constitución v1.0.0, `spec.md`, `decisiones-pendientes.md`, `architecture.md`, `cierre-mvp.md` y `revision-aprobacion-institucional.md`  
**Estado:** plan preparatorio. No se ha programado ni ejecutado ninguna tarea de este documento.  
**Actualización funcional:** 2026-12-15. La creación de exámenes pasa a ser el punto de entrada; el banco privado se alimenta solo cuando el docente marca «Guardar en mi banco». La compartición institucional queda fuera del alcance inicial. Ver `docs/decision-diseno-banco-preguntas.md` y resolución A-06.  
**Registro GOV-01:** 2026-12-15. Federico Esteve (Encargado de TI) comunicó la aprobación institucional de la especificación completa de exam-omr (`spec.md` y documentos relacionados). Esta aprobación no resuelve individualmente D-01 a D-10 ni A-06, ni autoriza operaciones administrativas, creación de cuentas, permisos o cambios de infraestructura. Ver `docs/gov-01-aprobacion-institucional.md`.  
**Prioridad funcional acordada para este plan:** creación de exámenes con preguntas nuevas → guardado opcional en banco privado → generación de hojas personalizadas.

## 1. Objeto y límite del plan

Este documento convierte el inventario de brechas de la auditoría en un plan ordenado de implementación. No sustituye formalmente el artefacto `plan.md` de Spec Kit ni la aprobación de la especificación. La Constitución, principio X, exige que cada funcionalidad nazca de una especificación aprobada; por tanto:

- **Antes de la aprobación formal:** pueden realizarse análisis, diseño, contratos, estimaciones y preparación de datos sintéticos.
- **EXM-01A aislado:** la especificación completa está aprobada, A-06 está resuelta por el responsable del proyecto y D-01 a D-10 están documentadas según su estado en [GOV-01](gov-01-aprobacion-institucional.md). Con [plan de Spec Kit](../specs/001-gestion-examenes-omr/plan.md) aprobado, tareas preparadas y consistencia verificada, puede comenzar el incremento con usuarios de prueba, datos sintéticos y persistencia aislada. Verificar el aislamiento antes de escribir. No requiere cerrar GOV-01, poblar el banco ni conectar Cuaderno.
- **Con datos reales:** solo se avanza cuando existan las decisiones institucionales y las designaciones correspondientes.

No se modifican la constitución, la arquitectura aprobada, las decisiones ya aprobadas, el código, las migraciones, `.env`, la base de datos ni los permisos.

## 2. Decisiones ya aprobadas que se respetan

| Referencia | Decisión vigente | Consecuencia para este plan |
|---|---|---|
| DA-01 | El docente controla sus propias evaluaciones: crea, configura, administra, emite, recibe, revisa, evalúa, corrige dentro de reglas, consulta, confirma, cierra y publica. | La autonomía ordinaria se implementa en Laravel; no se introduce aprobación administrativa para operaciones ordinarias. |
| DA-02 | La gestión académica completa permanece fuera del MVP. | No se crean módulos de administración académica institucional. Cuaderno sigue siendo la fuente. |
| DA-03 | Se conservan las garantías de integridad ID-01 a ID-10. | Emisión, reposición, evidencia, bloqueos y nota oficial se diseñan con esas reglas. |
| DA-04 | El profesor confirma y publica sin aprobación administrativa obligatoria; las correcciones conservan historial y unicidad oficial. | No se añaden flujos de aprobación externa para la operación ordinaria. |
| DP-01 | Cuaderno de Notas es fuente académica de solo lectura; notas definitivas transcritas manualmente. | El adaptador sigue siendo solo lectura; no se implementa escritura de notas en Cuaderno. |
| DP-02 | MVP exclusivamente en línea con recuperación de envíos iniciados en línea. | No se implementan colas locales autónomas, sincronización offline ni trabajo sin conexión. |
| DP-03 | Solo el docente responsable consulta, confirma, publica y corrige ordinariamente. | No hay portal de estudiantes o familias ni resultados visibles a otros docentes. |
| DP-04 | Una versión fija por emisión, cotejo docente y reemplazo ordinario autorizado por él. | No se implementan variantes múltiples ni aleatorización. Reposición usa nuevo QR e invalidación atómica. |
| DP-05 | Banco compartido gestionado por docentes autorizados sin aprobación central por publicación ordinaria. | Decisión anterior conservada como antecedente. DP-09 deja la compartición fuera del alcance inicial; BNK-03 queda fuera del MVP por A-06. |
| DP-06 | Android, escáner y carga web se prueban con Letter y A4; tecnología acepta técnicamente el piloto. | El piloto se prepara; los umbrales y la tolerancia operativa no se inventan. |
| DP-07 | Informes en aplicación: individuales, por sección, por pregunta y comparación solo si son equivalentes. Sin exportaciones. | No se implementa exportación de resultados. |
| DP-08 | Cuentas locales con dominio exacto `happylearningschool.net`, sin registro público, credenciales compartidas ni SSO en el MVP. | Se conserva el acceso implementado en Fase 1; no se amplía el modelo de cuentas. |
| DP-09 | Banco privado por profesor, construido de forma progresiva al guardar opcionalmente preguntas creadas durante la elaboración de exámenes; compartición institucional fuera del alcance inicial. | Define el flujo examen-first y FR-030. No crea permisos compartidos; A-06 difiere DP-05/FR-002. |

La constitución v1.0.0 conserva el hash SHA-256 `BB4FB0D61F27089E627D9EF37EB1AFE20233D01736982D557E258A28971BD73B`.

## 3. Funcionalidades pendientes del MVP

Estado observado: Fase 1 cubre FR-029 y la parte de FR-028 correspondiente a consulta de asignaciones y fotografía de padrón en SQLite; la validación real de padrón sigue pendiente. El resto de los requisitos funcionales no tiene implementación en el repositorio.

| Ámbito | Referencias | Funcionalidad pendiente | Estado |
|---|---|---|---|
| Banco privado de construcción progresiva | FR-001, FR-003 a FR-006, FR-030; BP-01, BP-03, BP-06 a BP-10 | Guardado optativo e individual desde el examen; propiedad por profesor; búsqueda y filtros por asignatura, curso, tema, tipo y dificultad; cinco tipos de pregunta; dificultad, puntos sugeridos, clave, criterios, explicación, imágenes y adjuntos; distribución porcentual opcional; revisiones, retirada, archivo e instantáneas. Sin compartición institucional ni colecciones compartidas. | No implementado. |
| Creación de exámenes | FR-007 a FR-009, FR-030; EVX-01 a EVX-10 | Creación directa sin banco previo; preguntas nuevas en el editor, recuperación de preguntas guardadas por el propietario; opción «Guardar en mi banco»; orden, puntos y reglas por pregunta; selección de secciones asignadas del mismo curso; aplicación por oferta; versión fija y variante única; mapa pregunta/posición/opción; inmutabilidad tras emitir; idempotencia y auditoría. | No implementado. |
| Emisión y hojas | FR-010 a FR-012; ID-01 a ID-05; EVX-04 a EVX-10 | Cuadernillo y hojas PDF personalizadas, individuales o por sección; QR opaco; referencias legibles de versión/variante; zonas y marcas de plantilla; vista previa no vigente; reimpresión; reposición con nuevo QR e invalidación atómica; recepción de hoja invalidada y conflicto de hojas vigentes. | No implementado. |
| Recepción web y móvil | FR-013 a FR-016; D-07; D-09 | Carga de hoja individual, imágenes, PDF de una o varias hojas y varios PDF; captura Android en línea con bordes, perspectiva, QR y calidad; original y derivado separados; copia temporal protegida y clave estable; recepción durable, comprobante, outbox, trabajo lógico, estados y progreso por documento/página; recuperación sin duplicados. | No implementado. |
| Servicio OMR y evidencia | FR-017 a FR-019; D-04; D-10; OM-01 a OM-11 | Contrato técnico versionado; Python/FastAPI/OpenCV con plantilla inmutable, geometría, regiones, QR, alineación, marcas, ambigüedad, calidad y fallos; validación en Laravel de correlación, huella, intento, vigencia, versión, página y región; bandeja de excepciones con evidencia y resoluciones autorizadas. | No implementado. |
| Evaluación | FR-020 a FR-024; CV-01 a CV-04; EV-01 a EV-04 | Selección única, verdadero/falso, selección múltiple proporcional, respuesta corta y desarrollo matemático; imágenes de respuestas escritas; rúbricas con criterios, máximos y orden; evaluación manual consecutiva en web, guardado automático, reanudación, pendientes y observaciones; puntuación individual móvil. | No implementado. |
| Cálculo y nota oficial | FR-025 y FR-026; CV-05 a CV-09; EV-05 a EV-12; ID-10 | Reglas versionadas automáticas, manuales y mixtas; puntos y máximos; precisión y conversión; ausencias y exclusiones registradas; revisión vigente; confirmación atómica; publicación interna; cierre; una sola nota vigente por estudiante y aplicación; corrección con historial; concurrencia, idempotencia y auditoría. | No implementado; escala y reglas oficiales pendientes de D-06. |
| Informes | FR-027; INF-01 a INF-10; SC-007 | Consulta individual, por sección, por pregunta, distribución simple, comparación solo entre conjuntos equivalentes, denominadores, estados sin nota, informe histórico reproducible y歷史ial tras corrección. Sin exportación. | No implementado. |
| Integración académica real | FR-028; D-01; SC-009 | Padrón real verificado, matrícula activa, asignaciones autorizadas, contexto histórico y estabilidad de identificadores. El adaptador ya existe y tiene pruebas simuladas. | Parcial: asignaciones reales confirmadas; padrón y persistencia real pendientes. |
| Acceso institucional | FR-029; AI-01 a AI-04 | Dominio exacto, cuentas locales, estados y concesiones, primer administrador y custodia. | Implementado en Fase 1; designación y ejecución custodial real pendientes. |
| Interfaz web | RNF-002; constitución II | Panel Vue 3 + Inertia para banco, exámenes, hojas, recepción, revisión, evaluación, notas e informes. | No implementado; solo existe acceso Blade mínimo y operaciones JSON. |
| API y aplicación móvil | RNF-001 a RNF-004; D-07 | API REST versionada para Flutter, autenticación revocable, captura, estado de envío y puntuación individual. | No implementado. |
| Infraestructura y operación | D-09; D-10; RNF-001 a RNF-006 | Almacenamiento privado, trabajadores, publicación de outbox, reconciliación, observabilidad, respaldos, restauración, corpus anotado y piloto Letter/A4. | Propuesto en documentación; no desplegado como MVP. |

## 4. Clasificación de D-01 a D-10

**Criterio de clasificación**

- **RI — Requiere aprobación institucional:** la decisión no puede cerrarse con código; necesita autoridad, política, acceso, responsable o aceptación formal.
- **RT — Puede resolverse técnicamente:** el equipo puede cerrar el diseño, el contrato, la evidencia o la implementación con datos sintéticos. No habilita automáticamente el uso con datos reales.
- **RD — Ya resuelta en documentación:** decisión cerrada en los artefactos vigentes.

Ninguna de las diez decisiones D-01 a D-10 está totalmente resuelta en documentación. Las decisiones cerradas son DA-01 a DA-04 y DP-01 a DP-08, ya listadas en la sección 2. Las diez decisiones conservan trámite institucional o trabajo técnico pendiente según el reparto de responsabilidades del registro.

| ID | Clasificación principal | Parte técnica que puede avanzar | Parte que bloquea uso real |
|---|---|---|---|
| D-01 · Fuente académica | **RI** | Contrato de solo lectura, paginación, validación de identidad, fecha y matrícula; repetición sin duplicar participantes; pruebas simuladas. | Acceso autorizado a Cuaderno, responsables, verificación de estabilidad de IDs, contingencia y vínculo docente real. |
| D-02 · Banco privado; institucional fuera de alcance inicial | **RT** para el banco privado; la compartición sigue siendo **RI** y está diferida | Modelo de propiedad por profesor, guardado optativo, revisiones, instantáneas, búsqueda, retirada lógica y auditoría con datos sintéticos. | No bloquea el MVP para banco privado. La custodia y retención de exmiembros siguen pendientes; reactivar DP-05 exige una nueva decisión de alcance y la matriz institucional. |
| D-03 · Emisión y multisección | **RI** | Evaluación agrupadora, aplicación por oferta, versión fija, mapa, QR, reimpresión, reposición atómica e idempotencia con datos sintéticos. | Equivalencia entre ofertas, unidad de confirmación/publicación, cupos, cambios posteriores, cotejo operativo y excepciones. |
| D-04 · Plantilla y contrato OMR | **RT** para diseño; aceptación **RI** | Contrato versionado, geometría inmutable, identificadores de región, corpus sintético, métricas por separado y propuesta de límites. | Compatibilidad operativa del papel y tolerancia al error aprobadas por la institución; formato definitivo tras piloto. |
| D-05 · Integridad y excepciones | **RI** | Detección de duplicados, conflictos, hojas invalidadas, QR ajeno y discrepancias; bandeja con bloqueo y auditoría; resoluciones de lectura dentro del ámbito docente. | Autoridad para atribuir hojas, elegir evidencia, invalidar respaldos oficiales y disponer sobre notas oficiales; plazos de conservación. |
| D-06 · Expediente oficial | **RI** | Motor de reglas versionadas, precisión interna, completitud, revisión, transacciones, unicidad e historial con políticas de prueba explícitas. | Escala, conversión, decimales, desempate de redondeo, ausencias, exclusiones, corrección, plazos, evidencia y conciliación. |
| D-07 · Captura y puntuación móvil | **RT** para contrato; condiciones **RI** | API, claves de idempotencia, original/derivado, comprobante, consulta de estado, reintento, purga local y puntuación individual validada por Laravel. | Dispositivos, lugares y conectividad reales; duración máxima y eliminación segura aprobadas. |
| D-08 · Informes internos | **RT** para catálogo; detalle **RI** | Catálogo DP-07, denominadores, estados sin nota, separación de conjuntos no equivalentes e informe reproducible por revisión. | Campos visibles por ámbito, tratamiento de grupos pequeños y retención de informes históricos. |
| D-09 · Infraestructura y arquitectura | **RT** para diseño; entorno **RI** | Outbox, idempotencia en ambos sentidos, reconciliación, separación de servicios, observabilidad y procedimientos de restauración en entorno aislado. | Alojamiento, residencia, presupuesto, disponibilidad, proveedor y objetivos de recuperación. |
| D-10 · Calidad OMR y aceptación | **RT** para ejecución del piloto; aceptación **RI** | Catálogo de motivos, indicadores, correlación, regresión y corpus anotado separando ajuste y aceptación. | Representatividad de muestras, tolerancia al error, capacidad de revisión y aceptación académica/operativa. |

**Consecuencia para la planificación:** las decisiones RI no detienen el desarrollo con datos sintéticos, pero sí la activación con expedientes reales. Las decisiones RT pueden cerrarse antes del piloto, siempre sin convertir sus resultados en políticas institucionales.

## 5. Dependencias entre funcionalidades

| Necesario antes | Habilita | Razón |
|---|---|---|
| Especificación aprobada (Fase 0) | Todas las fases de implementación | Principio X de la constitución. |
| EXM-01A base (borrador, preguntas nuevas, banco vacío) | BNK-01/FR-030 | El docente puede empezar sin preguntas guardadas; el banco solo crece si activa explícitamente el guardado. |
| BNK-02 (reglas de dominio compartidas) | EXM-01B y validación en banco | La misma validación de tipo/clave/rúbrica/puntuación se usa en editor y banco; evita duplicación. |
| BNK-01 (guardado opcional/idempotente) | EXM-01C | Persiste propiedad y búsqueda; el examen no depende de banco poblado. |
| Contrato mínimo de instantánea + BNK-04 | EXM-01D/EXM-04 | La versión congela contenido, clave, rúbrica y puntos aunque la fuente cambie o no se haya guardado. |
| Reutilización privada (BNK-01/FR-030) | Exámenes futuros del mismo profesor | Solo el propietario selecciona sus preguntas guardadas; no hay banco institucional en el alcance inicial. |
| Examen y versión fija (EXM-01/04) | Emisión y hojas (SH-01..04) | La hoja debe resolver versión, variante, plantilla y mapa exactos. |
| Padrón verificado (FR-028/D-01) | Aplicación multisección real y emisión real | Una oferta no asignada o un padrón no verificable bloquea la emisión. Con datos sintéticos puede avanzarse. |
| Hoja, QR y plantilla emitida | Recepción y OMR (CAP/OMR) | El intento debe correlacionarse con hoja, página, versión y geometría exactos. |
| Recepción durable y outbox | Procesamiento asíncrono y recuperación | El comprobante solo se emite tras recepción, trabajo y evento de despacho persistentes. |
| Evidencia validada (OMR-02) | Evaluación automática y mixta (EVA-01/03) | Solo evidencia elegible puede contribuir a puntos. |
| Evaluación completa y bloqueos resueltos | Confirmación y publicación (OFF-01/02) | CV-03 a CV-07 exigen completitud, revisión vigente y ausencia de conflictos. |
| Política D-05 y D-06 aprobadas | Resolución de excepciones y nota oficial con datos reales | Sin política, el sistema detecta y bloquea, pero no decide por suposición. |
| Nota oficial y revisiones | Informes históricos (REP-01) | El informe debe reproducir la revisión autorizada. |
| Contratos REST y OMR estables | Flutter y despliegue del servicio OMR | Cambios incompatibles requieren nueva versión según constitución V. |
| Piloto y aceptación (Fase 8) | Uso operativo y versión 1.0.0 | La aceptación técnica y la institucional son registros separados. |

### Grafo resumido

```text
Especificación aprobada y decisiones de proyecto registradas
  ├─> GOV-01 abierto: validaciones según operación, integración, piloto y producción
  └─> Spec Kit: plan aprobado + tareas + revisión → EXM-01A aislado (banco vacío)
        ├─> EXM-01B: reglas de dominio BNK-02
        ├─> EXM-01C: guardado opcional BNK-01
        └─> EXM-01D: instantánea mínima + BNK-04 → versión/EXM-04 → emisión/hojas (F3)
               └─> Recepción/outbox (F4)
                      └─> OMR/evidencia/excepciones (F4)
                             └─> Evaluación (F5)
                                    └─> Nota oficial e informes (F6)
                                           └─> Web/API/móvil (F7)
                                                  └─> Piloto/aceptación (F8)

El banco no es prerrequisito: es resultado opcional de la elaboración del examen.
Transversales: propiedad, auditoría, idempotencia, versiones y pruebas.
```

## 6. Orden de implementación que minimiza bloqueos

1. **Verificar la entrada documental de §1.** GOV-01 permanece abierto en paralelo. Sus validaciones operativas no bloquean EXM-01A aislado; siguen siendo obligatorias antes de las operaciones afectadas. Conservar los requisitos de integración real, piloto y producción de §§ 7–10.
2. **Entrar por el examen, no por el banco**: EXM-01 Base permite crear y configurar evaluaciones con preguntas nuevas y banco vacío. Las reglas de dominio (BNK-02), el guardado opcional (BNK-01) y la instantánea/revisión (BNK-04) se integran como incrementos; el banco nunca es prerrequisito.
3. **Fijar versión, mapa y hoja antes de OMR**: sin ese contrato inmutable, cualquier lectura sería inatribuible.
4. **Implementar detección y bloqueo antes que resolución**: D-05 y D-06 pueden estar abiertas; el sistema debe conservar evidencia y bloquear, no decidir.
5. **Usar políticas explícitas de prueba** para calcular y demostrar el flujo completo; marcarlas como no oficiales y bloquear confirmación real hasta su aprobación.
6. **Contrato REST antes que Flutter**: la app móvil consume un contrato estable; el servicio OMR se prueba por contrato antes del piloto.
7. **Diferir la integración real al final técnico**, salvo que la institución autorice antes la Fase 1.3. El adaptador ya existe, por lo que no bloquea el desarrollo del banco, exámenes ni hojas sintéticas.

## 7. Plan por fases, módulos, tareas y subtareas

Los criterios de aceptación y las pruebas se derivan de la especificación vigente. Las rutas de prueba son propuestas de organización; no se crean en este documento.

### Fase 0 — Gobernanza y autorización

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| GOV-01 | Verificar la aprobación de la especificación, la resolución A-06 y las respuestas D-01 a D-10. Mantener por decisión el estado, responsable, fecha y evidencia. | **Abierta.** El 15/12/2026 Federico Esteve comunicó la aprobación de la especificación y Jheinel Brown registró D-01 a D-10 y A-06 (DP-09 vigente; DP-05 diferida). Queda documentar la validación o aceptación formal de los pendientes aplicables, con responsable, fecha y evidencia institucional o técnica según corresponda. | Contrastar [GOV-01](gov-01-aprobacion-institucional.md), el registro de decisiones, las fichas institucionales, el cierre y la lista de calidad. |
| GOV-02 | Designar primer administrador, aprobador y custodio independiente; preparar acta conforme a AI-04; verificar cuenta, institución y ausencia de concesión inicial. | Existe acta con identidad verificada, referencia, motivo y custodio distinto del beneficiario. El comando custodial **no se ejecuta en esta auditoría**. | Comprobación documental de las condiciones previas; después de autorización, verificación de estado, concesión y auditoría. |
| GOV-03 | Definir políticas explícitas de prueba para escala, permisos, equivalencia, evidencia, ausencias y corrección, etiquetadas como `TEST` y nunca aplicables a datos reales. | Cada política de prueba tiene versión, ámbito, valor esperado y fecha; el sistema distingue política de prueba de política institucional aprobada. | Revisión de matriz de políticas y pruebas SC-004/SC-005/SC-006/SC-009 con esas etiquetas. |

### Fase 1 — Servicios de banco privado y guardado opcional

Módulo responsable: `Banco privado`. Esta fase da servicio a EXM-01; **no** exige completar un banco antes de crear exámenes.

**Separación de responsabilidades (I-04):**

- **Editor de examen (EXM):** flujo de creación, edición de borrador, orden y selección de preguntas. Puede crear y validar preguntas nuevas sin que exista una pregunta guardada en el banco.
- **Reglas de dominio de preguntas (BNK-02, servicio compartido):** validación de tipo, forma de respuesta, clave, rúbrica, criterios, puntuación y clasificación. La validación no se duplica entre EXM y BNK: ambos consumen el mismo servicio/contrato.
- **Persistencia de banco privado (BNK-01/BNK-04):** propiedad, búsqueda, guardado optativo, revisiones, archivo/retiro y auditoría. Solo interviene cuando el profesor decide guardar o reutilizar.

**Contrato mínimo de instantánea (I-01, compartido):** toda incorporación de pregunta al examen usa una instantánea inmutable con: enunciado; tipo; opciones o estructura de respuesta; respuestas correctas o clave esperada; puntuación asignada; configuración de evaluación; rúbrica y criterios; adjuntos necesarios; e identificación de origen y revisión cuando corresponda. EXM no define un modelo paralelo: consume el mismo contrato. El **mínimo para comenzar EXM-01D/EXM-04** es capturar y congelar estos campos; el **ciclo completo BNK-04** añade revisiones sucesivas, reclasificación, retiro/archivo y auditoría.

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| BNK-01 | Servicio de pregunta privada: propiedad por `owner_user_id`, autor inicial, guardado optativo desde el examen, edición, consulta, búsqueda, filtros por asignatura/curso/tema/tipo/dificultad, explicación opcional, imágenes y adjuntos. Un banco vacío es estado válido. | El autor recupera su pregunta guardada y editada; otra docente, otra institución y un exmiembro no acceden ni por referencia directa ni a adjuntos; el guardado solo ocurre tras acción explícita del profesor y confirmación visible de éxito; repetir el guardado no crea duplicado; si falla, no se afirma guardado. | Pruebas feature BP-01, BP-05, BP-06, BP-10 y FR-001/FR-030: banco vacío, guardado individual, referencia directa, revocación, idempotencia y error visible. |
| BNK-02 | Los cinco tipos de pregunta, validación de forma de respuesta, dificultad independiente de puntos, puntos sugeridos, clave y criterios. Distribución porcentual opcional. Las reglas se exponen como servicio de dominio compartido para editor y banco. | Selección única exige una correcta; verdadero/falso tiene dos opciones y una correcta; 7 preguntas al 30/40/30 producen cupos 2/3/2; cambiar dificultad no cambia puntos; EXM y BNK usan la misma validación. | Pruebas unitarias de reglas y feature de configuración, con casos negativos de clave, máximo y reparto. |
| BNK-03 | Compartición institucional y colecciones compartidas: **fuera del alcance inicial; no se implementa**. | No existe operación de publicación ni consulta entre docentes; FR-002 y BP-02/BP-04 permanecen marcados como diferidos; BNK-03 queda bloqueado por A-06. | Revisión documental de A-06 y DP-09; prueba negativa de ausencia de ruta/operación de compartición. |
| BNK-04 | Revisiones inmutables, reclasificación, retirada, archivo lógico, instantánea y auditoría. Implementa el ciclo completo sobre el contrato mínimo de instantánea compartido. | Editar o retirar la fuente no cambia una instantánea ya incorporada; dos ediciones sobre la misma revisión no se sobrescriben en silencio; los adjuntos referenciados no se borran físicamente; la historia sigue sujeta al propietario. | Pruebas BP-03/BP-07/BP-08/BP-09, incluida edición concurrente, verificación de instantánea y retención de adjuntos. |
| BNK-05 | Un único conjunto de servicios de dominio para web y API; auditoría de altas, guardado optativo, cambios, retirada y archivo. | Toda operación importante registra actor, fecha, operación y recurso; web y API aplican la misma regla de propiedad y la misma validación de dominio. | Pruebas de servicio compartido y revisión de eventos; comprobación de calidad del componente. |

### Fase 2 — Gestión de exámenes y versión fija

Módulo responsable: `Exámenes y emisión`.

EXM-01 es la primera prioridad funcional, pero se descompone en incrementos para no convertir el banco en prerrequisito ni cerrar una aceptación que dependa de piezas no disponibles.

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| EXM-01A | **Base del examen (puede comenzar primero).** Crear borrador propio con asignatura y curso; permitir banco vacío; agregar preguntas nuevas directamente en el editor; capturar enunciado, tipo, opciones/criterios, clave o respuesta esperada, puntuación y configuración; ordenar y revisar; guardar el borrador del examen sin guardar preguntas en el banco. | El profesor crea y guarda un borrador con banco vacío y preguntas nuevas; ninguna pregunta se guarda en el banco por defecto; otro docente no administra ni consulta; se puede finalizar la creación/configuración inicial del examen sin preguntas guardadas. | Pruebas EVX-01/FR-007/FR-030: banco vacío, borrador guardado, pregunta no guardada, permisos. |
| EXM-01B | **Integración BNK-02 (reglas de dominio).** Aplicar validación compartida de tipos de pregunta, forma de respuesta, clave, rúbrica, criterios y puntuación. Derivar máximos y bloquear configuraciones incompletas. | Las reglas BNK-02 se aplican en el editor de examen; selección única y VF exigen forma válida; rúbricas y puntajes inválidos se rechazan; el máximo se deriva de los puntos configurados; una configuración incompleta no se emite. | Pruebas unitarias/feature BNK-02 + EVX-01/FR-005/FR-006/FR-020 a FR-023. |
| EXM-01C | **Integración BNK-01 (guardado opcional).** Mostrar panel de banco privado, búsqueda y filtros; activar individualmente «Guardar en mi banco» (desactivado por defecto); confirmar acción; procesar guardado idempotente; mostrar confirmación visible de éxito/error. | Una pregunta marcada se guarda en el banco privado del propietario; una no marcada permanece solo en el examen; preguntas ya guardadas se muestran como tales; repetir el guardado no crea duplicado; si falla, la UI no afirma que se guardó. | Pruebas BP-01/BP-06/BP-10/FR-001/FR-030: guardado individual, reintento, error visible, no duplicación. |
| EXM-01D | **Integración BNK-04 (instantánea/revisión).** Al incorporar o fijar una pregunta en la versión del examen, tomar instantánea según contrato mínimo; conservar procedencia/revisión cuando exista; impedir que cambios posteriores de la fuente alteren la versión. | La versión del examen conserva instantánea completa e independiente; editar/retirar la fuente no cambia el examen; preguntas no guardadas también quedan congeladas en la versión. | Pruebas FR-009/BP-08/BP-09/EVX-07: edición posterior, retirada y reproducción histórica. |
| EXM-01 | **Integración completa.** Cierra cuando EXM-01A a EXM-01D están completos y coherentes. | Se cumplen todos los criterios de EXM-01A-D: banco vacío, preguntas nuevas, reglas válidas, guardado opcional idempotente con confirmación visible, instantáneas históricas y permisos. | Suite combinada EVX-01 + BP-10 + FR-001/FR-007/FR-009/FR-030. |
| EXM-02 | Selección manual y distribución porcentual sobre candidatos autorizados, mostrando cupos antes de aplicar. | Faltan candidatos para un cupo → aviso y ajuste manual, sin sustitución silenciosa; una pregunta no se cuenta dos veces. | Pruebas EVX-02/FR-006 con reparto 30/40/30 y déficit. |
| EXM-03 | Aplicación agrupadora y aplicación por oferta: selección de secciones asignadas del mismo curso, `course_offering_id`, año y padrón histórico. | Se admiten secciones asignadas del mismo curso; se rechazan no asignadas y de otro curso; se revalidan asignaciones al emitir y se conserva una instantánea por aplicación. | Pruebas EVX-03/FR-008 con adaptador Cuaderno simulado y datos sintéticos. |
| EXM-04 | Versión inmutable, variante fija, vista previa no vigente, mapa de preguntas/posiciones/opciones e idempotencia de emisión. | Tras emitir, el contenido y el mapa originales son recuperables aunque exista otra versión; reintentar la emisión no duplica identidades; marcar la posición impresa correcta aplica la clave fijada. | Pruebas EVX-04/05/07/10, incluida reemisión y comparación de mapas. |

### Fase 3 — Emisión y hojas personalizadas

Módulo responsable: `Exámenes y emisión`, con soporte técnico de plantilla.

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| SH-01 | Plantilla versionada con QR, marcas asimétricas, páginas lógicas y regiones por pregunta/opción; versiones separadas para Letter y A4 con datos sintéticos. | Toda modificación de papel, geometría, QR o regiones crea otra versión; la geometría fija identifica página, QR, marcas y regiones. | Prueba de contrato de plantilla y generación de fixture anotado; sin umbrales definitivos. |
| SH-02 | Generación de cuadernillo y hojas PDF: selección individual o por sección, orden de variante, nombre/identificación académica cuando corresponda y referencia visible de versión/variante. | La selección individual genera las hojas pedidas; la selección por sección genera una por estudiante elegible; una exclusión aprobada antes de emitir impide su hoja; la vista previa no crea hoja vigente. | Pruebas FR-010/FR-011 y SC-001 sobre PDF generado, contenido y conteo. |
| SH-03 | Identidad de hoja y QR opaco, resolución a estudiante/aplicación/versión/página y reimpresión conservando identidad. | Dos hojas tienen QR distintos; reimprimir conserva hoja y QR; reescanear resuelve la misma identidad; un QR desconocido no atribuye automáticamente. | Pruebas ID-01 y EVX-06/08 de unicidad, reimpresión y QR ajeno. |
| SH-04 | Reposición ordinaria e invalidación atómica, motivo y auditoría; llegada tardía del original; conflicto de dos hojas vigentes; derivación de respaldo oficial a revisión. | Reponer crea otro QR e invalida el original en una sola transacción; si falla, el original sigue vigente; el original tardío queda excluido sin bloquear la reposición; dos hojas vigentes bloquean la nota. | Pruebas ID-02 a ID-05, EX-01 a EX-04 y EVX-08 con transacción y concurrencia. |

### Fase 4 — Recepción, OMR técnico y excepciones

Módulos responsables: `Recepción y OMR`, `Excepciones`.

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| CAP-01 | Recepción web de hoja individual, imágenes, PDF de una o varias hojas y varios PDF; almacenamiento privado del original y trazabilidad de lote, documento y página. | El profesor carga solo en evaluaciones propias; cada modalidad queda rastreable; los archivos fuera de límites se rechazan sin borrar evidencia ya recibida. | Pruebas FR-013 y SC-002 con 30 hojas sintéticas y denegación por permiso. |
| CAP-02 | Comprobante, clave de idempotencia, trabajo lógico, evento de outbox y estados por documento/página. | El comprobante solo se emite tras objeto íntegro, recepción, trabajo y evento en una transacción; repetir clave con contenido igual devuelve la recepción; con contenido distinto se rechaza. | Pruebas de integración D-09/D-07 con bus/outbox simulado y fallo de despacho. |
| OMR-01 | Servicio Python/FastAPI/OpenCV con contrato `omr-v1`, autenticación de servicio, acceso acotado al objeto, geometría fijada y salida por página/región con QR, marcas, ambigüedad y diagnóstico. | El servicio no escribe en PostgreSQL, no recibe claves ni puntuaciones y correlaciona resultados con lote, documento, intento y página. | Pruebas de contrato y corpus sintético; verificación de ausencia de acceso académico. |
| OMR-02 | Validación en Laravel de contrato, huella, intento vigente, hoja, aplicación, versión, plantilla, página, región y vigencia. | Evidencia elegible avanza; archivo idéntico repetido cuenta una vez; capturas discrepantes van a revisión; QR incompatible u hoja invalidada no se usan para oficializar. | Pruebas FR-018 y OM-11 con respuesta OMR simulada y casos negativos. |
| OMR-03 | Reprocesamiento explícito, reenvío del mismo intento, deduplicación, lotes parciales y reconciliación de fallos recuperables. | Reenviar no duplica efectos; reprocesar crea otro intento y conserva ambas lecturas; reanudar solo unidades pendientes o recuperables; una respuesta tardía no revierte avance ni nota. | Pruebas ID-06, ID-09 y OM-10 con fallos inyectados. |
| EXC-01 | Bandeja de excepciones: detección EX-01 a EX-09, motivo, ámbito, evidencia, bloqueo e idempotencia de resoluciones dentro del ámbito docente. | Sin autoridad, permiso o evidencia el caso permanece bloqueado; la resolución registrada no se duplica; la decisión diferente sobre estado modificado exige revisión. | Pruebas FR-019, EX-01..EX-09 y EA-09 con datos sintéticos; resolución institucional queda como bloqueo documentado. |

### Fase 5 — Evaluación con reglas de prueba

Módulo responsable: `Evaluación y calificaciones`.

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| EVA-01 | Cálculo automático de selección única, verdadero/falso y selección múltiple según clave versionada y evidencia elegible. | Ítem de 4 puntos: acierto 4, error inequívoco 0, blanco verificado 0; dos marcas en única/VF quedan inválidas y sin puntuar; múltiple con dos correctas da 2/4/2/0 según FR-021. | Pruebas unitarias FR-020/FR-021 y EA-03, incluida ambigüedad a revisión. |
| EVA-02 | Evaluación manual en web: respuesta corta, imagen de la respuesta, parcial configurable, rúbricas con criterios/orden/máximo, evaluación consecutiva por sección y pregunta, guardado y reanudación. | Rúbrica 2/3/3/2 con valores 1/2/0/2 suma 5/10; un criterio sin puntuar deja la respuesta pendiente; otro docente no registra puntuaciones. | Pruebas FR-022..FR-024, CV-02 y EV-04, con interrupción antes/después del guardado. |
| EVA-03 | Evaluación mixta, puntos obtenidos y máximo, versión de regla, acumulación antes de convertir y visualización de puntos provisionales sin escala aprobada. | Sin política D-06 no se confirma nota en escala supuesta; cambiar formato visual no cambia el valor; una lectura no validada no cuenta como evaluada. | Pruebas EV-03/EA-04 y SC-003 con política `TEST`; verificación de bloqueo sin política. |
| EVA-04 | Registro explícito de ausencia y exclusión, separado de recepción y progreso. | Falta de hoja no prueba ausencia ni genera cero; ausente sin disposición aprobada bloquea confirmar; exclusión aprobada conserva historial y sale del conjunto. | Pruebas EA-01/EA-02, EV-01/EV-02 y FR-025 con casos negativos. |
| EVA-05 | Concurrencia e idempotencia de puntuaciones y avances. | Reintentar una puntuación no duplica efectos; edición que gana antes de confirmar invalida revisión anterior; una rúbrica pendiente impide completitud. | Pruebas EV-12 y CV-02 con operaciones concurrentes sobre datos sintéticos. |

### Fase 6 — Nota oficial e informes

Módulos responsables: `Evaluación y calificaciones`, `Informes y auditoría`.

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| OFF-01 | Revisión identificada del conjunto y confirmación atómica: revalidación de permiso, versión, completitud, elegibilidad y bloqueos; auditoría y unicidad ID-10. | El profesor confirma conjunto completo; un fallo no deja notas parciales; revisión obsoleta, hoja invalidada, pendiente o conflicto se rechaza; dos confirmaciones producen una sola nota vigente. | Pruebas CV-04/CV-05, EV-06/EV-07, ID-10 y SC-005 con política `TEST`. |
| OFF-02 | Publicación interna y cierre por el docente responsable; evento asociado a la revisión; sin avisos externos ni escritura en Cuaderno. | Solo el responsable consulta; publicar antes de confirmar o cerrar antes de publicar se rechaza; repetir publicación no altera nota; el evento se conserva sin envío. | Pruebas CV-06, EA-05, EV-08, EV-11 y SC-006. |
| OFF-03 | Corrección puntual con nueva revisión de la misma identidad lógica, motivo, evidencia cuando corresponda e historial consultable. | Cambio 60→70 conserva identificador, ambas revisiones, responsable, fecha, motivo y estados; revisión base obsoleta o política ausente bloquea el cambio. | Pruebas CV-08, EV-09, EA-07 y SC-004 con política de prueba; sin política queda solo la solicitud registrada. |
| REP-01 | Informes individuales, por sección, por pregunta, distribución simple, comparación solo si hay equivalencia, denominadores, estados sin nota, visibilidad restringida e informe histórico reproducible. | Los agregados cuentan una vez cada participante; 2/4 se muestra con numerador y denominador; 0/4 es señal de revisión y 0/0 «sin datos»; otro usuario es rechazado; no existe opción de exportación. | Pruebas FR-027, INF-01..INF-10 y SC-007, incluida corrección 60→70 e informe anterior. |

### Fase 7 — Interfaces y contratos

Módulos responsables: `Frontend web`, `API REST`, `Aplicación móvil`.

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| WEB-01 | Panel Vue 3 + Inertia sobre los servicios de dominio: banco, exámenes, hojas, recepción, revisión, evaluación, notas e informes. | Las páginas consumen los mismos permisos y reglas que la API; no aparece exportación; la propuesta Inertia coincide con los datos entregados. | Pruebas feature de páginas Inertia y revisión de contrato de props. |
| API-01 | API REST `api-v1` para consultas, captura, estado de recepción y puntuación individual; errores, autorización y revocación documentados. | Una sesión revocada no envía capturas; una instalación sin permiso académico es rechazada; la API no calcula ni oficializa notas; cambios incompatibles exigen `api-v2`. | Pruebas de contrato RNF-001/RNF-004 y matriz de errores. |
| MOB-01 | Flutter Android en línea: captura de una o varias hojas, bordes, perspectiva, revisión de calidad local, lectura de QR y envío con clave estable; original y derivado separados; copia temporal protegida. | Sin conexión no se crea operación pending local; interrumpir un envío iniciado en línea permite consultar estado y reenviar con la misma clave; purgar la copia no elimina evidencia de Laravel; la duración máxima se mantiene configurable y pendiente. | Pruebas de integración FR-014/FR-015 y OM-01..03 con dispositivo/corpus sintético; sin aprobar parámetros definitivos. |
| MOB-02 | Registro individual de puntuación manual en móvil, con validación, auditoría y autoridad de Laravel. | Flutter envía el valor; Laravel valida rango, permiso y estado; la app no calcula nota ni opera fuera de ámbito. | Pruebas de contrato D-07/RNF-002 con token revocado y valor fuera de rango. |

### Fase 8 — Operación, integración real y aceptación

| ID | Tarea y subtareas | Criterio de aceptación verificable | Prueba o verificación |
|---|---|---|---|
| OPS-01 | Almacenamiento privado persistente, respaldos coordinados de base y objetos, reconstrucción de referencias huérfanas, observabilidad separada de auditoría y monitorización de outbox. | La restauración en entorno aislado conserva recepciones, originales y notas; los registros técnicos no contienen secretos ni datos personales innecesarios. | Ensayo de restauración y revisión de logs; D-09. |
| PIL-01 | Corpus anotado separando ajuste y aceptación, Letter/A4, impresoras, cámaras y escáneres; medir lectura e identificación por separado con denominadores. | Existen resultados reproducibles por formato y dispositivo; los umbrales no se declaran aprobados sin decisión; una lectura incierta sigue bloqueada. | Informe SC-008/OM-01..OM-11 con matriz de falsos positivos, falsos negativos y atribuciones. |
| INT-01 | Cerrar Fase 1.3: vínculo docente verificado, asignaciones autorizadas, padrón real, repetición con clave y casos 401/403/404/409 coordinados. | Solo se registran conteos y estados; sin nombres, matrículas ni cuerpos sensibles; repetir no duplica fotografía; un ID reutilizado o traslado no reatribuye hojas ni notas. | Ensayo HTTPS autorizado conforme a `docs/validacion-integracion-cuaderno.md`. |
| ACC-01 | Entrega de evidencia, aceptación técnica y aceptación institucional por separado; activación de versión y cierre de excepciones que permanecen bloqueadas. | Existe acta con responsables, fecha, alcance y lista de funciones diferidas; la versión `1.0.0` solo se publica tras aprobación. | Revisión SC-009 y checklist de cierre; sin datos reales sin autorización. |

## 8. Trabajo posible con datos sintéticos

Bajo el principio X, cada incremento exige especificación aprobada, criterios verificables, plan y tareas de Spec Kit previos. La lista siguiente describe posibilidades técnicas con datos sintéticos, no una autorización conjunta para implementar fases posteriores:

- modelos, migraciones y servicios del banco privado con docentes y preguntas ficticias, incluido el guardado optativo desde el editor de exámenes;
- creación de exámenes con banco vacío y recuperación de preguntas guardadas por el propietario;
- las cinco formas de pregunta, claves, rúbricas, puntos y reglas unitarias;
- examen, versión fija, variante única, mapa de posiciones y emisión idempotente;
- plantillas Letter/A4 sintéticas, cuadernillos y hojas con QR ficticio;
- recepción web simulada, PDF de 30 hojas sintéticas y outbox con bus simulado;
- servicio OMR y contrato `omr-v1` con corpus anotado artificial;
- validación de evidencia, deduplicación y bandeja de excepciones EX-01 a EX-09;
- evaluación automática, manual y mixta con políticas `TEST` explícitas;
- detección de bloqueos y conservación de evidencia aunque no exista autoridad institucional;
- panel Vue/Inertia, contrato REST y prototipo Flutter contra servicios simulados;
- informes sintéticos con revisiones y denominadores;
- pruebas de concurrencia y recuperación en clúster PostgreSQL desechable.

Regla importante: una política `TEST` permite verificar el algoritmo y la trazabilidad; **no equivale a política oficial**. Sin política oficial, la confirmación con expedientes reales permanece bloqueada.

## 9. Funcionalidades que necesitan integración real o autorización institucional

| Funcionalidad | Autorización o integración requerida |
|---|---|
| Alta y vinculación de la cuenta del primer administrador | Acta AI-04, aprobador, custodio independiente, verificación de identidad y ejecución autorizada de `exam-omr:authorize-account`. No se ejecuta en esta auditoría. |
| Padrón real y emisión a estudiantes reales | D-01: acceso autorizado a Cuaderno, vínculo docente verificado, oferta activa, matrícula activa, consistencia de IDs y contingencia. |
| Banco compartido con docentes reales | Fuera del alcance inicial por DP-09. No se implementa; reactivarlo exige una nueva decisión de alcance y aprobar los controles de D-02: matriz de permisos, responsables de colecciones, publicación, retirada, archivo, custodia y retención. |
| Multisección real y confirmación agrupada | D-03: equivalencia de ofertas, unidad de confirmación/publicación, cotejo, cambios posteriores y cupos. |
| Resolución de conflictos de identidad o respaldo oficial | D-05: autoridad habilitada, soportes admisibles, retención y efecto sobre nota oficial. |
| Nota oficial, escala, ausencias, exclusiones y corrección reales | D-06: escala, conversión, decimales, redondeo, participación, plazos, evidencia y conciliación. |
| Uso móvil con equipos institucionales | D-07: dispositivos, condiciones de conectividad y parámetros de retención/purga. |
| Visibilidad y campos de informes con expedientes reales | D-08: campos autorizados, grupos pequeños y retención. |
| Alojamiento, base, objetos, cola y recuperación reales | D-09: alojamiento, residencia, presupuesto, disponibilidad y objetivos de recuperación. |
| Selección de formato de papel y umbrales OMR | D-04 y D-10: piloto con documentos autorizados y aceptación institucional de compatibilidad y tolerancia. |
| Eventos o avisos externos, reapertura y exportación | Quedan diferidos o bloqueados; no se implementan en este MVP. |

## 10. Versiones de entrega propuestas

La constitución usa SemVer para su propia gobernanza; la numeración siguiente aplica al producto y a sus contratos, sin modificar la constitución v1.0.0.

| Versión | Contenido | Condición |
|---|---|---|
| `0.1.0-alpha.1` | Creación directa de exámenes con preguntas nuevas; servicios de banco privado, revisiones e instantáneas listos para FR-030. | Spec completa aprobada con FR-030 (GOV-01 registrado); D-01 a D-10 registrados individualmente; A-06 resuelta formalmente para alcance inicial; evidencia de aprobación; datos sintéticos. |
| `0.1.0-alpha.2` | Examen con versión fija, guardado optativo demostrado y generación de hojas/QR con datos sintéticos. | Fases 1–3 completas. |
| `0.1.0-beta.1` | Recepción, OMR técnico, excepciones y evaluación con políticas `TEST`. | Fases 4–5 completas; sin datos reales. |
| `0.1.0` | **MVP demostrable sintético**: banco, exámenes, hojas, recepción web, OMR simulado/corpus sintético, evaluación provisional e informes. | Sin autorización de datos reales. No declara el MVP operativo con expedientes reales. |
| `0.2.0` | Flujo integral sintético con nota oficial de prueba, corrección, panel Vue/Inertia, API `api-v1` y Flutter en línea. | Políticas `TEST` vigentes; contratos estables. |
| `0.2.1` y sucesivos | Correcciones compatibles y ajustes sin cambiar contratos REST/OMR. | SemVer parche. |
| `0.3.0` | Integración real autorizada de Cuaderno, roles y operación con expedientes reales permitidos por decisiones aprobadas. | GOV-01/GOV-02 y Fase 1.3 cerradas. |
| `1.0.0-rc.1` | Feature freeze del MVP; piloto Letter/A4 y evidencia de aceptación. | Fase 8 técnica completada; pendiente acta institucional. |
| `1.0.0` | MVP aprobado para el ámbito autorizado. | Aceptación técnica e institucional registradas por separado. |

Reglas de compatibilidad:

- Cambios compatibles en REST, contrato OMR o props Inertia: incremento menor dentro de `0.x` o parche según corresponda.
- Cambios incompatibles en REST o contrato OMR: nueva versión `api-v2` u `omr-v2` con plan de transición, conforme a constitución V.
- Cambio de alcance, regla académica o contrato: actualizar primero spec, plan y tareas, conforme a constitución X.
- Las funciones`exportación`, avisos externos, reapertura, analítica avanzada, variantes múltiples y aleatorización **no se incluyen** en estas versiones.

## 11. Trazabilidad rápida de requisitos a tareas

| Requisito | Fase/tarea |
|---|---|
| FR-001, FR-003 a FR-006 | Fase 1 · BNK-01, BNK-02, BNK-04, BNK-05 |
| FR-002 | Diferido · BNK-03; resolución A-06 |
| FR-007 a FR-009 | Fase 2 · EXM-01A..D, EXM-02..EXM-04 |
| FR-030 | Fase 2 · EXM-01A/C; Fase 1 · BNK-01 |
| FR-010 a FR-012 | Fase 3 · SH-01..SH-04 |
| FR-013 a FR-016 | Fase 4 · CAP-01/CAP-02; Fase 7 · API-01/MOB-01 |
| FR-017 a FR-019 | Fase 4 · OMR-01..OMR-03/EXC-01 |
| FR-020 a FR-024 | Fase 5 · EVA-01..EVA-05 |
| FR-025 y FR-026 | Fase 5 · EVA-03/EVA-05; Fase 6 · OFF-01..OFF-03 |
| FR-027 | Fase 6 · REP-01 |
| FR-028 | Fase 2 · EXM-03; Fase 8 · INT-01 |
| FR-029 | Ya implementado en Fase 1; GOV-02 para operación real |
| SC-001 | SH-02 |
| SC-002 | CAP-01/OMR-03 |
| SC-003 | EVA-01..EVA-03 |
| SC-004 | OFF-03 |
| SC-005 | OFF-01/OFF-02 |
| SC-006 | OFF-02/OFF-03 |
| SC-007 | REP-01 |
| SC-008 | PIL-01 |
| SC-009 | EXM-03, SH-02, OMR-02, EVA, OFF, REP e INT-01 |

## 12. Criterio de MVP demostrable

Se considera demostrable, no operativo con datos reales, cuando con datos sintéticos:

1. un docente de prueba crea un examen directamente con preguntas nuevas de los cinco tipos, guarda solo algunas en su banco privado mediante acción explícita y confirmación visible, y verifica que las restantes pertenecen únicamente al examen;
2. configura el examen, fija una versión y aplica dos secciones sintéticas del mismo curso;
3. genera cuadernillo y hojas personalizadas con QR resoluble y reimprime sin duplicar;
4. carga un PDF sintético, recibe comprobante y procesa el lote con OMR simulado;
5. valida evidencia, conserva excepciones y bloquea lo inatribuible;
6. completa evaluación automática, manual y mixta con política `TEST`;
7. edita o retira una pregunta guardada ya usada y comprueba que el examen anterior permanece reproducible;
8. revisa, confirma, publica y corrige manteniendo historial y una sola nota vigente;
9. consulta informes individuales, por sección y por pregunta sin exportar;
10. repite operaciones clave sin duplicados y demuestra recuperación parcial;
11. ejecuta Pint, pruebas unitarias/feature/de contrato y la suite PostgreSQL en clúster desechable.

Quedan expresamente fuera: banco institucional y compartición entre docentes, colecciones compartidas, exportación, avisos externos, reapertura excepcional, analítica avanzada, variantes múltiples, aleatorización, calificación automática de escritura, portales de estudiantes/familias, escritura automática en Cuaderno y gestión académica completa.

## 13. Riesgos de ejecución del plan

| Riesgo | Contención |
|---|---|
| Implementar con políticas `TEST` y tratarlas como oficiales | Etiqueta de política en cada regla y bloqueo de notificación/confirmación real sin política aprobada. |
| Convertir el banco en paso previo o guardar todas las preguntas | FR-030 fija opción desactivada por defecto, acción explícita, confirmación visible del resultado e idempotencia; las pruebas cubren banco vacío, pregunta no guardada y fallo sin afirmar guardado. |
| Esperar D-01 para empezar el banco privado o la creación de exámenes | El adaptador ya existe; usar padrón simulado y dejar la emisión real marcada como pendiente. |
| Implementar compartición pese a A-06 | BNK-03 permanece fuera del alcance; solo se activa tras decisión documental del propietario. |
| Esperar D-06 para construir el motor de cálculo | Implementar precisión y versionado; mostrar puntos provisionales y bloquear escala oficial. |
| Esperar D-05 para crear la bandeja | Implementar detección, evidencia y bloqueo; no inventar autoridad de resolución. |
| Cambiar el contrato OMR después de generar hojas | Fijar `omr-v1` y plantilla en la versión emitida; cualquier incompatibilidad va a `omr-v2`. |
| Empezar Flutter antes de estabilizar REST | `API-01` precede a `MOB-01`/`MOB-02`. |
| Usar la base de desarrollo para pruebas | Clúster PostgreSQL desechable por ejecución y esquemas aleatorios, según `docs/validacion-fase-1-1.md`. |
| Confundir aceptación técnica con institucional | Registros separados en ACC-01; `1.0.0` requiere ambos. |

## 14. Primeras cinco tareas

1. **GOV-01 — Seguimiento paralelo.** Conservar la evidencia y completar las validaciones pendientes por hito. No es un paso de cierre previo a EXM-01A.
2. **EXM-01A — Primera implementación funcional.** Aplicar §1: asignatura y curso sintéticos, creación y edición de borradores propios, preguntas nuevas y orden, sin guardar preguntas en el banco.
3. **BNK-02 — Tipos de pregunta, claves, rúbricas, dificultad y puntos.** Servicio de dominio compartido para EXM-01B; evita duplicar validaciones entre editor y banco.
4. **BNK-01 — Servicio de banco privado y guardado optativo.** Habilita EXM-01C: propiedad, búsqueda, filtros, adjuntos, acción explícita, confirmación visible e idempotencia de «Guardar en mi banco».
5. **BNK-04 — Contrato mínimo de instantánea y revisiones.** Habilita EXM-01D/EXM-04: revisiones, retirada/archivo e instantáneas que preservan exámenes históricos.

BNK-03 permanece fuera de las primeras tareas: no hay banco institucional en el alcance inicial y su activación requiere una nueva decisión de alcance. EXM-01 puede comenzar por EXM-01A sin banco poblado, pero solo se considera completado cuando EXM-01A a EXM-01D estén cerrados.

## 15. Cierre del plan

Este plan no modifica ningún artefacto de gobernanza ni implementa funcionalidad. Establece una ruta que:

- respeta DA-01 a DA-04 y DP-01 a DP-09, con DP-05 conservado como antecedente diferido por A-06;
- mantiene la arquitectura de la constitución y la dirección aceptada en `architecture.md`;
- empieza por la creación de exámenes, sigue con el guardado opcional en banco privado y continúa con hojas;
- usa datos sintéticos y políticas `TEST` para desbloquear desarrollo;
- convierte las decisiones institucionales en compuertas de operación, no en excusas para no diseñar;
- evita construir funciones diferidas fuera del MVP;
- propone versiones claras hasta `1.0.0` sujeto a aceptación.

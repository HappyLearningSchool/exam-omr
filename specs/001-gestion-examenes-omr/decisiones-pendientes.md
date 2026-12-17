# Decisiones pendientes y análisis de brechas

**Fecha** 2026-11-27\
**Actualización** 2026-12-15 · DP-09 incorpora el banco privado de construcción progresiva y deja la compartición institucional fuera del alcance inicial. La discrepancia con DP-05 queda registrada en A-06.\
**Estado** Registro de decisiones aprobadas y cuestiones abiertas. Las propuestas de las secciones pendientes requieren validación.\
**Aprobación institucional (GOV-01, 2026-12-15)** La especificación completa de exam-omr (`spec.md` y documentos relacionados) fue aprobada institucionalmente por Federico Esteve (Encargado de TI, fecha comunicada 15/12/2026; evidencia: confirmación comunicada). Esta aprobación no autoriza operaciones administrativas, creación de cuentas, asignación de permisos o modificaciones de infraestructura. Ver [GOV-01](../../docs/gov-01-aprobacion-institucional.md).\
**Registro de decisiones GOV-01 (2026-12-15)** A-06 y D-01 a D-10 fueron registradas con responsable, fecha y evidencia por decisión por Jheinel Brown (responsable del proyecto / responsable técnico según corresponda). Este registro no constituye aprobación institucional individual no documentada; las validaciones técnicas/institucionales indicadas en cada decisión siguen pendientes donde aplique.

## Decisiones aprobadas

| ID | Decisión | Referencia |
|---|---|---|
| DA-01 | El profesor controla sus propias evaluaciones. Puede crearlas, configurarlas y administrarlas, elegir secciones asignadas del mismo curso, generar hojas, recibir y procesar documentos, resolver lecturas dudosas, evaluar manualmente, revisar y corregir dentro de las reglas autorizadas, consultar notas y estadísticas, y confirmar, cerrar y publicar calificaciones. Las operaciones importantes se auditan y se protege la nota oficial. | FR-007, FR-008, FR-010, FR-013, FR-016, FR-019 y FR-024 a FR-027. |
| DA-02 | Antecedente: la gestión académica completa y la integración con Cuaderno de Notas se posponían. Se conserva fuera del MVP la gestión académica completa en exam-omr. La postergación de la integración de lectura queda sustituida por DP-01. | D-01, FR-028. |
| DA-03 | Se preservan las garantías constitucionales de integridad. ID-01 a ID-10 definen las reglas operativas para revisión. Las decisiones institucionales siguen pendientes en D-05. | FR-012, FR-016, FR-025 y RNF-003. |
| DA-04 | El profesor confirma y publica las notas ordinarias de su evaluación sin aprobación administrativa obligatoria. La oficialización exige calificación completa y evidencia admisible. Las correcciones publicadas preservan motivo, responsable, historial y unicidad oficial. | CV-01 a CV-09, FR-024 a FR-026 e ID-10. |

## Decisiones del propietario y trazabilidad de sustituciones

Estas decisiones orientan el producto y autorizan su documentación. La aprobación formal de la institución permanece pendiente cuando corresponda.

| ID | Decisión del propietario | Antecedente y alcance |
|---|---|---|
| DP-01 | Cuaderno de Notas es fuente académica del MVP mediante consulta de solo lectura mediada por Laravel. Las notas definitivas se transcriben manualmente. | Sustituye la postergación de lectura de DA-02 y la propuesta CSV/XLSX como fuente ordinaria. La contingencia sigue pendiente. D-01 y FR-028. |
| DP-02 | MVP exclusivamente online, con recuperación segura ante interrupciones breves. | Sustituye la solicitud intermedia de modo online/offline completo. No incluye colas locales ni sincronización posterior o bidireccional. D-07 y D-09. |
| DP-03 | Solo el docente responsable consulta, confirma y publica ordinariamente. Corrige con motivo e historial. Sin portal de estudiantes o padres y sin transferencia automática. | Acota la propuesta de destinatarios múltiples. D-05, D-06 y D-08. |
| DP-04 | Una versión fija por emisión, cotejo por el docente y reemplazo ordinario solo autorizado por él. | Confirma integridad, QR nuevo, invalidación atómica y trazabilidad. D-03 y D-05. |
| DP-05 | Banco compartido gestionado por docentes autorizados sin aprobación central por publicación ordinaria. El contenido compartido permanece tras su salida. | Confirma autoría e historial. Permisos de retirada, archivo y custodia siguen pendientes. D-02. |
| DP-06 | Android, escáner y carga web se prueban con Letter y A4. Tecnología acepta técnicamente el piloto. | Formatos y umbrales requieren pruebas y aceptación académica y operativa institucional. D-04, D-07, D-09 y D-10. |
| DP-07 | Informes en la aplicación: individuales, por sección, por pregunta y comparación solo si son equivalentes. Exportaciones fuera del MVP. | Sustituye exportación condicionada como posible alcance inicial. D-08 y FR-027. |
| DP-08 | Política de acceso aprobada. Cuentas locales administradas para docentes y administradores con dominio exacto `happylearningschool.net`. Sin cuentas para estudiantes, registro público, credenciales compartidas ni SSO en el MVP. | FR-029 y AI-01 a AI-04. La persona responsable del proyecto está propuesta para el primer nombramiento. Siguen pendientes su designación verificable, la comprobación de la cuenta y la ejecución custodial. |
| DP-09 | Banco privado por profesor, alimentado de forma progresiva desde la creación de exámenes. Cada pregunta nueva puede marcarse individualmente con «Guardar en mi banco»; si no se marca, pertenece solo al examen. La compartición institucional y el banco obligatorio quedan fuera del alcance inicial del MVP. | Acota el alcance inicial descrito en DP-05 sin borrar esa decisión: DP-05 se conserva como antecedente diferido por A-06. No crea cuentas ni permisos nuevos. Detalle en [decisión de diseño](../../docs/decision-diseno-banco-preguntas.md). FR-001, FR-002, FR-003, FR-004, FR-007, FR-009, FR-030 y BP-01, BP-03, BP-06, BP-10. |

## Reglas de esta ronda para revisión

EA-01 a EA-10 de la [especificación](spec.md) definen el comportamiento operativo y la aceptación. Su aplicación a casos sujetos a política usa reglas institucionales aprobadas. Las políticas de prueba no equivalen a decisiones institucionales.

## Antecedentes y validaciones por módulo

La matriz conserva las propuestas previas y sus riesgos. Para el alcance vigente prevalece el registro GOV-01 siguiente. Las validaciones de campo y las políticas institucionales se verifican por separado.

| ID y prioridad | Problema | Recomendación y justificación | Impacto en el MVP | Responsable de decidir |
|---|---|---|---|---|
| D-01 Alta · Fuente académica | Cuaderno de Notas desde el MVP, en solo lectura por Laravel. | Verificar IDs, matrícula activa, permisos, filtros, paginación y capacidades. Las rutas informadas no se probaron desde exam-omr ni en producción. | Bloquea la emisión real si falta padrón verificable. Mantener contexto histórico. | Institución: acceso, responsables, custodia y contingencia. Técnica: contrato y pruebas. |
| D-02 Media · Banco privado; institucional fuera de alcance inicial | DP-09 fija banco privado por profesor, alimentado opcionalmente desde exámenes. DP-05 y FR-002 describen la compartición institucional, ahora diferida. | Cerrar propiedad, revisiones, instantáneas, búsqueda, filtros y autorización por propietario con datos sintéticos. No se implementa publicación entre docentes. | El alcance inicial no depende de matriz institucional de compartición. La custodia y retención del banco privado siguen pendientes; A-06 difiere DP-05. | Institución: documentar custodia y retención del banco privado; aprobar permisos compartidos solo para una fase futura autorizada. |
| D-03 Alta · Emisión y multisección | Una versión fija por emisión. El docente coteja y autoriza reposiciones ordinarias. | Propuesta: evaluación agrupadora y aplicación por oferta con padrón histórico. Mantener ID-10 y unidad vigente de confirmación hasta validar cambios. | Sin equivalencia no se agrupan ofertas. | Institución: equivalencia, unidad de confirmación y publicación, impresión asistida, cambios posteriores y excepciones. |
| D-04 Alta · Plantilla y contrato OMR | Propuesta en revisión: plantilla y versión inmutables, referencias por hoja y página, correlación de intento y validación de evidencia en Laravel. | El equipo cierra contrato, geometría, formatos y límites técnicos, y pilota Letter y A4. Medir lectura de marcas e identificación por separado. Proponer umbrales después de medir. | El contrato fija la versión de emisión y la correlación por intento. El piloto condiciona la elección de plantilla y la aceptación de OMR. La resolución de identidades dudosas sigue sujeta a D-05. | La institución aprueba compatibilidad operativa del papel y tolerancia al error. El equipo recomienda hoja, límites y umbrales con evidencia. |
| D-05 Alta · Integridad documental y resolución de excepciones | Propuesta funcional en revisión. EX-01 a EX-10 definen detección, bloqueo, resolución, evidencia y efectos por estado de nota. | El equipo cierra clasificación, correlación, deduplicación, auditoría e idempotencia. La falta de autoridad o evidencia mantiene bloqueado el caso afectado. Una hoja invalidada no impide usar una reposición elegible por sí sola. | La publicación ordinaria permanece bajo control del profesor. Los conflictos de identidad o vigencia y las disposiciones sobre notas oficiales no pueden resolverse sin política aplicable. | La institución define autoridad para atribuir, elegir evidencia, reponer o invalidar excepcionalmente, soportes admisibles y retención, y cuándo mantener, rectificar o retirar una nota oficial y cómo comunicarlo. |
| D-06 Alta · Expediente oficial | Solo el profesor responsable confirma, publica internamente y consulta. Puede corregir el valor, por ejemplo de 60 a 70, mediante una nueva revisión oficial de la misma calificación, bajo las reglas aplicables. Conservar revisiones consultables con valor anterior y nuevo, responsable, fecha y hora, motivo y estados de confirmación y publicación. CV-08 y EV-09. | Conservar bloqueo de inválidas, ambiguas, conflictos y pendientes. Registrar explícitamente ausencias y exclusiones. Transcripción manual, sin escritura automática. | Sin escala ni disposiciones aplicables no se confirma el conjunto afectado. | Institución: escala, conversión, redondeo, participación, excepciones, corrección y conciliación tras transcripción. |
| D-07 Alta · Captura y puntuación móvil en línea | MVP exclusivamente online. Android captura, lee QR, envía y permite puntuaciones individuales en línea. | Recuperar solo envíos iniciados en línea con copia temporal protegida y clave estable. Consultar el estado cuando proceda y eliminar la copia local al confirmar, cancelar o vencer, preservando el original de Laravel. Sin colas autónomas ni sincronización. | La conectividad real condiciona la aceptación operativa. | Institución: dispositivos y condiciones de uso. Técnica y F-03: duración máxima, protección y claves, cierre o reinicio, estado remoto indeterminado y eliminación segura. RNF-001 y RNF-003. |
| D-08 Media · Informes internos | Solo el docente responsable consulta informes individuales, por sección, por pregunta y comparaciones equivalentes. | Conservar revisiones y denominadores. Exportaciones fuera del MVP. | La equivalencia limita comparaciones, sin impedir la consulta individual. | Institución: detalles autorizados, retención y tratamiento de grupos pequeños. |
| D-09 Alta · Infraestructura y arquitectura técnica | Propuesta en revisión: Laravel modular, PostgreSQL, servicio OMR privado, almacenamiento privado y procesamiento asíncrono. Redis recomendado si el entorno puede operarlo. Cola en PostgreSQL como alternativa de piloto y cola gestionada según el entorno. | Laravel registra recepción, trabajo y evento mediante Transactional Outbox. D-04 y D-07 fijan claves y comprobantes. Reconciliar despachos pendientes, fallos y trabajos sin respuesta. La recuperación es de operaciones iniciadas en línea y conserva los originales ya recibidos. Aplicar idempotencia en ambos sentidos con OMR. Separar auditoría de telemetría y probar restauración. | Arquitectura: cerrar contratos y límites de confianza. Implementación: transacciones, credenciales, idempotencia y recuperación. Despliegue: dimensionamiento, topología, proveedor y objetivos de continuidad. | La institución aprueba alojamiento, residencia, presupuesto, disponibilidad y recuperación. El equipo cierra infraestructura concreta dentro de esas restricciones. |
| D-10 Alta · Calidad de imagen y aceptación OMR | Propuesta funcional en revisión. OM-01 a OM-11 y SC-008 distinguen captura, calidad, ambigüedad, identidad o versión y fallo técnico. | El equipo cierra motivos, indicadores, trazabilidad, regresión y pruebas. Pilotar Letter y A4 con Android, escáneres y carga web. Medir lectura e identidad por separado. Rechazar captura técnicamente inutilizable y conservar para revisión la evidencia académicamente incierta. | Los perfiles y umbrales condicionan la aceptación de captura y OMR. La incertidumbre, invalidez o falta de evidencia se bloquean conforme a D-05 y D-06. | El equipo propone umbrales y metas tras medir. Tecnología acepta técnicamente el piloto. La institución valida operación, reglas académicas, tolerancia y políticas de evidencia y retención. Se pueden posponer indicadores avanzados y optimizaciones específicas. |

## Registro GOV-01 de A-06 y D-01 a D-10 (responsable del proyecto)

**Fecha de registro:** 15/12/2026.\
**Responsable del registro:** Jheinel Brown, responsable del proyecto exam-omr (responsable técnico en D-04, D-07, D-09 y D-10).\
**Alcance del registro:** definición/resolución documentada por el responsable del proyecto para orientar el MVP y la trazabilidad. No constituye aprobación institucional individual donde no exista evidencia institucional independiente. No autoriza operaciones administrativas, creación de cuentas, asignación de permisos ni cambios de infraestructura.

### A-06 — Resolución registrada

- **Decisión:** Diferir DP-05 para una fase posterior y adoptar DP-09 para el MVP inicial.
- **Responsable:** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha:** 15/12/2026 (fecha de registro).
- **Evidencia:** `docs/decision-diseno-banco-preguntas.md`, `specs/001-gestion-examenes-omr/spec.md`, DP-09.
- **Observaciones:** El MVP utilizará un banco privado y progresivo por profesor. El guardado de preguntas será voluntario e individual, desactivado por defecto. DP-05 se conserva como antecedente para una posible fase posterior. FR-002 y BNK-03 quedan fuera del MVP inicial. Resolución registrada por el responsable del proyecto; no se le atribuye aprobación institucional individual no documentada.

### D-01 a D-10 — Respuestas registradas

| ID | Estado registrado | Respuesta | Responsable | Fecha | Evidencia | Nota de validación pendiente |
|---|---|---|---|---|---|---|
| D-01 | Definida | Cuaderno de Notas será la fuente académica de consulta para los datos autorizados. La integración será exclusivamente de lectura. exam-omr no modificará registros ni escribirá calificaciones automáticamente en Cuaderno de Notas. | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/spec.md`, `specs/001-gestion-examenes-omr/architecture.md` y documentación de integración. | Sigue pendiente verificación técnica/autorización institucional de acceso, permisos, IDs, paginación y contingencia. |
| D-02 | Definida para el MVP; custodia institucional a documentar | El banco será privado por profesor y crecerá progresivamente mediante guardado voluntario de preguntas. Las preguntas no guardadas pertenecerán únicamente al examen. La compartición institucional queda diferida conforme a A-06. Las modificaciones posteriores no alterarán exámenes históricos. Se conservará trazabilidad de preguntas archivadas o retiradas. | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 (registro) | `docs/decision-diseno-banco-preguntas.md`, FR-030, BP-10 y DP-09. | Falta documentar custodia/retención institucional del banco privado y cualquier habilitación futura de compartición. |
| D-03 | Definida | Un examen podrá aplicarse a varias secciones del mismo curso y asignatura, pero no a cursos diferentes. Se generarán hojas personalizadas por estudiante con QR que identifique estudiante, examen, versión y documento. Los documentos reemplazados conservarán su historial y podrán invalidarse. | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de exámenes y generación de hojas. | Reglas institucionales de equivalencia/publicación/excepciones siguen sujetas a validación donde aplique. |
| D-04 | Definida; contrato técnico pendiente de validación mediante pruebas | Se utilizará una plantilla de hoja de respuestas con estructura controlada y versión identificable. Laravel administrará la configuración del examen y los documentos. Python, FastAPI y OpenCV procesarán imágenes y devolverán resultados mediante contrato definido. El servicio OMR no tendrá acceso directo a la base de datos ni autoridad para registrar calificaciones oficiales. | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/architecture.md` y documentación de integración OMR. | Pendiente validación técnica por pruebas (plantilla, geometría, umbrales y contrato). |
| D-05 | Definida | Los documentos inválidos, duplicados, reemplazados o con inconsistencias no producirán calificaciones oficiales automáticamente. Las excepciones deberán enviarse a revisión. Se conservarán documentos originales, historial de procesamiento, motivos de rechazo y acciones realizadas. Se mantendrá trazabilidad de operaciones. | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/spec.md` y requisitos de integridad documental y trazabilidad. | Políticas institucionales específicas de resolución/autoridad pueden requerir detalle adicional. |
| D-06 | Definida | Laravel será la autoridad para calcular y registrar las calificaciones oficiales. Se utilizará la escala de evaluación institucional. Una respuesta ausente no se interpretará automáticamente como cero sin aplicar las reglas correspondientes. Las correcciones deberán incluir motivo, responsable e historial. Solo existirá una calificación oficial vigente por estudiante y aplicación de la evaluación, conservando versiones anteriores. | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/spec.md`, requisitos de evaluación y reglas de cálculo. | Detalles operativos de escala/conversión/redondeo institucional deben quedar documentados cuando se aprueben formalmente. |
| D-07 | Definida para el MVP | La aplicación Flutter funcionará en línea durante el MVP. Permitirá capturar documentos mediante cámara y realizar operaciones docentes autorizadas. No se contempla funcionamiento offline en esta primera versión. Se implementarán mecanismos de reintento e idempotencia para evitar registros duplicados ante interrupciones. | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/spec.md` y `specs/001-gestion-examenes-omr/architecture.md`. | Condiciones operativas de dispositivos/conectividad y validaciones de campo pendientes. |
| D-08 | Definida | Se incluirán informes internos sobre exámenes, evaluaciones, resultados y progreso de corrección. El acceso dependerá de los permisos del usuario. Los informes no sustituirán los registros académicos oficiales de Cuaderno de Notas. | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de resultados e informes. | Detalle de permisos/retención de informes queda sujeto a política institucional. |
| D-09 | Definida | Se utilizará una arquitectura compuesta por Laravel como backend modular y autoridad de negocio, Vue 3 con Inertia.js para panel web, Flutter para app móvil y Python con FastAPI y OpenCV para procesamiento OMR. PostgreSQL será la base de datos principal. Se utilizará almacenamiento privado para documentos y procesamiento asíncrono cuando corresponda. | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/architecture.md` y constitución del proyecto. | Decisiones de infraestructura/hosting/presupuesto/continuidad requieren aprobación institucional/operativa según aplique. |
| D-10 | Definida conceptualmente; umbrales y criterios cuantitativos pendientes de validación técnica | El sistema verificará calidad y legibilidad de documentos antes de aceptar resultados del reconocimiento. Las lecturas ambiguas se enviarán a revisión humana y nunca se convertirán automáticamente en calificaciones oficiales. Los umbrales de aceptación, tolerancias y criterios de calidad se definirán y validarán mediante pruebas antes de la puesta en producción. | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 (registro) | `specs/001-gestion-examenes-omr/spec.md`, `specs/001-gestion-examenes-omr/architecture.md` y requisitos de validación OMR. | Umbrales/corpus/métricas de aceptación pendientes de piloto y validación técnica. |

La [matriz de revisión](revision-aprobacion-institucional.md#decisiones-del-proyecto) vincula cada respuesta con sus fichas y requisitos. En D-03, el QR permite a Laravel resolver las referencias de la hoja sin exponer datos personales. En D-06, la unicidad de la nota vigente se aplica por estudiante y aplicación de la evaluación (FR-025); una corrección conserva las revisiones anteriores.

## Consistencia y contradicciones

| ID | Nivel | Hallazgo y tratamiento |
|---|---|---|
| A-01 | Alto | **Alcance de Flutter.** El propietario fijó MVP en línea y registro individual en Android. Las pruebas deben distinguir recuperación de interrupciones de trabajo autónomo fuera del MVP. |
| A-02 | Alto | **Blanco, inválida y ambigua.** FR-020 y EA-03 distinguen una marca incorrecta, un blanco verificado, múltiples marcas inequívocas en preguntas de una sola respuesta y una lectura ambigua. D-06 conserva pendiente la consecuencia académica de las inválidas. |
| A-03 | Medio | **Selección múltiple.** La sección 9.2 presenta el reparto proporcional como opción inicial y la sección 10.2 indica aplicarlo. FR-021 sigue la instrucción explícita y deja precisión y redondeo abiertos. Seleccionar todas las opciones puede obtener la máxima puntuación, consecuencia directa de la regla sin penalización aprobada. |
| A-04 | Alto | **Reposición y duplicados.** ID-02 a ID-10 definen las reglas y su aceptación operativa. D-05 conserva las decisiones institucionales sobre selección de evidencia y efectos en notas ya oficializadas. |
| A-05 | Alto | **Validación cuantitativa.** La calidad OMR y el desempeño aún dependen de perfiles y objetivos. FR-015, FR-017 y RNF-006 permiten diseñar pruebas, y D-04 y D-10 dejan identificados los valores que deben aprobarse antes de cerrar aceptación. |
| A-06 | Alto | **Alcance del banco.** DP-05, FR-002, BP-02 a BP-05, el cierre funcional y las fichas B-01 a B-03 describían originalmente un banco compartido incluido en el MVP. DP-09, FR-030 y BP-10 lo dejan fuera del alcance inicial y exigen banco privado. **Resolución registrada (GOV-01, 2026-12-15, Jheinel Brown, responsable del proyecto exam-omr; evidencia: `docs/decision-diseno-banco-preguntas.md`, `spec.md`, DP-09):** se difiere DP-05 para una fase posterior y se adopta DP-09 para el MVP inicial. DP-05 se conserva como antecedente. FR-002 y BNK-03 quedan fuera del MVP inicial. Registro de responsable del proyecto; no se atribuye aprobación institucional individual no documentada. |

### Cobertura y dependencias

- Los principios I–V se reflejan en RNF-001 a RNF-004. VI y VII se reflejan en RNF-005 y D-10. VIII y IX se reflejan en FR-009 y FR-011 a FR-026, y en RNF-003. X gobierna la aprobación de esta especificación y sus artefactos posteriores.
- Padrón consultado en solo lectura mediante D-01 y FR-028 → selección y emisión de hojas. Banco y rúbricas → versión del examen → plantilla y clave → reconocimiento y evaluación.
- Documentos y páginas → lecturas y revisión → consolidación de calificaciones → informes y correcciones. Versionado, control de acceso e idempotencia atraviesan todo el flujo.
- Casos que debe cubrir el diseño posterior: traslado de estudiante entre secciones, edición concurrente, reenvío después de un fallo parcial, duplicado en dos lotes, resolución de QR ilegible, dos hojas activas, pérdida de una página o recorte de una respuesta escrita y cambio de una rúbrica después de emitir.
- La auditoría anterior contrastó los 27 FR previos a FR-028, seis RNF, escenarios de usuario, ID-01 a ID-10, CV-01 a CV-09, EA-01 a EA-10 y criterios de éxito de la especificación. La auditoría fue documental. La cobertura por tareas corresponde a una etapa posterior de Spec Kit.

## Trazabilidad técnica entre D-01, D-04, D-07 y D-09

| Decisión | Garantía y aceptación relacionada |
|---|---|
| D-01 | Identidad estable y atribución histórica de hojas y notas. FR-008 y FR-028. |
| D-04 | Plantilla exacta de emisión y evidencia por página e intento. FR-011, FR-017, FR-018, RNF-004 e ID-06. |
| D-07 | Original temporal, clave estable, comprobante consultable y autorización y auditoría comunes a web y móvil. FR-014, FR-015, RNF-001 y RNF-002. |
| D-09 | Transactional Outbox, reenvíos idempotentes, reconciliación y unicidad académica. FR-016, FR-018, FR-025, RNF-003 e ID-06 a ID-10. |

Son propuestas técnicas listas para revisión. La aprobación de la especificación y las decisiones institucionales conservan su trámite.

### Trazabilidad de D-05

| Cobertura | Referencias |
|---|---|
| Hojas vigentes en conflicto, reposición e invalidación | EX-01 a EX-04, ID-02 a ID-05, ID-08 y FR-012. |
| Atribución, QR y capturas de página | EX-05 a EX-08, ID-01, ID-06, ID-07, EA-09, FR-018, FR-019 y FR-028. |
| Resolución, idempotencia y auditoría | EX-09, RNF-001, RNF-003 y FR-019. |
| Efectos sobre notas pendientes, confirmadas y publicadas | EX-10, CV-07, CV-08, EA-10, ID-10, FR-025, FR-026 y SC-004. |

### Trazabilidad de D-06

| Cobertura | Referencias |
|---|---|
| Participación, modalidades, parciales y escala | EV-01 a EV-05, EA-01 a EA-04, CV-01 a CV-03 y FR-020 a FR-025. |
| Revisión, confirmación, publicación y concurrencia | EV-06 a EV-08, EV-12, CV-04 a CV-07, EA-05, ID-10, FR-025 a FR-027 y RNF-003. |
| Correcciones, reapertura y eventos | EV-09 a EV-11, CV-08, CV-09, EA-06 a EA-08, EX-10, FR-026 y SC-005. |

### Trazabilidad de D-02

| Cobertura | Referencias |
|---|---|
| Propiedad, guardado optativo, búsqueda y salida del propietario | BP-01, BP-03, BP-05 y BP-10; FR-001, FR-002 y FR-030; RNF-001. |
| Reutilización privada y clasificación | BP-04, BP-06 y BP-07; FR-002, FR-003, FR-007 y FR-008. |
| Instantánea, recursos y auditoría | BP-08 y BP-09; FR-004, FR-009 y FR-030; RNF-001. |
| Tipos, dificultad y puntuación conservados | FR-005, FR-006 y FR-020 a FR-023. |
| Compartición institucional diferida | BP-02, FR-002, DP-05, DP-09 y resolución A-06. |

### Trazabilidad de D-03

| Cobertura | Referencias |
|---|---|
| Configuración, cupos y secciones | EVX-01 a EVX-03, FR-003 a FR-008 y FR-028. |
| Versión, variante, orden y QR | EVX-04 a EVX-06, FR-009 a FR-011, ID-01 y D-04. |
| Cambios, reimpresión, reposición e historial | EVX-07 a EVX-09, FR-009, FR-010, FR-012, BP-08, ID-02, ID-03, ID-08, D-05 y D-06. |
| Consistencia entre impresión, reconocimiento y calificación | EVX-10, FR-016, FR-018, FR-020 a FR-025 y RNF-003. |

### Trazabilidad de D-08

| Cobertura | Referencias |
|---|---|
| Informe individual, sección y aplicación conjunta | INF-01 a INF-03, FR-008, FR-027, EVX-03 y SC-007. |
| Comparación, distribución, aciertos y casos sin nota | INF-04 a INF-08, EVX-05, EA-01 a EA-04, EV-03 a EV-05, FR-020 a FR-025 y SC-007. |
| Visibilidad, exportación y actualización histórica | INF-09 e INF-10, CV-05, CV-06, CV-08, EA-05, EA-08, FR-026, FR-027, RNF-001 y SC-007. |

### Trazabilidad de D-10

| Cobertura | Referencias |
|---|---|
| Captura, geometría y clasificación de marcas | OM-01 a OM-05, FR-014, FR-015, FR-017, EA-03, D-04 y D-07. |
| Identidad, regiones, calidad y aceptación | OM-06 a OM-09 y OM-11, FR-017 a FR-019, CV-01, D-04, D-05 y D-06. |
| Reprocesamiento, piloto y regresión | OM-10, ID-06, ID-09, FR-016, FR-018, RNF-005, RNF-006, D-09 y SC-008. |

### Auditoría previa al plan

El borrador incorpora SC-009 para rastrear el flujo integral de FR-028, FR-007 a FR-019 y FR-023 a FR-027. La aceptación de avisos, reapertura y exportación distingue el comportamiento habilitado del caso diferido. Laravel conserva la persistencia exclusiva de los resultados OMR. El diseño de la deduplicación técnica debe demostrar recuperación sin trasladar esa responsabilidad a Python.

## Prioridad de revisión

La [arquitectura revisada](architecture.md) recoge la dirección técnica aceptada por el propietario. Su modelo de participación agrupadora y aplicación por oferta conserva ID-10 y los bloqueos de D-05. La equivalencia, la unidad de confirmación y publicación y las facultades excepcionales siguen pendientes de validación institucional.

El [formulario de revisión institucional](revision-aprobacion-institucional.md) organiza las respuestas por área y las vincula con D-01 a D-10. Las fichas empiezan pendientes y el formulario distingue la aprobación funcional de la aceptación del piloto.

El [cierre funcional del MVP](cierre-mvp.md) vincula identidad, expediente y perímetro con FR-028, FR-007 a FR-019 y FR-023 a FR-027. La especificación está aprobada. La aceptación del piloto (D-04, D-07, D-09 y D-10; SC-008 y SC-009) requiere resultados antes del uso operativo con datos reales.

Queda verificar los datos mínimos del MVP, la custodia del banco privado, la conservación documental y las políticas de D-05 y D-06 que condicionan la confirmación o corrección. En paralelo, validar plantillas, captura móvil y calidad OMR con muestras representativas. Tras las aprobaciones que condicionan el diseño, continuar con `speckit-plan`. Generar tareas después de aprobar el plan y ejecutar `speckit-analyze` cuando estén disponibles los tres artefactos.

# Decisiones pendientes y análisis de brechas

**Fecha** 2026-11-27\
**Estado** Registro de decisiones aprobadas y cuestiones abiertas. Las propuestas de las secciones pendientes requieren validación.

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

## Reglas de esta ronda para revisión

EA-01 a EA-10 de la [especificación](spec.md) definen el comportamiento operativo y la aceptación. Su aplicación a casos sujetos a política usa reglas institucionales aprobadas. Las políticas de prueba no equivalen a decisiones institucionales.

## Decisiones pendientes por módulo

| ID y prioridad | Problema | Recomendación y justificación | Impacto en el MVP | Responsable de decidir |
|---|---|---|---|---|
| D-01 Alta · Fuente académica | Cuaderno de Notas desde el MVP, en solo lectura por Laravel. | Verificar IDs, matrícula activa, permisos, filtros, paginación y capacidades. Las rutas informadas no se probaron desde exam-omr ni en producción. | Bloquea la emisión real si falta padrón verificable. Mantener contexto histórico. | Institución: acceso, responsables, custodia y contingencia. Técnica: contrato y pruebas. |
| D-02 Media · Banco institucional | Docentes autorizados consultan, reutilizan, editan y publican sin administrador central por publicación ordinaria. | Conservar autoría, versiones, instantáneas y contenido compartido al desvincular. Revocar acceso. | Los permisos restantes condicionan el gobierno del banco. | Institución: retirada, archivo, administración, custodio y retención. |
| D-03 Alta · Emisión y multisección | Una versión fija por emisión. El docente coteja y autoriza reposiciones ordinarias. | Propuesta: evaluación agrupadora y aplicación por oferta con padrón histórico. Mantener ID-10 y unidad vigente de confirmación hasta validar cambios. | Sin equivalencia no se agrupan ofertas. | Institución: equivalencia, unidad de confirmación y publicación, impresión asistida, cambios posteriores y excepciones. |
| D-04 Alta · Plantilla y contrato OMR | Propuesta en revisión: plantilla y versión inmutables, referencias por hoja y página, correlación de intento y validación de evidencia en Laravel. | El equipo cierra contrato, geometría, formatos y límites técnicos, y pilota Letter y A4. Medir lectura de marcas e identificación por separado. Proponer umbrales después de medir. | El contrato fija la versión de emisión y la correlación por intento. El piloto condiciona la elección de plantilla y la aceptación de OMR. La resolución de identidades dudosas sigue sujeta a D-05. | La institución aprueba compatibilidad operativa del papel y tolerancia al error. El equipo recomienda hoja, límites y umbrales con evidencia. |
| D-05 Alta · Integridad documental y resolución de excepciones | Propuesta funcional en revisión. EX-01 a EX-10 definen detección, bloqueo, resolución, evidencia y efectos por estado de nota. | El equipo cierra clasificación, correlación, deduplicación, auditoría e idempotencia. La falta de autoridad o evidencia mantiene bloqueado el caso afectado. Una hoja invalidada no impide usar una reposición elegible por sí sola. | La publicación ordinaria permanece bajo control del profesor. Los conflictos de identidad o vigencia y las disposiciones sobre notas oficiales no pueden resolverse sin política aplicable. | La institución define autoridad para atribuir, elegir evidencia, reponer o invalidar excepcionalmente, soportes admisibles y retención, y cuándo mantener, rectificar o retirar una nota oficial y cómo comunicarlo. |
| D-06 Alta · Expediente oficial | Solo el profesor responsable confirma, publica internamente y consulta. Puede corregir el valor, por ejemplo de 60 a 70, mediante una nueva revisión oficial de la misma calificación, bajo las reglas aplicables. Conservar revisiones consultables con valor anterior y nuevo, responsable, fecha y hora, motivo y estados de confirmación y publicación. CV-08 y EV-09. | Conservar bloqueo de inválidas, ambiguas, conflictos y pendientes. Registrar explícitamente ausencias y exclusiones. Transcripción manual, sin escritura automática. | Sin escala ni disposiciones aplicables no se confirma el conjunto afectado. | Institución: escala, conversión, redondeo, participación, excepciones, corrección y conciliación tras transcripción. |
| D-07 Alta · Captura y puntuación móvil en línea | MVP exclusivamente online. Android captura, lee QR, envía y permite puntuaciones individuales en línea. | Recuperar solo envíos iniciados en línea con copia temporal protegida y clave estable. Consultar el estado cuando proceda y eliminar la copia local al confirmar, cancelar o vencer, preservando el original de Laravel. Sin colas autónomas ni sincronización. | La conectividad real condiciona la aceptación operativa. | Institución: dispositivos y condiciones de uso. Técnica y F-03: duración máxima, protección y claves, cierre o reinicio, estado remoto indeterminado y eliminación segura. RNF-001 y RNF-003. |
| D-08 Media · Informes internos | Solo el docente responsable consulta informes individuales, por sección, por pregunta y comparaciones equivalentes. | Conservar revisiones y denominadores. Exportaciones fuera del MVP. | La equivalencia limita comparaciones, sin impedir la consulta individual. | Institución: detalles autorizados, retención y tratamiento de grupos pequeños. |
| D-09 Alta · Infraestructura y arquitectura técnica | Propuesta en revisión: Laravel modular, PostgreSQL, servicio OMR privado, almacenamiento privado y procesamiento asíncrono. Redis recomendado si el entorno puede operarlo. Cola en PostgreSQL como alternativa de piloto y cola gestionada según el entorno. | Laravel registra recepción, trabajo y evento mediante Transactional Outbox. D-04 y D-07 fijan claves y comprobantes. Reconciliar despachos pendientes, fallos y trabajos sin respuesta. La recuperación es de operaciones iniciadas en línea y conserva los originales ya recibidos. Aplicar idempotencia en ambos sentidos con OMR. Separar auditoría de telemetría y probar restauración. | Arquitectura: cerrar contratos y límites de confianza. Implementación: transacciones, credenciales, idempotencia y recuperación. Despliegue: dimensionamiento, topología, proveedor y objetivos de continuidad. | La institución aprueba alojamiento, residencia, presupuesto, disponibilidad y recuperación. El equipo cierra infraestructura concreta dentro de esas restricciones. |
| D-10 Alta · Calidad de imagen y aceptación OMR | Propuesta funcional en revisión. OM-01 a OM-11 y SC-008 distinguen captura, calidad, ambigüedad, identidad o versión y fallo técnico. | El equipo cierra motivos, indicadores, trazabilidad, regresión y pruebas. Pilotar Letter y A4 con Android, escáneres y carga web. Medir lectura e identidad por separado. Rechazar captura técnicamente inutilizable y conservar para revisión la evidencia académicamente incierta. | Los perfiles y umbrales condicionan la aceptación de captura y OMR. La incertidumbre, invalidez o falta de evidencia se bloquean conforme a D-05 y D-06. | El equipo propone umbrales y metas tras medir. Tecnología acepta técnicamente el piloto. La institución valida operación, reglas académicas, tolerancia y políticas de evidencia y retención. Se pueden posponer indicadores avanzados y optimizaciones específicas. |

## Consistencia y contradicciones

| ID | Nivel | Hallazgo y tratamiento |
|---|---|---|
| A-01 | Alto | **Alcance de Flutter.** El propietario fijó MVP en línea y registro individual en Android. Las pruebas deben distinguir recuperación de interrupciones de trabajo autónomo fuera del MVP. |
| A-02 | Alto | **Blanco, inválida y ambigua.** FR-020 y EA-03 distinguen una marca incorrecta, un blanco verificado, múltiples marcas inequívocas en preguntas de una sola respuesta y una lectura ambigua. D-06 conserva pendiente la consecuencia académica de las inválidas. |
| A-03 | Medio | **Selección múltiple.** La sección 9.2 presenta el reparto proporcional como opción inicial y la sección 10.2 indica aplicarlo. FR-021 sigue la instrucción explícita y deja precisión y redondeo abiertos. Seleccionar todas las opciones puede obtener la máxima puntuación, consecuencia directa de la regla sin penalización aprobada. |
| A-04 | Alto | **Reposición y duplicados.** ID-02 a ID-10 definen las reglas y su aceptación operativa. D-05 conserva las decisiones institucionales sobre selección de evidencia y efectos en notas ya oficializadas. |
| A-05 | Alto | **Validación cuantitativa.** La calidad OMR y el desempeño aún dependen de perfiles y objetivos. FR-015, FR-017 y RNF-006 permiten diseñar pruebas, y D-04 y D-10 dejan identificados los valores que deben aprobarse antes de cerrar aceptación. |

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
| Propiedad, permisos, acceso institucional, archivo y salida del propietario | BP-01 a BP-05, FR-001, FR-002 y RNF-001. |
| Colecciones, reutilización y clasificación | BP-04, BP-06 y BP-07, FR-002, FR-003 y FR-007 a FR-009. |
| Instantánea, recursos y auditoría | BP-08 y BP-09, FR-004, FR-009 y RNF-001. |
| Tipos, dificultad y puntuación conservados | FR-005, FR-006 y FR-020 a FR-023. |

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

El [cierre funcional del MVP](cierre-mvp.md) reúne las aprobaciones institucionales, el alcance propuesto y los criterios de aceptación vinculados con D-01 a D-10. Sus secciones de identidad, expediente y perímetro trazan la aprobación funcional a FR-028, FR-007 a FR-019 y FR-023 a FR-027. La validación documental del piloto vincula D-04, D-07, D-09 y D-10 con SC-008 y SC-009. El borrador sigue pendiente de aprobación. La aceptación técnica con resultados del piloto precede el uso operativo con datos reales.

Primero resolver los datos mínimos del MVP, la política institucional de integridad documental y las excepciones académicas de D-06 que condicionan la confirmación o la corrección. Revisar el alcance móvil, los permisos complementarios y la conservación documental. En paralelo, acordar cómo se validarán plantillas y calidad OMR con muestras representativas. Tras la aprobación de la especificación y de las decisiones que condicionan el diseño, continuar con `speckit-plan`. Generar tareas después de aprobar el plan y ejecutar `speckit-analyze` cuando estén disponibles los tres artefactos.

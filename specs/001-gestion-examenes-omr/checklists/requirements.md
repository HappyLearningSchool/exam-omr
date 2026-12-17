# Lista de calidad de la especificación general

**Fecha** 2026-11-27\
**Actualización** 2026-12-15: FR-030 incorpora el flujo examen-first y guardado optativo; DP-09 deja la compartición institucional fuera del alcance inicial y A-06 registra la contradicción con DP-05.\
**Aprobación institucional** 2026-12-15 (GOV-01): Federico Esteve (Encargado de TI) aprobó la especificación completa de exam-omr (`spec.md` y documentos relacionados). Evidencia comunicada: confirmación de aprobación institucional comunicada por el responsable indicado. Esta aprobación no resuelve individualmente D-01 a D-10 ni A-06. Registro: [GOV-01](../../../docs/gov-01-aprobacion-institucional.md).\
**Especificación** [exam-omr](../spec.md)

- [x] Describe valor, actores, flujo, escenarios, entidades y resultados verificables.
- [x] Los 30 requisitos funcionales, FR-001 a FR-030, tienen identificador y un criterio de aceptación documentado.
- [ ] Completar la aceptación parcial de adjuntos, validación por tipo de pregunta, avance en evaluación consecutiva y selección posterior a cambios de asignación. Rúbricas, reposición y revisión de excepciones cuentan con casos explícitos.
- [x] La especificación enumera cinco tipos de pregunta. La cobertura de aceptación se detalla abajo. La trazabilidad completa al documento de traspaso sigue sin verificar.
- [x] Las tecnologías se citan como restricciones constitucionales y las propuestas se documentan aparte.
- [x] Incluye casos de integridad, dependencias, seguridad, recuperación y trazabilidad.
- [x] Los ejemplos de éxito se pueden verificar sin fijar capacidad máxima o rendimiento.
- [ ] Validar equivalencia multisección, unidad de confirmación y publicación, escala, redondeo, conciliación y facultades excepcionales.
- [ ] Completar criterios cuantitativos de aceptación de captura, OMR y desempeño.
- [x] Se documentó un escenario integral desde la consulta del padrón hasta la corrección publicada (SC-009). Su ejecución requiere un producto y políticas de prueba.
- [ ] Verificar en un entorno autorizado consulta Laravel–Cuaderno de Notas de solo lectura, matrícula activa, estabilidad de IDs, permisos y paginación. La contingencia sigue pendiente.
- [ ] Probar flujo exclusivamente en línea, reintentos idempotentes y preservación de evidencia tras caída OMR, visibilidad solo al docente responsable y ausencia de exportación o escritura automática de notas.
- [x] Registrar A-06 (GOV-01, 2026-12-15): diferir DP-05 para fase posterior y adoptar DP-09 para MVP inicial. Responsable: Jheinel Brown (responsable del proyecto exam-omr). Evidencia: `docs/decision-diseno-banco-preguntas.md`, `spec.md`, DP-09. Registro de responsable del proyecto; no constituye aprobación institucional individual no documentada. FR-002 y BNK-03 permanecen fuera del MVP inicial.
- [x] Registrar respuestas de D-01 a D-10 (GOV-01, 2026-12-15; Jheinel Brown, responsable del proyecto/técnico según decisión). Evidencia documental por decisión registrada. Quedan pendientes las validaciones técnicas/institucionales indicadas en cada ficha (no se declaran aprobaciones institucionales individuales no documentadas).
- [ ] Completar GOV-01: cerrar las validaciones institucionales/técnicas pendientes indicadas en D-01 a D-10 y formalizar evidencias institucionales cuando corresponda.
- [x] Aprobar la especificación completa, incluido FR-030, antes de pasar a planificación. Aprobación institucional registrada (GOV-01, 2026-12-15; Federico Esteve, Encargado de TI; evidencia comunicada).

## Cobertura documental de evaluación

Las referencias son casos documentados. La cobertura parcial y las verificaciones del piloto permanecen abiertas. La ejecución de las pruebas requiere un producto y políticas de prueba explícitas.

| Tema | Regla o aceptación documentada | Brecha o validación pendiente |
|---|---|---|
| Selección única | FR-005, FR-020 y OM-04. Una opción correcta, casos de acierto, error, blanco y marcas múltiples. | Validación de entradas al crear el ítem y efecto de una inválida resuelta por D-06. |
| Selección múltiple | FR-021 comprueba acierto completo, fracción proporcional y ausencia de penalización. | Validar configuración y distinguir ninguna marca verificable de evidencia incompleta en una prueba integral. |
| Verdadero/falso | FR-005 y FR-020. Dos opciones, una correcta y rechazo de múltiples marcas como respuesta válida. | Ejemplos separados de acierto, error y blanco, y política para la inválida. |
| Respuesta corta | FR-022 conserva imagen y permite registrar puntos y parciales según configuración. | Casos negativos de rango, blanco manual e imagen faltante. |
| Desarrollo y procedimiento matemático | FR-023 y EV-04 prueban máximos, parcial y criterios pendientes. | Caso integral de captura, corrección y cómputo con evidencia de desarrollo. |
| Rúbricas y puntuación parcial | CV-02, FR-023 y EV-04 diferencian parcial, cero explícito y criterio pendiente. | Verificar la ejecución con rúbricas de prueba y su conexión con la versión emitida. |
| Blancos e inválidas | EA-03 y OM-04 a OM-05 diferencian blanco verificado, inválida, ambigua y evidencia faltante. | Política de inválidas y blancos manuales en D-06. El piloto valida clasificación de marcas y blancos. |
| Evaluación consecutiva | FR-024 y SC-003 documentan selección por sección y pregunta y reanudación. | Precisar avance al siguiente estudiante y qué ocurre al omitir una respuesta. |
| Guardado y recuperación | FR-024 y CV-02 contemplan guardado automático, recuperación de avances y criterios pendientes. | Probar interrupciones antes y después del guardado, estado remoto y edición concurrente. |

- [ ] Verificar corrección autorizada de 60 a 70 con la misma identidad lógica, una revisión oficial nueva y la revisión anterior consultable, incluidos estados de confirmación y publicación. CV-08 y EV-09.
- [ ] Verificar recuperación de un envío iniciado en línea: copia temporal protegida, distinción entre pendiente y recibido, consulta de estado, reintento con la misma identidad y purga local sin afectar Laravel. D-07 y F-03.
- [ ] Definir duración máxima, gestión de claves, cierre o reinicio, estado remoto indeterminado y eliminación segura. RNF-001 y RNF-003.

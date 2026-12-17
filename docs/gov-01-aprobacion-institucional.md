# GOV-01 — Registro de aprobación institucional de la especificación

**Proyecto:** exam-omr  
**Documento:** GOV-01  
**Fecha de registro:** 2026-12-15  
**Estado:** Aprobación de especificación completa registrada; GOV-01 no queda completamente cerrado.

## 1. Registro de aprobación

| Campo | Valor |
|---|---|
| Responsable institucional | Federico Esteve |
| Cargo | Encargado de TI |
| Fecha comunicada | 15/12/2026 |
| Alcance aprobado | Especificación completa del proyecto exam-omr, incluyendo `specs/001-gestion-examenes-omr/spec.md` y sus documentos relacionados. |
| Evidencia comunicada | Confirmación de aprobación institucional comunicada por el responsable indicado. |
| Resultado registrado | Especificación completa aprobada. |

## 2. Alcance y límites de esta aprobación

Esta aprobación registra la conformidad institucional con la especificación completa presentada y su alcance funcional/técnico documentado.

Esta aprobación **no** implica por sí sola:

- Resolución individual de las decisiones pendientes D-01 a D-10.
- Resolución formal de la contradicción A-06 (DP-05 / DP-09).
- Autorización automática de operaciones administrativas.
- Creación de cuentas ni asignación de permisos.
- Modificaciones de infraestructura, `.env`, base de datos ni secretos.
- Ejecución de comandos custodiales.

## 3. Registro posterior de A-06 y D-01 a D-10 (responsable del proyecto)

**Fecha de registro:** 2026-12-15  
**Responsable:** Jheinel Brown (responsable del proyecto exam-omr; responsable técnico del proyecto en D-04, D-07, D-09 y D-10).

Se registran respuestas para A-06 y D-01 a D-10 con evidencia documental indicada por decisión. Este registro **no** constituye aprobación institucional individual no documentada. Las validaciones técnicas o institucionales señaladas en cada decisión permanecen pendientes donde aplique.

### A-06
- **Decisión:** Diferir DP-05 para una fase posterior y adoptar DP-09 para el MVP inicial.
- **Evidencia:** `docs/decision-diseno-banco-preguntas.md`, `specs/001-gestion-examenes-omr/spec.md`, DP-09.
- **Efecto:** MVP con banco privado y progresivo por profesor; guardado voluntario e individual, desactivado por defecto. DP-05 se conserva como antecedente. FR-002 y BNK-03 quedan fuera del MVP inicial.

### D-01 a D-10
| ID | Estado registrado | Responsable | Fecha | Evidencia | Validación pendiente |
|---|---|---|---|---|---|
| D-01 | Definida | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 | `spec.md`, `architecture.md`, documentación de integración | Verificación técnica/autorización institucional de acceso, permisos, IDs, paginación y contingencia |
| D-02 | Definida para MVP; custodia institucional a documentar | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 | `decision-diseno-banco-preguntas.md`, FR-030, BP-10, DP-09 | Custodia/retención institucional del banco privado; compartición futura solo si se habilita fase posterior |
| D-03 | Definida | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 | `spec.md`, requisitos funcionales de exámenes y generación de hojas | Reglas institucionales específicas de equivalencia/publicación/excepciones donde aplique |
| D-04 | Definida; contrato técnico pendiente de validación mediante pruebas | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 | `architecture.md`, documentación de integración OMR | Validación técnica por pruebas de plantilla/contrato/geometría |
| D-05 | Definida | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 | `spec.md`, requisitos de integridad documental y trazabilidad | Detalle institucional de autoridades/resolución de excepciones donde aplique |
| D-06 | Definida | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 | `spec.md`, requisitos de evaluación y reglas de cálculo | Formalización operativa de escala/conversión/redondeo institucional |
| D-07 | Definida para MVP | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 | `spec.md`, `architecture.md` | Condiciones operativas de dispositivos/conectividad y validación de campo |
| D-08 | Definida | Jheinel Brown, responsable del proyecto exam-omr | 15/12/2026 | `spec.md`, requisitos funcionales de resultados e informes | Permisos/retención de informes según política institucional |
| D-09 | Definida | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 | `architecture.md`, constitución del proyecto | Aprobación institucional/operativa de infraestructura, hosting, presupuesto y continuidad |
| D-10 | Definida conceptualmente; umbrales y criterios cuantitativos pendientes de validación técnica | Jheinel Brown, responsable técnico del proyecto | 15/12/2026 | `spec.md`, `architecture.md`, requisitos de validación OMR | Umbrales/corpus/métricas de aceptación por pruebas/piloto |

## 4. Implicación documental

- La aprobación de la especificación completa por Federico Esteve (15/12/2026) queda registrada.
- A-06 y D-01 a D-10 quedan registradas con responsable/fecha/evidencia del responsable del proyecto/técnico.
- DP-05 se conserva como antecedente histórico/documental; A-06 lo difiere para una fase posterior.
- GOV-01 no se declara completamente cerrado hasta que las validaciones institucionales/técnicas pendientes sean resueltas o aceptadas formalmente según corresponda.

## 5. Trazabilidad

- Especificación: `specs/001-gestion-examenes-omr/spec.md`
- Decisiones: `specs/001-gestion-examenes-omr/decisiones-pendientes.md`
- Cierre MVP: `specs/001-gestion-examenes-omr/cierre-mvp.md`
- Revisión institucional: `specs/001-gestion-examenes-omr/revision-aprobacion-institucional.md`
- Checklist: `specs/001-gestion-examenes-omr/checklists/requirements.md`
- Plan: `docs/plan-implementacion-mvp.md`
- Decisión de diseño: `docs/decision-diseno-banco-preguntas.md`

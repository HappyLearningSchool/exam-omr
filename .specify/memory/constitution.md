<!--
Sync Impact Report
Versión: plantilla inicial sin ratificar → 1.0.0
Principios: los cinco marcadores genéricos se sustituyeron por los diez
principios aprobados (I–X), de Arquitectura general a Desarrollo guiado
por especificaciones.
Secciones incorporadas: Decisiones pendientes y Gobernanza del proyecto.
Secciones eliminadas: ninguna. Se retiraron los ejemplos de la plantilla.
Seguimiento: las decisiones abiertas constan en Decisiones pendientes.
No quedan marcadores de plantilla.
Retirar este informe temporal antes del commit.
-->

# Constitución de exam-omr

## Principios fundamentales

### I. Arquitectura general

Laravel debe mantenerse como **monolito modular**. Cada módulo tendrá una
responsabilidad de negocio explícita y cada regla académica tendrá un único módulo
responsable. La arquitectura distinguirá cuatro componentes: frontend web,
aplicación móvil, backend Laravel y servicio OMR. Los módulos de negocio
permanecerán dentro de Laravel. El servicio OMR se limitará al procesamiento
documental y al reconocimiento de respuestas.

### II. Presentación y responsabilidades por componente

| Componente | Responsabilidad |
|---|---|
| **Frontend web — Vue 3 e Inertia.js** | Será el panel principal de administración y gestión académica, integrado con Laravel mediante Inertia.js. Podrá gestionar usuarios, estudiantes, asignaturas, preguntas, exámenes, plantillas, documentos, calificaciones y reportes según el alcance de las especificaciones funcionales aprobadas. |
| **Aplicación móvil — Flutter** | Se dedicará principalmente a escanear códigos QR, identificar estudiantes y exámenes, y registrar puntuaciones de evaluaciones manuales. Consumirá la API REST de Laravel para consultar información y enviar puntuaciones. |
| **Backend — Laravel** | Será responsable de la lógica de negocio, la autenticación, la autorización, la API y la persistencia. Validará las operaciones de ambas interfaces y será la autoridad sobre la evaluación académica y los registros oficiales. |
| **Servicio OMR — Python, FastAPI y OpenCV** | Recibirá documentos, los procesará y devolverá a Laravel las marcas detectadas, las lecturas ambiguas y los fallos. Quedará excluido de la escritura directa en la base de datos y de la modificación de registros académicos oficiales. Laravel validará y persistirá los resultados. Durante el MVP, el servicio OMR expondrá únicamente su interfaz técnica. |

### III. Base de datos e información académica

Laravel será el único componente autorizado para persistir resultados OMR y crear
o modificar registros académicos oficiales. La persistencia debe proteger la
integridad de las relaciones y aplicar de forma atómica los cambios que deban
registrarse juntos. Cada migración debe contemplar los datos existentes y
documentar cómo recuperarlos si falla.

### IV. Seguridad, autenticación y códigos QR

Laravel debe verificar la identidad y los permisos en cada operación protegida,
incluido el acceso al registro concreto cuando corresponda. Los códigos QR deben
emplear identificadores seguros y limitar su contenido a la información necesaria
para identificar al estudiante o al examen. Escanear un QR inicia la
identificación. Laravel debe aplicar los controles de autenticación y autorización
antes de permitir la consulta o el registro de información.

Los componentes deben operar con el mínimo privilegio, validar las entradas que
reciben y mantener los secretos fuera del repositorio. Los registros técnicos
deben limitar los datos personales a los necesarios para su propósito.

### V. Diseño y versionado de interfaces

La API REST para Flutter, la integración de Vue 3 con Laravel mediante Inertia.js
y el contrato entre Laravel y el servicio OMR deben definir sus entradas,
salidas, errores y requisitos de autorización. Los cambios compatibles deben
preservar el comportamiento acordado con sus consumidores. Los cambios
incompatibles en la API REST o en el contrato OMR deben introducirse mediante una
nueva versión y un plan de transición. Los cambios en las páginas de Inertia
deben coordinarse con el código Vue que consume sus datos.

### VI. Calidad del código y convenciones

Cada componente debe seguir las convenciones acordadas para su tecnología. Las
reglas de negocio deben mantenerse en el módulo responsable de Laravel y
reutilizarse desde los puntos de entrada web y móvil. Cada cambio debe pasar las
comprobaciones de calidad aplicables antes de integrarse.

### VII. Pruebas automatizadas

Las pruebas deben verificar por separado el reconocimiento OMR y la evaluación
académica. Las reglas de calificación deben contar con pruebas unitarias para los
casos automáticos, manuales y mixtos que definan las especificaciones. Las
interacciones entre componentes deben cubrirse con pruebas de integración o de
contrato. Los flujos aprobados de presentación y acceso mediante QR deben
verificarse según sus criterios de aceptación. Los defectos reproducibles que se
corrijan deben contar con pruebas de regresión.

### VIII. Evaluación, integridad y trazabilidad de las calificaciones

El reconocimiento de respuestas y la evaluación académica deben ser procesos
independientes. Python identifica las marcas. Laravel aplica las claves de
respuestas, las reglas de evaluación y las puntuaciones, y calcula las
calificaciones oficiales.

- **Evaluaciones automáticas.** Laravel debe calcular la calificación a partir
  de las marcas reconocidas y validadas, aplicando la clave de respuestas y las
  reglas correspondientes.
- **Evaluaciones manuales.** Laravel debe validar las puntuaciones registradas y
  aplicar las reglas de evaluación y de cálculo que correspondan.
- **Evaluaciones mixtas.** Laravel debe combinar los resultados automáticos y las
  puntuaciones manuales conforme a las reglas aprobadas para la evaluación.

Cada calificación oficial debe vincularse con sus datos de origen y con la
versión de las reglas aplicadas. Cuando corresponda, la trazabilidad debe incluir
la clave de respuestas utilizada, el registro de puntuación manual, la evidencia
documental y la versión del procesamiento OMR. Toda corrección debe conservar el
valor previo y registrar quién la realizó, cuándo y por qué. Los reintentos de
envío o procesamiento deben evitar registros oficiales duplicados.

### IX. Procesamiento de PDF y reconocimiento OMR

El servicio OMR debe validar los documentos conforme a los formatos y límites
especificados y vincular cada resultado con su documento y página de origen.
Debe distinguir las marcas reconocidas, las lecturas ambiguas y los fallos de
procesamiento. Laravel debe validar los resultados recibidos antes de
persistirlos. Una lectura ambigua solo podrá contribuir a una calificación
oficial después de resolverse conforme a una regla aprobada.

### X. Desarrollo guiado por especificaciones

Cada funcionalidad debe partir de una especificación aprobada con criterios de
aceptación verificables. El plan y las tareas de Spec Kit deben prepararse antes
de implementar. Si cambia el alcance, una regla académica o un contrato, deben
actualizarse los artefactos afectados antes de implementar el cambio. La revisión
debe comprobar la correspondencia entre los requisitos, la implementación y las
pruebas.

## Decisiones pendientes

| Tema | Qué queda por definir en las especificaciones y los planes |
|---|---|
| **Alcance web, móvil y QR** | Operaciones de cada interfaz en el MVP y formato, generación y ciclo de vida de los identificadores QR. |
| **Integración OMR** | Entrega de documentos, recepción de resultados y manejo de fallos y reintentos entre Laravel y FastAPI. |
| **Datos académicos** | Motor de base de datos, origen de los registros académicos y plazos de conservación de datos y documentos. |
| **Seguridad y contratos** | Mecanismos de autenticación web y móvil, roles y permisos, autenticación entre Laravel y FastAPI y convención de versionado de la API. |
| **Evaluación y reconocimiento** | Reglas de cálculo para cada modalidad, permisos de corrección, formatos y plantillas admitidos, criterios de calidad OMR y procedimiento para resolver lecturas ambiguas. |
| **Calidad y pruebas** | Convenciones verificables y comprobaciones mínimas para integrar cambios. |

## Gobernanza

Cada plan y revisión de cambios debe comprobar el cumplimiento de los principios
aplicables. Toda excepción debe documentar su motivo, alcance y vigencia y recibir
aprobación explícita. Las enmiendas deben identificar los principios afectados y
su impacto en las especificaciones, los planes y los contratos vigentes.

La constitución seguirá versionado semántico. Los cambios incompatibles de
gobernanza incrementarán la versión mayor, los principios nuevos o las
ampliaciones sustanciales incrementarán la versión menor y las aclaraciones
incrementarán la versión de parche.

**Versión**: 1.0.0 | **Ratificada**: 2026-11-27 | **Última modificación**: 2026-11-27

# Auditoría de seguridad de dependencias · EXM-01A tras T001–T007

**Fecha:** 15/12/2026 · **Rama:** `feature/exm-01a-drafts` · **Alcance:** árbol instalado y versiones bloqueadas, sin actualizar dependencias.

**Prioridad: Laravel.** Los seis avisos de Composer afectan a una dependencia directa de ejecución y tienen corrección en la misma rama mayor. Los cuatro paquetes que señala npm pertenecen a herramientas de prueba. Ningún hallazgo demuestra por sí solo que una ruta de exam-omr sea vulnerable.

| Comando | Resultado | Salida |
|---|---|---|
| `composer audit --format=json` | 6 avisos de severidad media en `laravel/framework` | 1 |
| `npm audit --json` | 4 paquetes de severidad moderada; 4 avisos originales en dos de ellos | 1 |
| `npm audit --omit=dev` | 0 vulnerabilidades reportadas | 0 |

Los códigos 1 corresponden a hallazgos. Todas las dependencias npm directas están en `devDependencies`; omitirlas no evalúa el JavaScript compilado. La clasificación de los cuatro paquetes como herramientas de prueba se basa en `npm ls glob minimatch editorconfig js-beautify @vue/test-utils`.

## Composer: seis avisos

Para **C1–C6**: `laravel/framework` **13.45.0**, dependencia **directa** de ejecución, severidad **media** (`medium`). Cada enlace identifica el aviso publicado. Los intervalos separados por «o» son alternativas.

| ID y fuente | Versiones vulnerables | Primeras corregidas por rama | Impacto potencial en exam-omr |
|---|---|---|---|
| C1 · [GHSA-4829-mfp9-g3rr](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr) · `PKSA-t3j2-z489-s8s7` | `<12.77.0` o `>=13.0.0 <13.46.0` | 12.77.0 / **13.46.0** | Una condición de consulta podría cambiar de significado y devolver registros fuera del filtro esperado. No se encontraron llamadas a `whereRelation`, `wherePivot` ni `whereNot` en `app/`. Revisar al incorporar filtros por docente. |
| C2 · [GHSA-mgcq-m6gm-6rf9](https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9) · `PKSA-3hwq-8887-7jyg` | `<12.76.0` o `>=13.0.0 <13.46.0` | 12.76.0 / **13.46.0** | `TrustProxies` podría generar enlaces hacia otro dominio al interpretar el prefijo reenviado. Afectaría a enlaces absolutos y, si se incorpora, a recuperación de contraseña. |
| C3 · [GHSA-95r9-r7qm-3h5q](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q) · `PKSA-5dj2-fd25-jhbd` | `<12.76.0` o `>=13.0.0 <13.46.0` | 12.76.0 / **13.46.0** | Agotamiento de memoria al generar errores de validación de listas con comodines. Relevante para el futuro formulario de preguntas y opciones. T001–T007 aún no implementan ese formulario. |
| C4 · [GHSA-584h-q53v-xhgf](https://github.com/laravel/framework/security/advisories/GHSA-584h-q53v-xhgf) · `PKSA-wc5q-4dzj-9kcd` | `<12.76.0` o `>=13.0.0 <13.46.0` | 12.76.0 / **13.46.0** | Un prefijo reenviado sin validar podría alterar URL generadas y enlaces enviados por correo. Se conserva como registro separado de C2 porque Composer devuelve dos identificadores distintos. |
| C5 · [GHSA-ghf7-h74p-xxrm](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm) · `PKSA-xdzw-wz88-g4fr` | `<12.76.0` o `>=13.0.0 <13.46.0` | 12.76.0 / **13.46.0** | Posible inyección de HTML en atributos de recursos de Vite si se confía en un prefijo reenviado inseguro. `resources/views/app.blade.php` ya usa `@vite`; la exposición depende del despliegue. |
| C6 · [GHSA-fm9p-5jp3-v552](https://github.com/laravel/framework/security/advisories/GHSA-fm9p-5jp3-v552) · `PKSA-h3t8-9js4-fnmt` | `<12.76.0` o `>=13.0.0 <13.46.0` | 12.76.0 / **13.46.0** | Una redirección que dependa de `enforceSameOrigin()` podría salir del sitio. `SessionController` redirige a rutas nombradas y no se encontró uso directo de ese método en `app/`. |

**Contexto de C2, C4 y C5:** `bootstrap/app.php` no configura explícitamente `trustProxies` y `routes/web.php` no declara recuperación de contraseña. No se verificó la infraestructura de proxy. La revisión estática no descarta llamadas internas del framework.

**Recomendación compatible para cada aviso C1–C6:** evaluar una actualización de Laravel dentro de `^13.0` a **13.46.0 como mínimo**, preferentemente la revisión 13.x mantenida que supere una nueva auditoría. `composer show laravel/framework` confirmó la instalada; `composer show laravel/framework 13.46.0 --all` confirmó la publicación. `composer prohibits laravel/framework 13.46.0 --locked` no encontró restricciones instaladas incompatibles. Esto no sustituye resolver y probar el cambio en una intervención autorizada.

## npm: cuatro paquetes afectados

Árbol observado, con `minimatch` compartido entre ambas ramas:

```text
@vue/test-utils 2.4.11
└── js-beautify 1.15.4
    ├── editorconfig 1.0.7 → minimatch 9.0.9
    └── glob 10.5.0        → minimatch 9.0.9
```

Los cuatro son **transitivos de desarrollo**, de severidad **moderada** (`moderate`). npm agrupa por paquete y propaga el riesgo a sus consumidores; `editorconfig` y `js-beautify` no añaden avisos originales. Las versiones publicadas y restricciones se cotejaron con el [registro npm](https://registry.npmjs.org/) y los manifiestos instalados.

| Paquete instalado | Intervalo afectado según npm | Corrección disponible y compatibilidad | Impacto potencial |
|---|---|---|---|
| `editorconfig` 1.0.7 | `1.0.3 - 3.0.2` | Hereda N3–N4. 4.0.3 usa `minimatch ~11.0.10`, fuera de `^1.0.4` exigido por `js-beautify`. | Procesamiento costoso o selección incorrecta de reglas de formato en pruebas o CI. |
| `glob` 10.5.0 | `<=14.0.5` | N1–N2: 14.0.6 cubre ambos avisos propios; comprobar además `minimatch >=11.0.8`. 15.0.5 usa `^11.0.13`. Ambas quedan fuera de `^10.4.2`. | Recorridos de archivos que consuman recursos o incluyan rutas que debían omitirse durante tareas de desarrollo. |
| `js-beautify` 1.15.4 | `>=1.14.9` | Sin versión posterior corregida identificada. La publicada 2.0.3 aún requiere `glob ^13.0.6` y `editorconfig ^3.0.2`. | Hereda los problemas de sus herramientas de formato y búsqueda; podría afectar a la disponibilidad o fidelidad de las pruebas. |
| `minimatch` 9.0.9 | `7.0.0 - 11.0.7` | 11.0.8 cubre N3–N4. Fuera de `^9.0.1` y `^9.0.4` exigidos por los consumidores instalados. | Mayor consumo de recursos o coincidencias incorrectas de archivos en herramientas de desarrollo. |

### Cuatro avisos originales del campo `via`

Los intervalos siguientes son específicos de cada aviso. La versión indicada corrige ese aviso, no necesariamente los demás del paquete.

| ID y fuente | Paquete instalado | Versiones vulnerables | Primera corregida | Efecto potencial en pruebas o CI |
|---|---|---|---|---|
| N1 · [GHSA-3g3m-2fjr-6pw4](https://github.com/advisories/GHSA-3g3m-2fjr-6pw4) | `glob` 10.5.0 | `>=9.0.0 <13.0.7` | 13.0.7 | Una búsqueda cancelada podría continuar consumiendo tiempo y recursos. |
| N2 · [GHSA-c6wh-w8c3-cv3g](https://github.com/advisories/GHSA-c6wh-w8c3-cv3g) | `glob` 10.5.0 | `<=14.0.5` | 14.0.6 | Una exclusión absoluta podría no aplicarse en determinadas rutas de trabajo, incorporando archivos inesperados. |
| N3 · [GHSA-g3hv-75wg-m249](https://github.com/advisories/GHSA-g3hv-75wg-m249) | `minimatch` 9.0.9 | `>=7.0.0 <11.0.1` | 11.0.1 | El procesamiento de patrones podría agotar recursos y bloquear tareas automatizadas. |
| N4 · [GHSA-c859-jr93-m5j4](https://github.com/advisories/GHSA-c859-jr93-m5j4) | `minimatch` 9.0.9 | `>=7.4.0 <=11.0.7` | 11.0.8 | El escape de nombres literales podría incluir o excluir archivos incorrectamente. |

**Recomendación para N1–N4:** no se identificó una actualización compatible que elimine estos avisos manteniendo los rangos actuales. Aunque npm devuelve `fixAvailable: true`, las versiones corregidas quedan fuera de los rangos de sus consumidores. `@vue/test-utils` está fijado en 2.4.11 y la versión publicada 2.6.0 todavía solicita `js-beautify ^2.0.0`. Revisar la cadena cuando se publique una combinación corregida y comprobar el árbol resuelto antes de adoptarla. No forzar versiones mayores transitivas. Mientras tanto, limitar las tareas de formato y pruebas a entradas de confianza.

## Seguimiento

1. Priorizar C1–C6 antes de exponer el editor a usuarios reales. Tras un cambio autorizado, revisar inicio de sesión, redirecciones, recursos Vite, permisos y validación de listas.
2. Repetir ambas auditorías tras cualquier cambio de bloqueo. Comparar identificadores y árbol instalado, no solo totales: los registros de avisos pueden cambiar.

Esta auditoría fue de solo lectura sobre las dependencias. No se ejecutaron actualizaciones, correcciones automáticas, migraciones ni pruebas de aplicación.

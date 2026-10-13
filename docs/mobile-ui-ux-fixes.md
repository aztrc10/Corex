# Corex: fixes de UI y UX móvil

**Fecha:** 10 de octubre de 2026, America/Mexico_City.  
**Entorno:** producción, https://corex.codes, cuenta de prueba suministrada por el propietario.  
**Veredicto:** ⚠️ La base funciona; hay problemas de navegación y recuperación que conviene resolver antes de considerar pulida la experiencia móvil.

## Alcance y método

Recorrido manual mediante navegador, con tamaños móviles, clics simples y dobles, cambios rápidos de navegación, formularios válidos e inválidos, recarga y consulta del DOM renderizado. Se revisó el código local para respaldar causas y propuestas, sin modificarlo. Referencia local: commit `dff969c4`; no se verificó que ese commit sea exactamente el desplegado.

Configuración usada: **Programación competitiva**, nivel **Intermedio**, objetivo **Tier 5 · Especialista**, jueces **Codeforces, AtCoder y CSES**, sin rating y sin patrones declarados como dominados. Se completó el tutorial de 14 pasos.

Anchos CSS medidos: **320, 354, 360, aproximadamente 375, 391 y 430 px** en vertical; **767, 768 y 832 px** para transiciones de navegación y horizontal. Las alturas incluyeron 568, 667, 800, 844 y aproximadamente 932 px; horizontal a 391 px de alto. Se registran dimensiones efectivas del navegador, no modelos de teléfono. No todas las combinaciones se aplicaron a cada ruta.

La revisión final se limita al software autenticado, conforme a la indicación del propietario. El cierre y reapertura de sesión se usaron para comprobar persistencia. Las pantallas públicas exploradas antes de esa indicación no forman parte de los hallazgos de este informe.

## Revisión con skills de UI

Se aplicaron `better-interface` y sus seis dominios (`better-accessibility`, `better-layout`, `better-writing`, `better-typography`, `better-colors` y `better-ui`), junto con `ux-heuristics-review`. Las recomendaciones respetan Vue 3, Tailwind CSS 4, los controles compartidos Base*, Inter/JetBrains Mono y los tokens de tema existentes. No se propone sustituir el sistema visual.

**Estado:** propuestas pendientes de implementar. Alta significa pérdida de trabajo, contenido importante oculto o acción engañosa; Media, fricción recuperable. El orden combina impacto y alcance. M01 y M02 se agrupan por el mismo problema de orientación, aunque necesitan ajustes en router y transiciones locales.

### Backlog consolidado

Las rutas siguientes son relativas a `frontend/src/`; los detalles posteriores incluyen enlaces y evidencia.

| Severidad | Dominio | Ubicación | Antes | Después propuesto | Por qué |
| --- | --- | --- | --- | --- | --- |
| Alta · M03 | UI / recuperación | `features/reports/components/ReportForm.vue:83`; `features/reports/pages/ReportCreatePage.vue:50` | Salir borra patrón, resultado y duración sin aviso. | Borrador por cuenta y sesión; restaurar al volver, limpiar al guardar o descartar. | Evita perder trabajo por un toque accidental. |
| Alta · M01 + M02 | Layout | `app/router/index.ts:216`; `features/problems/pages/ProblemIndexPage.vue:140`; `features/reports/pages/ReportCreatePage.vue:69` | Rutas, resultados paginados y confirmaciones conservan una posición inadecuada. | Mostrar y enfocar el inicio del contenido nuevo; restaurar scroll únicamente al volver en historial. | Devuelve contexto y hace visible la confirmación. |
| Alta · M04 | Layout | `features/roadmap/pages/RoadmapPage.vue:32`; `features/roadmap/components/RoadmapDetailWindow.vue:11` | Al pasar a horizontal, el título del detalle queda fuera de pantalla. | Mantener selección visible y panel dentro de la altura disponible al cambiar de presentación. | Recupera acceso al contenido y cierre. |
| Alta · M05 | Escritura | `features/review/pages/ReviewQueuePage.vue:130`; `features/reports/components/ReportFeedbackCard.vue:128` | “Registrar otro intento” termina la sesión guiada. | Último paso: “Terminar repaso”; pasos intermedios: “Siguiente repaso”. | La etiqueta debe anticipar la acción real. Fix localizado que puede resolverse primero. |
| Media · M06 | Layout / estado | `shared/components/data/BaseFilterBar.vue:16` | Persisten filtros aunque el panel cerrado no los indica. | Contador de filtros activos, resumen y limpiar accesible. | Explica por qué faltan resultados. |
| Media · M07 | Layout | `features/onboarding/composables/useSpotlight.ts:139` | Centrar una sección alta oculta el contenido explicado. | Objetivo pequeño por paso; alinear al inicio cuando exceda la altura disponible. | Mantiene tutorial y explicación conectados. |

### Cobertura de las skills

| Dominio | Evidencia inspeccionada | Resultado y límites |
| --- | --- | --- |
| Accesibilidad | DOM de errores, controles táctiles y pseudoelementos; modal a 320 px. | Los enlaces “Abrir” sí amplían su área a 44 × 44 px. No se certifica WCAG: lector de pantalla, recorrido completo de teclado y zoom 200% no verificados. |
| Layout | Rutas internas, listas, formularios, roadmap y tutorial entre 320 y 832 px. | M01, M02, M04, M06 y M07. Sin overflow global en las muestras indicadas; safe areas físicas pendientes. |
| Escritura | Etiquetas, validación, estados vacíos y confirmaciones observadas. | M05 confirmado. “Por repasar” requiere aclarar su ventana temporal; propuesta separada. |
| Tipografía | Títulos largos reales, reporte personalizado y truncamiento en problemas asociados. | Mejorar recuperación del título completo con toque. No se verificaron todas las métricas tipográficas ni fuentes de respaldo. |
| Color | Inspección visual en claro y oscuro. | Sin defecto de color confirmado. Contraste numérico de todos los estados no verificado; no se recomienda cambiar colores por apreciación visual. |
| Pulido UI | Doble clic, navegación rápida, guardado, feedback, modal y objetivos táctiles. | M03 confirmado; no se observaron intentos duplicados. Animaciones a velocidad reducida y preferencia de movimiento reducido no verificadas. |

## Hallazgos confirmados

### M01 · Alta · Las pantallas nuevas heredan el scroll de la anterior

**Heurísticas:** H1, visibilidad del estado; H4, consistencia; H7, eficiencia.

**Reproducción:** en Problemas, bajar hasta la paginación y cambiar a Roadmap usando la barra inferior. La nueva sección aparece cerca del final de su contenido: título, filtros y pestañas quedan arriba, fuera de la vista. También se observó al pasar entre otras secciones.

**Evidencia medida:** después de paginar Problemas, `scrollY ≈ 3683 px`; al abrir Roadmap a 320 px, `scrollY ≈ 486 px` y su `h1` estaba a `−385 px` del borde superior.

**Impacto:** el usuario llega a una pantalla sin contexto y debe adivinar que necesita subir. En móvil afecta casi todo el recorrido.

**Corrección propuesta:** al navegar a una sección distinta, colocar el encabezado principal debajo del header y gestionar el foco. Mantener la restauración de posición al usar Atrás/Adelante. Respetar las excepciones del tutorial y los enlaces con ancla.

**Referencia:** [router/index.ts:216](/Users/aztrc/Desktop/Corex/frontend/src/app/router/index.ts:216). El router devuelve `false` para la mayoría de navegaciones internas nuevas.

**Aceptación:** tras bajar más de tres pantallas, cada enlace inferior debe abrir su destino mostrando título y acción principal. Atrás debe recuperar la posición previa.

![Roadmap abierto al final tras cambiar de sección](/Users/aztrc/.codex/visualizations/2026/10/11/01a128a4-d16b-74b1-bbf5-e2320b4d11e8/corex-mobile-audit/evidence/roadmap-scroll-carryover-320.jpg)

### M02 · Media · Paginación y confirmaciones no reposicionan el contenido

**Heurísticas:** H1 y H7.

**Reproducción A:** bajar hasta el final de Problemas y pulsar Página siguiente. La página 2 carga, pero la vista permanece en las últimas tarjetas y la paginación; no se ven los primeros resultados nuevos.

**Reproducción B:** completar un formulario largo y guardar un intento adelantado. Al sustituir el formulario por la confirmación, la vista conserva una posición que corta el inicio del mensaje de éxito.

**Corrección propuesta:** después de cambiar página, desplazar al inicio de los resultados; después de guardar, enfocar y mostrar el inicio de la confirmación. No desplazar mientras se escribe un filtro ni antes de que termine la transición.

**Referencias:** [ProblemIndexPage.vue:140](/Users/aztrc/Desktop/Corex/frontend/src/features/problems/pages/ProblemIndexPage.vue:140), [ReportCreatePage.vue:69](/Users/aztrc/Desktop/Corex/frontend/src/features/reports/pages/ReportCreatePage.vue:69).

**Aceptación:** al paginar se ve el primer resultado nuevo; al guardar se ve “Intento registrado” y el resumen de lo ocurrido, sin scroll adicional.

![La página 2 mantiene la vista al final](/Users/aztrc/.codex/visualizations/2026/10/11/01a128a4-d16b-74b1-bbf5-e2320b4d11e8/corex-mobile-audit/evidence/problems-pagination.jpg)

[Confirmación con el comienzo fuera de pantalla](/Users/aztrc/.codex/visualizations/2026/10/11/01a128a4-d16b-74b1-bbf5-e2320b4d11e8/corex-mobile-audit/evidence/cooldown-feedback-374.jpg).

### M03 · Alta · Se pierde el borrador de un intento al salir y volver

**Heurísticas:** H3, control y recuperación; H5, prevención de errores.

**Reproducción:** abrir `2017-like Number` → Registrar intento → elegir Divisibility & Primes, resultado Fácil y duración 12 minutos → tocar Calendario → volver con Atrás. Se conserva el problema preseleccionado por la URL, pero patrón, resultado y duración vuelven a estar vacíos. No apareció aviso de cambios pendientes.

**Impacto:** un toque accidental en la barra inferior obliga a repetir el trabajo. El formulario y la navegación permanente están muy cerca durante la captura.

**Corrección propuesta:** guardar un borrador por cuenta en la sesión y restaurarlo al volver. Limpiarlo al guardar, descartar explícitamente o cerrar sesión. Si no se implementa restauración, avisar antes de descartar un formulario modificado.

**Referencias:** [ReportForm.vue:83](/Users/aztrc/Desktop/Corex/frontend/src/features/reports/components/ReportForm.vue:83), [ReportCreatePage.vue:50](/Users/aztrc/Desktop/Corex/frontend/src/features/reports/pages/ReportCreatePage.vue:50). Los campos son estado local y el formulario se reinicia al montar la página.

**Aceptación:** problema, patrón, resultado, duración y modo fuera del catálogo sobreviven a salir y volver; nunca pasan a otra cuenta ni reaparecen después de guardar.

### M04 · Alta · El detalle del roadmap puede quedar fuera de pantalla al girar

**Heurísticas:** H3 y H4.

**Reproducción:** a 320 px, abrir T5 y Heavy-Light Decomposition tras bajar por la lista. Cambiar a horizontal, 832 × 391. La hoja móvil se transforma en el panel del tablero, pero se conserva una posición de scroll incompatible; solo queda visible la parte inferior del panel.

**Evidencia:** el título del detalle quedó con `top ≈ −228 px`; el botón Practicar estaba cerca de `top ≈ 6 px`. Volver a vertical recuperó la hoja móvil.

**Corrección propuesta:** gestionar el cambio de presentación de lista a tablero manteniendo la selección visible; reajustar scroll y foco, o mantener la hoja de detalle en pantallas de poca altura. Limitar el panel al área visible disponible y ofrecer cierre accesible.

**Referencias:** [RoadmapPage.vue:32](/Users/aztrc/Desktop/Corex/frontend/src/features/roadmap/pages/RoadmapPage.vue:32), [RoadmapPage.vue:148](/Users/aztrc/Desktop/Corex/frontend/src/features/roadmap/pages/RoadmapPage.vue:148), [RoadmapDetailWindow.vue:11](/Users/aztrc/Desktop/Corex/frontend/src/features/roadmap/components/RoadmapDetailWindow.vue:11).

**Aceptación:** girar con cualquier detalle abierto conserva visibles título, cierre y acceso al contenido, tanto con scroll al inicio como al final.

![Detalle del roadmap recortado al pasar a horizontal](/Users/aztrc/.codex/visualizations/2026/10/11/01a128a4-d16b-74b1-bbf5-e2320b4d11e8/corex-mobile-audit/evidence/roadmap-landscape.jpg)

### M05 · Alta · El último repaso ofrece una acción con un nombre incorrecto

**Heurísticas:** H2, lenguaje; H4, consistencia.

**Reproducción:** completar el único patrón de una sesión guiada. La confirmación muestra **“Registrar otro intento”**. Pulsarlo lleva a **“Terminaste tu repaso”**, sin abrir otro formulario.

**Corrección propuesta:** usar “Terminar repaso” o “Ver resumen de la sesión” para el último elemento. Mantener “Siguiente repaso” cuando queden más y “Registrar otro intento” únicamente en el registro libre.

**Referencias:** [ReviewQueuePage.vue:130](/Users/aztrc/Desktop/Corex/frontend/src/features/review/pages/ReviewQueuePage.vue:130), [ReportFeedbackCard.vue:128](/Users/aztrc/Desktop/Corex/frontend/src/features/reports/components/ReportFeedbackCard.vue:128). En la cola, el evento `again` llama a `goToNext`.

**Aceptación:** el texto de la acción describe el destino real en sesiones de uno y varios patrones.

### M06 · Media · Los filtros activos se ocultan sin indicador

**Heurísticas:** H1 y H6, reconocimiento.

**Reproducción:** en Patrones, filtrar Tier 5, salir a otra sección y regresar. Se mantienen 18 resultados, pero el panel está cerrado y el botón sigue diciendo solo “Filtros”; no hay contador ni resumen del filtro aplicado.

**Corrección propuesta:** mostrar “Filtros · 1”, el criterio activo en una etiqueta y una forma accesible de limpiarlo sin abrir todo el panel. Aplicar el mismo comportamiento a los otros listados.

**Referencia:** [BaseFilterBar.vue:16](/Users/aztrc/Desktop/Corex/frontend/src/shared/components/data/BaseFilterBar.vue:16).

**Aceptación:** cualquier filtro persistido resulta evidente con el panel cerrado, incluido un filtro que produce cero resultados.

[Captura de filtros activos ocultos](/Users/aztrc/.codex/visualizations/2026/10/11/01a128a4-d16b-74b1-bbf5-e2320b4d11e8/corex-mobile-audit/evidence/hidden-active-filters-430.jpg).

### M07 · Media · El tutorial muestra el centro de una sección demasiado larga

**Heurísticas:** H6 y H10, orientación contextual.

**Reproducción:** completar el tutorial hasta el paso 6/14, detalle de HashMap / HashSet, a aproximadamente 391 × 844. La explicación dice que el detalle reúne problemas y estado, pero el foco visual cae en medio de la lista de problemas. No se ven el título del patrón ni su estado.

**Corrección propuesta:** en móvil, enfocar el encabezado y el resumen del patrón como objetivo pequeño. Si un objetivo supera la altura disponible, alinear su inicio o elegir un subelemento representativo en vez de centrar toda la sección.

**Referencia:** [useSpotlight.ts:139](/Users/aztrc/Desktop/Corex/frontend/src/features/onboarding/composables/useSpotlight.ts:139).

**Aceptación:** cada paso muestra en pantalla el objeto que explica y sus controles de avance, también con listas largas y altura reducida.

![Paso 6 del tutorial centrado en medio de la lista](/Users/aztrc/.codex/visualizations/2026/10/11/01a128a4-d16b-74b1-bbf5-e2320b4d11e8/corex-mobile-audit/evidence/tutorial-detail.jpg)

## Mejoras de UX/UI propuestas

Estas son oportunidades de diseño, separadas de los fallos reproducidos.

| Prioridad | Mejora | Motivo y criterio |
| --- | --- | --- |
| Alta | Acortar el flujo móvil de registrar un intento | Tras seleccionar problema, compactar el selector y llevar al siguiente paso. Mantener visible un resumen breve y la acción de guardar sin tapar campos ni barra inferior. |
| Media | Dar dos líneas a títulos de problemas largos | En el detalle del patrón se truncan y dependen de `title`, poco útil con toque. Mostrar el nombre suficiente para distinguirlo; consultar [PatternProblemsCard.vue:79](/Users/aztrc/Desktop/Corex/frontend/src/features/patterns/components/PatternProblemsCard.vue:79). |
| Media | Poner el perfil de práctica antes de cambiar contraseña | En móvil, el ajuste frecuente de rating/objetivo aparece después del formulario de seguridad. Facilitar “Actualizar rating” desde el perfil; consultar [AccountPage.vue:16](/Users/aztrc/Desktop/Corex/frontend/src/features/auth/pages/AccountPage.vue:16). |
| Media | Resumir y agrupar la selección inicial de patrones dominados | Se presentan 76 opciones en cinco tiers; la página alcanzó unos 3313 px de alto en una medición. Usar grupos plegables, resumen de selección y una salida explícita sin marcar patrones. |
| Baja | Favorecer Agenda en pantallas pequeñas | Mes funciona, pero requiere desplazarse para ver el detalle. Conservar la preferencia del usuario y ofrecer una agenda compacta de lo inmediato. |
| Baja | Aclarar el alcance de “Por repasar” | El resumen permite un repaso próximo mientras el roadmap muestra cero en “Por repasar” antes del vencimiento. Alinear la etiqueta con “Vencidos” o explicar qué periodo cuenta, sin cambiar la regla de memoria por motivos visuales. |

## Pruebas realizadas y resultados

| Área | Prueba | Resultado observado |
| --- | --- | --- |
| Configuración | Elegir competitivo, nivel, meta y jueces | Guardado y persistencia correctos. |
| Configuración | Guardar sin declarar patrones dominados | Permitido; se conservaron cero declaraciones. |
| Tutorial | Recorrido completo de 14 pasos y doble clic en avance/final | Completado; fricción de foco documentada en M07. |
| Resumen | Cuenta vacía y cuenta con cuatro intentos | Contadores, actividad y memoria aparecen; sin desbordamiento horizontal en las mediciones. |
| Navegación | Diez cambios consecutivos de sección | Los destinos solicitados respondieron; M01 persiste. |
| Navegación | Cambio a 767/768 px y horizontal | Navegación inferior cambia a superior; cabe en el ancho medido. |
| Patrones | Búsqueda inexistente y limpieza | Estado vacío y recuperación correctos. |
| Patrones | Cambios rápidos `hash → binary → hash` | Resultado final coherente con `hash`. |
| Patrones | Tier 5 y limpieza | 18 patrones de ese tier; restauración del catálogo correcta. |
| Patrones | Detalle sin práctica y con memoria | Estados y datos visibles; enlaces y curva disponibles. |
| Patrones | Filtro de dificultad Difícil | Se mostraron los dos problemas difíciles del patrón probado. |
| Progreso | Estado vacío y estado con intento | Página y gráficos renderizados; a 320 px no hubo overflow global. |
| Problemas | Lista, detalle y problema de varios patrones | Contenido y asociaciones correctos para el caso probado. |
| Problemas | Doble clic en página siguiente | Se llegó a página 2; M02 documenta la posición. |
| Problemas | Link inválido | Mensaje comprensible. La segunda copia en el DOM es una región para lector de pantalla, no un error visual duplicado. |
| Problemas | Link existente de AtCoder | Se reconoció `2017-like Number` y se abrió su detalle. |
| Reportes | Preselección desde problema y desde roadmap | Problema o patrón correctos tras estabilizar la vista. |
| Reportes | Problema con dos patrones | Se exigió elegir el patrón. |
| Reportes | Segundos 99 | Error 0–59; no permitió enviar. |
| Reportes | Sin duración y con duración 5:30 | Ambos formatos válidos guardados correctamente. |
| Reportes | Cuatro resultados | Fallido, Resuelto, Fácil y Con pista guardados. |
| Reportes | Dobles clics en guardar | Un registro por envío completado; historial final de cuatro intentos. |
| Reportes | Problema personalizado con título largo | Guardado y detalle sin overflow global a 320 px. |
| Reportes | Salir y volver a borrador | Pérdida confirmada: M03. |
| Reportes | Intento durante pausa del calendario | Registro guardado; fecha y estabilidad se mantuvieron. |
| Historial | Rango de fechas invertido | Mensaje “La fecha final debe ser igual o posterior a la inicial”. |
| Historial | Limpiar filtros y abrir detalle | Recuperación correcta; estado actual del patrón identificado explícitamente. |
| Repaso | Sugerencia y elegir otro problema | Se mostró el selector de problemas del patrón. |
| Repaso | Saltar patrón con doble clic | No creó reportes; indicó un patrón sin repasar. |
| Repaso | Volver a iniciar y completar | Se guardó un repaso; cierre de sesión guiada correcto con etiqueta incorrecta M05. |
| Calendario | Mes/Agenda | Ambas vistas renderizadas. |
| Calendario | Doble clic en mes siguiente y Hoy | Avanzó dos meses y regresó a octubre. |
| Calendario | Seleccionar 16 de octubre con repaso | Mostró HashMap / HashSet y su horario. |
| Calendario | Tocar día vacío | No cambia selección por diseño actual; no se contó como bug funcional. |
| Roadmap | T1/T5, prerrequisitos y dependientes | Navegación entre patrones disponible. |
| Roadmap | Filtro sin resultados | Estado vacío y opción de limpiar. |
| Roadmap | Panel a 320 px y transición a horizontal | Vertical utilizable; fallo de transición M04. |
| Cuenta | Menú, apertura y cierre de editar perfil | Controles disponibles y modal utilizable a 320 px. |
| Cuenta | Rating −1 y 99999 | Ambos rechazados con rango 0–4000. |
| Cuenta | Guardar datos válidos con doble clic | Modal cerró; preferencias originales conservadas. |
| Apariencia | Tema claro y oscuro | Revisados; se restauró oscuro. |
| Persistencia | Cierre/reapertura de sesión y recarga | Modo competitivo, tutorial completado y registros se conservaron. |

### Medidas que se verificaron antes de reportar

- Los enlaces “Abrir” de problemas tienen texto de unos 16 px de alto, **pero su pseudoelemento amplía el área de toque a aproximadamente 44 × 44 px**. No se reportan como objetivos táctiles pequeños. Se comprobó el estilo en producción y [main.css:241](/Users/aztrc/Desktop/Corex/frontend/src/assets/styles/main.css:241).
- La barra inferior midió unos 56 px de alto y los controles del header móvil, 44 px, en las mediciones realizadas.
- La repetición de ciertos errores en el árbol accesible corresponde a una región `sr-only` para anunciar cambios; la captura muestra un solo mensaje visible.
- No se observó un bloqueo total ni duplicación de intentos en las secuencias ejecutadas. Esto no demuestra ausencia de todos los bugs.

## Datos creados y estado de la cuenta

Se crearon **cuatro intentos reales de prueba en producción**, visibles solo en el historial de la cuenta suministrada:

| ID observado | Problema | Patrón | Resultado | Duración |
| --- | --- | --- | --- | --- |
| 3 | 2017-like Number | Prefix Sum | Fallido | 5:30 |
| 4 | Number of Ways | Prefix Sum | Resuelto | Sin duración |
| 5 | QA móvil — prueba de texto largo: conteo de frecuencias y agrupación de elementos repetidos | HashMap / HashSet | Fácil | Sin duración |
| 6 | Distinct Numbers | HashMap / HashSet | Con pista | Sin duración |

El cuarto intento se registró durante la pausa: HashMap / HashSet mantuvo **16 oct · 20:00** como próximo repaso y estabilidad **8.3 días**. Prefix Sum quedó en aprendizaje con repaso próximo. No se eliminaron los registros. La contraseña no se modificó.

[Historial final con cuatro intentos](/Users/aztrc/.codex/visualizations/2026/10/11/01a128a4-d16b-74b1-bbf5-e2320b4d11e8/corex-mobile-audit/evidence/final-history-374.jpg).

## Plan de corrección, por impacto

1. **Continuidad de la tarea:** corregir scroll entre rutas, paginación y confirmaciones; recuperar borradores. Verificar rutas con Atrás/Adelante y formularios largos a 320/375/430 px.
2. **Orientación y feedback:** estabilizar el detalle al cambiar a horizontal, corregir la acción final del repaso y hacer visibles los filtros activos. Añadir pruebas de comportamiento para esos casos concretos.
3. **Reducir esfuerzo móvil:** ajustar objetivos del tutorial, títulos truncados y orden del perfil; compactar registro y configuración. Validar con una tarea real de principio a fin en iPhone y Android.

## Límites de esta revisión

- Es una revisión en navegador con viewport responsive; los clics y dobles clics no equivalen a un dispositivo físico con eventos táctiles nativos.
- Quedan por validar Safari/iOS, Chrome/Android, teclado virtual, safe areas/notch, zoom del sistema, gestos del sistema, lectores de pantalla y orientación física.
- No se forzaron caídas del servicio, pérdida de red, respuestas 429/5xx ni concurrencia real desde varios teléfonos. No hubo pruebas de carga.
- La cuenta tiene rol usuario; no se evaluó la zona administrativa. No se probaron envío/recepción de emails, OAuth, cambio real de contraseña ni aceptación de términos.
- No se modificó código, no se desplegó y no se ejecutaron suites locales: el resultado es una auditoría de producción y un plan de corrección.

## Criterio para cerrar los fixes

- Ejecutar los criterios de aceptación M01–M07 a 320, 375 y 430 px; repetir M04 en 832 × 391 y alrededor del breakpoint de 768 px.
- Comprobar Atrás/Adelante, cambios de cuenta y limpieza del borrador; no mezclar un intento libre con la sesión guiada.
- Añadir pruebas de comportamiento para restauración y limpieza del borrador, etiqueta final del repaso y filtros activos. Verificar scroll y orientación en navegador real: jsdom no valida geometría.
- Con cambios implementados, ejecutar `pnpm test:unit --run`, `pnpm type-check` y `pnpm build` desde `frontend/`, además de la regresión visual dirigida. Estos comandos no se ejecutaron durante esta auditoría.
- Completar una pasada en Safari/iOS y Chrome/Android con teclado virtual, safe areas, foco y movimiento reducido antes de afirmar que la experiencia móvil está validada.

**Veredicto de la revisión UI: Block.** Hay hallazgos de severidad Alta pendientes; no dar por cerrada la calidad móvil hasta corregirlos y repetir sus pruebas. Este veredicto se limita a la cobertura descrita y no implica una modificación del despliegue actual.

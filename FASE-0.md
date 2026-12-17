# Fase 0: revisión previa

Fecha: 16/12/2026. Estado: **terminada**. El portal está en la carpeta `portal`; su instalación está en `portal/README.md`.

| Punto del encargo | Estado |
|---|---|
| 1. Analizar el Excel | Hecho. Detalle en `FASE-0-DATOS.md` |
| 2. Clave única | Confirmada: `CODIGO OSINERG` + `COD PRODUCTO` |
| 3. Condiciones de uso | Revisadas: **no están claras**. La consulta está redactada abajo |
| 4. Servidor | Revisado con `servidor.txt`: recursos suficientes y Osinergmin responde desde Contabo |
| 5. Arquitectura, datos y riesgos | Aprobada, con MySQL |

## Servidor

- Ubuntu 24.04, 4 procesadores, 7,8 GB de memoria (5,6 GB disponibles) y 130 GB libres de disco. No tiene memoria de intercambio.
- `jemigra_web` (Nginx) atiende los puertos 80 y 443. El portal pasará por ahí.
- El portal tendrá su propio MySQL 8.4; el existente es 8.0 y lo usan otros proyectos.
- `guardar_excel.sh` está programado cada hora desde el 16/12/2026. El importador cargará esas copias la primera vez.

## Lo que muestran los datos reales

Archivo descargado el 16/12/2026 a las 09:18: 20 412 filas, 5744 grifos y 13 productos. No hay precios en cero, fechas vacías ni filas repetidas. El 86 % de los precios se declaró en los últimos 7 días.

1. **Precios que quizá ya no se venden.** 2775 filas (13,6 %) tienen `ULT PRECIO DIF CERO` = NO. Mi interpretación es que el grifo declaró después un precio cero, y el archivo muestra el último distinto de cero. Muchas son gasolinas reemplazadas por gasohol, pero también hay casos de esta semana. Lo refuerza que 458 grifos, sobre todo de Lima, tengan el gasohol regular en NO y la gasolina regular vigente. No se publican, ni las 18 con `PRODUCTO ACTIVO` = NO. Quedan 17 623 precios de 5710 grifos.
2. **Un grifo con dos registros.** 113 códigos tienen dos `NRO REGISTRO`, por lo general uno antiguo con precios de hace meses. Por eso el grifo se identifica con `CODIGO OSINERG`, y su nombre y dirección salen del registro más reciente.
3. **Atípicos por departamento, no nacionales.** El GLP cuesta cerca de S/ 13 en Cusco y S/ 8,85 en la mediana nacional. Con la regla nacional, casi todo el GLP de Cusco saldría como atípico. Comparando con el departamento (mínimo 5 precios; si no, con el país), en Cusco solo quedan tres: un gasohol a S/ 2,00, y una gasolina y un diésel a S/ 35,00.

Otros hallazgos:

- El archivo solo trae precios declarados en los últimos 365 días. Los más antiguos salen, así que el historial propio es la única forma de conservarlos.
- `MARCA` está vacía en todas las filas menos una. No habrá filtro por marca al inicio.
- El 12,6 % de las filas tiene RUC de persona natural. La regla para no mostrar sus nombres es necesaria.
- El precio más reciente del archivo es de las 08:59:45 del mismo día. Junto con los rótulos de las 07:00 y 08:00, apunta a una actualización cada hora. `versiones.csv` lo confirmará.
- Algunos nombres llegan dañados o repetidos desde Osinergmin, como «Q¿ORI NICOLLE». Por decisión del 16/12/2026 se muestran tal como vienen; solo se ajustan las mayúsculas. El buscador ignora esos símbolos.

### Alcance nacional y umbral de `noindex`

El sitio muestra los 5710 grifos con precios vigentes de los 25 departamentos (24 y el Callao). Todas las páginas se pueden visitar. Solo se envían a Google las que tienen 3 grifos o más.

| Tipo de página | Total | Con 3 grifos o más |
|---|---|---|
| Provincia | 187 | 170 |
| Distrito | 957 | 504 |
| Provincia + combustible | 753 | 586 |
| Distrito + combustible | 3219 | 1621 |

## Condiciones de uso

- El Excel EVPC se publica sin licencia visible. La página oficial que lo enlaza tampoco muestra términos de uso en las partes revisadas.
- Osinergmin sí publica otro conjunto, la «Lista de Precios de combustibles, diaria», con licencia Open Data Commons Attribution. Esa licencia permite el uso comercial citando la fuente. Pero el nombre del local está anonimizado, así que no sirve para mostrar grifos.
- El D.S. 016-2017-PCM busca que los datos abiertos se reutilicen en nuevos productos y servicios, y pide consignar la fuente. No regula de forma expresa el uso comercial.

**Conclusión:** hay señales favorables, pero no un permiso expreso para este archivo. Recomiendo enviar la consulta ahora y no activar publicidad hasta tener respuesta. Esto no es asesoría legal.

### Consulta para Osinergmin

> **Asunto:** Consulta sobre reutilización del registro de últimos precios (EVPC)
>
> Señores de Osinergmin:
>
> Estoy preparando un sitio web gratuito e independiente para que cualquier persona compare los precios de combustible que declaran los grifos. La fuente sería el archivo «Ultimos-Precios-Registrados-EVPC.xlsx», publicado en la sección Documentos SCOP de su portal. El sitio se financiaría con publicidad, citaría a Osinergmin como fuente y mostraría la fecha de cada precio, sin usar su logotipo ni sugerir respaldo institucional.
>
> El archivo no indica una licencia, por lo que les agradeceré confirmar:
>
> 1. Si se permite reutilizar y redistribuir esos datos en un sitio con publicidad, y con qué condiciones.
> 2. Si se aplica la licencia Open Data Commons Attribution, con la que publican la «Lista de Precios de combustibles, diaria» en la Plataforma Nacional de Datos Abiertos.
> 3. Cómo prefieren que se cite la fuente.
> 4. Si puedo conservar y publicar el historial de precios por establecimiento.
> 5. Con qué frecuencia se actualiza el archivo y cuántas consultas automáticas por día consideran razonables.
> 6. Si puedo usar, con las mismas condiciones, las coordenadas de su servicio cartográfico HIDROCARBUROS_LIQUIDOS.
>
> 7. Qué significa el valor NO en la columna «ULT_PRECIO_DIF_CERO».
>
> Atentamente,
> [Nombre, DNI y correo]

## Lo que aprendí de otros proyectos

Encontré al menos cuatro proyectos públicos en GitHub que ya usan este Excel. No copié sus datos, pero sus notas adelantan problemas que hay que comprobar:

| Dato declarado por terceros | Efecto en el diseño |
|---|---|
| Entre 17 700 y 19 747 filas y unos 5 700 grifos | Volumen pequeño; no exige un servidor grande |
| El archivo cambia cada 6 horas, aproximadamente | Lo observado hoy apunta a cada hora. No se afirmará ninguna frecuencia hasta medirla con `versiones.csv` |
| `NRO REGISTRO` cambia al renovarse; `CODIGO OSINERG` es estable | Confirmado en los datos: el grifo se identifica por `CODIGO OSINERG` |
| `MARCA` viene casi siempre vacía (confirmado) | El nombre saldrá de la razón social o la dirección |
| El servidor responde 403 a clientes que no parecen navegador | Puede bloquear la descarga desde Contabo. La revisión del servidor lo prueba |
| Existe un servicio cartográfico de Osinergmin con los grifos (capas 35 y 36) | Posible fuente de coordenadas para el mapa, si lo autorizan |

## Arquitectura propuesta

Aprobada el 16/12/2026, con MySQL en lugar de PostgreSQL:

- **Laravel 13 con PHP 8.4**, HTML desde el servidor (Blade). Laravel 12 ya solo recibe correcciones de seguridad, hasta febrero de 2027.
- **MySQL 8.4** en un contenedor propio del proyecto, sin puerto público. Se elige MySQL porque ya lo usas en el servidor. No se comparte la instancia existente, para no afectar a los otros proyectos; se revisará con `servidor.txt` si conviene otra cosa. Caché de páginas en archivos, con un número de versión que cambia tras cada importación válida. No hace falta Redis al inicio.
- **OpenSpout** para leer el Excel en flujo.
- **Docker Compose propio** con tres contenedores: la web, el importador programado y la base de datos. Solo la web se conecta al proxy existente.

```
Osinergmin ──cada hora──> importador ──valida──> MySQL ──> Laravel ──> caché ──> proxy ──> visitante
                              └── copia del Excel original
```

### Cambios que propongo al encargo

1. **Direcciones sin choques.** `/cusco/cusco/wanchaq` y `/cusco/cusco/gasohol-regular` tienen la misma forma. Los nombres de combustible quedan reservados, y se suma `/cusco/cusco/wanchaq/gasohol-regular`, que responde a la búsqueda más concreta.
2. **Grifo:** `/grifo/{codigo-osinerg}-{nombre}`. Si cambia la razón social, la dirección anterior redirige.
3. **Aviso de 6 horas.** Una consulta sin cambios cuenta como exitosa. Añado una segunda alerta, solo para ti, si el archivo no cambia en 24 horas.
4. **Titulares personas naturales.** Si el RUC empieza con 10, se muestra «Grifo en {dirección}». Nunca el nombre. El RUC se usa para esta regla y no se guarda en la base.

## Modelo de datos

| Tabla | Contenido | Clave |
|---|---|---|
| `importaciones` | hora, `Last-Modified`, hash, filas, cambios, resultado, error | `id` |
| `zonas` | departamento, provincia o distrito, slug, zona superior | zona superior + slug |
| `productos` | código, nombre público, unidad, slug | `cod_producto` + `unidad` |
| `grifos` | nombre visible, marca, dirección, distrito, número de registro, última importación en que apareció | `codigo_osinerg` |
| `precios` | precio vigente, fecha declarada, si es atípico | grifo + producto |
| `precio_historial` | precio, fecha declarada, importación que lo detectó | grifo + producto + fecha + precio |
| `resumen_diario` | mediana, rango central, mínimo, máximo y número de grifos por día | zona + producto + fecha |
| `avisos`, `aviso_metricas` | avisos directos, impresiones y clics por día | Fase 4 |

Un grifo que desaparece del archivo no se borra: deja de listarse y conserva su historial.

## Riesgos

| Riesgo | Respuesta |
|---|---|
| Osinergmin no autoriza el uso con publicidad | Consultar antes de invertir en la Fase 4 |
| Bloqueo de la descarga desde Contabo | Probarlo ahora. Si bloquea, pedir acceso a Osinergmin, no esquivarlo |
| Google ve páginas casi iguales | Umbral de 3 grifos; enviar los departamentos a Google por tandas, aunque todos sean visibles |
| Competencia con los mismos datos | Diferenciarse con historial, fecha visible y análisis por zona |
| Precios antiguos que confundan | Antigüedad visible y filtro; nunca «tiempo real» |
| Otros proyectos del servidor | Redes y volúmenes propios, límites de memoria, cada cambio aprobado por ti |

## Decisiones tomadas (16/12/2026)

1. **Arquitectura:** Laravel, aprobada. Base de datos: MySQL.
2. **Dominio:** `combustible.jemigra.com`, sobre tu dominio `jemigra.com`. Para AdSense se aprueba `jemigra.com`, que debe tener contenido propio, y `ads.txt` va en ese dominio.

3. **Alcance:** todo el Perú desde el inicio. Reemplaza el «lanza primero Cusco» de `PLAN-POSICIONAMIENTO.md`.
4. **Precios con `ULT PRECIO DIF CERO` = NO:** ocultos.
5. **Páginas para Google:** las de 3 grifos o más.

6. **Historial:** dashboard de precios del Perú, por departamento, provincia, distrito y grifo, con periodos de 30 días, 90 días y 1 año. Forma parte de la Fase 2.

7. **Navegación:** «Precios» e «Historial» van en la barra superior y comparten el mismo buscador, los filtros y los combustibles del banner.

8. **Diseño:** aprobado el 16/12/2026. `vista-previa.html` es la referencia para el sitio.

### De dónde saldrá el historial

| Nivel | Fuente | Desde cuándo |
|---|---|---|
| Perú | «Lista de Precios de combustibles, diaria» de Osinergmin (datos abiertos, anonimizada) | Las fechas que cubran sus archivos; falta revisarlos |
| Departamento, provincia, distrito y grifo | Copias propias del Excel | Primera copia: 16/12/2026. La serie continua empieza al programar `guardar_excel.sh` |

- Cada zona se resume una vez por día con los precios vigentes, sin los atípicos ni los de más de 30 días.
- Mientras no haya 30 días reales, el sitio mostrará solo los días disponibles. Los valores simulados son exclusivos de `vista-previa.html` y nunca se publican.

### Reglas añadidas en la vista previa, aprobadas con el diseño

- «Regular» reúne gasohol y gasolina regular, y «Premium» igual, indicando en cada precio cuál es. Por separado, los 20 grifos de Miraflores desaparecerían al buscar gasohol.
- Las listas muestran primero los precios publicados más recientemente. También se puede ordenar por el más barato.
- Un precio de más de 30 días se muestra con aviso, al final, y no cuenta como «el más barato» ni en las medianas. Sin esta regla, el más barato de Cusco sería uno declarado hace 349 días.

## Fuentes

- Página oficial: https://www.osinergmin.gob.pe/empresas/hidrocarburos/scop/documentos-scop
- Conjunto con licencia abierta: https://www.datosabiertos.gob.pe/dataset/lista-de-precios-de-combustibles-diaria-reconstruida-partir-de-los-precios-actualizados (la licencia se leyó en el resultado del buscador; la página pidió iniciar sesión)
- D.S. 016-2017-PCM: https://faolex.fao.org/docs/pdf/per171542.pdf
- Versiones de Laravel: https://laravel.com/docs/master/releases
- Proyectos consultados: https://github.com/poncoy/radar-combustible-peru, https://github.com/xpkevinxp/Combustible-hoy

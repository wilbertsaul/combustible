# Prompt: portal público de precios de combustible

Copia este archivo, `PLAN-POSICIONAMIENTO.md` y `precios_combustible.py` en la carpeta del proyecto. Abre la sesión en esa carpeta y escribe: «Lee PROMPT.md y empieza por la Fase 0».

---

## Tu encargo

Construye un portal web público, en español de Perú, donde cualquier persona consulte sin registrarse el último precio de combustible declarado por cada grifo. Se publicará en `https://combustible.jemigra.com`, en mi VPS de Contabo, y se financiará con publicidad.

La prioridad es esta: datos correctos y con fecha, luego rapidez en el celular, luego posicionamiento y, al final, publicidad. Si dos requisitos chocan, gana el primero de la lista.

Trabaja por fases. Al terminar cada una, muéstrame qué quedó funcionando, cómo lo comprobaste y qué falta, y espera mi visto bueno.

## Fuente de datos

- Página oficial: https://www.osinergmin.gob.pe/empresas/hidrocarburos/scop/documentos-scop, carpeta «Registros de últimos precios».
- Excel de grifos (EVPC): `https://www.osinergmin.gob.pe/seccion/centro_documental/hidrocarburos/SCOP/SCOP-DOCS/{AÑO}/Registro-precios/Ultimos-Precios-Registrados-EVPC.xlsx`
- El 16/12/2026 el rótulo pasó de las 07:00 a las 08:00. Parece actualizarse cada hora: confírmalo con `Last-Modified` antes de afirmarlo en el sitio.
- Columnas, ya normalizadas (en el original pueden llevar guion bajo): NRO REGISTRO, RUC, RAZON, DEPARTAMENTO, PROVINCIA, DISTRITO, DIRECCION, FCHA REGISTRO, COD PRODUCTO, PRODUCTO, PRECIO VENTA, UNIDAD, CODIGO OSINERG, ACTIVIDAD, COD ACTIVIDAD, MARCA, ULT PRECIO DIF CERO, PRODUCTO ACTIVO.
- `precios_combustible.py` ya descarga y lee ese archivo. Úsalo como referencia de lectura y de diseño, no como código final.
- No extraigas datos de Facilito: usa reCAPTCHA. Tampoco copies datos de otros portales.

Lo que el dato es y no es:

- Es el último precio que cada grifo **declaró**. No es una medición en el surtidor.
- `FCHA REGISTRO` es la fecha de declaración. Un precio de hace 20 días puede seguir vigente.
- El archivo no trae coordenadas. No las inventes ni ubiques un grifo en el centro del distrito como si fuera su posición.

## Fase 0: revisar antes de programar

1. Descarga el Excel real e informa: número de filas, grifos únicos, productos y unidades, duplicados, precios en cero, fechas vacías, antigüedad de los precios y valores de `PRODUCTO ACTIVO`.
2. Define la clave única de un precio con esos datos, no por suposición.
3. Busca las condiciones de uso de los datos de Osinergmin y dime si permiten el uso comercial. Si no están claras, redáctame una consulta para Osinergmin.
4. Pídeme acceso al servidor y revísalo **solo en lectura**: sistema, recursos libres, contenedores, puertos y proxy inverso.
5. Preséntame arquitectura, modelo de datos y riesgos. Espera mi aprobación.

## Arquitectura propuesta

Cámbiala solo si la Fase 0 da un motivo, y explícamelo.

- Laravel en una versión con soporte vigente, con HTML generado en el servidor. Nada de SPA: buscadores y celulares lentos deben recibir los precios en el primer HTML.
- PostgreSQL y caché de páginas que se invalida tras cada importación válida.
- Docker Compose propio del proyecto, con red y volúmenes separados. La base de datos no expone puertos a internet.
- Lectura del Excel en flujo (por ejemplo, OpenSpout), sin cargarlo completo en memoria.
- JavaScript mínimo, para filtros, gráfico y mapa.

## Fase 1: importador

- Corre cada hora, sin ejecuciones simultáneas. Usa `If-Modified-Since` o `ETag` si el servidor los admite, y un hash para no reprocesar un archivo igual.
- Construye la ruta con el año actual en zona `America/Lima`. Si falla en el cambio de año, busca el enlace vigente en la página oficial.
- Valida antes de publicar: tipo de archivo, columnas obligatorias, cantidad de filas frente a la carga anterior, precios y fechas. Si algo no cuadra, conserva los datos anteriores y avísame.
- Importa en una transacción: entra completo o no entra.
- Guarda historial solo cuando cambia el precio o la fecha. **Actívalo primero**, porque el archivo solo trae el último precio y el historial no se puede recuperar después.
- Marca los precios atípicos frente a la mediana de su producto, unidad y zona. Muéstralos con aviso y exclúyelos de mínimos y promedios.
- Registra cada ejecución: hora, versión del archivo, filas leídas, cambios y errores.

## Fase 2: sitio público

**Páginas**
- Inicio: buscador por departamento, provincia, distrito y combustible, con los más baratos de la zona elegida.
- Zona: `/cusco`, `/cusco/cusco`, `/cusco/cusco/wanchaq`.
- Combustible en una zona: `/cusco/cusco/gasohol-regular`.
- Grifo: precios actuales, fecha de cada uno, historial, comparación con la mediana del distrito y enlace para buscarlo en un mapa.
- Guías, metodología («De dónde salen estos precios»), contacto, privacidad, cookies y términos.

**En cada lista:** precio y unidad, nombre y marca, dirección, fecha de declaración con su antigüedad, diferencia con el más barato, orden por precio o fecha, y filtro por antigüedad.

**Calculadora:** galones por cargar y diferencia en soles entre dos grifos.

**Reglas**
- Nunca escribas «precio en tiempo real». Muestra «Archivo de Osinergmin del {fecha y hora}» y la fecha de cada precio.
- Si el importador lleva más de 6 horas sin éxito, el sitio lo dice en un aviso visible.
- No mezcles unidades distintas en una misma comparación.
- No publiques el RUC: algunos titulares pueden ser personas naturales. Si el nombre del titular es de una persona natural, propónme cómo mostrarlo.
- Sitio independiente: sin logos ni apariencia de Osinergmin, del Estado o de marcas de grifos. Dilo en el pie de página y cita la fuente.
- Incluye un enlace para reportar errores y otro a Facilito.

**Diseño:** profesional y sobrio, pensado primero para el celular; el precio es lo más visible. Parte del estilo de letrero de grifo de `precios_combustible.py`. Contraste AA, uso con teclado y modo oscuro. Enséñame la portada y una página de zona antes de hacer el resto.

**Mapa:** déjalo para después del lanzamiento. Primero propónme una fuente de coordenadas legal y su margen de error.

## Fase 3: posicionamiento técnico

Aplica `PLAN-POSICIONAMIENTO.md`. Como mínimo:

- Títulos, descripciones y encabezados propios por página, con datos reales de la zona.
- URL canónicas. Los filtros y órdenes no crean páginas indexables.
- Sitemap dividido, con `lastmod` según el último cambio real de contenido.
- Migas de pan y datos estructurados que correspondan a lo visible. No inventes valoraciones ni reseñas.
- `noindex` para zonas con muy pocos datos o casi idénticas a otra. Propón el umbral con los datos de la Fase 0.
- Cada página indexable aporta algo propio: resumen calculado, variación, comparación con zonas vecinas. No generes texto de relleno con IA.
- Metas en celular: LCP ≤ 2,5 s, INP ≤ 200 ms, CLS ≤ 0,1.

## Fase 4: publicidad

- Espacios definidos por configuración, apagados por defecto y con altura reservada para que la página no salte.
- Compatible con AdSense y con avisos directos de negocios locales: imagen, enlace, zona, fechas, impresiones y clics.
- Todo aviso lleva la etiqueta «Publicidad». Los avisos directos usan `rel="sponsored"`.
- Un anuncio nunca altera el orden de precios ni se parece a un resultado. No pongas anuncios pegados a botones o filtros, ni emergentes.
- No coloques código de AdSense hasta que te dé mi identificador de editor. No inventes uno.
- `ads.txt` va en el dominio raíz, `jemigra.com`. Si allí hay otro proyecto, dime el cambio exacto y espera mi aprobación.
- Consentimiento de cookies y política de privacidad acordes con las herramientas que realmente se usen.
- Medición con Search Console y una analítica ligera. Eventos: búsqueda, cambio de combustible, vista de grifo.

## Fase 5: despliegue en Contabo

El servidor aloja otros proyectos en producción. No toques sus contenedores, volúmenes, redes ni configuración.

- Antes de cada cambio en el servidor, muéstrame los comandos exactos, qué afectan y cómo revertirlos. Espera mi aprobación.
- No ejecutes `docker system prune`, no borres volúmenes y no reinicies el proxy sin validar antes su configuración.
- Dime qué registro DNS crear para `combustible.jemigra.com`.
- HTTPS con renovación automática y cabeceras de seguridad. La política de contenido (CSP) debe permitir AdSense solo cuando esté activo.
- Límite de peticiones, contenedores sin root, dependencias con versión fija y límites de memoria.
- Si hay panel de administración: doble factor, acceso restringido y sin registro público.
- Copia diaria de la base de datos fuera del servidor, con una restauración probada.
- Alertas por caída del sitio, importación fallida, certificado por vencer y disco lleno.

## Seguridad y calidad

- Secretos solo en `.env`, fuera de Git. Entrega un `.env.example` sin valores reales. No me pidas contraseñas por el chat.
- Trata el Excel como entrada no confiable: valida tamaño y tipo, y escapa todo lo que se muestre.
- Pruebas automáticas del importador: archivo sin una columna, vacío, truncado, precio cero, fecha inválida, duplicados, cambio de año y archivo repetido.
- Pruebas de las páginas principales y de que los anuncios no alteran el orden.
- Entrega un `README.md` con instalación, operación, copias y solución de fallas.

## Está terminado cuando

1. Veinte precios elegidos al azar coinciden con el Excel oficial vigente.
2. Una importación fallida no borra ni altera los precios publicados.
3. Las páginas muestran los precios con JavaScript desactivado.
4. Se cumplen las metas de velocidad en laboratorio, en celular, con los espacios de anuncio activos.
5. Los otros proyectos del servidor siguen funcionando igual.
6. Se restauró una copia de seguridad con éxito.

Si algo no se pudo comprobar, dilo. Empieza por la Fase 0.

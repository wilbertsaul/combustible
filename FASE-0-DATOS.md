# Fase 0: datos del Excel EVPC

Generado el 16/12/2026 09:27 (hora de Lima).

Columnas originales: `NRO_REGISTRO`, `RUC`, `RAZON`, `DEPARTAMENTO`, `PROVINCIA`, `DISTRITO`, `DIRECCION`, `FCHA_REGISTRO`, `COD_PRODUCTO`, `PRODUCTO`, `PRECIO_VENTA`, `UNIDAD`, `CODIGO_OSINERG`, `ACTIVIDAD`, `COD_ACTIVIDAD`, `MARCA`, `ULT_PRECIO_DIF_CERO`, `PRODUCTO_ACTIVO`

## Resumen

| Medida | Valor |
|---|---|
| Filas | 20,412 |
| CODIGO OSINERG distintos | 5,744 |
| NRO REGISTRO distintos | 5,857 |
| RUC distintos | 4,364 |
| Departamentos | 25 |
| Precio en cero | 0 (0.0 %) |
| Precio vacío o ilegible | 0 (0.0 %) |
| Precio negativo | 0 (0.0 %) |
| Fecha vacía | 0 (0.0 %) |
| Fecha ilegible | 0 (0.0 %) |
| Fecha futura | 0 (0.0 %) |
| MARCA vacía | 20,411 (100.0 %) |
| RUC que empieza con 10 (persona natural) | 2,567 (12.6 %) |

## Clave única

Una clave sirve si no tiene repetidos ni partes vacías.

| Clave | Claves repetidas | Filas sobrantes | Con vacíos | Columnas que difieren |
|---|---|---|---|---|
| NRO REGISTRO + COD PRODUCTO | 0 | 0 | 0 | ninguna |
| CODIGO OSINERG + COD PRODUCTO | 0 | 0 | 0 | ninguna |
| CODIGO OSINERG + COD PRODUCTO + UNIDAD | 0 | 0 | 0 | ninguna |
| CODIGO OSINERG + NRO REGISTRO + COD PRODUCTO + UNIDAD | 0 | 0 | 0 | ninguna |

Filas idénticas en todo: 0.

| Coherencia | Casos |
|---|---|
| CODIGO OSINERG con más de un NRO REGISTRO | 113 |
| NRO REGISTRO con más de un CODIGO OSINERG | 0 |
| CODIGO OSINERG en más de un distrito | 1 |
| CODIGO OSINERG con más de una dirección | 7 |
| COD PRODUCTO con más de un nombre | 0 |
| COD PRODUCTO con más de una unidad | 0 |

## Productos y unidades

Solo precios mayores que cero. Atípico: se aleja más de 40% de la mediana nacional.

| Código | Producto | Unidad | Precios | Mínimo | Mediana | Máximo | Atípicos |
|---|---|---|---|---|---|---|---|
| 40 | DIESEL B5 S-50 UV | GALONES | 5159 | 13.00 | 22.50 | 33.99 | 2 |
| 126 | GASOHOL REGULAR | GALONES | 4784 | 2.00 | 19.00 | 34.99 | 7 |
| 127 | GASOHOL PREMIUM | GALONES | 4142 | 13.69 | 20.69 | 28.62 | 0 |
| 49 | GLP - G | GALONES | 1792 | 6.20 | 8.85 | 15.00 | 24 |
| 124 | GASOLINA REGULAR | GALONES | 1766 | 2.00 | 19.50 | 40.00 | 11 |
| 125 | GASOLINA PREMIUM | GALONES | 1139 | 2.00 | 20.99 | 40.00 | 5 |
| 69 | DIESEL 2 S-50 UV | GALONES | 527 | 1.73 | 22.50 | 40.00 | 5 |
| 39 | DIESEL B5 UV | GALONES | 424 | 9.80 | 20.50 | 27.00 | 4 |
| 131 | GAS NATURAL VEHICULAR COMPRIMIDO | METROS CUBICOS | 342 | 1.53 | 1.79 | 2.99 | 18 |
| 06 | GASOLINA 84 | GALONES | 214 | 14.00 | 18.56 | 34.00 | 1 |
| 60 | DIESEL 2 UV | GALONES | 116 | 15.50 | 21.59 | 27.00 | 0 |
| 129 | GAS NATURAL VEHICULAR LICUEFACTADO | KILOGRAMOS | 6 | 2.89 | 3.06 | 3.21 | 0 |
| 52 | CILINDROS DE 10 KG DE GLP | KILOGRAMOS | 1 | 55.00 | 55.00 | 55.00 | 0 |

## Antigüedad de los precios

| Días desde la declaración | Precios | % |
|---|---|---|
| hasta 1 día | 13735 | 67.3 |
| 2 a 7 | 3812 | 18.7 |
| 8 a 15 | 913 | 4.5 |
| 16 a 30 | 286 | 1.4 |
| 31 a 90 | 211 | 1.0 |
| 91 a 365 | 1455 | 7.1 |
| más de 365 | 0 | 0.0 |

Mediana: 1 días.

## PRODUCTO ACTIVO

2 valores distintos.

| Valor | Filas | De ellas, sin precio |
|---|---|---|
| SI | 20394 | 0 |
| NO | 18 | 0 |

## ULT PRECIO DIF CERO

2 valores distintos.

| Valor | Filas | De ellas, sin precio |
|---|---|---|
| SI | 17637 | 0 |
| NO | 2775 | 0 |

## ACTIVIDAD

9 valores distintos.

| Valor | Filas | De ellas, sin precio |
|---|---|---|
| ESTACION DE SERVICIOS / GRIFOS | 11236 | 0 |
| ESTACION DE SERVICIO CON GASOCENTRO DE GLP | 6792 | 0 |
| EE.SS CON GLP Y GNV | 1513 | 0 |
| GRIFOS FLOTANTES | 283 | 0 |
| GRIFOS RURALES CON ALMACENAMIENTO EN CILINDROS | 239 | 0 |
| EE.SS CON GNV | 189 | 0 |
| GASOCENTROS DE GLP | 76 | 0 |
| ESTABLECIMIENTO DE VENTA AL PUBLICO DE GNV | 48 | 0 |
| GASOCENTRO DE GLP CON ESTABLECIMIENTO DE VENTA AL PUBLICO DE GNV | 36 | 0 |

## Cusco: páginas con datos suficientes

Cuántos grifos con precio mayor que cero tiene cada combinación de distrito y combustible. Sirve para fijar el umbral de `noindex`.

416 grifos, 13 provincias y 90 distritos con datos.

| Grifos por página | Distritos que lo cumplen | Páginas distrito + combustible |
|---|---|---|
| 1 o más | 90 | 333 |
| 2 o más | 61 | 197 |
| 3 o más | 43 | 125 |
| 4 o más | 35 | 95 |
| 5 o más | 28 | 75 |
| 8 o más | 20 | 49 |
| 10 o más | 13 | 34 |

| Provincia | Distrito | Grifos |
|---|---|---|
| CUSCO | SAN SEBASTIAN | 22 |
| CUSCO | SAN JERONIMO | 20 |
| LA CONVENCION | ECHARATE | 20 |
| LA CONVENCION | SANTA ANA | 18 |
| ESPINAR | ESPINAR | 18 |
| LA CONVENCION | PICHARI | 17 |
| QUISPICANCHI | OROPESA | 14 |
| CANCHIS | SICUANI | 14 |
| CUSCO | WANCHAQ | 13 |
| CHUMBIVILCAS | SANTO TOMAS | 12 |
| LA CONVENCION | KIMBIRI | 10 |
| QUISPICANCHI | OCONGATE | 10 |
| ANTA | ANTA | 10 |
| QUISPICANCHI | LUCRE | 8 |
| CUSCO | POROY | 8 |
| QUISPICANCHI | CAMANTI | 8 |
| CALCA | CALCA | 8 |
| ANTA | CACHIMAYO | 8 |
| CUSCO | SANTIAGO | 8 |
| CUSCO | CUSCO | 8 |
| URUBAMBA | URUBAMBA | 7 |
| PAUCARTAMBO | KOSNIPATA | 6 |
| CUSCO | SAYLLA | 6 |
| URUBAMBA | CHINCHERO | 6 |
| CALCA | PISAC | 5 |

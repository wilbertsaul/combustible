<?php

return [

    'sitio' => env('SITIO_NOMBRE', 'Combustible Perú'),
    'responsable' => env('SITIO_RESPONSABLE'),
    'correo' => env('SITIO_CORREO'),

    // Fuente oficial. {anio} se reemplaza por el año actual en Lima.
    'url' => env('EVPC_URL', 'https://www.osinergmin.gob.pe/seccion/centro_documental/hidrocarburos/SCOP/SCOP-DOCS/{anio}/Registro-precios/Ultimos-Precios-Registrados-EVPC.xlsx'),
    'pagina' => 'https://www.osinergmin.gob.pe/empresas/hidrocarburos/scop/documentos-scop',
    'facilito' => 'https://www.facilito.gob.pe/',

    // Copias guardadas por guardar_excel.sh antes de instalar el portal.
    'copias' => env('EVPC_COPIAS'),

    'alerta_correo' => env('ALERTA_CORREO'),
    'horas_aviso' => 6,

    // Reglas de los datos
    'dias_vigencia' => 30,       // más antiguo: se muestra con aviso y no cuenta en los resúmenes
    'atipico' => 0.40,           // distancia a la mediana de su departamento
    'minimo_atipico' => 5,       // con menos precios se compara con todo el país
    'minimo_indexar' => 3,       // grifos que necesita una página para enviarse a Google
    'dias_historial_indexar' => 30,

    // Departamentos que se envían a Google, separados por comas. Vacío: todos.
    'sitemap_departamentos' => array_filter(explode(',', (string) env('SITEMAP_DEPARTAMENTOS', ''))),

    // Cada combustible del sitio. "titulo" se usa en los encabezados.
    'combustibles' => [
        1 => ['nombre' => 'Regular', 'titulo' => 'Gasolina regular', 'slug' => 'gasolina-regular', 'unidad' => 'galón', 'unidades' => 'galones'],
        2 => ['nombre' => 'Premium', 'titulo' => 'Gasolina premium', 'slug' => 'gasolina-premium', 'unidad' => 'galón', 'unidades' => 'galones'],
        3 => ['nombre' => 'Diésel B5 S-50', 'titulo' => 'Diésel B5 S-50', 'slug' => 'diesel-b5-s50', 'unidad' => 'galón', 'unidades' => 'galones'],
        4 => ['nombre' => 'GLP a granel', 'titulo' => 'GLP a granel', 'slug' => 'glp', 'unidad' => 'galón', 'unidades' => 'galones'],
        5 => ['nombre' => 'GNV', 'titulo' => 'GNV', 'slug' => 'gnv', 'unidad' => 'm³', 'unidades' => 'm³'],
        6 => ['nombre' => 'Diésel B5', 'titulo' => 'Diésel B5', 'slug' => 'diesel-b5', 'unidad' => 'galón', 'unidades' => 'galones'],
        7 => ['nombre' => 'Gasolina 84', 'titulo' => 'Gasolina 84', 'slug' => 'gasolina-84', 'unidad' => 'galón', 'unidades' => 'galones'],
        8 => ['nombre' => 'Diésel 2 S-50', 'titulo' => 'Diésel 2 S-50', 'slug' => 'diesel-2-s50', 'unidad' => 'galón', 'unidades' => 'galones'],
        9 => ['nombre' => 'Diésel 2', 'titulo' => 'Diésel 2', 'slug' => 'diesel-2', 'unidad' => 'galón', 'unidades' => 'galones'],
        10 => ['nombre' => 'GNL vehicular', 'titulo' => 'GNL vehicular', 'slug' => 'gnl-vehicular', 'unidad' => 'kg', 'unidades' => 'kg'],
    ],

    // Código de producto de Osinergmin => combustible, etiqueta y unidad esperada.
    // Una unidad distinta descarta la fila: nunca se mezclan unidades.
    'productos' => [
        '126' => ['combustible' => 1, 'etiqueta' => 'Gasohol', 'unidad' => 'GALONES'],
        '124' => ['combustible' => 1, 'etiqueta' => 'Gasolina', 'unidad' => 'GALONES'],
        '127' => ['combustible' => 2, 'etiqueta' => 'Gasohol', 'unidad' => 'GALONES'],
        '125' => ['combustible' => 2, 'etiqueta' => 'Gasolina', 'unidad' => 'GALONES'],
        '40' => ['combustible' => 3, 'etiqueta' => '', 'unidad' => 'GALONES'],
        '49' => ['combustible' => 4, 'etiqueta' => '', 'unidad' => 'GALONES'],
        '131' => ['combustible' => 5, 'etiqueta' => '', 'unidad' => 'METROS CUBICOS'],
        '39' => ['combustible' => 6, 'etiqueta' => '', 'unidad' => 'GALONES'],
        '06' => ['combustible' => 7, 'etiqueta' => '', 'unidad' => 'GALONES'],
        '69' => ['combustible' => 8, 'etiqueta' => '', 'unidad' => 'GALONES'],
        '60' => ['combustible' => 9, 'etiqueta' => '', 'unidad' => 'GALONES'],
        '129' => ['combustible' => 10, 'etiqueta' => '', 'unidad' => 'KILOGRAMOS'],
    ],
];

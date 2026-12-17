"""Fase 0: descarga el Excel EVPC de Osinergmin, guarda cada versión y describe sus datos.

    pip install requests openpyxl
    python fase0_analisis.py                       descarga, guarda y escribe FASE-0-DATOS.md
    python fase0_analisis.py --solo-guardar        solo conserva la versión (para el Programador de tareas)
    python fase0_analisis.py --archivo copia.xlsx  analiza un Excel que ya descargaste

Cada versión distinta queda en datos/evpc/. Con esas copias se podrá cargar después
el historial desde el primer día. El informe no incluye RUC ni nombres de titulares.
"""
import argparse, csv, hashlib, io, json, re, sys, warnings, zipfile
from collections import Counter, defaultdict
from datetime import datetime
from email.utils import parsedate_to_datetime
from pathlib import Path
from statistics import median
from urllib.parse import urljoin

import openpyxl
import requests

from precios_combustible import LIMA, URL, a_fecha, norm

warnings.filterwarnings("ignore", module="openpyxl")
BASE = Path(__file__).resolve().parent
COPIAS = BASE / "datos" / "evpc"
PAGINA = "https://www.osinergmin.gob.pe/empresas/hidrocarburos/scop/documentos-scop"
CABECERAS = {"User-Agent": "Mozilla/5.0"}
MAX_MB, MAX_MB_DESCOMPRIMIDO = 30, 400
ATIPICO = 0.40
OBLIGATORIAS = ["DEPARTAMENTO", "PROVINCIA", "DISTRITO", "DIRECCION", "FCHA REGISTRO", "COD PRODUCTO",
                "PRODUCTO", "PRECIO VENTA", "UNIDAD", "CODIGO OSINERG", "NRO REGISTRO"]


def aviso(*t):
    print(*t, file=sys.stderr)


# ---------- descarga ----------

def validar_xlsx(contenido):
    """El Excel es una entrada externa: se revisan tamaño y tipo antes de abrirlo."""
    if len(contenido) > MAX_MB * 2**20:
        raise SystemExit(f"El archivo supera {MAX_MB} MB; no se procesa.")
    try:
        with zipfile.ZipFile(io.BytesIO(contenido)) as z:
            if "xl/workbook.xml" not in z.namelist():
                raise SystemExit("El archivo no es un libro de Excel.")
            if sum(i.file_size for i in z.infolist()) > MAX_MB_DESCOMPRIMIDO * 2**20:
                raise SystemExit("El archivo descomprimido es demasiado grande; no se procesa.")
    except zipfile.BadZipFile:
        raise SystemExit("La respuesta no es un .xlsx completo; puede estar truncada o ser una página de error.")


def enlace_vigente():
    """Si falla la ruta del año, busca el enlace en la página oficial."""
    r = requests.get(PAGINA, headers=CABECERAS, timeout=60)
    r.raise_for_status()
    m = re.search(r"""href=["']([^"']*Registrados-EVPC\.xlsx[^"']*)["']""", r.text, re.I)
    return urljoin(PAGINA, m.group(1)) if m else None


def descargar():
    """Devuelve (ruta, información, es_nueva)."""
    COPIAS.mkdir(parents=True, exist_ok=True)
    estado_json = COPIAS / "estado.json"
    estado = json.loads(estado_json.read_text(encoding="utf-8")) if estado_json.exists() else {}
    url = URL.format(anio=datetime.now(LIMA).year)
    cond = dict(CABECERAS)
    if estado.get("url") == url and (COPIAS / estado["archivo"]).exists():
        if estado.get("etag"):
            cond["If-None-Match"] = estado["etag"]
        if estado.get("modificado"):
            cond["If-Modified-Since"] = estado["modificado"]
    r = requests.get(url, headers=cond, timeout=120)
    if r.status_code == 404:
        url = enlace_vigente()
        if not url:
            raise SystemExit("La ruta del año falla y no encontré el enlace en la página oficial.")
        r = requests.get(url, headers=CABECERAS, timeout=120)
    ahora = datetime.now(LIMA)
    if r.status_code == 304:
        registrar(ahora, "sin cambios (304)", estado)
        return COPIAS / estado["archivo"], estado, False
    r.raise_for_status()
    validar_xlsx(r.content)
    huella = hashlib.sha256(r.content).hexdigest()
    nueva = huella != estado.get("sha256")
    nombre = f"evpc_{ahora:%Y%m%d_%H%M%S}_{huella[:8]}.xlsx" if nueva else estado["archivo"]
    if nueva:
        (COPIAS / nombre).write_bytes(r.content)
    info = {"url": url, "archivo": nombre, "sha256": huella, "etag": r.headers.get("ETag"),
            "modificado": r.headers.get("Last-Modified"), "bytes": len(r.content)}
    estado_json.write_text(json.dumps(info, indent=2), encoding="utf-8")
    registrar(ahora, "versión nueva" if nueva else "mismo contenido", info)
    return COPIAS / nombre, info, nueva


def registrar(ahora, resultado, info):
    ruta = COPIAS / "registro.csv"
    primera = not ruta.exists()
    with open(ruta, "a", newline="", encoding="utf-8-sig") as f:
        w = csv.writer(f)
        if primera:
            w.writerow(["consultado_lima", "resultado", "last_modified", "etag", "bytes", "sha256", "archivo"])
        w.writerow([f"{ahora:%Y-%m-%d %H:%M:%S}", resultado, info.get("modificado"), info.get("etag"),
                    info.get("bytes"), info.get("sha256"), info.get("archivo")])


# ---------- lectura ----------

def leer(ruta):
    """Lee en flujo y entrega (encabezados originales, filas como diccionarios)."""
    libro = openpyxl.load_workbook(ruta, read_only=True, data_only=True)
    hoja = libro.active
    hoja.reset_dimensions()
    filas = hoja.iter_rows(values_only=True)
    for fila in filas:
        cab = [norm(c) for c in fila]
        if "PRODUCTO" in cab and any("PRECIO" in c for c in cab):
            original = [str(c) for c in fila if c is not None]
            break
    else:
        raise SystemExit("No encontré el encabezado; cambió el formato del archivo.")
    faltan = [c for c in OBLIGATORIAS if c not in cab]
    if faltan:
        raise SystemExit(f"Faltan columnas obligatorias: {faltan}. Hay: {cab}")
    datos = [dict(zip(cab, f)) for f in filas if any(c is not None and str(c).strip() for c in f)]
    libro.close()
    return original, datos


def numero(v):
    """None si está vacío o no es un número; nunca lo convierte en cero."""
    if v is None or isinstance(v, bool):
        return None
    try:
        n = float(str(v).strip().replace(",", "."))
        return n if n == n and abs(n) != float("inf") else None
    except ValueError:
        return None


# ---------- informe ----------

def tabla(cab, filas):
    limpio = lambda c: str(c).replace("|", "/").replace("\n", " ")
    return "\n".join(["| " + " | ".join(cab) + " |", "|" + "---|" * len(cab),
                      *("| " + " | ".join(map(limpio, f)) + " |" for f in filas)]) + "\n"


def analizar(original, D, info):
    ahora = datetime.now(LIMA).replace(tzinfo=None)
    n, pct = len(D), lambda k: f"{k:,} ({100 * k / n:.1f} %)"
    t = lambda f, c: norm(f.get(c))
    for f in D:
        f["_p"], f["_f"] = numero(f["PRECIO VENTA"]), a_fecha(f["FCHA REGISTRO"])
        f["_pu"] = (t(f, "COD PRODUCTO"), t(f, "PRODUCTO"), t(f, "UNIDAD"))
    s = ["# Fase 0: datos del Excel EVPC\n", f"Generado el {ahora:%d/%m/%Y %H:%M} (hora de Lima).\n"]
    if info.get("modificado"):
        try:
            m = parsedate_to_datetime(info["modificado"]).astimezone(LIMA)
            s.append(f"Archivo de Osinergmin del {m:%d/%m/%Y %H:%M}, según `Last-Modified`.\n")
        except (ValueError, TypeError):
            pass
    s.append(f"Columnas originales: {', '.join(f'`{c}`' for c in original)}\n")

    s.append("## Resumen\n")
    unicos = lambda c: len({t(f, c) for f in D if t(f, c)})
    validos = [f for f in D if f["_p"] and f["_p"] > 0]
    s.append(tabla(["Medida", "Valor"], [
        ["Filas", f"{n:,}"],
        ["CODIGO OSINERG distintos", f"{unicos('CODIGO OSINERG'):,}"],
        ["NRO REGISTRO distintos", f"{unicos('NRO REGISTRO'):,}"],
        ["RUC distintos", f"{unicos('RUC'):,}"],
        ["Departamentos", unicos("DEPARTAMENTO")],
        ["Precio en cero", pct(sum(f["_p"] == 0 for f in D))],
        ["Precio vacío o ilegible", pct(sum(f["_p"] is None for f in D))],
        ["Precio negativo", pct(sum(f["_p"] is not None and f["_p"] < 0 for f in D))],
        ["Fecha vacía", pct(sum(not t(f, "FCHA REGISTRO") for f in D))],
        ["Fecha ilegible", pct(sum(bool(t(f, "FCHA REGISTRO")) and f["_f"] is None for f in D))],
        ["Fecha futura", pct(sum(bool(f["_f"]) and f["_f"] > ahora for f in D))],
        ["MARCA vacía", pct(sum(not t(f, "MARCA") for f in D))],
        ["RUC que empieza con 10 (persona natural)", pct(sum(t(f, "RUC").startswith("10") for f in D))],
    ]))

    s.append("## Clave única\n\nUna clave sirve si no tiene repetidos ni partes vacías.\n")
    claves = {
        "NRO REGISTRO + COD PRODUCTO": ["NRO REGISTRO", "COD PRODUCTO"],
        "CODIGO OSINERG + COD PRODUCTO": ["CODIGO OSINERG", "COD PRODUCTO"],
        "CODIGO OSINERG + COD PRODUCTO + UNIDAD": ["CODIGO OSINERG", "COD PRODUCTO", "UNIDAD"],
        "CODIGO OSINERG + NRO REGISTRO + COD PRODUCTO + UNIDAD":
            ["CODIGO OSINERG", "NRO REGISTRO", "COD PRODUCTO", "UNIDAD"],
    }
    res = []
    for nombre, cols in claves.items():
        g = defaultdict(list)
        for f in D:
            g[tuple(t(f, c) for c in cols)].append(f)
        rep = [v for v in g.values() if len(v) > 1]
        difieren = Counter(c for v in rep for c in D[0] if not c.startswith("_") and len({str(f[c]) for f in v}) > 1)
        res.append([nombre, len(rep), sum(len(v) - 1 for v in rep), sum(any(not x for x in k) for k in g),
                    ", ".join(f"{c} ({k})" for c, k in difieren.most_common(5)) or "ninguna"])
    s.append(tabla(["Clave", "Claves repetidas", "Filas sobrantes", "Con vacíos", "Columnas que difieren"], res))
    exactas = Counter(tuple(str(v) for k, v in f.items() if not k.startswith("_")) for f in D)
    s.append(f"Filas idénticas en todo: {sum(k - 1 for k in exactas.values())}.\n")

    def cruce(a, b):
        g = defaultdict(set)
        for f in D:
            if t(f, a) and t(f, b):
                g[t(f, a)].add(t(f, b))
        return sum(len(v) > 1 for v in g.values())
    s.append(tabla(["Coherencia", "Casos"], [
        ["CODIGO OSINERG con más de un NRO REGISTRO", cruce("CODIGO OSINERG", "NRO REGISTRO")],
        ["NRO REGISTRO con más de un CODIGO OSINERG", cruce("NRO REGISTRO", "CODIGO OSINERG")],
        ["CODIGO OSINERG en más de un distrito", cruce("CODIGO OSINERG", "DISTRITO")],
        ["CODIGO OSINERG con más de una dirección", cruce("CODIGO OSINERG", "DIRECCION")],
        ["COD PRODUCTO con más de un nombre", cruce("COD PRODUCTO", "PRODUCTO")],
        ["COD PRODUCTO con más de una unidad", cruce("COD PRODUCTO", "UNIDAD")],
    ]))

    s.append("## Productos y unidades\n\nSolo precios mayores que cero. "
             f"Atípico: se aleja más de {ATIPICO:.0%} de la mediana nacional.\n")
    g = defaultdict(list)
    for f in validos:
        g[f["_pu"]].append(f["_p"])
    med = {k: median(v) for k, v in g.items()}
    s.append(tabla(["Código", "Producto", "Unidad", "Precios", "Mínimo", "Mediana", "Máximo", "Atípicos"],
                   [[*k, len(v), f"{min(v):.2f}", f"{med[k]:.2f}", f"{max(v):.2f}",
                     sum(abs(p / med[k] - 1) > ATIPICO for p in v)]
                    for k, v in sorted(g.items(), key=lambda x: -len(x[1]))]))

    s.append("## Antigüedad de los precios\n")
    dias = [(ahora - f["_f"]).days for f in validos if f["_f"] and f["_f"] <= ahora]
    if dias:
        cortes = [(0, 1, "hasta 1 día"), (2, 7, "2 a 7"), (8, 15, "8 a 15"), (16, 30, "16 a 30"),
                  (31, 90, "31 a 90"), (91, 365, "91 a 365"), (366, 10**6, "más de 365")]
        s.append(tabla(["Días desde la declaración", "Precios", "%"],
                       [[e, k := sum(a <= d <= b for d in dias), f"{100 * k / len(dias):.1f}"] for a, b, e in cortes]))
        s.append(f"Mediana: {median(dias):.0f} días.\n")

    for c in ("PRODUCTO ACTIVO", "ULT PRECIO DIF CERO", "ACTIVIDAD"):
        if c not in D[0]:
            s.append(f"## {c}\n\nLa columna no está en el archivo.\n")
            continue
        v = Counter(t(f, c) or "(vacío)" for f in D)
        ceros = Counter(t(f, c) or "(vacío)" for f in D if not f["_p"])
        s.append(f"## {c}\n\n{len(v)} valores distintos" + (", se muestran 15" if len(v) > 15 else "") + ".\n")
        s.append(tabla(["Valor", "Filas", "De ellas, sin precio"], [[k, q, ceros[k]] for k, q in v.most_common(15)]))

    s.append("## Cusco: páginas con datos suficientes\n\nCuántos grifos con precio mayor que cero tiene cada "
             "combinación de distrito y combustible. Sirve para fijar el umbral de `noindex`.\n")
    cus = [f for f in validos if t(f, "DEPARTAMENTO") == "CUSCO"]
    if cus:
        combo, distr = defaultdict(set), defaultdict(set)
        for f in cus:
            d = (t(f, "PROVINCIA"), t(f, "DISTRITO"))
            distr[d].add(t(f, "CODIGO OSINERG"))
            combo[d + f["_pu"]].add(t(f, "CODIGO OSINERG"))
        s.append(f"{len(set().union(*distr.values()))} grifos, {len({d[0] for d in distr})} provincias y "
                 f"{len(distr)} distritos con datos.\n")
        s.append(tabla(["Grifos por página", "Distritos que lo cumplen", "Páginas distrito + combustible"],
                       [[f"{u} o más", sum(len(v) >= u for v in distr.values()),
                         sum(len(v) >= u for v in combo.values())] for u in (1, 2, 3, 4, 5, 8, 10)]))
        s.append(tabla(["Provincia", "Distrito", "Grifos"],
                       [[*d, len(v)] for d, v in sorted(distr.items(), key=lambda x: -len(x[1]))[:25]]))
    else:
        s.append("No hay filas de Cusco con precio.\n")
    return "\n".join(s)


def main():
    p = argparse.ArgumentParser()
    p.add_argument("--archivo", help="analizar un .xlsx ya descargado")
    p.add_argument("--solo-guardar", action="store_true", help="guardar la versión sin analizar")
    a = p.parse_args()
    if a.archivo:
        ruta, info = Path(a.archivo), {}
        validar_xlsx(ruta.read_bytes())
    else:
        try:
            ruta, info, nueva = descargar()
        except requests.RequestException as e:
            raise SystemExit(f"No se pudo descargar: {e}")
        aviso("Versión nueva guardada:" if nueva else "Sin cambios; última versión:", ruta.name)
    if a.solo_guardar:
        return
    original, datos = leer(ruta)
    if not datos:
        raise SystemExit("El archivo no tiene filas de datos.")
    salida = BASE / "FASE-0-DATOS.md"
    salida.write_text(analizar(original, datos, info), encoding="utf-8")
    aviso(f"{len(datos):,} filas analizadas. Informe: {salida}")


if __name__ == "__main__":
    main()

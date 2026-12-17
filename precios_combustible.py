"""Últimos precios de combustible por grifo (Osinergmin - PRICE), archivo EVPC.

    pip install requests openpyxl
    python precios_combustible.py CUSCO
    python precios_combustible.py CUSCO --provincia CUSCO --dias 30 --csv cusco.csv
    python precios_combustible.py CUSCO --provincia CUSCO --dias 30 --html cusco.html
    python precios_combustible.py CUSCO --archivo descargado.xlsx
"""
import argparse, csv, io, json, sys, unicodedata, warnings, webbrowser
from collections import Counter
from datetime import datetime, timedelta, timezone
from email.utils import parsedate_to_datetime
from pathlib import Path

import openpyxl
import requests

# La ruta incluye el año: verificar cada enero en
# https://www.osinergmin.gob.pe/empresas/hidrocarburos/scop/documentos-scop
URL = ("https://www.osinergmin.gob.pe/seccion/centro_documental/hidrocarburos/SCOP/"
       "SCOP-DOCS/{anio}/Registro-precios/Ultimos-Precios-Registrados-EVPC.xlsx")
LIMA = timezone(timedelta(hours=-5))
warnings.filterwarnings("ignore", message="Workbook contains no default style")


def norm(v):
    t = unicodedata.normalize("NFD", str(v if v is not None else ""))
    t = "".join(c for c in t if unicodedata.category(c) != "Mn")
    return " ".join(t.upper().replace("_", " ").split())


def a_fecha(v):
    if isinstance(v, datetime):
        return v
    for f in ("%d/%m/%Y %H:%M:%S", "%d/%m/%Y %I:%M:%S %p", "%d/%m/%Y %H:%M", "%d/%m/%Y", "%Y-%m-%d %H:%M:%S", "%Y-%m-%d"):
        try:
            return datetime.strptime(str(v).strip(), f)
        except ValueError:
            pass
    return None


def descargar():
    r = requests.get(URL.format(anio=datetime.now(LIMA).year), timeout=120,
                     headers={"User-Agent": "Mozilla/5.0"})
    r.raise_for_status()
    if not r.content.startswith(b"PK"):
        raise SystemExit("La respuesta no es un .xlsx; revisa si cambió la URL.")
    print("Última modificación del archivo:", r.headers.get("Last-Modified", "no informada"), file=sys.stderr)
    try:
        corte = parsedate_to_datetime(r.headers["Last-Modified"]).astimezone(LIMA).strftime("%d/%m/%Y a las %H:%M")
    except (KeyError, ValueError, TypeError):
        corte = ""
    return io.BytesIO(r.content), corte


def leer(origen):
    """Detecta la fila de encabezado, sin depender de su posición."""
    filas = openpyxl.load_workbook(origen, data_only=True).active.iter_rows(values_only=True)
    for fila in filas:
        cab = [norm(c) for c in fila]
        if any("PRODUCTO" in c for c in cab) and any("PRECIO" in c for c in cab):
            break
    else:
        raise SystemExit("No encontré el encabezado; cambió el formato del archivo.")
    return cab, [f for f in filas if any(c is not None for c in f)]


def columna(cab, *nombres):
    """Índice de la primera columna cuyo nombre coincide exactamente."""
    for n in nombres:
        if n in cab:
            return cab.index(n)
    raise SystemExit(f"Falta la columna {nombres}. Columnas del archivo: {cab}")


def a_numero(v):
    try:
        return float(str(v).strip().replace(",", "."))
    except ValueError:
        return 0.0


def aviso(*t):
    print(*t, file=sys.stderr)


def crear_html(ruta, cab, filas, args, corte):
    def texto(f, nombre):
        v = f[cab.index(nombre)] if nombre in cab else None
        return " ".join(str(v).split()) if v is not None else ""

    i_precio = columna(cab, "PRECIO VENTA", "PRECIO DE VENTA")
    i_fecha = columna(cab, "FCHA REGISTRO", "FECHA REGISTRO", "FECHA DE REGISTRO")
    datos = []
    for f in filas:
        d = a_fecha(f[i_fecha])
        datos.append({
            "razon": texto(f, "RAZON"), "marca": texto(f, "MARCA"), "direccion": texto(f, "DIRECCION"),
            "distrito": texto(f, "DISTRITO"), "provincia": texto(f, "PROVINCIA"),
            "producto": texto(f, "PRODUCTO"), "unidad": texto(f, "UNIDAD"),
            "precio": a_numero(f[i_precio]), "fecha": d.strftime("%Y-%m-%dT%H:%M") if d else ""})
    info = {"lugar": (args.provincia or args.departamento).title(), "dias": args.dias, "corte": corte,
            "generado": datetime.now(LIMA).strftime("%Y-%m-%dT%H:%M"), "filas": datos}
    # "<" escapado: ningún dato puede cerrar la etiqueta <script>.
    contenido = json.dumps(info, ensure_ascii=False).replace("<", "\\u003c")
    Path(ruta).write_text(PLANTILLA.replace("__DATOS__", contenido), encoding="utf-8")


def main():
    p = argparse.ArgumentParser()
    p.add_argument("departamento")
    p.add_argument("--provincia")
    p.add_argument("--dias", type=int, help="solo precios registrados en los últimos N días")
    p.add_argument("--archivo", help="usar un .xlsx ya descargado")
    p.add_argument("--csv", help="guardar el resultado en este archivo")
    p.add_argument("--html", help="crear una página visual con el resultado y abrirla")
    a = p.parse_args()

    origen, corte = (a.archivo, "") if a.archivo else descargar()
    cab, filas = leer(origen)
    dep, prov = columna(cab, "DEPARTAMENTO"), columna(cab, "PROVINCIA")
    prod = columna(cab, "PRODUCTO")
    precio = columna(cab, "PRECIO VENTA", "PRECIO DE VENTA")
    fecha = columna(cab, "FCHA REGISTRO", "FECHA REGISTRO", "FECHA DE REGISTRO")

    filas = [f for f in filas if norm(f[dep]) == norm(a.departamento)]
    if a.provincia:
        filas = [f for f in filas if norm(f[prov]) == norm(a.provincia)]

    # Un precio 0 no es un precio de venta: se descarta y se informa.
    total = len(filas)
    filas = [f for f in filas if a_numero(f[precio]) > 0]
    if total > len(filas):
        aviso(f"Descartados por precio 0 o vacío: {total - len(filas)}")

    if a.dias:
        ilegibles = [f[fecha] for f in filas if a_fecha(f[fecha]) is None]
        if ilegibles:
            aviso(f"Descartados por fecha ilegible: {len(ilegibles)} (ejemplo: {ilegibles[0]!r})")
        limite = datetime.now(LIMA).replace(tzinfo=None) - timedelta(days=a.dias)
        filas = [f for f in filas if (d := a_fecha(f[fecha])) and d >= limite]
    filas.sort(key=lambda f: (norm(f[prod]), a_numero(f[precio])))

    if a.csv:
        with open(a.csv, "w", newline="", encoding="utf-8-sig") as salida:
            csv.writer(salida).writerows([cab, *filas])
        aviso("CSV guardado en:", Path(a.csv).resolve())
    if a.html:
        if not filas:
            raise SystemExit("No hay registros con esos filtros; no se creó la página.")
        crear_html(a.html, cab, filas, a, corte)
        aviso("Página guardada en:", Path(a.html).resolve())
        webbrowser.open(Path(a.html).resolve().as_uri())
    if not a.csv and not a.html:
        csv.writer(sys.stdout).writerows([cab, *filas])
    aviso(f"{len(filas)} registros")
    if "PRODUCTO ACTIVO" in cab:
        i = cab.index("PRODUCTO ACTIVO")
        aviso("Valores de PRODUCTO ACTIVO:", dict(Counter(str(f[i]) for f in filas)))


PLANTILLA = r'''<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Precios de combustible</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Barlow:wght@400;600&display=swap">
<style>
:root{color-scheme:light dark;--bg:light-dark(#fff,#170c0e);--ink:light-dark(#1b1213,#f8eeee);--mut:light-dark(#655759,#c2adaf);--line:light-dark(#e2d8d9,#43292d);--red:light-dark(#c8102e,#930d23);--acc:light-dark(#c8102e,#ff8394);--soft:light-dark(#fdeef0,#2b1418)}
*{box-sizing:border-box;min-width:0}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.5 Barlow,"Segoe UI",Arial,sans-serif}
h1,h2,.n{font-family:"Barlow Condensed","Arial Narrow",Arial,sans-serif;font-weight:700;line-height:1.05;margin:0}
.n{font-variant-numeric:tabular-nums}
.w{max-width:1200px;margin:auto;padding:0 max(16px,3vw)}
button,input,select{font:inherit;color:inherit}
:focus-visible{outline:3px solid #1b1213;outline-offset:2px;box-shadow:0 0 0 3px #fff}
header{background:var(--red);color:#fff;padding:clamp(24px,4vw,52px) 0}
header .w{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);gap:clamp(24px,5vw,64px);align-items:center}
h1{font-size:clamp(34px,5vw,52px);text-wrap:balance}
header p{margin:14px 0 0;max-width:46ch}
.sign{background:#1b1213;border-radius:14px;padding:10px;display:grid;gap:6px;box-shadow:0 10px 0 #0003}
.sign button{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:58px;padding:8px 16px;border:0;border-radius:8px;background:#342629;color:#fff;text-align:left;cursor:pointer}
.sign button:hover{background:#49363a}
.sign button[aria-pressed=true]{background:#fff;color:#1b1213}
.sign b{display:block;font-weight:600;line-height:1.25}.sign small{font-size:13px}
.sign .n{font-size:36px;white-space:nowrap}
.facts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;padding-block:28px;border-bottom:1px solid var(--line)}
.facts .n{font-size:38px}.facts span{display:block;color:var(--mut)}
.facts input{width:76px;min-height:44px;padding:4px 8px;border:1px solid var(--mut);border-radius:6px;background:var(--bg)}
.bar{display:flex;flex-wrap:wrap;gap:12px;align-items:end;padding-block:28px 12px}
.bar h2{font-size:30px;flex:1 1 100%}
.bar label{flex:1 1 180px;font-size:14px;color:var(--mut)}
.bar input,.bar select{display:block;width:100%;min-height:46px;font-size:16px;margin-top:4px;padding:8px 12px;border:1px solid var(--mut);border-radius:6px;background:var(--bg);color:var(--ink)}
ol{list-style:none;margin:0;padding:0}
li{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr) 130px;gap:8px 28px;align-items:center;padding:14px 12px;border-bottom:1px solid var(--line)}
li.best{background:var(--soft)}
li b{display:block;font-weight:600;line-height:1.3}li small,li a{font-size:14px;color:var(--mut)}li a{color:var(--acc);display:inline-block;padding:4px 0}
.tr{height:4px;border-radius:2px;background:var(--line);position:relative;margin:8px 7px}
.tr i{position:absolute;top:-5px;width:14px;height:14px;margin-left:-7px;border-radius:50%;background:var(--acc)}
.p{text-align:right}.p .n{font-size:34px;display:block}
.warn{color:var(--acc)!important;font-weight:600}
footer{color:var(--mut);font-size:14px;padding-block:28px 48px}footer p{max-width:80ch;margin:0 0 8px}footer a{color:var(--acc)}
@media(max-width:760px){header .w{grid-template-columns:minmax(0,1fr)}li{grid-template-columns:minmax(0,1fr) 104px;padding-inline:8px}.tr-w{grid-column:1/-1;grid-row:2}.facts{gap:14px}.facts .n{font-size:28px}.facts span{font-size:14px}}
@media print{.bar label,li a{display:none}header,.sign button{print-color-adjust:exact}}
</style></head><body>
<header><div class="w"><div><h1 id="t">Precios de combustible</h1><p id="sub"></p></div><div class="sign" id="sign" role="group" aria-label="Elige el combustible"></div></div></header>
<main class="w">
<section class="facts" aria-live="polite"><div><div class="n" id="med"></div><span>precio mediano</span></div><div><div class="n" id="dif"></div><span>entre el más barato y el más caro</span></div><div><div class="n" id="aho"></div><span>es lo que cambia al cargar <label><input id="gal" type="number" min="1" max="999" value="10" aria-label="Cantidad"> <span id="un" style="display:inline"></span></label></span></div></section>
<div class="bar"><h2 id="h2"></h2><label>Buscar grifo, marca o dirección<input id="q" type="search"></label><label>Distrito<select id="dis"></select></label><label>Ordenar por<select id="ord"><option value="p">Más barato primero</option><option value="c">Más caro primero</option><option value="f">Registro más reciente</option></select></label></div>
<ol id="l"></ol>
</main>
<footer class="w"><p id="src"></p><p>Cada grifo declara sus precios a Osinergmin; confirma en el surtidor. Los precios que se alejan más de 40 % de la mediana se marcan como atípicos y no cuentan para el resumen.</p><p>Fuente: <a href="https://www.osinergmin.gob.pe/empresas/hidrocarburos/scop/documentos-scop">Osinergmin, registros de últimos precios</a></p></footer>
<script id="d" type="application/json">__DATOS__</script>
<script>{
const D=JSON.parse(document.getElementById('d').textContent),$=i=>document.getElementById(i);
const e=s=>String(s??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const s=n=>'S/ '+n.toFixed(2);
const nor=t=>t.normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase();
const U={GL:['galón','galones'],GLN:['galón','galones'],GAL:['galón','galones'],GALON:['galón','galones'],GALONES:['galón','galones'],LT:['litro','litros'],L:['litro','litros'],LITRO:['litro','litros'],LITROS:['litro','litros'],M3:['m³','m³'],KG:['kg','kg']};
const uni=u=>U[nor(u).toUpperCase().replace(/\./g,'').trim()]||[u.toLowerCase()||'unidad',u.toLowerCase()||'unidades'];
const mediana=a=>{const o=[...a].sort((x,y)=>x-y),m=o.length>>1;return o.length%2?o[m]:(o[m-1]+o[m])/2};
const fe=f=>f?f.slice(8,10)+'/'+f.slice(5,7)+'/'+f.slice(0,4):'sin fecha';
const dias=f=>Math.round((Date.parse(D.generado.slice(0,10))-Date.parse(f.slice(0,10)))/864e5);
const hace=f=>{if(!f)return'';const n=dias(f);return n<=0?' (hoy)':n===1?' (ayer)':` (hace ${n} días)`};
const G=new Map();for(const r of D.filas){const k=r.producto+'|'+r.unidad;if(!G.has(k))G.set(k,[]);G.get(k).push(r)}
const P=[...G].map(([k,v])=>{const m=mediana(v.map(r=>r.precio));v.forEach(r=>r.raro=Math.abs(r.precio/m-1)>.4);const ok=v.filter(r=>!r.raro).map(r=>r.precio),b=ok.length?ok:v.map(r=>r.precio);return{k,v,n:v[0].producto,u:uni(v[0].unidad),min:Math.min(...b),max:Math.max(...b),med:mediana(b)}}).sort((a,b)=>b.v.length-a.v.length);
let A=P[0];
const lista=()=>{
 const q=nor($('q').value.trim()),d=$('dis').value,o=$('ord').value;
 const v=A.v.filter(r=>(!d||r.distrito===d)&&(!q||nor([r.razon,r.marca,r.direccion,r.distrito].join(' ')).includes(q)));
 v.sort((a,b)=>o==='f'?b.fecha.localeCompare(a.fecha)||a.precio-b.precio:(o==='c'?-1:1)*(a.precio-b.precio));
 $('h2').textContent=`${A.n}: ${v.length} ${v.length===1?'grifo':'grifos'}`;
 $('l').innerHTML=v.map(r=>{const w=A.max>A.min?Math.max(0,Math.min(100,(r.precio-A.min)/(A.max-A.min)*100)):0,x=r.precio-A.min,best=!r.raro&&x<.005;
 return`<li class="${best?'best':''}"><div><b>${e(r.razon)}</b><small>${e([r.marca,r.direccion,r.distrito].filter(Boolean).join(' · '))}</small><br><a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent([r.direccion,r.distrito,r.provincia,'Perú'].join(', '))}">Buscar en el mapa</a></div><div class="tr-w">${r.raro?'<small class="warn">Precio atípico: verifícalo</small><br>':`<div class="tr"><i style="left:${w}%"></i></div>`}<small>Registrado el ${fe(r.fecha)}${hace(r.fecha)}</small></div><div class="p"><span class="n">${r.precio.toFixed(2)}</span><small>${r.raro?'':best?'el más barato':'+ '+s(x)}</small></div></li>`}).join('')||'<li><div>Ningún grifo coincide. Cambia la búsqueda o el distrito.</div></li>'};
const ahorro=()=>$('aho').textContent=s((A.max-A.min)*Math.max(0,+$('gal').value||0));
const pinta=()=>{
 $('t').textContent=`${A.n} desde ${s(A.min)} en ${D.lugar}`;
 $('sub').textContent=`Por ${A.u[0]}. ${D.corte?'Archivo de Osinergmin del '+D.corte+'.':'Consultado el '+fe(D.generado)+'.'}`;
 $('sign').innerHTML=P.map((p,i)=>`<button type="button" data-i="${i}" aria-pressed="${p===A}"><span><b>${e(p.n)}</b><small>${p.v.length} ${p.v.length===1?'grifo':'grifos'}, por ${e(p.u[0])}</small></span><span class="n">${p.min.toFixed(2)}</span></button>`).join('');
 $('med').textContent=s(A.med);$('dif').textContent=s(A.max-A.min);$('un').textContent=A.u[1];ahorro();
 const d=$('dis').value,ds=[...new Set(A.v.map(r=>r.distrito))].sort();
 $('dis').innerHTML='<option value="">Todos</option>'+ds.map(x=>`<option>${e(x)}</option>`).join('');$('dis').value=ds.includes(d)?d:'';lista()};
$('src').textContent=`${D.filas.length} precios${D.dias?' registrados en los últimos '+D.dias+' días':''}. Página generada el ${fe(D.generado)} a las ${D.generado.slice(11,16)}.`;
$('sign').addEventListener('click',ev=>{const b=ev.target.closest('button');if(b){const i=+b.dataset.i;A=P[i];pinta();$('sign').children[i].focus()}});
for(const i of['q','dis','ord'])$(i).addEventListener('input',lista);$('gal').addEventListener('input',ahorro);
document.title='Precios de combustible en '+D.lugar;pinta();
}</script></body></html>
'''


if __name__ == "__main__":
    main()

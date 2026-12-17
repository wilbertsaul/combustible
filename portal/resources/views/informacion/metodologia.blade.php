@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $titulo }}</h1>
<p>Los precios provienen del archivo de últimos precios registrados que publica Osinergmin. Cada grifo declara ahí sus precios. Este sitio los ordena por zona y los muestra con su fecha; no los modifica.</p>
<h2>Qué es y qué no es cada precio</h2>
<ul>
<li>Es el último precio que el grifo declaró. No es una medición en el surtidor.</li>
<li>La fecha de publicación es el día y la hora de esa declaración. Un precio de hace varios días puede seguir vigente.</li>
<li>El sitio revisa el archivo dos veces por hora. Al pie de cada página figura la fecha del archivo que estás viendo.</li>
</ul>
<h2>Qué precios no se muestran</h2>
<ul>
<li>Los que el archivo marca como producto no activo.</li>
<li>Los que el archivo marca con «NO» en la columna «ULT_PRECIO_DIF_CERO». Interpretamos que, después de ese precio, el grifo declaró que ya no vende el producto.</li>
</ul>
<h2>Precios con aviso</h2>
<ul>
<li><b>Atípico:</b> se aleja más de 40 % de la mediana de su departamento. Puede ser un error al declararlo.</li>
<li><b>Antiguo:</b> se publicó hace más de 30 días.</li>
</ul>
<p>Ambos se muestran, pero no cuentan para «el más barato» ni para las medianas.</p>
<h2>Qué es el precio mediano</h2>
<p>Si ordenas los precios de una zona del más bajo al más alto, la mediana es el del medio: la mitad de los grifos cobra eso o menos. La usamos en lugar del promedio porque un precio extremo no la distorsiona.</p>
<h2>Regular y premium</h2>
<p>Cada grupo reúne el gasohol y la gasolina de ese tipo. Cada precio indica cuál de los dos es.</p>
<h2>Historial</h2>
<p>El archivo solo trae el último precio de cada grifo. Por eso el historial empieza el día en que este sitio comenzó a guardar los cambios. El resumen de cada zona se calcula una vez por día, con los precios vigentes en la última actualización.</p>
<h2>Nombres de los grifos</h2>
<p>Se muestran como figuran en el archivo. Si el titular es una persona natural, mostramos la dirección en lugar de su nombre.</p>
</main>
@endsection

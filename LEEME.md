# Flete TDL – versión con tarifas reales

## Cómo instalarla
1. En tu repo, reemplaza: `index.html`, `app.js`, `style.css`, `router.js`, `geocoder.js`, `tariffs.js`, `toll_detector.js`.
2. Agrega el archivo nuevo `casetas_data.js`.
3. Deja `logo.png` y `manifest.json` como están.
4. `dataset_tolls.js` ya no se carga (pesaba 316 KB). Puedes borrarlo o guardarlo solo para regenerar los datos.
5. Si la app ya estaba instalada en el teléfono, ábrela y recárgala una vez para que no use archivos viejos en caché.

## Cómo funciona el costo de casetas
- Detecta las casetas a menos de 150 m de la ruta (más lejos suelen ser ramales o incorporaciones) (mide contra el trazo, no contra puntos sueltos).
- Con tarifa: 104 casetas de la red FONADIN y Fideicomiso 358 (CAPUFE), camión de 2 a 9 ejes, vigentes desde 13-abr-2026. 61 tienen ubicación en el mapa y se detectan; las demás (ver lista en la PR) aún no.
- Extras de Traza tu ruta (`tarifas_extra.json`): casetas de las rutas México–Tijuana por el Pacífico y México–Cd. Juárez (consulta 24-oct-2026, solo 5 ejes). Para los demás ejes el precio se estima con la proporción mediana de CAPUFE y se marca "precio estimado". Para agregar más, se añade la caseta al JSON (nombre, tramo, precio de 5 ejes y, para ubicarla, `osm`+`cerca` o una coordenada `xy`).
- No incluida: Red Concesionada (tarifas de jul-2023), autopistas privadas y estatales: salen como estimadas si OpenStreetMap las tiene.
- Sin tarifa: plazas de OpenStreetMap que cruza la ruta. Se estiman con la mediana de las tarifas conocidas para esos ejes y se marcan "(est.)".
- En "Casetas en ruta" cada caseta tiene una casilla: desmarca las que no correspondan (ramal, repetida) y el costo y los precios se recalculan; la imagen de costos solo incluye las marcadas.
- Las estimadas a menos de 3 km de otra caseta detectada, o con el mismo nombre, se descartan por repetidas.
- "Pasar por (opcional)": ciudades intermedias separadas por `;` para obligar a la ruta a seguir otro camino (ej. `Acayucan` para ir por Veracruz en vez de Oaxaca).
- Desde CDMX a la zona de Guadalajara la ruta se fuerza por Palmillas, Apaseo el Grande y Salamanca (como Traza tu ruta); la lógica está en `guadalajaraDesdeCdmx()` de `router.js`.
- Origen, destino y "Pasar por" aceptan coordenadas copiadas de Google Maps, ej. `29.4387748, -106.4221653` (latitud, longitud), sin buscar la dirección.
- En "Pasar por" también puedes escribir nombres de casetas de la base (ej. `Palmillas; Chichimequillas`).
- Desde CDMX hacia el norte (Bajío, SLP, Monterrey, Reynosa, Torreón, Chihuahua, Juárez) la ruta se fuerza por la autopista México–Querétaro, pasando por Palmillas y Chichimequillas; el Arco Norte solo se usa viniendo de Puebla. Si escribes tus propios puntos en "Pasar por", no se agrega nada automático. La regla está en `norteDesdeCdmx()` de `router.js`.
- Solo se cobran casetas con tarifa en la base. Las plazas de OpenStreetMap sin tarifa ya no se estiman (daban falsos positivos); si falta una caseta, se agrega a `tarifas_extra.json`.
- Atlacomulco/Querétaro no se cobra saliendo de CDMX (es una incorporación a la 57D); sí viniendo de Toluca. Pendiente: revisar la ruta CDMX–Tijuana por el Pacífico, que según el usuario sigue la 57D hasta Apaseo el Grande.
- Agualeguas y Vallecitos (Mex 85D) no se suman: el cobro de Sabinas ya es el de toda la autopista.
- Fortín (sin ubicación en el mapa) se cobra siempre que la ruta pase por Esperanza (Puebla) y Cuitláhuac; la regla está en `IMPLICITAS` de `toll_detector.js`.
- Redes cerradas con boleto (Los Cabos: San José del Cabo, Aeropuerto, El Mangle, San Lucas; y la Chamapa–Lechería (La Venta (Huixquilucan), Interlomas, Huixquilucan, Chamapa, Cipreses, San Mateo Nopala, Lomas Verdes, Madín, Atizapán, Lago de Guadalupe, Lechería): red cerrada con boleto. Se cobra una sola vez la tarifa del par entrada–salida (primer y último nodo que toca la ruta); con un solo nodo no se cobra. Lista en `REDES` de `toll_detector.js`.
- Incorporaciones y anexos (Jorobas, Polotitlán, Huachichil) no se cobran en ruta por la autopista principal. Tres Marías, Xochitepec y Alpuyeca (tramos parciales de la México–Acapulco) también son incorporaciones. Ixtapaluca (misma plaza que Chalco) nunca se cobra aparte. Ciudad Valles–Tamuín (tramos de enlace de $221 y $154) nunca se cobra: en La Calera se cobra una sola vez, la de Ent. San Juan–Ent. la Pitahaya ($375). Jorobas, Polotitlán, Huachichil, Tres Marías, Xochitepec y Alpuyeca solo cuentan si el viaje sale o llega a menos de 10 km de ellas. Se cambia en `INCORPORACIONES` de `toll_detector.js`.
- San Marcos (México–San Martín Texmelucan) ya incluye Chalco e Ixtapaluca: si pasa por San Marcos no se suman aparte, igual que en Traza tu ruta.
- Si una caseta cobra por varios tramos, usa el tramo de mayor precio y lo muestra en pantalla para que lo revises.
- Sin ruta calculada (km escritos a mano) usa el estimado por km de antes.
- "Costo adicional" se suma al costo total antes de los márgenes de 15, 30 y 45 %.

## Tiempo, chofer y precios
- Velocidad promedio según ejes: 2 a 3 ejes, 90 km/h; 4 a 6 ejes, 65 km/h; 7 o más, 45 km/h. Se cambia en `velocidadPromedio()` de `app.js`.
- Gastos de viaje y chofer: $1,800 por cada 12 h de viaje. Un bloque iniciado cuenta completo (12.1 h = 2 bloques = $3,600). Se suman al costo antes de los márgenes de 15, 30 y 45 %. Se cambian en `GASTO_CHOFER_POR_BLOQUE` y `HORAS_POR_BLOQUE`.
- Precio por km: $32 hasta 300 km, $38 hasta 700 km y $42 arriba de 700 km.
- Aviso de casetas: solo aplica a las marcadas (est.), que son aproximadas y pueden costar hasta 9 % más. Se muestra en pantalla y en la imagen de costos, sin sumarse al total. Se cambia en `AJUSTE_CASETAS_MAX` de `app.js`.
- Botón "Generar imagen de costos (uso interno)": imagen con el costo operativo, cada caseta con tarifa, una sola línea con la suma de las estimadas, y los precios sugeridos. No es para el cliente.

## Cómo actualizar tarifas
Cuando salga un PDF nuevo de CAPUFE:
1. `python3 parse_pdf.py PDF rows.json` lee el PDF y genera `rows.json` (reconoce fechas Abr, Nov y Julio; si CAPUFE usa otro mes, agrégalo en `DATE`).
2. `python3 pdf_a_csv.py rows.json tarifas.csv` lo convierte al CSV (nombres de plazas en `NOMBRES`; la vigencia sale de cada fila; descarta tramos con asterisco/descuento y camiones con 0 = no pasan).
3. `python3 build_casetas.py tarifas.csv dataset_tolls.js casetas_data.js` genera los datos de la app (`dataset_tolls.js` es la base de OpenStreetMap).

- Palmillas Bis, Querétaro Bis y San Marcos Bis (casetas complementarias que se abren para desahogar tráfico), Chamapa–Lechería (nombre de la autopista) y Lechería Retorno no están en la base: se excluyen en `EXCLUIR` de `build_casetas.py`.

- Las imágenes (costos y cotización) incluyen un mapa de la ruta con fondo de calles de OpenStreetMap (`mapa_imagen.js`). Los mosaicos se bajan en el momento; si no cargan, el mapa sale con fondo liso. En la imagen de costos las casetas cobradas van numeradas en el mapa y en la lista.

- Aeropuerto y Central de Abastos (Cuernavaca) son ramales junto a la 95D: solo cuentan si el viaje sale o llega a menos de 5 km de ellas. Las claves de `INCORPORACIONES` que empiezan con `=` buscan el nombre exacto (para no confundir Aeropuerto con Aeropuerto Los Cabos).

- La caseta de $222 que CAPUFE llama Ing. Francisco Velasco Durán se muestra como "Alpuyeca (95D)" (así la llama Traza tu ruta); `RENOMBRAR` en `build_casetas.py`. "Alpuyeca" a secas (tramos de $153 y $50) es la incorporación.

- Origen, Destino y "Pasar por" aceptan Plus Codes de Google: completos (`76F2GP97+MG`, sin buscar nada) o cortos con la localidad que muestra Google (`H25W+RH6 Chihuahua`; la localidad se busca en el mapa y se calcula el punto exacto). Un código corto sin localidad da un aviso. Código en `geocoder.js`.

- Rutas sin cruzar a EE.UU.: entre Baja California/noroeste de Sonora y Ciudad Juárez la ruta se fuerza por México (Mexicali, San Luis Río Colorado, Santa Ana, Magdalena, Cananea, Agua Prieta, Janos y Ascensión), como Traza tu ruta. Además, si origen y destino están en México y el trazo entra a EE.UU., el estado avisa "La ruta cruza a EE.UU." (frontera aproximada de Tijuana a Cd. Juárez). Código en `router.js`.

## No cruzar a EE.UU. (PR 33)
Si origen y destino están en México y el trazo de OSRM entra a EE.UU. (se compara contra la frontera completa, Tijuana–Matamoros, con margen de 12 km), la app agrega como puntos de paso las ciudades fronterizas/de enlace cercanas al tramo (lista `CIUDADES_FRONTERA` en router.js) y recalcula, hasta 3 intentos, conservando la ruta con menos puntos en EE.UU. Si aun así cruza, muestra la advertencia. Los puntos de «Pasar por» del usuario se respetan. La frontera es aproximada.

## Baja California → noreste/Chihuahua (PR 34)
Ensenada/Tijuana/Mexicali → Chihuahua, Torreón, Monterrey, Tamaulipas (y al revés) se fuerzan por México como Traza tu ruta: Mexicali, San Luis Río Colorado, Santa Ana, Magdalena, Cananea, Agua Prieta, Janos, Galeana, Ojo Laguna, Sacramento (`bajaYNoreste`). Se agregaron las casetas Galeana ($232) y Nuevo Progreso ($293), que faltaban.

## Tapachula → Tijuana (PR 36)
- Con puntos en «Pasar por» (ej. Villahermosa, Matamoros) y destino al noroeste, si el trazo entra a EE.UU. se combinan esos puntos con el corredor por México (ordenados por distancia al origen) y se recalcula.
- Casetas agregadas (precios 5 ejes de Traza): Jiquipilas $95, Ocozocuautla $184 (antes iba mezclada con Ocuilapa $264), La Antigua $314, Nautla $93, Tecolutla $89, Puente Tampico $140. «Tampico» ($127) pasó a ser el Libramiento Poniente de Tampico.
- Malpasito: solo el tramo Raudales–Malpasito ($125). Paso del Toro: $243 si el viaje sigue al norte por Cardel; $288 solo si llega a Veracruz.
- Arriaga $173 (7688644W+MG) y Tierra y Libertad $331 (744F+VR y 64V7+GH; Google no la marca, se asignó por orden en la 190D) y Tuxpam $273 (QG38+6W).

## Diésel (PR 39)
El precio del diésel por defecto al abrir la app es $29/L (antes $26).

## CDMX → Cancún (PR 39)
Amozoc-Perote ($64) no se cobra en la ruta CDMX–Puebla–Veracruz/sureste (Traza no la lista); se agregó a las incorporaciones (nunca se cobra). Xcan ($1,843) reubicada con el Plus Code VHX8+X2.

## Viaje redondo e historial (PR 40)
- Casilla «Viaje redondo (ida y vuelta)»: duplica km, diésel, casetas (misma ruta de regreso), tiempo y bloques de gastos de viaje. El precio por km usa los km totales. Los reportes dicen «ida y vuelta» y las casetas «(×2)».
- Historial de cotizaciones (hasta 50, guardado solo en el teléfono, localStorage): se guarda al generar la imagen para el cliente o con «Guardar en historial» (no duplica la misma cotización). Campo opcional «Cliente / nota». «Abrir» recarga los datos y recalcula ruta y tarifas con los datos actuales; «Borrar» y «Borrar todo». Las entradas viejas del historial (sin id) se ignoran.

## CDMX / Tijuana → La Paz (PR 42)
- Atlacomulco/Querétaro ($382) sí se cobra saliendo de CDMX cuando la ruta sigue por la Mex 126D (San Juanico/Contepec), como Traza; solo se omite rumbo a Querétaro por la 57D.
- Nodo Popotla ($113) no se cobra (Traza no lo lista; se trata como incorporación).
- Tijuana ↔ Baja California Sur: se agrega automáticamente el punto «Playas de Tijuana» para tomar la autopista de cuota desde el inicio.

## Ferry a La Paz / Los Cabos (PR 43)
- Solo aparece (caja «Ferry a Baja California Sur») cuando origen o destino está en BCS y el otro no. Por defecto va por carretera; nunca se usa el ferry solo.
- Al elegir Topolobampo o Mazatlán y volver a calcular, la ruta se arma por carretera hasta el puerto (o desde La Paz/Pichilingue al destino) y los km son solo por carretera.
- Tarifas Baja Ferries (carga, IVA incluido, vigentes 15-oct-2026, viaje sencillo): Topolobampo tractor $11,400 / Thorton $16,300 / caja ≤13.7 m $23,150 / caja 13.8–16.9 m $25,200; Mazatlán tractor $15,600 / Thorton $22,300 / caja $29,400 / $33,100.
- Cobro por ejes: ≤4 ejes Thorton; 5–6 tractor + 1 caja; 7 o más tractor + 2 cajas. Se cobra ida y vuelta (×2) por defecto; casilla «Ferry ida y vuelta» para quitarlo. Con «Viaje redondo» el ferry sigue siendo ×2 (no ×4).
- No incluye ayudante de operador ($1,500 / $1,800) ni metro extra ($2,150 / $2,300), ni el tiempo de cruce.

## Ferry: largo de caja en pies (PR 44)
El selector muestra pies: 40 o 45 pies = tarifa hasta 13.7 m; 48 o 53 pies = tarifa de 13.8 a 16.9 m.

## Península de Baja California desde el noreste (PR 45)
Si el trazo normal se mete a EE.UU. (ej. Monterrey → Los Cabos), la reparación aplica el corredor por México (Sacramento, Ojo Laguna, Galeana, Janos, Agua Prieta, Cananea, Magdalena, Santa Ana, SLRC, Mexicali) para cualquier punto de la península, no solo el norte de BC. Solo es reparación: CDMX → La Paz sigue el camino del servicio (costa del Pacífico). También se corrigió «Baja California Sur» para que Guaymas, Cd. Obregón o Navojoa ya no cuenten como BCS (el cuadro del ferry no debe aparecer ahí).

## Precio Por km con ferry (PR 46)
Si la ruta usa ferry, el precio «Por km» = precio por km normal (km por carretera) + costo del ferry + 30% del costo del ferry (el ferry ya incluye ida y vuelta si está marcado). Bajo, Medio y Alto no cambian (ya incluyen el ferry en el costo total).

## Cozumel (PR 47)
- Si origen o destino está en la isla de Cozumel, la ruta llega por carretera a Punta Venado (HVGG+37) y el ferry Transcaribe se suma al costo; no es opcional (a la isla solo se llega en ferry). La isla se dibuja con una línea recta de cruce que no suma km.
- Tarifas Transcaribe (unidad completa, viaje sencillo; redondo = ×2, que es el valor por defecto): hasta 4 ejes Torton $7,500; 5–6 ejes tráiler con caja de 40 pies $14,150, 45 pies $16,030, 48 pies $21,000, 53 pies = tráiler extralargo $26,010 (la caja de 53 no está en su tabla); 7 o más ejes Full extra largo $29,000.
- «Por km» con ferry suma el ferry + 30% del ferry, igual que en La Paz.

## Historial a Excel (PR 48)
- Botón "Descargar historial en Excel" arriba del historial. Genera un .xlsx real (sin librerías, `xlsx_min.js`) con una fila por cotización guardada.
- Columnas: Fecha, Cliente / nota, Origen, Destino, Pasar por, Ida y vuelta, Km (un sentido), Km totales, Ejes, Rendimiento, Diésel, Costo adicional, Ferry, Costo total, Precio enviado (tipo), Precio enviado.
- En el celular abre la hoja de compartir (o descarga el archivo). Nombre: historial_cotizaciones_AAAA-MM-DD.xlsx.

## Botón Actualizar (PR 49)
- Botón "↻ Actualizar" junto a la etiqueta de PR: vuelve a descargar todos los archivos de la app saltándose la caché y recarga. Sirve cuando el ícono de la pantalla de inicio del iPhone se queda con una versión vieja. No borra el historial.

## Cotización formal en Word (PR 50)
- Botón "Cotización formal en Word" (bajo PRECIO A ENVIAR). Toma origen, destino, ejes y el precio seleccionado; pide solo: dirigida a, fecha de carga, mercancía (opcionales), unidad, incluye, vigencia, pago y ciudad. Incluye, vigencia, pago y ciudad se recuerdan para la próxima vez.
- Genera un .docx real (`docx_min.js`, usa `xlsxZip`) con logo, secciones numeradas como la cotización de ejemplo, precio con letra y datos fiscales/domicilio de TDL. El precio (número y letra) va en negritas con "MÁS IVA". Sin firma ni sello. Guarda la cotización en el historial.

## Cotización Word: ferry y limpieza (PR 51)
- Si la ruta usa ferry, "Incluye" agrega "ferry (nombre)" (se puede editar; no se guarda como predeterminado).
- Al generar el documento se vacían y ocultan los campos del formulario.

## Caseta Cuyutlán (PR 52)
- Faltaba la caseta Cuyutlán (Mex 200D, Armería–Manzanillo): $694 camión de 5 ejes según Traza (24-oct-2026). Coordenadas de OSM (Caseta Cuyutlan km 61+350). Base: 169 casetas.
- Ruta Fuente Petróleos→Manzanillo (Traza): $5,614 con 13 casetas. La app puede dar menos si OSRM toma carretera libre entre Ocotlán y Colima (sin Ocotlán, La Joya, Acatlán, Sayula, San Marcos): en ese caso poner "Guadalajara" en Pasar por.

## Macrolibramiento de Guadalajara (PR 53)
- Escribir "Macrolibramiento de Guadalajara" en Pasar por ya no usa un punto suelto (la ruta se desviaba y regresaba). Se convierte en sus salidas: Santa Cecilia (CFP6+3P4, hacia Colima/Manzanillo) o El Arenal (Q7CQ+8GJ, hacia Tepic y el Pacífico), según de qué lado esté el destino; si origen y destino están a los dos lados, pone ambas en orden.
- Las casetas propias del macrolibramiento no están en la base (falta una consulta Traza que las muestre).

## Casetas del Macrolibramiento (PR 54)
- Tarifas de autopistaguadalajaratepic.com.mx (con IVA, consulta 28-oct-2026; 2-4 / 5-6 / 7-9 ejes del PDF). Coordenadas: Plus Codes que dio el usuario.
  - La Laja (HVFX+49 La Mezquitera): Ent. Zapotlanejo–Guadalajara a Chapala, $190 (5 ejes).
  - Chapala (9MRX+34 Jocotepec): Chapala–Santa Cecilia, $236.
  - Santa Cecilia (CFV3+2M): Santa Cecilia–Magdalena, $586.
- Suposición: se asignó cada tarifa al punto según el nombre del tramo; pendiente confirmar con una consulta Traza.
- No agregadas: "Remota La Laja" ($21, México–Guadalajara a Zapotlanejo, sin ubicación) y el primer bloque del PDF sin nombre ($82). Los demás tramos de la autopista a Tepic ya estaban (Arenal $413).

## Salida del macrolibramiento hacia Colima (PR 55)
- El punto de paso hacia Colima/Manzanillo ahora es la incorporación directa 75GRCC8V+95 (-103.55706, 20.41594), unos 2.7 km más adelante que CFP6+3P4. Con el punto anterior la ruta se subía a la carretera Jiquilpan–Guadalajara (10D) para salir del macro.

## Entrada oriente del macrolibramiento (PR 56)
- Desde el oriente (CDMX, La Barca, Ocotlán) el macro ahora se toma por su entrada La Laja (HVFX+49 La Mezquitera, -103.10156, 20.57281): "Macrolibramiento de Guadalajara" en Pasar por agrega esa entrada y después la salida (Santa Cecilia/El Arenal). Así cobra La Laja ($190, 5 ejes). Al regreso va al revés.

## Casetas México–Tuxpan / Tulancingo (PR 58)
- Agregadas (Traza 28-oct-2026, 5 ejes; ubicaciones por Plus Codes/coordenadas del usuario): Ecatepec $543 (JX6F+M6), Asunción $81 (20.14681, -98.28714, Libramiento de Tulancingo), Nuevo Necaxa $65 (4VPG+CX El Tejocotal), Miahuapan $1,254 (J96P+F5 Tihuatlán). Base: 176 casetas.
- Suposición: 4VPG+CX es Nuevo Necaxa y J96P+F5 es Miahuapan (por el orden a lo largo de la ruta).
- Libramiento de Tampico ($127) se cobra solo si la ruta pasa por él (poner "Libramiento Tampico" en Pasar por).
## Libramiento de Tampico obligatorio (PR 59)
- Los tractocamiones no tienen acceso directo a la ciudad de Tampico: llegando, saliendo o pasando deben ir por el Libramiento (caseta Libramiento Poniente, 74G4+4J = -97.89344, 22.27531, $127 5 ejes).
- Si la ruta calculada pasa a menos de 6 km del centro de Tampico o de Cd. Madero y no pasa por la caseta del libramiento, se agrega el libramiento como punto de paso (en el orden del recorrido) y se recalcula. El estado dice "(por el Libramiento de Tampico)". No actúa en rutas que no tocan la zona (ej. Cd. Victoria–Altamira).

## Libramiento Norte de San Luis Potosí (PR 60)
- Caseta agregada (datos del usuario, casetas.com.mx vigentes desde 13-abr-2026): 2 ejes $171, 5 ejes $279, 7 o más $437. Ubicación: 72XH+WG Ejido de Moras (-100.97119, 22.29981).
- Los precios de 3, 4, 6, 8 y 9 ejes son estimados (3 = 2 ejes; 4 ≈ +12%; 6 = 5 ejes; 8 y 9 = 7 ejes) porque la fuente no los da.

## Veracruz puerto (PR 61)
- Escribir "Veracruz" (o "Puerto de Veracruz", "Veracruz, Ver.") ahora busca la ciudad y puerto de Veracruz; antes daba un punto del estado cerca de Xalapa y la ruta iba por Tlaxcala–Xalapa.
- CDMX → Veracruz/Boca del Río (a menos de 25 km de la ciudad) va por la 150D (Puebla, Esperanza, Córdoba, Cuitláhuac) pasando por Cuitláhuac. Si el usuario escribe sus propios puntos en Pasar por (por ejemplo Tlaxcala), la regla no actúa.

## Autopista Siglo XXI (Morelia–Lázaro Cárdenas) (PR 62)
- Agregadas con tarifa de la Traza (5 ejes, 28-oct-2026) y ubicación de OpenStreetMap: Zirahuén $170, Zurumucapío $281, Taretán $246, Santa Casilda $246, Las Cañas $464, Feliciano $695.
- Las Cañas $464 (H23H+PW, -101.97019, 18.55431).
- Si la ruta del servicio va por la carretera libre (Mex 14/37) en vez de la autopista 37D, no pasa por estas casetas.

## Santa Casilda: segunda ubicación (PR 63)
- OpenStreetMap tiene dos sitios para la caseta (-101.97608, 19.15641) y (-101.97812, 19.15295, "Nro 175"), a unos 400 m. La ruta pasaba por el segundo y no la detectaba; ahora están los dos.

## Importar historial desde Excel (PR 64)
- Botón "Importar historial desde Excel": lee el .xlsx que exporta la app (o uno guardado de nuevo en Excel, con compresión) por el nombre de las columnas y lo une al historial. Las cotizaciones repetidas (misma fecha, origen, destino, km, tipo y precio) se omiten; se guardan las 50 más recientes.
- No viajan en el Excel: el largo de caja de ferry y el ferry de Cozumel/ferry común; al abrir una cotización importada con ferry se usan los valores por omisión.
- Lector en `xlsx_min.js` (`leerXlsx`); usa DecompressionStream para archivos comprimidos.

## Matamoros (Coah.) corregida (PR 65)
- La caseta Matamoros (Lib. Norte de La Laguna, $259 5 ejes) estaba ubicada en otro punto y no se detectaba en Cd. Juárez→Monterrey. Ahora usa MJ2G+GF (-103.37381, 25.65131), dado por el usuario.

## Cd. Juárez ↔ Monterrey por México (PR 66)
- Desde Cd. Juárez hacia Monterrey, Saltillo, Reynosa y alrededores (y al revés) el servicio de rutas prefería El Paso–San Antonio–Acuña. Ahora, sin puntos del usuario en «Pasar por», se fuerza por México con las casetas Sacramento, Jiménez y Matamoros (Coah.) (Villa Ahumada, Chihuahua, La Laguna, Saltillo). El estado dice "ruta forzada por México, sin cruzar la frontera".
- No actúa si el destino es Torreón o más al oeste/sur (ahí la ruta natural ya es por México).

## Sonora ↔ Monterrey/Reynosa por México (PR 67)
- Desde Sonoyta, Nogales, Cananea o Agua Prieta hacia Monterrey, Saltillo, Reynosa y alrededores (y al revés) el trazo se iba por Arizona–Texas. Sin puntos del usuario en «Pasar por» se fuerza por México con los puntos de la ruta de Baja a Chihuahua que están al oriente de la salida (Santa Ana, Magdalena, Cananea, Agua Prieta, Janos, Galeana, Ojo Laguna, Sacramento) y después Jiménez y Matamoros (Coah.).
- No actúa para destinos de Torreón hacia el oeste.

## Fondo del sistema (PR 68)
- Imagen de fondo `fondo.jpg` (camión al atardecer, 247 KB). Va en una capa fija (`body::before` en style.css) para que funcione en iPhone; el contenido queda en un panel blanco al 80% con un poco de desenfoque para que se lea. Para cambiarla basta reemplazar `fondo.jpg`.

## Fondo en la imagen para WhatsApp (PR 69)
- La imagen que se manda al cliente usa la foto del camión (`fondo.jpg`) de fondo, recortada para cubrir, con un panel blanco translúcido detrás del texto y el mapa. La imagen de costos de uso interno sigue con fondo blanco. Si `fondo.jpg` no carga, la imagen sale con fondo blanco como antes.

## Instalar como app (PR 70)
- Botón "⬇ Instalar app" en el encabezado: en Android/Windows (Chrome, Edge) lanza la instalación directa; en iPhone abre una guía de dos pasos (Compartir → Agregar a pantalla de inicio). La guía sale sola la primera vez en iPhone fuera de la app instalada; "Ahora no" la cierra y no vuelve a salir sola. Una vez instalada, el botón desaparece.
- `sw.js` (service worker): red primero (siempre la versión más nueva, revalidando) y, sin internet, la última copia guardada de los archivos de la app, así abre sin conexión. Rutas, búsquedas y mapas siguen necesitando internet.
- "↻ Actualizar" también borra las copias guardadas por el service worker.
- Manifest con idioma y alcance; meta tags para iPhone (modo app, título, ícono apple-touch-icon.png).

## PR 71 - Acceso con usuario, contraseña y fecha de vencimiento
- Pantalla de ingreso (acceso.js) conectada a Supabase (proyecto flete-tdl). Cada usuario tiene contraseña y fecha límite; al vencer o desactivarse ya no entra.
- La sesión no se guarda: cada vez que se abre o recarga la app pide usuario y contraseña. La pantalla de ingreso usa la foto del camión como fondo.
- Administrador: entra con su usuario y contraseña normales; aparece el botón "👤 Accesos" para crear usuarios, cambiar fecha y quitar accesos.
- 5 contraseñas incorrectas bloquean al usuario 15 minutos.
- Limitación: es una compuerta del lado del navegador; los archivos de la página siguen siendo públicos en GitHub Pages.

## PR 72 - Ingreso con foto y sesión no guardada
- La pantalla de ingreso usa la foto del camión de fondo y pide usuario y contraseña cada vez que se abre o recarga la app.

## PR 73 - Borrar arriba
- El botón "Borrar" pasó junto al título, deja los precios sugeridos en $0.00 y sustituye a "Actualizar" para los usuarios de prueba; el administrador conserva "Actualizar".

## PR 74 - Recuadro de ingreso en la esquina
- El recuadro de usuario y contraseña quedó pequeño y arriba a la izquierda para que se vea el camión.

## PR 75 - Conteo de entradas
- En "Accesos" cada usuario muestra cuántas veces ha entrado y su última entrada.

## PR 76 - Botón Avance
- Aparece junto a Borrar cuando ya hay ruta calculada. Pide dónde va el camión y cuántas horas de avance (1 a 24); marca en el mapa el punto a esa distancia sobre la ruta, con la velocidad promedio de la cotización (5 ejes = 65 km/h; 3 h = 195 km).

## PR 77 - Avance con Plus Code corto
- En Avance, un Plus Code corto (ej. H384+P5) se ubica con la propia ruta como referencia, sin depender de que se encuentre el nombre de la localidad.

## PR 78 - Cd. Juárez / Sonora → Piedras Negras, Acuña y Nuevo Laredo
- La ruta forzada por México (Sacramento, Jiménez, Matamoros Coah.) ahora también aplica cuando el destino es una ciudad fronteriza de Coahuila o Tamaulipas (Piedras Negras, Cd. Acuña, Nuevo Laredo), para que no salga a EE.UU.

## PR 79 - Pasar por Cd. Juárez sin salir a EE.UU.
- Cuando el usuario pone puntos en «Pasar por», cada tramo que llega o sale de Cd. Juárez (Baja California/Sonora ↔ Juárez, Juárez ↔ noreste y Piedras Negras/Acuña/Nuevo Laredo) lleva su corredor por México. Sus puntos se respetan.

## PR 80 - Avance: lo que falta a los «Pasar por»
- Al marcar el avance, un cuadro bajo el mapa y el globo del punto dicen cuántos km y horas faltan desde el punto marcado a cada «Pasar por» (o "ya pasó") y al destino.

## PR 81 - Baja California → Piedras Negras / Acuña / Nuevo Laredo
- La ruta forzada por México desde Baja California continúa por Jiménez y Matamoros (Coah.) cuando el destino es Piedras Negras, Cd. Acuña o Nuevo Laredo (y al revés), para no cruzar a EE.UU. Monterrey y demás no cambian.

## PR 82 - Avance con 0 horas
- En Avance se puede elegir 0 h: marca el punto actual y calcula lo que falta a cada «Pasar por» y al destino desde ahí (desde el origen si se escribe el origen).

## PR 83 - Avance busca primero sobre la ruta
- En Avance, el lugar escrito se busca primero entre los que quedan sobre la ruta calculada (Plus Code corto, casetas y búsqueda limitada a la zona de la ruta), para que nombres repetidos (Agua Prieta, San Luis...) no caigan en otro estado.
- Restituye el arreglo del Plus Code corto (PR 77), que no había quedado incluido en ese PR.

## PR 84 - Ingreso con aviso
- Al tocar Entrar muestra "Entrando..." y, si no hay respuesta en 15 s o falla la conexión, dice por qué en vez de quedarse sin hacer nada.

## PR 85 - Mantener Supabase activo
- Tarea programada de GitHub Actions (cada 3 días) que hace una petición a los proyectos flete-tdl y bolsa-viajes para que Supabase gratis no los pause por inactividad.

## PR 86 - Arreglo de la tarea que mantiene Supabase activo
- El archivo de la tarea tenía un error de formato (dos puntos dentro de un nombre) y GitHub no la ejecutaba; corregido.

## PR 87 - Tarifas CAPUFE del 30 de noviembre de 2026
- Base de casetas regenerada con el PDF "Tarifas vigentes 2026" (en vigor 30-nov-2026): 194 tramos con precio nuevo (camión 5 ejes, de +1 % a +22 %, mediana +4.3 %).
- Nuevas casetas de la autopista Jala–Las Varas (Nayarit): Amado Nervo y Compostela.
- Siguen con precio del 24-oct (Traza/SICT, aún sin actualizar): 91 casetas que no están en el PDF de CAPUFE (autopistas concesionadas y de otros operadores).

## PR 88 - Vigencia de las tarifas en pantalla e imagen
- El pie de CASETAS EN RUTA y la imagen de costos dicen desde qué fecha rigen las tarifas CAPUFE (la fecha que sale de la base, hoy 30-nov-2026) y cuántas casetas detectadas son de otros operadores con una fecha anterior. Antes decía fijo "abr-2026".

## PR 89 - Mapa: respaldo si el CDN de Leaflet falla
- El estilo y el script del mapa (Leaflet) se piden a unpkg; si falla, se piden a jsDelivr, y el service worker guarda una copia. Así el mapa no sale desacomodado (mosaicos sueltos) cuando un CDN tarda o falla.

## PR 90 - Leaflet propio
Leaflet 1.9.4 ahora vive en `lib/leaflet/` (js, css e imagenes), descargado de npm por el proceso `.github/workflows/descargar-leaflet.yml`. Si el archivo propio falla, se usa jsDelivr como respaldo. Para actualizar: Actions > "Descargar Leaflet" > Run workflow, con la version deseada (queda en la rama que se elija; revisar y mezclar). Cambiar tambien la version en el respaldo de index.html si cambia.

## PR 91 - Boton Salir
Boton "⏻ Salir" junto a Borrar: borra la sesion (usuario/admin, que solo vive en memoria) y recarga la app, que vuelve a pedir usuario y contrasena. El historial guardado en el telefono no se borra.

## PR 92 - Hosting propio sin Supabase
`servidor/` trae el backend PHP + SQLite (api.php, config.php, instalar.php, .htaccess) con la misma logica que las funciones de Supabase (login, validar, admin_listar, admin_guardar, admin_desactivar; bloqueo 5 fallos/15 min usuario y 10/10 min admin; sesiones de 7 dias; claves con password_hash). `acceso.js` usa Supabase solo en github.io; en cualquier otro dominio usa `api.php`. Detalles en servidor/LEEME-HOSTING.md. GitHub Pages sigue funcionando igual.

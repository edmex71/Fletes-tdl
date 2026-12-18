# Flete TDL en hosting propio (transportesdleon.com/fletes/)

Archivos de esta carpeta: `api.php` (accesos), `config.php`, `instalar.php` (una sola vez), `.htaccess`.
La base de datos es SQLite y se guarda en `tdl_datos/` FUERA de la carpeta publica (junto a la carpeta del sitio). Si no se puede, usa `fletes/datos/` protegida con .htaccess.

Empaquetar para subir: copiar los archivos de la app (index.html, *.js, css, imagenes, lib/, manifest.json) mas los de `servidor/` en una sola carpeta y comprimir.

`acceso.js` usa Supabase si la pagina esta en github.io y `api.php` en cualquier otro dominio, asi que el mismo codigo sirve en los dos lugares.

Respaldo: copiar la carpeta `tdl_datos/` (un solo archivo accesos.sqlite).

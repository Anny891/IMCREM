# Catálogo geográfico de Honduras

El archivo `resources/data/honduras.json` contiene el catálogo local de los 18 departamentos y 298 municipios de Honduras. Se utiliza únicamente como dato estático: el sistema no consulta una API externa durante el registro.

Fuente oficial de verificación: Instituto Nacional de Estadística (INE), *Directorio de Establecimientos Económicos de Honduras 2024*, tabla de división política departamental. La publicación confirma el total nacional de 18 departamentos y 298 municipios: https://ine.gob.hn/wp-content/uploads/2026/01/Publicacion-del-Directorio-DEE-Honduras-2024.pdf

La estructura local se normalizó para búsqueda sin tildes y comparación segura en servidor. Los nombres que se muestran al usuario conservan la escritura legible en español, mientras que la validación compara departamento y municipio dentro de la misma relación territorial.

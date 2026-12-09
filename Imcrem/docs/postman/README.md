# Autenticación API de IMCREM

1. Importa `IMCREM_Auth.postman_collection.json` en Postman.
2. Define `base_url`, `username` y `password` en las variables de la colección.
3. Ejecuta `Login`; el script de la colección guardará el token en `token`.
4. Ejecuta `Me` para consultar la identidad autorizada.
5. Ejecuta `Logout` para revocar únicamente el token actual.

El login está limitado a 6 intentos por minuto por usuario normalizado e IP. Las rutas protegidas de API están limitadas a 60 solicitudes por minuto por usuario autenticado. La respuesta de login entrega un Bearer válido durante dos horas.

No guardes contraseñas reales ni tokens activos en archivos del proyecto.

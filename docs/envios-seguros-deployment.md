# Envíos seguros — integración inicial

- La página, ruta, banner y administrador utilizan el PHP/MySQL existente.
- El esquema 007 se crea de forma idempotente al abrir el módulo administrativo (o se aplica la migración manualmente). El usuario MySQL necesita permisos de creación y escritura. GD debe estar disponible.
- Las imágenes se recodifican a JPEG y miniatura, sin metadatos, y se sirven con control de publicación. No se guardan originales en el repositorio público.
- Pendiente: importar y revisar las 19 capturas, agrupar por envío, publicar solo las autorizadas. No equivalen a 19 envíos. Las capturas no se incluyen en este commit.
- Validar PHP lint, MySQL, autenticación, CSRF, cargas, ocultación/404, filtros, teclado/táctil, móvil/escritorio y regresión antes de desplegar main. Comprobar reglas activas del hosting y tamaños máximos de POST y MySQL. No se ha validado la relación opcional con CDs vendidos.

# Envíos seguros — carga inicial de evidencias

- Las 19 capturas anonimizadas, revisadas y recodificadas como JPEG, se incluyen en database/seeds/shipping-evidence. Nunca se incluyen las capturas originales. El repositorio es público: el lote inicial anonimizado permanece en su historial Git.
- La página pública y el módulo autenticado llaman al importador rerShippingSeedInitial. Crea el esquema 007 si falta, verifica SHA-256 y formato JPEG de cada archivo e importa las 19 imágenes agrupadas en 15 registros de evidencia (14 envíos documentados o con recepción confirmada y una entrega coordinada).
- El proceso es transaccional, usa bloqueo MySQL y un marcador persistente. No se repite ni restaura evidencias eliminadas u ocultadas desde el administrador. No modifica otras tablas.
- La ruta HTTP /database está bloqueada por .htaccess; en Nginx debe estarlo igualmente. Las imágenes públicas se sirven desde shipping-evidence-image.php según el estado del registro en MySQL. Las imágenes originales no se guardan en Git.
- Requiere acceso de lectura a los archivos desplegados, MySQL con permiso CREATE/SELECT/INSERT y funciones mysqli. GD genera miniaturas cuando está disponible; de lo contrario se usa el JPEG redimensionado.
- Una sola confirmación de recepción explícita se distingue de las demás guías y de los agradecimientos por recibirlas; las fechas no legibles se dejan sin fecha.
- Tras desplegar, abrir /envios-seguros y comprobar 19 tarjetas, filtros por ciudad, imágenes ampliables y persistencia al recargar. Confirmar autenticación y ocultación en el administrador. Revisar registros PHP si la importación falla.

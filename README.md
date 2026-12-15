# Biblioteca INFANT (WordPress Plugin)

Catálogo editorial digital y repositorio autónomo de publicaciones para WordPress (PHP 8.2+, ES6+ nativo, CSS Grid/Flexbox).

## Características principales (v2.1.0)
- **100% autónomo sin APIs externas:** Archivos, audios, portadas PNG y lector **PDF.js local** alojados dentro de WordPress.
- **Lector PDF.js integrado:** Modo libro (doble página), Modo noche, Zoom, búsqueda de texto dentro del PDF y Pantalla completa.
- **Reproductor de Audio HTML5 personalizado:** Control de velocidad (`1x`, `1.25x`, `1.5x`, `2x`), barra de progreso y salto de `±15s`.
- **Portadas PNG grandes sin bordes:** Tamaño personalizable global y por publicación.
- **Ficha Bibliográfica completa y no intrusiva:** Autor (`INFANT` por defecto), Co-autor, Tipo, Editor, Año, Páginas, País, Idioma, Tamaño, Peso, Edición, Diseño, Ilustración, Versión (Física/Virtual), Impresión/Imprenta, Subtítulo e Información adicional.
- **Personalización total:** Colores, tipografía, títulos, portadas, vista predeterminada, visibilidad de elementos, lector PDF.js, moneda y WhatsApp.
- **Seguridad endurecida:** Contraseñas cifradas con `wp_hash_password()`, anti fuerza bruta (`429`), tokens CSPRNG vinculados al cliente, validación de rutas `realpath()` contra Path Traversal/LFI, consultas SQL preparadas y exportación CSV con protección contra inyección de fórmulas.

## Shortcodes
```text
[biblioteca_infant]
[biblioteca_infant columnas="4" limite="12" tipo="" coleccion="" modalidad=""]
```

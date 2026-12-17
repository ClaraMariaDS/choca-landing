# Choca Landing

> 🇬🇧 [Read in English](README.md)

<p align="center"><img src="docs/demo.gif" alt="Choca Landing en mobile: el asistente hace dos preguntas, recomienda largo y ancho, y la tarjeta de selección se actualiza con foto, stock y precio" width="320"></p>

Plugin de WordPress que convierte una página armada con Elementor (versión gratis) en una landing de venta de un solo producto de WooCommerce, con un asistente que ayuda a elegir la variante.

Se hizo para Choca, una marca argentina de correas de paseo para perros con funda de neopreno y porta bolsas de regalo. Se lanzó en noviembre de 2026 como la landing de la tienda.

## Qué resuelve

Choca vende un solo producto con muchas combinaciones de largo, ancho y color, con stock chico. Una grilla de opciones genera dudas y la venta se pierde. El plugin reemplaza esa grilla por un recorrido corto:

- **Asistente de elección.** Pregunta dónde paseás y qué tamaño tiene tu perro, y traduce las respuestas a largo y ancho. Si para ese largo hay un solo ancho, la segunda pregunta no aparece.
- **Botones y muestras de color** en lugar de desplegables. Solo se ofrecen combinaciones que existen y tienen stock.
- **"Tu selección".** Resume la combinación elegida con su foto, el stock y el precio.
- **Compra directa.** "Comprar ahora" agrega al carrito y lleva al checkout.
- **Barra fija en mobile** con precio, WhatsApp y comprar. En escritorio, un botón flotante de WhatsApp.
- **WhatsApp con contexto.** El mensaje incluye la combinación elegida.
- **Textos de stock y precio** a medida: "¡Última unidad!", "Quedan 3 unidades", "Desde $12.900".
- **Una sola puerta de entrada.** La página Tienda, las fichas de producto y los links de "Volver a la tienda" llevan a la landing.
- **Checkout con la marca** y etiquetas de dirección en castellano rioplatense.

## Cómo está hecho

El plugin no reemplaza WooCommerce: se monta sobre él.

- **PHP, con hooks de WordPress y WooCommerce.** Filtros para cambiar textos y redirecciones, y actions para insertar piezas dentro del formulario de compra. No modifica archivos de WooCommerce ni del tema, así que las actualizaciones no lo rompen.
- **JavaScript sobre el formulario de variaciones de WooCommerce.** Los desplegables originales siguen en la página, ocultos. El script dibuja botones encima y cambia esos desplegables; WooCommerce sigue calculando precio, stock e imagen. Por eso los plugins de pago y envío funcionan sin nada especial.
- **Shortcodes** para ubicar cada pieza desde Elementor.
- **Configuración en un solo lugar** (`choca_landing_config()`), que PHP y JavaScript comparten a través de `wp_localize_script`.

## Requisitos

- WordPress 6.0 o superior, PHP 7.4 o superior.
- WooCommerce, con un producto variable que use los atributos globales `pa_largo`, `pa_ancho` y `pa_color`.
- Elementor (funciona con la versión gratis) u otro constructor que acepte shortcodes.

## Instalación

1. Plugins → Añadir nuevo → Subir plugin, y elegir el zip.
2. Activar.
3. Ajustes → Choca Landing: cargar el número de WhatsApp y elegir la página de la landing.
4. En la landing, agregar los shortcodes con el ID del producto variable.

## Shortcodes

| Shortcode | Qué muestra |
| --- | --- |
| `[choca_compra id="123"]` | Galería, título, precio, asistente, selector y botón de compra |
| `[choca_barra id="123"]` | Barra fija de compra (solo mobile) |
| `[choca_wa_flotante]` | Botón flotante de WhatsApp (solo escritorio) |
| `[choca_carrito]` | Ícono del carrito con la cantidad, para el header |

## Personalización

Todo lo editable está en `choca_landing_config()`, al principio de `choca-landing.php`:

- Las respuestas del asistente y qué largo o ancho corresponde a cada una.
- El color de cada muestra.
- Los textos de la landing.

El umbral de "pocas unidades" es la constante `CHOCA_STOCK_POCAS`.

Después de cambiar CSS o JavaScript, subí el número de versión (`CHOCA_LANDING_VERSION`) para que el navegador y la caché carguen los archivos nuevos.

## Archivos

```
choca-landing/
├── choca-landing.php        Lógica: hooks, shortcodes, ajustes y redirecciones
├── assets/
│   ├── choca-landing.js     Asistente, botones y "Tu selección"
│   ├── choca-landing.css    Estilos de la landing
│   └── choca-checkout.css   Estilos de carrito y checkout
├── CHANGELOG.md             Qué cambió en cada versión
├── LICENSE
├── README.md                En inglés
└── README.es.md             En español
```

## Cómo se hizo

El plugin se construyó con [Claude](https://claude.ai) (Anthropic) como asistente de programación. Mi parte:

- Definí, junto con quien lideró el diseño, las reglas de negocio: qué respuesta lleva a qué largo y ancho, qué mostrar cuando queda poco stock y cómo pasa una persona de la landing al checkout.
- Dirigí la implementación y revisé cada cambio contra el comportamiento de WooCommerce.
- Probé cada versión en la tienda real y fui corrigiendo bugs reales (ver el [CHANGELOG](CHANGELOG.md): el arreglo del selector en la 1.7.2 y el contador del carrito a prueba de caché en la 1.6.1).

Estoy usando este código para profundizar en PHP y en los hooks de WooCommerce.

## Autoría

Confluencia, estudio de La Plata, Argentina.

- **Clara Di Sorbo**: desarrollo del plugin e implementación en WordPress, WooCommerce y Elementor.
- **Florencia**: experiencia de usuario y diseño.

Las reglas de negocio y la lógica del asistente las definieron juntas.

## Licencia

GPL-2.0 o posterior, como WordPress.

<?php
/**
 * Plugin Name:       Choca Landing
 * Description:       Bloque de compra de la landing de la correa Choca para Elementor (versión gratis) + WooCommerce: galería, asistente de medida, botones de largo/ancho/color, "Tu selección", cuotas, barra fija en mobile y botón flotante de WhatsApp en desktop. Shortcodes: [choca_compra id="ID"], [choca_barra id="ID"] y [choca_wa_flotante].
 * Version:           1.7.3
 * Author:            Confluencia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Text Domain:       choca-landing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * CONFIGURACIÓN — lo único que hay que tocar en el día a día.
 * ========================================================================= */

// El número de WhatsApp se carga en el escritorio: Ajustes → Choca Landing.
// (Queda guardado aunque se actualice el plugin.) Mientras esté vacío, los links de WhatsApp quedan desactivados.
define( 'CHOCA_WHATSAPP', preg_replace( '/\\D+/', '', (string) get_option( 'choca_whatsapp', '' ) ) );

// Desde cuántas unidades se muestra "Quedan X unidades" (con 1 dice "¡Última unidad!").
define( 'CHOCA_STOCK_POCAS', 3 );

// Versión del plugin: se usa para que el navegador y la caché carguen los CSS/JS nuevos.
define( 'CHOCA_LANDING_VERSION', '1.7.3' );

/**
 * Textos, atributos y opciones del asistente.
 * Los nombres de largo/ancho/color tienen que coincidir EXACTO con los términos de los atributos en WooCommerce.
 */
function choca_landing_config() {
	return array(
		// Slugs de los atributos globales (Productos > Atributos).
		'attr'     => array(
			'largo' => 'pa_largo',
			'ancho' => 'pa_ancho',
			'color' => 'pa_color',
		),
		// Color de cada botón, por nombre del término.
		'colores'  => array(
			'Fucsia' => '#D81B7A',
			'Rojo'   => '#D3262E',
			'Azul'   => '#1F4FD1',
			'Negro'  => '#1C1C1C',
			'Verde'  => '#1E9A48',
		),
		// Pregunta 1 del asistente → define el largo.
		'lugares'  => array(
			array( 'label' => 'Veredas y ciudad', 'largo' => '1,5 m', 'why' => 'Control cerca tuyo en la calle' ),
			array( 'label' => 'Plazas y parques', 'largo' => '3 m', 'why' => 'Más libertad sin soltarlo' ),
			array( 'label' => 'Campo o espacios abiertos', 'largo' => '5 m', 'why' => 'Para explorar tranquilo' ),
			array( 'label' => 'Entrenar a distancia', 'largo' => '10 m', 'why' => 'Para trabajar el llamado con seguridad' ),
		),
		// Pregunta 2 del asistente → define el ancho. Se saltea sola si el largo elegido viene en un solo ancho.
		'tamanos'  => array(
			array( 'label' => 'Chico o mediano', 'ancho' => '2 cm', 'why' => 'liviana y cómoda' ),
			array( 'label' => 'Grande', 'ancho' => '4 cm', 'why' => 'más firme en la mano' ),
		),
		'textos'   => array(
			'eyebrow'        => 'Pensado para compañeros de vida',
			'nota_precio'    => 'El precio final depende del largo y el ancho.',
			'cuotas_corto'   => '3 cuotas',
			'cuotas_titulo'  => 'Pagá en 3 cuotas con tarjetas de crédito y Mercado Pago',
			'cuotas_bajada'  => 'Elegís las cuotas al momento de pagar.',
			'badge_galeria'  => 'Porta bolsas de regalo',
			'regalo'         => '+ Porta bolsas de residuos de regalo',
			'comprar'        => 'Comprar ahora',
			'elegir'         => 'Elegí largo y ancho para comprar',
			'wa_compra'      => 'Consultar por WhatsApp',
			'wa_asistente'   => '¿Preferís que te asesoremos? Escribinos por WhatsApp',
			'wa_mensaje'     => 'Hola Choca! Quiero consultar por la correa de paseo',
		),
	);
}

/* =========================================================================
 * AJUSTES DE WOOCOMMERCE
 * ========================================================================= */

// 6 medidas × 5 colores = 30 variaciones. Subimos el límite para que WooCommerce
// sepa en el navegador qué combinaciones existen (por defecto el corte es 30).
add_filter( 'woocommerce_ajax_variation_threshold', function () {
	return 100;
} );

// Precio de productos variables como "Desde $X" en lugar de un rango.
add_filter( 'woocommerce_variable_price_html', function ( $price, $product ) {
	$min = $product->get_variation_price( 'min', true );
	return 'Desde ' . wc_price( $min ) . $product->get_price_suffix();
}, 10, 2 );

// Texto de stock: "¡Última unidad!", "Quedan X unidades" o "En stock".
add_filter( 'woocommerce_get_availability_text', function ( $text, $product ) {
	if ( ! $product->is_in_stock() || ! $product->managing_stock() ) {
		return $text;
	}
	$qty = (int) $product->get_stock_quantity();
	if ( 1 === $qty ) {
		return '¡Última unidad!';
	}
	if ( $qty > 1 && $qty <= CHOCA_STOCK_POCAS ) {
		return sprintf( 'Quedan %d unidades', $qty );
	}
	return 'En stock';
}, 10, 2 );

// "Comprar ahora" lleva directo al checkout (solo desde el bloque de Choca).
add_filter( 'woocommerce_add_to_cart_redirect', function ( $url ) {
	if ( ! empty( $_REQUEST['choca_comprar'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return wc_get_checkout_url();
	}
	return $url;
} );

/* =========================================================================
 * ASSETS
 * ========================================================================= */

add_action( 'wp_enqueue_scripts', function () {
	$base = plugin_dir_url( __FILE__ ) . 'assets/';
	$ver  = CHOCA_LANDING_VERSION;
	wp_register_style( 'choca-fonts', 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&family=Source+Sans+3:wght@400;600;700&display=swap', array(), null );
	wp_register_style( 'choca-landing', $base . 'choca-landing.css', array( 'choca-fonts' ), $ver );
	wp_register_script( 'choca-landing', $base . 'choca-landing.js', array( 'jquery', 'wc-add-to-cart-variation' ), $ver, true );

	// Estilo de marca para carrito, checkout y página de pedido recibido.
	if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() ) ) {
		wp_enqueue_style( 'choca-checkout', $base . 'choca-checkout.css', array( 'choca-fonts' ), $ver );
	}
}, 20 );

function choca_landing_enqueue() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	// Scripts de la galería de producto de WooCommerce (no se cargan solos fuera de la página de producto).
	foreach ( array( 'zoom', 'flexslider', 'photoswipe-ui-default', 'wc-single-product' ) as $h ) {
		if ( wp_script_is( $h, 'registered' ) ) {
			wp_enqueue_script( $h );
		}
	}
	if ( wp_style_is( 'photoswipe-default-skin', 'registered' ) ) {
		wp_enqueue_style( 'photoswipe-default-skin' );
	}
	add_action( 'wp_footer', function () {
		if ( function_exists( 'woocommerce_photoswipe' ) ) {
			woocommerce_photoswipe();
		}
	} );

	wp_enqueue_style( 'choca-landing' );
	wp_enqueue_script( 'choca-landing' );

	$cfg       = choca_landing_config();
	$cfg['wa'] = CHOCA_WHATSAPP;
	$cfg['pocas'] = CHOCA_STOCK_POCAS;
	wp_localize_script( 'choca-landing', 'chocaLanding', $cfg );
}

/* =========================================================================
 * PIEZAS DE HTML
 * ========================================================================= */

function choca_wa_svg( $size ) {
	return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6a9.4 9.4 0 0 0-8.1 14.1L2.6 21.4l4.8-1.3A9.4 9.4 0 1 0 12 2.6z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><g transform="translate(12.2 12) scale(0.62) translate(-12.7 -13.4)"><path fill="currentColor" d="M9.1 7.6c-.3-.6-.6-.6-.9-.6h-.7c-.3 0-.7.1-1 .5-.4.4-1.3 1.3-1.3 3.1s1.3 3.6 1.5 3.8c.2.3 2.6 4.1 6.4 5.6 3.1 1.2 3.8 1 4.5.9.7-.1 2.2-.9 2.5-1.8.3-.9.3-1.7.2-1.8-.1-.2-.3-.3-.7-.5l-2.5-1.2c-.3-.1-.6-.2-.8.2l-1.1 1.4c-.2.3-.4.3-.8.1-.4-.2-1.6-.6-3-1.9-1.1-1-1.9-2.2-2.1-2.6-.2-.4 0-.6.2-.8l.6-.7c.2-.2.3-.4.4-.7.1-.3.1-.5 0-.7z"/></g></svg>';
}

function choca_icon( $name ) {
	$icons = array(
		'wa'    => choca_wa_svg( 22 ),
		'cart'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l-1 12H7z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>',
		'check' => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/></svg>',
		'card'  => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

function choca_wa_url( $texto ) {
	if ( '' === CHOCA_WHATSAPP ) {
		return '#';
	}
	return 'https://wa.me/' . rawurlencode( CHOCA_WHATSAPP ) . '?text=' . rawurlencode( $texto );
}

function choca_asistente_html() {
	$t = choca_landing_config()['textos'];
	ob_start();
	?>
	<div class="choca-asistente" data-choca-asistente>
		<div class="choca-asistente__head">
			<p class="choca-label">Te ayudamos a elegir</p>
			<p class="choca-asistente__intro">Dos preguntas rápidas y encontramos la correa ideal.</p>
		</div>
		<div class="choca-asistente__paso" data-paso="1">
			<p class="choca-pregunta">1. ¿Dónde pasean más seguido?</p>
			<p class="choca-ayuda">Con esto definimos el <strong>largo</strong> de la correa.</p>
			<div class="choca-opciones" data-opciones="lugares"></div>
			<p class="choca-pista">¿Un poco de todo? Elegí «Plazas y parques».</p>
		</div>
		<div class="choca-asistente__paso" data-paso="2" hidden>
			<p class="choca-pregunta">2. ¿Qué tamaño tiene tu compañero?</p>
			<p class="choca-ayuda">Con esto definimos el <strong>ancho</strong> de la correa.</p>
			<div class="choca-opciones" data-opciones="tamanos"></div>
			<p class="choca-pista">¿Está en el medio? Elegí «Grande»: la correa más ancha se siente más firme en la mano.</p>
		</div>
		<div class="choca-reco" hidden>
			<span class="choca-reco__icono"><?php echo choca_icon( 'check' ); // phpcs:ignore ?></span>
			<div>
				<p class="choca-reco__titulo">Te recomendamos</p>
				<p class="choca-reco__medida"></p>
				<p class="choca-reco__nota"></p>
			</div>
		</div>
		<div class="choca-asistente__pie">
			<a class="choca-link" data-choca-wa href="<?php echo esc_url( choca_wa_url( $t['wa_mensaje'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $t['wa_asistente'] ); ?></a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/* Piezas que se insertan dentro del formulario de WooCommerce, solo cuando lo dibuja el shortcode. */

add_action( 'woocommerce_before_single_variation', function () {
	if ( empty( $GLOBALS['choca_rendering'] ) ) {
		return;
	}
	$t = choca_landing_config()['textos'];
	?>
	<div class="choca-sel" aria-live="polite">
		<button type="button" class="choca-sel__img" hidden aria-label="Ver la foto de esta correa"><img src="" alt="" width="64" height="64"></button>
		<div class="choca-sel__info">
			<p class="choca-label">Tu selección</p>
			<p class="choca-sel__linea">Correa · falta elegir largo y ancho</p>
			<p class="choca-sel__extra"><?php echo esc_html( $t['regalo'] ); ?></p>
			<p class="choca-sel__stock"></p>
			<div class="choca-sel__precio">—</div>
		</div>
	</div>
	<?php
} );

add_action( 'woocommerce_single_variation', function () {
	if ( empty( $GLOBALS['choca_rendering'] ) ) {
		return;
	}
	$t = choca_landing_config()['textos'];
	?>
	<div class="choca-cuotas">
		<span class="choca-cuotas__icono"><?php echo choca_icon( 'card' ); // phpcs:ignore ?></span>
		<div>
			<p class="choca-cuotas__titulo"><?php echo esc_html( $t['cuotas_titulo'] ); ?></p>
			<p class="choca-cuotas__bajada"><?php echo esc_html( $t['cuotas_bajada'] ); ?></p>
		</div>
	</div>
	<?php
}, 15 ); // Entre el precio de la variación (10) y el botón (20).

add_action( 'woocommerce_before_add_to_cart_button', function () {
	if ( ! empty( $GLOBALS['choca_rendering'] ) ) {
		echo '<input type="hidden" name="choca_comprar" value="1">';
	}
} );

add_action( 'woocommerce_after_single_variation', function () {
	if ( empty( $GLOBALS['choca_rendering'] ) ) {
		return;
	}
	$t = choca_landing_config()['textos'];
	printf(
		'<a class="choca-link choca-link--wa" data-choca-wa href="%s" target="_blank" rel="noopener">%s%s</a>',
		esc_url( choca_wa_url( $t['wa_mensaje'] ) ),
		choca_icon( 'wa' ), // phpcs:ignore
		esc_html( $t['wa_compra'] )
	);
} );

add_filter( 'woocommerce_product_single_add_to_cart_text', function ( $text ) {
	return empty( $GLOBALS['choca_rendering'] ) ? $text : choca_landing_config()['textos']['comprar'];
} );

/* =========================================================================
 * SHORTCODES
 * ========================================================================= */

function choca_get_variable_product( $atts ) {
	$a       = shortcode_atts( array( 'id' => 0 ), $atts );
	$product = wc_get_product( absint( $a['id'] ) );
	return ( $product && $product->is_type( 'variable' ) ) ? $product : null;
}

/**
 * [choca_compra id="123"] — galería + bloque de compra completo (la primera sección de la landing).
 */
add_shortcode( 'choca_compra', function ( $atts ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}
	$product = choca_get_variable_product( $atts );
	if ( ! $product ) {
		return current_user_can( 'edit_posts' ) ? '<p><strong>Choca:</strong> revisá el id del shortcode, tiene que ser un producto variable.</p>' : '';
	}

	choca_landing_enqueue();
	$t = choca_landing_config()['textos'];

	// Contexto de producto para las funciones y plantillas de WooCommerce.
	global $post;
	$prev_post    = $post;
	$prev_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
	$post         = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	setup_postdata( $post );
	$GLOBALS['product']         = $product;
	$GLOBALS['choca_rendering'] = true;

	ob_start();
	?>
	<div id="comprar" class="choca-hero product woocommerce">
		<?php // Título y precio van antes de la galería: en mobile se ven en la primera pantalla. En escritorio la grilla los ubica a la derecha. ?>
		<div class="choca-hero__head">
			<div class="choca-encabezado">
				<p class="choca-eyebrow"><?php echo esc_html( $t['eyebrow'] ); ?></p>
				<h1 class="choca-titulo"><?php echo esc_html( $product->get_name() ); ?></h1>
				<?php if ( $product->get_short_description() ) : ?>
					<div class="choca-bajada"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
				<?php endif; ?>
			</div>
			<div class="choca-precio">
				<p class="choca-precio__linea"><?php echo $product->get_price_html(); // phpcs:ignore ?> <span class="choca-precio__cuotas">· <?php echo esc_html( $t['cuotas_corto'] ); ?></span></p>
				<p class="choca-precio__nota"><?php echo esc_html( $t['nota_precio'] ); ?></p>
			</div>
		</div>
		<div class="choca-hero__galeria">
			<span class="choca-badge"><?php echo esc_html( $t['badge_galeria'] ); ?></span>
			<?php woocommerce_show_product_images(); ?>
		</div>
		<div class="choca-hero__compra">
			<?php echo choca_asistente_html(); // phpcs:ignore ?>
			<div class="choca-form">
				<?php woocommerce_template_single_add_to_cart(); ?>
			</div>
		</div>
	</div>
	<?php
	$html = ob_get_clean();

	$GLOBALS['choca_rendering'] = false;
	$GLOBALS['product']         = $prev_product;
	$post                       = $prev_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	if ( $post ) {
		setup_postdata( $post );
	} else {
		wp_reset_postdata();
	}
	return $html;
} );

/**
 * [choca_barra id="123"] — barra fija de compra (solo se ve en mobile).
 */
add_shortcode( 'choca_barra', function ( $atts ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}
	$product = choca_get_variable_product( $atts );
	if ( ! $product ) {
		return '';
	}
	choca_landing_enqueue();
	$t   = choca_landing_config()['textos'];
	$min   = $product->get_variation_price( 'min', true );
	$desde = html_entity_decode( wp_strip_all_tags( 'Desde ' . wc_price( $min ) ), ENT_QUOTES, 'UTF-8' );
	ob_start();
	?>
	<div class="choca-barra" data-choca-barra>
		<div class="choca-barra__precio">
			<p class="choca-barra__monto" data-desde="<?php echo esc_attr( $desde ); ?>"><?php echo esc_html( $desde ); ?></p>
			<p class="choca-barra__cuotas">Hasta 3 cuotas</p>
		</div>
		<a class="choca-barra__wa" data-choca-wa href="<?php echo esc_url( choca_wa_url( $t['wa_mensaje'] ) ); ?>" target="_blank" rel="noopener" aria-label="Consultar por WhatsApp"><?php echo choca_icon( 'wa' ); // phpcs:ignore ?></a>
		<a class="choca-barra__comprar" href="#comprar" data-choca-comprar>Comprar</a>
	</div>
	<?php
	return ob_get_clean();
} );

/**
 * [choca_wa_flotante] — botón redondo de WhatsApp fijo abajo a la derecha (solo desktop; en mobile está la barra).
 */
add_shortcode( 'choca_wa_flotante', function () {
	choca_landing_enqueue();
	$t = choca_landing_config()['textos'];
	return sprintf(
		'<a class="choca-wa-flotante" data-choca-wa href="%s" target="_blank" rel="noopener" aria-label="Hablar por WhatsApp">%s</a>',
		esc_url( choca_wa_url( $t['wa_mensaje'] ) ),
		choca_wa_svg( 34 )
	);
} );

/* =========================================================================
 * AJUSTES → CHOCA LANDING (número de WhatsApp)
 * ========================================================================= */
add_action( 'admin_init', function () {
	register_setting( 'choca_landing', 'choca_landing_page', array(
		'type'              => 'integer',
		'sanitize_callback' => 'absint',
		'default'           => 0,
	) );
	register_setting( 'choca_landing', 'choca_whatsapp', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) { return preg_replace( '/\D+/', '', (string) $v ); },
		'default'           => '',
	) );
} );
add_action( 'admin_menu', function () {
	add_options_page( 'Choca Landing', 'Choca Landing', 'manage_options', 'choca-landing', function () {
		?>
		<div class="wrap">
			<h1>Choca Landing</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'choca_landing' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="choca_whatsapp">Número de WhatsApp</label></th>
						<td>
							<input name="choca_whatsapp" id="choca_whatsapp" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'choca_whatsapp', '' ) ); ?>" placeholder="5492215551234">
							<p class="description">Código de país + área + número, sin "+", espacios ni guiones. Vacío = los botones de WhatsApp no hacen nada.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="choca_landing_page">Página de la landing</label></th>
						<td>
							<?php
							wp_dropdown_pages( array(
								'name'              => 'choca_landing_page',
								'id'                => 'choca_landing_page',
								'selected'          => (int) get_option( 'choca_landing_page', 0 ),
								'show_option_none'  => '— Ninguna (no redirigir) —',
								'option_none_value' => 0,
							) );
							?>
							<p class="description">La tienda, la página del producto y los links de "Volver a la tienda" llevan a esta página.</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	} );
} );

/**
 * [choca_carrito] — ícono de carrito para el header, con la cantidad de productos y link a la página del carrito.
 */
add_shortcode( 'choca_carrito', function () {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}
	choca_landing_enqueue();
	choca_carrito_enqueue();
	return choca_carrito_html();
} );

/**
 * El número del carrito no puede depender del HTML: la caché guarda la página con el número de ese momento.
 * - wc-cart-fragments pide el número real por AJAX (WooCommerce ya no lo carga solo desde la versión 7.8).
 * - Si no existe la cookie del carrito, el carrito está vacío: se oculta el número al instante, sin esperar.
 * - Al volver atrás con el navegador (página restaurada de memoria) se vuelve a pedir el número.
 */
function choca_carrito_enqueue() {
	static $done = false;
	if ( $done || ! wp_script_is( 'wc-cart-fragments', 'registered' ) ) {
		return;
	}
	$done = true;
	wp_enqueue_script( 'wc-cart-fragments' );
	wp_add_inline_script( 'wc-cart-fragments', "(function(\$){function vacio(){if(document.cookie.indexOf('woocommerce_items_in_cart=')===-1){\$('.choca-carrito__n').attr('hidden',true).text('0');}}vacio();\$(window).on('pageshow',function(e){if(e.originalEvent&&e.originalEvent.persisted){vacio();\$(document.body).trigger('wc_fragment_refresh');}});})(jQuery);" );
}

function choca_carrito_html() {
	$n = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	return sprintf(
		'<a class="choca-carrito" href="%s" aria-label="%s"><svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8h12l-1 12H7z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M9 8V6a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="choca-carrito__n"%s>%d</span></a>',
		esc_url( wc_get_cart_url() ),
		esc_attr( sprintf( 'Carrito, %d %s', $n, 1 === $n ? 'producto' : 'productos' ) ),
		$n > 0 ? '' : ' hidden',
		$n
	);
}

// Mantiene el número actualizado cuando WooCommerce refresca el carrito sin recargar la página.
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['a.choca-carrito'] = choca_carrito_html();
	return $fragments;
} );

/* =========================================================================
 * TODO EL TRÁFICO DE TIENDA A LA LANDING
 * La página "Tienda" y la página propia del producto no tienen el diseño de Choca:
 * se redirigen a la landing elegida en Ajustes → Choca Landing.
 * ========================================================================= */
function choca_landing_url() {
	$id = (int) get_option( 'choca_landing_page', 0 );
	return ( $id && 'publish' === get_post_status( $id ) ) ? get_permalink( $id ) : '';
}

add_action( 'template_redirect', function () {
	$url = choca_landing_url();
	if ( ! $url || is_admin() || wp_doing_ajax() || ! function_exists( 'is_shop' ) ) {
		return;
	}
	if ( isset( $_GET['elementor-preview'] ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	// No redirigir el envío del formulario de compra (lo procesa WooCommerce antes de llegar acá).
	if ( ! empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( is_shop() || is_product() || is_product_category() || is_product_tag() ) {
		$target = $url;
		if ( ! empty( $_GET['woo-share'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$target = add_query_arg( 'woo-share', sanitize_text_field( wp_unslash( $_GET['woo-share'] ) ), $target ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		wp_safe_redirect( $target, 302 );
		exit;
	}
} );

// Cualquier link a la página Tienda (incluido el carrito vacío de bloques) apunta directo a la landing,
// así no pasa por /tienda y no depende de la redirección ni de la caché.
add_filter( 'woocommerce_get_shop_page_permalink', function ( $url ) {
	return choca_landing_url() ?: $url;
} );

// "Volver a la tienda" y "Seguir comprando" (carrito vacío, avisos) llevan a la landing.
add_filter( 'woocommerce_return_to_shop_redirect', function ( $url ) {
	return choca_landing_url() ?: $url;
} );
add_filter( 'woocommerce_continue_shopping_redirect', function ( $url ) {
	return choca_landing_url() ?: $url;
} );

/* =========================================================================
 * CHECKOUT EN CASTELLANO RIOPLATENSE
 * "Población" (traducción de España) pasa a "Localidad", y la región a "Provincia".
 * Funciona en el checkout de bloques y en el clásico.
 * ========================================================================= */
add_filter( 'woocommerce_default_address_fields', function ( $fields ) {
	if ( isset( $fields['city'] ) ) {
		$fields['city']['label'] = 'Localidad';
	}
	if ( isset( $fields['state'] ) ) {
		$fields['state']['label'] = 'Provincia';
	}
	if ( isset( $fields['postcode'] ) ) {
		$fields['postcode']['label'] = 'Código postal';
	}
	return $fields;
} );
add_filter( 'woocommerce_get_country_locale', function ( $locale ) {
	$locale['AR']['city']['label']     = 'Localidad';
	$locale['AR']['state']['label']    = 'Provincia';
	$locale['AR']['postcode']['label'] = 'Código postal';
	return $locale;
} );

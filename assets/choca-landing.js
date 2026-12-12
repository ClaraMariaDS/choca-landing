/* Choca Landing — asistente de medida, botones de variación, "Tu selección" y barra fija.
 * Trabaja SOBRE el formulario de variaciones de WooCommerce: los <select> siguen existiendo
 * (ocultos) y WooCommerce sigue calculando precio, stock e imagen. Este script solo:
 *  - dibuja botones en lugar de los desplegables,
 *  - completa largo y ancho según las respuestas del asistente,
 *  - muestra "Tu selección" y actualiza la barra fija y los links de WhatsApp.
 * Lo que no tiene stock (o no existe) no se muestra.
 */
(function ($) {
	'use strict';

	var C = window.chocaLanding || {};
	var ATTR = C.attr || { largo: 'pa_largo', ancho: 'pa_ancho', color: 'pa_color' };
	var T = C.textos || {};
	var KEYS = ['largo', 'ancho', 'color'];

	function norm(s) {
		return String(s || '').toLowerCase().replace(/,/g, '.').replace(/\s+/g, '').trim();
	}
	function fmtPrice(n) {
		return '$' + Number(n).toLocaleString('es-AR', { maximumFractionDigits: 0 });
	}

	function ChocaForm($hero) {
		var self = this;
		this.$hero = $hero;
		this.$form = $hero.find('form.variations_form');
		if (!this.$form.length) { return; }

		this.vars = this.$form.data('product_variations');
		if (!$.isArray(this.vars)) {
			// Con más variaciones que el límite, WooCommerce no manda los datos al navegador.
			// El plugin sube el límite a 100; si esto pasa, revisar ese filtro.
			if (window.console) { console.warn('Choca: no hay datos de variaciones en el formulario.'); }
			this.vars = [];
		}
		this.reco = null; // { largo: 'valor', ancho: 'valor', why1, why2, oneWidth }

		// Opciones originales (valor + nombre) de cada atributo, antes de que WooCommerce las filtre.
		this.opts = {};
		KEYS.forEach(function (k) {
			var $s = self.$sel(k);
			var html = $s.data('attribute_html');
			var $o = html ? $('<select>' + html + '</select>').find('option') : $s.find('option');
			self.opts[k] = [];
			$o.each(function () {
				if (this.value) { self.opts[k].push({ value: this.value, label: $.trim($(this).text()) }); }
			});
		});

		this.buildButtons();
		this.buildAssistant();
		this.bindWoo();
		this.renderAll();
		this.updateSelection(null);
	}

	ChocaForm.prototype.$sel = function (k) {
		return this.$form.find('select[name="attribute_' + ATTR[k] + '"]');
	};
	ChocaForm.prototype.val = function (k) {
		return this.$sel(k).val() || '';
	};
	ChocaForm.prototype.labelOf = function (k, value) {
		var o = (this.opts[k] || []).filter(function (x) { return x.value === value; })[0];
		return o ? o.label : '';
	};
	ChocaForm.prototype.valueOfLabel = function (k, label) {
		var o = (this.opts[k] || []).filter(function (x) { return norm(x.label) === norm(label); })[0];
		return o ? o.value : '';
	};

	// ¿Hay alguna variación con stock que coincida con estos valores? ('' = cualquiera)
	ChocaForm.prototype.has = function (sel) {
		return this.vars.some(function (v) {
			if (v.is_in_stock === false || v.is_purchasable === false || v.variation_is_visible === false) { return false; }
			return KEYS.every(function (k) {
				var want = sel[k];
				var got = v.attributes['attribute_' + ATTR[k]];
				return !want || !got || got === want;
			});
		});
	};

	// Qué opciones mostrar para cada atributo, según lo ya elegido.
	ChocaForm.prototype.visibleOptions = function (k) {
		var self = this;
		var base = {};
		if (k === 'ancho') { base.largo = this.val('largo'); }
		if (k === 'color') { base.largo = this.val('largo'); base.ancho = this.val('ancho'); }
		return (this.opts[k] || []).filter(function (o) {
			var s = $.extend({}, base); s[k] = o.value;
			return self.has(s);
		});
	};

	// Cambia un atributo y limpia lo que deje de ser válido.
	// Primero se calcula la combinación final completa y recién después se avisa a WooCommerce, una sola vez.
	// Si se avisa antes de corregir el color, WooCommerce ve una combinación que no existe (ej. 3 m · 4 cm · Azul),
	// muestra "no hay productos" y además borra el ancho elegido.
	ChocaForm.prototype.set = function (k, value) {
		var self = this;
		var next = { largo: this.val('largo'), ancho: this.val('ancho'), color: this.val('color') };
		next[k] = value || '';

		if (next.ancho && !this.has({ largo: next.largo, ancho: next.ancho })) {
			next.ancho = '';
		}
		if (next.color && !this.has(next)) {
			// Si el color elegido no está en esta medida, pasamos al primero que haya.
			var alt = (this.opts.color || []).filter(function (o) {
				return self.has({ largo: next.largo, ancho: next.ancho, color: o.value });
			})[0];
			next.color = alt ? alt.value : '';
		}

		KEYS.forEach(function (key) {
			var $s = self.$sel(key);
			var v = next[key];
			// WooCommerce saca de los desplegables las opciones que no combinan con lo elegido antes: si falta, se vuelve a agregar.
			if (v && !$s.find('option[value="' + v.replace(/"/g, '\\"') + '"]').length) {
				$s.append($('<option>').val(v).text(self.labelOf(key, v)));
			}
			$s.val(v);
		});
		this.$form.find('.wc-no-matching-variations').remove();
		this.$sel(k).trigger('change');
		this.renderAll();
	};

	/* ---------- Botones en lugar de desplegables ---------- */

	ChocaForm.prototype.buildButtons = function () {
		var self = this;
		KEYS.forEach(function (k) {
			var $s = self.$sel(k);
			if (!$s.length) { return; }
			$s.addClass('choca-oculto').attr('aria-hidden', 'true').attr('tabindex', '-1');
			var $wrap = $('<div class="choca-botones choca-botones--' + k + '" role="group"></div>');
			$wrap.attr('aria-label', $s.closest('tr').find('th label').text() || k);
			$s.after($wrap);
			$wrap.on('click', 'button', function () {
				self.set(k, $(this).data('value'));
			});
		});
		this.$form.find('.reset_variations').addClass('choca-oculto');
	};

	ChocaForm.prototype.renderButtons = function () {
		var self = this;
		KEYS.forEach(function (k) {
			var $wrap = self.$form.find('.choca-botones--' + k);
			if (!$wrap.length) { return; }
			var current = self.val(k);
			var list = k === 'largo'
				? (self.opts.largo || []).filter(function (o) { return self.has({ largo: o.value }); })
				: self.visibleOptions(k);
			$wrap.empty();
			list.forEach(function (o) {
				var on = o.value === current;
				var $b = $('<button type="button"></button>')
					.attr('data-value', o.value)
					.attr('aria-pressed', on ? 'true' : 'false')
					.toggleClass('is-on', on);
				if (k === 'color') {
					var hex = (C.colores || {})[o.label] || '#cccccc';
					$b.addClass('choca-swatch').attr('aria-label', o.label).attr('title', o.label)
						.append($('<span></span>').css('background', hex));
				} else {
					$b.text(o.label);
				}
				$wrap.append($b);
			});
			// Valor elegido junto al nombre del atributo: "Largo · 3 m".
			var $label = self.$sel(k).closest('tr').find('th label');
			$label.find('.choca-valor').remove();
			$label.append($('<span class="choca-valor"></span>').text(' · ' + (current ? self.labelOf(k, current) : 'elegí una opción')));
		});
	};

	/* ---------- Asistente ---------- */

	ChocaForm.prototype.buildAssistant = function () {
		var self = this;
		this.$a = this.$hero.find('[data-choca-asistente]');
		if (!this.$a.length) { return; }
		this.q1 = null; this.q2 = null;

		this.$a.on('click', '[data-opciones="lugares"] button', function () {
			self.q1 = (C.lugares || [])[$(this).data('i')];
			self.q2 = null;
			self.applyQ1();
		});
		this.$a.on('click', '[data-opciones="tamanos"] button', function () {
			self.q2 = (C.tamanos || [])[$(this).data('i')];
			self.applyQ2();
		});
	};

	ChocaForm.prototype.optButton = function (o, i, sub, on) {
		return $('<button type="button" class="choca-opcion"></button>')
			.attr('data-i', i).attr('aria-pressed', on ? 'true' : 'false').toggleClass('is-on', !!on)
			.append($('<span class="choca-opcion__label"></span>').text(o.label))
			.append($('<span class="choca-opcion__sub"></span>').text(sub));
	};

	ChocaForm.prototype.renderAssistant = function () {
		var self = this;
		if (!this.$a || !this.$a.length) { return; }

		// Pregunta 1: solo los lugares cuyo largo tiene stock.
		var $l = this.$a.find('[data-opciones="lugares"]').empty();
		(C.lugares || []).forEach(function (o, i) {
			var v = self.valueOfLabel('largo', o.largo);
			if (v && self.has({ largo: v })) {
				$l.append(self.optButton(o, i, o.largo + ' de largo', self.q1 === o));
			}
		});

		// Pregunta 2: solo si el largo elegido viene en más de un ancho.
		var $p2 = this.$a.find('[data-paso="2"]');
		var anchos = this.q1 ? this.widthsFor(this.valueOfLabel('largo', this.q1.largo)) : [];
		$p2.prop('hidden', !(this.q1 && anchos.length > 1));
		var $t = this.$a.find('[data-opciones="tamanos"]').empty();
		(C.tamanos || []).forEach(function (o, i) {
			var v = self.valueOfLabel('ancho', o.ancho);
			if (v && anchos.indexOf(v) > -1) {
				$t.append(self.optButton(o, i, o.ancho + ' de ancho', self.q2 === o));
			}
		});

		// Recomendación.
		var $r = this.$a.find('.choca-reco');
		if (!this.reco) { $r.prop('hidden', true); return; }
		var r = this.reco;
		var changed = this.val('largo') !== r.largo || this.val('ancho') !== r.ancho;
		$r.find('.choca-reco__medida').text(this.labelOf('largo', r.largo) + ' de largo · ' + this.labelOf('ancho', r.ancho) + ' de ancho');
		$r.find('.choca-reco__nota').text(
			changed ? 'Cambiaste la medida abajo. Podés volver a la sugerida cuando quieras.'
				: r.oneWidth ? r.why1 + '. En este largo la correa viene en ' + this.labelOf('ancho', r.ancho) + '. Ya la marcamos abajo.'
					: r.why1 + ', ' + r.why2 + '. Ya la marcamos abajo.'
		);
		$r.prop('hidden', false);
	};

	ChocaForm.prototype.widthsFor = function (largo) {
		var self = this;
		return (this.opts.ancho || []).map(function (o) { return o.value; })
			.filter(function (v) { return self.has({ largo: largo, ancho: v }); });
	};

	ChocaForm.prototype.applyQ1 = function () {
		var largo = this.valueOfLabel('largo', this.q1.largo);
		var anchos = this.widthsFor(largo);
		this.reco = null;
		this.set('largo', largo);
		if (anchos.length === 1) {
			this.reco = { largo: largo, ancho: anchos[0], why1: this.q1.why, oneWidth: true };
			this.set('ancho', anchos[0]);
		} else if (this.val('ancho') && anchos.indexOf(this.val('ancho')) < 0) {
			this.set('ancho', '');
		}
		this.renderAll();
	};

	ChocaForm.prototype.applyQ2 = function () {
		var largo = this.valueOfLabel('largo', this.q1.largo);
		var ancho = this.valueOfLabel('ancho', this.q2.ancho);
		this.reco = { largo: largo, ancho: ancho, why1: this.q1.why, why2: this.q2.why, oneWidth: false };
		this.set('ancho', ancho);
	};

	/* ---------- "Tu selección", botón, barra y WhatsApp ---------- */

	ChocaForm.prototype.selectionLine = function () {
		var c = this.labelOf('color', this.val('color'));
		var l = this.labelOf('largo', this.val('largo'));
		var a = this.labelOf('ancho', this.val('ancho'));
		var head = 'Correa' + (c ? ' ' + c : '');
		return (l && a) ? head + ' · ' + l + ' de largo · ' + a + ' de ancho' : head + ' · falta elegir largo y ancho';
	};

	ChocaForm.prototype.updateSelection = function (variation) {
		var $card = this.$form.find('.choca-sel');
		$card.find('.choca-sel__linea').text(this.selectionLine());
		var $stock = $card.find('.choca-sel__stock');
		var $precio = $card.find('.choca-sel__precio');
		var $btn = this.$form.find('.single_add_to_cart_button');
		var precioTxt = '';

		// Miniatura de la variante en "Tu selección".
		var $img = $card.find('.choca-sel__img');
		var src = variation && variation.image ? (variation.image.gallery_thumbnail_src || variation.image.thumb_src || variation.image.src) : '';
		if (src) {
			$img.find('img').attr({ src: src, alt: variation.image.alt || '' });
			$img.prop('hidden', false);
		} else {
			$img.prop('hidden', true);
		}

		if (variation) {
			var $p = $('<div>').html(variation.price_html || '');
			precioTxt = $.trim($p.find('.price').last().text()) || fmtPrice(variation.display_price);
			$precio.text(precioTxt);
			$stock.html(variation.availability_html || '')
				.toggleClass('is-pocas', !!variation.max_qty && variation.max_qty <= (C.pocas || 3));
			$btn.html(this.btnHtml(T.comprar || 'Comprar ahora'));
		} else {
			$precio.text('—');
			$stock.empty().removeClass('is-pocas');
			$btn.text(T.elegir || 'Elegí largo y ancho para comprar');
		}

		// Barra fija.
		var $monto = $('.choca-barra__monto');
		$monto.text(precioTxt || $monto.data('desde'));

		// WhatsApp con la selección.
		if (C.wa) {
			var msg = (T.wa_mensaje || 'Hola!') + (this.val('largo') && this.val('ancho') ? ': ' + this.selectionLine() : '');
			$('[data-choca-wa]').attr('href', 'https://wa.me/' + encodeURIComponent(C.wa) + '?text=' + encodeURIComponent(msg));
		}
	};

	ChocaForm.prototype.btnHtml = function (txt) {
		return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l-1 12H7z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg> ' + $('<span>').text(txt).html();
	};

	ChocaForm.prototype.renderAll = function () {
		this.renderButtons();
		this.renderAssistant();
		this.$form.find('.choca-sel__linea').text(this.selectionLine());
	};

	ChocaForm.prototype.bindWoo = function () {
		var self = this;
		// Tocar la miniatura lleva a la foto grande.
		this.$form.on('click', '.choca-sel__img', function () {
			var g = self.$hero.find('.choca-hero__galeria')[0];
			if (!g) { return; }
			var quieto = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			g.scrollIntoView({ behavior: quieto ? 'auto' : 'smooth', block: 'start' });
		});
		this.$form
			.on('found_variation', function (e, variation) { self.updateSelection(variation); })
			.on('reset_data hide_variation', function () { self.updateSelection(null); })
			.on('woocommerce_update_variation_values', function () { self.renderButtons(); });
	};

	/* ---------- Arranque ---------- */

	$(function () {
		var forms = [];
		$('.choca-hero').each(function () { forms.push(new ChocaForm($(this))); });

		var $barra = $('[data-choca-barra]');
		if ($barra.length) {
			$('body').addClass('choca-con-barra');
			$barra.on('click', '[data-choca-comprar]', function (e) {
				var f = forms[0];
				if (f && f.$form && f.$form.find('input.variation_id').val() > 0) {
					e.preventDefault();
					f.$form.find('.single_add_to_cart_button').trigger('click');
				}
			});
		}

		// Sin número cargado, los links de WhatsApp no hacen nada.
		if (!C.wa) {
			$(document).on('click', '[data-choca-wa]', function (e) {
				if ($(this).attr('href') === '#') { e.preventDefault(); }
			});
		}
	});
})(jQuery);

/**
 * Biblioteca INFANT — JavaScript del Panel de Administración
 */
(function ($) {
	'use strict';

	const i18n = (window.bepAdminData && window.bepAdminData.i18n) || {};

	const formatBytes = (bytes) => {
		if (!bytes || bytes <= 0) return '';
		const units = ['B', 'KB', 'MB', 'GB'];
		let i = 0;
		let size = bytes;
		while (size >= 1024 && i < units.length - 1) {
			size /= 1024;
			i += 1;
		}
		return `${size.toFixed(1)} ${units[i]}`;
	};

	$(function () {
		// 1. Selector de color en página de Personalización.
		if ($.fn.wpColorPicker) {
			$('.bep-color-picker').wpColorPicker();
		}

		// 2. Navegación por pestañas en el metabox.
		$('.bep-tab-btn').on('click', function () {
			const targetId = $(this).data('tab');
			$('.bep-tab-btn').removeClass('is-active').attr('aria-selected', 'false');
			$(this).addClass('is-active').attr('aria-selected', 'true');

			$('.bep-tab-panel').removeClass('is-active');
			$('#' + targetId).addClass('is-active');
		});

		// 3. Selector wp.media para Archivo Principal Descargable (PDF, EPUB, ZIP).
		let fileFrame = null;
		$('#bep_select_file_btn').on('click', function (e) {
			e.preventDefault();
			if (fileFrame) {
				fileFrame.open();
				return;
			}
			fileFrame = wp.media({
				title: i18n.selectFileTitle || 'Seleccionar archivo descargable',
				button: { text: i18n.selectFileButton || 'Usar este archivo' },
				multiple: false,
				library: {
					type: ['application/pdf', 'application/epub+zip', 'application/zip', 'application/x-zip-compressed'],
				},
			});

			fileFrame.on('select', function () {
				const attachment = fileFrame.state().get('selection').first().toJSON();
				const sizeText = attachment.filesizeHumanReadable || formatBytes(attachment.filesizeInBytes || 0);

				$('#bep_file_id').val(attachment.id);
				$('#bep_file_size').val(sizeText);
				$('#bep_file_preview').html(
					'<span class="dashicons dashicons-media-default"></span>' +
					'<strong class="bep-file-name"></strong>' +
					(sizeText ? '<span class="bep-file-size-pill"></span>' : '')
				);
				$('#bep_file_preview .bep-file-name').text(attachment.filename || attachment.title);
				if (sizeText) {
					$('#bep_file_preview .bep-file-size-pill').text(sizeText);
				}
				$('#bep_remove_file_btn').show();
			});

			fileFrame.open();
		});

		$('#bep_remove_file_btn').on('click', function () {
			$('#bep_file_id').val('');
			$('#bep_file_size').val('');
			$('#bep_file_preview').html('<span class="bep-muted">' + (i18n.noFile || 'Ningún archivo seleccionado.') + '</span>');
			$(this).hide();
		});

		// 4. Selector wp.media para Archivo de Audio (MP3, M4A, OGG).
		let audioFrame = null;
		$('#bep_select_audio_btn').on('click', function (e) {
			e.preventDefault();
			if (audioFrame) {
				audioFrame.open();
				return;
			}
			audioFrame = wp.media({
				title: i18n.selectAudioTitle || 'Seleccionar audio',
				button: { text: i18n.selectAudioButton || 'Usar este audio' },
				multiple: false,
				library: { type: 'audio' },
			});

			audioFrame.on('select', function () {
				const attachment = audioFrame.state().get('selection').first().toJSON();
				$('#bep_audio_id').val(attachment.id);
				$('#bep_audio_preview').html(
					'<span class="dashicons dashicons-format-audio"></span>' +
					'<strong class="bep-file-name"></strong>'
				);
				$('#bep_audio_preview .bep-file-name').text(attachment.filename || attachment.title);
				$('#bep_remove_audio_btn').show();
			});

			audioFrame.open();
		});

		$('#bep_remove_audio_btn').on('click', function () {
			$('#bep_audio_id').val('');
			$('#bep_audio_preview').html('<span class="bep-muted">Ningún archivo de audio seleccionado (opcional).</span>');
			$(this).hide();
		});

		// 5. Selector múltiple wp.media para Galería de Páginas / Viñetas + Sortable.
		const syncGalleryInput = () => {
			const ids = [];
			$('#bep_gallery_list .bep-gallery-item').each(function () {
				ids.push($(this).data('id'));
			});
			$('#bep_gallery_ids').val(ids.join(','));
			$('#bep_clear_gallery_btn').toggle(ids.length > 0);
		};

		if ($.fn.sortable && $('#bep_gallery_list').length) {
			$('#bep_gallery_list').sortable({
				update: syncGalleryInput,
			});
		}

		let galleryFrame = null;
		$('#bep_add_gallery_btn').on('click', function (e) {
			e.preventDefault();
			if (galleryFrame) {
				galleryFrame.open();
				return;
			}
			galleryFrame = wp.media({
				title: i18n.selectGalleryTitle || 'Seleccionar páginas o viñetas',
				button: { text: i18n.selectGalleryBtn || 'Añadir a la galería' },
				multiple: true,
				library: { type: 'image' },
			});

			galleryFrame.on('select', function () {
				const selection = galleryFrame.state().get('selection');
				selection.each(function (attachment) {
					const json = attachment.toJSON();
					const thumb = (json.sizes && json.sizes.thumbnail && json.sizes.thumbnail.url) || json.url;
					const item = $(
						'<div class="bep-gallery-item" data-id="' + json.id + '">' +
						'<img src="" alt="">' +
						'<button type="button" class="bep-gallery-remove">&times;</button>' +
						'</div>'
					);
					item.find('img').attr('src', thumb);
					$('#bep_gallery_list').append(item);
				});
				syncGalleryInput();
			});

			galleryFrame.open();
		});

		$('#bep_gallery_list').on('click', '.bep-gallery-remove', function () {
			$(this).closest('.bep-gallery-item').remove();
			syncGalleryInput();
		});

		$('#bep_clear_gallery_btn').on('click', function () {
			$('#bep_gallery_list').empty();
			syncGalleryInput();
		});

		// 6. Controles condicionales de Modalidad, Contraseña y Tipo de Compra.
		$('input[name="bep_modality"]').on('change', function () {
			const val = $(this).val();
			$('#bep_section_free').toggle(val === 'free');
			$('#bep_section_paid').toggle(val === 'paid');
		});

		$('#bep_password_protected').on('change', function () {
			$('#bep_password_field_wrap').toggle($(this).is(':checked'));
		});

		$('#bep_buy_type').on('change', function () {
			const val = $(this).val();
			$('.bep-buy-sub').hide();
			$('#bep_buy_type_' + val).show();
		});

		// 7. Cálculo automático de % OFF en vivo.
		const updateDiscountBadge = () => {
			const regular = parseFloat($('#bep_price_regular').val());
			const sale = parseFloat($('#bep_price_sale').val());
			const $badge = $('#bep_discount_preview');
			if (regular > 0 && sale > 0 && sale < regular) {
				const pct = Math.round(((regular - sale) / regular) * 100);
				$badge.text(`-${pct}% OFF`).show();
			} else {
				$badge.hide();
			}
		};

		$('#bep_price_regular, #bep_price_sale').on('input change', updateDiscountBadge);
		updateDiscountBadge();

		// 8. Campos adicionales personalizables de la Ficha Bibliográfica.
		$('#bep_add_biblio_row').on('click', function () {
			const row = $(
				'<div class="bep-custom-biblio-row">' +
				'<input type="text" name="bep_custom_biblio_label[]" value="" placeholder="Nombre del campo (ej. Depósito legal)" class="regular-text">' +
				'<input type="text" name="bep_custom_biblio_value[]" value="" placeholder="Valor" class="regular-text">' +
				'<button type="button" class="button bep-remove-biblio-row" title="Eliminar campo">&times;</button>' +
				'</div>'
			);
			$('#bep_custom_biblio_rows').append(row);
		});

		$('#bep_custom_biblio_rows').on('click', '.bep-remove-biblio-row', function () {
			$(this).closest('.bep-custom-biblio-row').remove();
		});

		// 9. Ordenamiento arrastrable de los campos de la Ficha Bibliográfica en Personalización.
		if ($.fn.sortable && $('#bep_biblio_sortable').length) {
			$('#bep_biblio_sortable').sortable({
				update: function () {
					const keys = [];
					$('#bep_biblio_sortable .bep-sortable-item').each(function () {
						keys.push($(this).data('key'));
					});
					$('#bep_biblio_order').val(keys.join(','));
				},
			});
		}

		// 10. Selector múltiple de íconos de medios de pago (Yape, Plin, bancos, etc.) en Personalización.
		const syncPaymentIconsInput = () => {
			const ids = [];
			$('#bep_payment_icons_list .bep-payment-icon-item').each(function () {
				const id = $(this).data('id');
				if (id) ids.push(id);
			});
			$('#bep_payment_methods_icons').val(ids.join(','));
		};

		if ($.fn.sortable && $('#bep_payment_icons_list').length) {
			$('#bep_payment_icons_list').sortable({
				update: syncPaymentIconsInput,
			});
		}

		$('#bep_add_payment_icons_btn').on('click', function (e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) return;
			const frame = wp.media({
				title: 'Seleccionar íconos / logos de medios de pago',
				button: { text: 'Usar íconos seleccionados' },
				library: { type: 'image' },
				multiple: true,
			});
			frame.on('select', function () {
				const selection = frame.state().get('selection').toJSON();
				const $list = $('#bep_payment_icons_list');
				selection.forEach(function (att) {
					if (!att || !att.id) return;
					if ($list.find(`.bep-payment-icon-item[data-id="${att.id}"]`).length) return;
					const thumb = (att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url) || att.url || '';
					$list.append(
						`<div class="bep-payment-icon-item" data-id="${att.id}">` +
							`<img src="${thumb}" alt="">` +
							`<button type="button" class="bep-payment-icon-remove" title="Quitar">&times;</button>` +
						`</div>`
					);
				});
				syncPaymentIconsInput();
			});
			frame.open();
		});

		$('#bep_payment_icons_list').on('click', '.bep-payment-icon-remove', function () {
			$(this).closest('.bep-payment-icon-item').remove();
			syncPaymentIconsInput();
		});

		// 11. Mostrar/ocultar campo de mensaje personalizado para publicación "Próximamente / En proceso".
		$('#bep_coming_soon').on('change', function () {
			$('#bep_coming_soon_wrap').toggle(this.checked);
		});
	});
})(jQuery);

<?php
/**
 * Metaboxes personalizados con pestañas para bep_publicacion (Biblioteca INFANT).
 *
 * @package BibliotecaINFANT
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestiona el metabox organizado en 5 pestañas para las publicaciones.
 */
final class BEP_Metaboxes {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_metaboxes' ) );
		add_action( 'save_post_bep_publicacion', array( $this, 'save_metaboxes' ), 10, 2 );
	}

	/**
	 * Registra el metabox principal.
	 */
	public function register_metaboxes(): void {
		add_meta_box(
			'bep_publication_details',
			__( 'Configuración de la Publicación — Biblioteca INFANT', 'biblioteca-infant' ),
			array( $this, 'render_metabox' ),
			'bep_publicacion',
			'normal',
			'high'
		);
	}

	/**
	 * Renderiza el metabox con pestañas limpias.
	 */
	public function render_metabox( WP_Post $post ): void {
		wp_nonce_field( 'bep_save_publication_meta', 'bep_meta_nonce' );

		// Subtítulo opcional.
		$subtitle         = (string) get_post_meta( $post->ID, '_bep_subtitle', true );
		$coming_soon      = '1' === (string) get_post_meta( $post->ID, '_bep_coming_soon', true );
		$coming_soon_text = (string) get_post_meta( $post->ID, '_bep_coming_soon_text', true );
		$extra_notice     = (string) get_post_meta( $post->ID, '_bep_extra_notice', true );

		// Pestaña 1: Archivos, Portada y Multimedia.
		$file_id             = absint( get_post_meta( $post->ID, '_bep_file_id', true ) );
		$file_size           = (string) get_post_meta( $post->ID, '_bep_file_size', true );
		$file_name           = $file_id ? basename( (string) get_attached_file( $file_id ) ) : '';
		$external_file_url   = (string) get_post_meta( $post->ID, '_bep_external_file_url', true );
		$external_file_size  = (string) get_post_meta( $post->ID, '_bep_external_file_size', true );
		$audio_id            = absint( get_post_meta( $post->ID, '_bep_audio_id', true ) );
		$audio_name          = $audio_id ? basename( (string) get_attached_file( $audio_id ) ) : '';
		$gallery_raw         = (string) get_post_meta( $post->ID, '_bep_gallery_ids', true );
		$gallery_ids         = array_values( array_filter( array_map( 'absint', explode( ',', $gallery_raw ) ) ) );
		$cover_custom_width  = (string) get_post_meta( $post->ID, '_bep_cover_width', true );
		$cover_custom_height = (string) get_post_meta( $post->ID, '_bep_cover_height', true );

		// Pestaña 2: Ficha Bibliográfica completa.
		$author_raw      = get_post_meta( $post->ID, '_bep_author', true );
		$author          = ( '' === $author_raw ) ? 'INFANT' : (string) $author_raw;
		$coauthor        = (string) get_post_meta( $post->ID, '_bep_coauthor', true );
		$publisher       = (string) get_post_meta( $post->ID, '_bep_publisher', true );
		$year            = (string) get_post_meta( $post->ID, '_bep_year', true );
		$pages_duration  = (string) get_post_meta( $post->ID, '_bep_pages_duration', true );
		$country         = (string) get_post_meta( $post->ID, '_bep_country', true ) ?: 'Perú';
		$language        = (string) get_post_meta( $post->ID, '_bep_language', true ) ?: 'Español';
		$dimensions      = (string) get_post_meta( $post->ID, '_bep_dimensions', true );
		$physical_weight = (string) get_post_meta( $post->ID, '_bep_physical_weight', true );
		$edition         = (string) get_post_meta( $post->ID, '_bep_edition', true );
		$design          = (string) get_post_meta( $post->ID, '_bep_design', true );
		$illustration    = (string) get_post_meta( $post->ID, '_bep_illustration', true );
		$version         = (string) get_post_meta( $post->ID, '_bep_version', true ) ?: 'Virtual';
		$printing             = (string) get_post_meta( $post->ID, '_bep_printing', true );
		$isbn                 = (string) get_post_meta( $post->ID, '_bep_isbn', true );
		$text_review          = (string) get_post_meta( $post->ID, '_bep_text_review', true );
		$executive_direction  = (string) get_post_meta( $post->ID, '_bep_executive_direction', true );
		$edition_care         = (string) get_post_meta( $post->ID, '_bep_edition_care', true );
		$with_support         = (string) get_post_meta( $post->ID, '_bep_with_support', true );
		$with_sponsorship     = (string) get_post_meta( $post->ID, '_bep_with_sponsorship', true );
		$project              = (string) get_post_meta( $post->ID, '_bep_project', true );
		$project_coordination = (string) get_post_meta( $post->ID, '_bep_project_coordination', true );
		$research_coordinator = (string) get_post_meta( $post->ID, '_bep_research_coordinator', true );
		$research_team        = (string) get_post_meta( $post->ID, '_bep_research_team', true );
		$collaborators_team   = (string) get_post_meta( $post->ID, '_bep_collaborators_team', true );
		$elaboration          = (string) get_post_meta( $post->ID, '_bep_elaboration', true );
		$presentations        = (string) get_post_meta( $post->ID, '_bep_presentations', true );
		$life_stories         = (string) get_post_meta( $post->ID, '_bep_life_stories', true );
		$photographs          = (string) get_post_meta( $post->ID, '_bep_photographs', true );
		$transcription        = (string) get_post_meta( $post->ID, '_bep_transcription', true );

		// Campos personalizados extra de la Ficha Bibliográfica.
		$custom_biblio = get_post_meta( $post->ID, '_bep_custom_biblio_fields', true );
		if ( ! is_array( $custom_biblio ) ) {
			$custom_biblio = array();
		}

		// Pestaña 4: Modalidad de Acceso y Precio.
		$modality           = (string) get_post_meta( $post->ID, '_bep_modality', true ) ?: 'free';
		$password_protected = '1' === (string) get_post_meta( $post->ID, '_bep_password_protected', true );
		$has_password_hash  = '' !== (string) get_post_meta( $post->ID, '_bep_download_password_hash', true );
		$price_regular      = (string) get_post_meta( $post->ID, '_bep_price_regular', true );
		$price_sale         = (string) get_post_meta( $post->ID, '_bep_price_sale', true );
		$currency           = (string) get_post_meta( $post->ID, '_bep_currency', true );
		$buy_text           = (string) get_post_meta( $post->ID, '_bep_buy_text', true );
		$buy_type           = (string) get_post_meta( $post->ID, '_bep_buy_type', true ) ?: 'whatsapp';
		$preview_pages      = (string) get_post_meta( $post->ID, '_bep_preview_pages', true );
		$stock              = (string) get_post_meta( $post->ID, '_bep_stock', true );
		$buy_url            = (string) get_post_meta( $post->ID, '_bep_buy_url', true );
		$whatsapp_phone     = (string) get_post_meta( $post->ID, '_bep_whatsapp_phone', true );
		$whatsapp_message   = (string) get_post_meta( $post->ID, '_bep_whatsapp_message', true );
		$wc_product_id      = absint( get_post_meta( $post->ID, '_bep_wc_product_id', true ) );

		// Pestaña 5: Estadísticas.
		$downloads  = absint( get_post_meta( $post->ID, '_bep_downloads', true ) );
		$views      = absint( get_post_meta( $post->ID, '_bep_views', true ) );
		$buy_clicks = absint( get_post_meta( $post->ID, '_bep_buy_clicks', true ) );
		$shares     = absint( get_post_meta( $post->ID, '_bep_shares', true ) );

		$settings       = BEP_Plugin::get_settings();
		$has_wc         = class_exists( 'WooCommerce' );
		$all_lineas     = get_terms(
			array(
				'taxonomy'   => 'bep_linea_accion',
				'hide_empty' => false,
			)
		);
		$checked_lineas = wp_get_object_terms( $post->ID, 'bep_linea_accion', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $checked_lineas ) ) {
			$checked_lineas = array();
		}
		?>
		<div class="bep-metabox-wrapper">
			<!-- Campo destacado de Subtítulo (opcional) y Líneas de Acción de INFANT -->
			<div class="bep-subtitle-bar">
				<div class="bep-field-group" style="margin-bottom:12px;">
					<label class="bep-label" for="bep_subtitle">
						<?php esc_html_e( 'Subtítulo de la publicación (opcional)', 'biblioteca-infant' ); ?>
					</label>
					<input type="text" id="bep_subtitle" name="bep_subtitle" class="widefat" value="<?php echo esc_attr( $subtitle ); ?>" placeholder="<?php esc_attr_e( 'Ej. Guía práctica para promotores comunitarios y familias', 'biblioteca-infant' ); ?>">
				</div>

				<?php if ( ! is_wp_error( $all_lineas ) && ! empty( $all_lineas ) ) : ?>
				<div class="bep-field-group" style="margin-bottom:0;">
					<label class="bep-label"><?php esc_html_e( 'Línea(s) de Acción de INFANT vinculadas', 'biblioteca-infant' ); ?></label>
					<div class="bep-lineas-checkboxes">
						<?php foreach ( $all_lineas as $linea_term ) : ?>
							<label class="bep-linea-pill-check">
								<input type="checkbox" name="bep_lineas_accion[]" value="<?php echo esc_attr( (string) $linea_term->term_id ); ?>" <?php checked( in_array( (int) $linea_term->term_id, array_map( 'intval', $checked_lineas ), true ) ); ?>>
								<span><?php echo esc_html( $linea_term->name ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<input type="hidden" name="bep_lineas_submitted" value="1">
				</div>
				<?php endif; ?>

				<div class="bep-field-group" style="margin-top:12px;margin-bottom:0;padding-top:10px;border-top:1px dashed #cbd5e1;">
					<label class="bep-checkbox-label" style="font-weight:600;color:#92400e;">
						<input type="checkbox" id="bep_coming_soon" name="bep_coming_soon" value="1" <?php checked( $coming_soon ); ?>>
						<span><?php esc_html_e( 'Publicación en proceso / Próximamente (mostrar aviso de advertencia en la vista individual)', 'biblioteca-infant' ); ?></span>
					</label>
					<div id="bep_coming_soon_wrap" style="margin-top:8px;<?php echo $coming_soon ? '' : 'display:none;'; ?>">
						<textarea id="bep_coming_soon_text" name="bep_coming_soon_text" rows="2" class="widefat" placeholder="<?php echo esc_attr( (string) $settings['coming_soon_default_text'] ); ?>"><?php echo esc_textarea( $coming_soon_text ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Déjalo vacío para usar el mensaje global definido en Personalización.', 'biblioteca-infant' ); ?></p>
					</div>
				</div>

				<div class="bep-field-group" style="margin-top:10px;margin-bottom:0;padding-top:10px;border-top:1px dashed #cbd5e1;">
					<label class="bep-label" for="bep_extra_notice"><?php esc_html_e( 'Mensaje adicional / Aviso o recomendación (opcional)', 'biblioteca-infant' ); ?></label>
					<textarea id="bep_extra_notice" name="bep_extra_notice" rows="2" class="widefat" placeholder="<?php esc_attr_e( 'Ej. Recomendado para docentes de primaria, incluye material imprimible, aviso importante...', 'biblioteca-infant' ); ?>"><?php echo esc_textarea( $extra_notice ); ?></textarea>
				</div>
			</div>

			<nav class="bep-tabs-nav" role="tablist">
				<button type="button" class="bep-tab-btn is-active" data-tab="bep-tab-media" role="tab" aria-selected="true">
					<span class="dashicons dashicons-media-document"></span>
					<?php esc_html_e( 'Archivos y Portada', 'biblioteca-infant' ); ?>
				</button>
				<button type="button" class="bep-tab-btn" data-tab="bep-tab-biblio" role="tab" aria-selected="false">
					<span class="dashicons dashicons-book"></span>
					<?php esc_html_e( 'Ficha Bibliográfica', 'biblioteca-infant' ); ?>
				</button>
				<button type="button" class="bep-tab-btn" data-tab="bep-tab-access" role="tab" aria-selected="false">
					<span class="dashicons dashicons-cart"></span>
					<?php esc_html_e( 'Acceso y Precio', 'biblioteca-infant' ); ?>
				</button>
				<button type="button" class="bep-tab-btn" data-tab="bep-tab-stats" role="tab" aria-selected="false">
					<span class="dashicons dashicons-chart-bar"></span>
					<?php esc_html_e( 'Estadísticas', 'biblioteca-infant' ); ?>
				</button>
			</nav>

			<div class="bep-tabs-content">
				<!-- PESTAÑA 1: ARCHIVOS, PORTADA Y MULTIMEDIA -->
				<div id="bep-tab-media" class="bep-tab-panel is-active" role="tabpanel">
					<div class="bep-field-group">
						<label class="bep-label"><?php esc_html_e( 'Archivo Principal Descargable (PDF, EPUB, ZIP)', 'biblioteca-infant' ); ?></label>
						<div class="bep-media-control">
							<input type="hidden" id="bep_file_id" name="bep_file_id" value="<?php echo esc_attr( (string) $file_id ); ?>">
							<input type="hidden" id="bep_file_size" name="bep_file_size" value="<?php echo esc_attr( $file_size ); ?>">
							<div class="bep-media-preview" id="bep_file_preview">
								<?php if ( $file_id > 0 && '' !== $file_name ) : ?>
									<span class="dashicons dashicons-media-default"></span>
									<strong class="bep-file-name"><?php echo esc_html( $file_name ); ?></strong>
									<?php if ( '' !== $file_size ) : ?>
										<span class="bep-file-size-pill"><?php echo esc_html( $file_size ); ?></span>
									<?php endif; ?>
								<?php else : ?>
									<span class="bep-muted"><?php esc_html_e( 'Ningún archivo seleccionado.', 'biblioteca-infant' ); ?></span>
								<?php endif; ?>
							</div>
							<div class="bep-media-actions">
								<button type="button" class="button button-primary" id="bep_select_file_btn">
									<?php esc_html_e( 'Seleccionar archivo', 'biblioteca-infant' ); ?>
								</button>
								<button type="button" class="button" id="bep_remove_file_btn" <?php echo $file_id ? '' : 'style="display:none;"'; ?>>
									<?php esc_html_e( 'Quitar', 'biblioteca-infant' ); ?>
								</button>
							</div>
						</div>
						<p class="description"><?php esc_html_e( 'Solo se aceptan archivos locales PDF, EPUB o ZIP validados en la biblioteca de medios.', 'biblioteca-infant' ); ?></p>
					</div>

					<div class="bep-field-group" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:14px;">
						<label class="bep-label" for="bep_external_file_url"><?php esc_html_e( 'O enlace externo de la publicación (Google Drive, Dropbox, OneDrive, MEGA, etc.)', 'biblioteca-infant' ); ?></label>
						<div class="bep-grid-2">
							<div>
								<input type="url" id="bep_external_file_url" name="bep_external_file_url" class="widefat" value="<?php echo esc_url( $external_file_url ); ?>" placeholder="https://drive.google.com/file/d/...">
							</div>
							<div>
								<input type="text" id="bep_external_file_size" name="bep_external_file_size" class="widefat" value="<?php echo esc_attr( $external_file_size ); ?>" placeholder="<?php esc_attr_e( 'Peso opcional (ej. 12.4 MB)', 'biblioteca-infant' ); ?>">
							</div>
						</div>
						<p class="description"><?php esc_html_e( 'Si prefieres no subir el archivo a WordPress, pega aquí el enlace directo. Si existe un archivo local subido arriba, tendrá prioridad; si está vacío, se usará este enlace (manteniendo conteo de descargas y protección por contraseña).', 'biblioteca-infant' ); ?></p>
					</div>

					<hr class="bep-divider">

					<div class="bep-field-group">
						<label class="bep-label"><?php esc_html_e( 'Archivo de Audio / Audiolibro (MP3, M4A, OGG)', 'biblioteca-infant' ); ?></label>
						<div class="bep-media-control">
							<input type="hidden" id="bep_audio_id" name="bep_audio_id" value="<?php echo esc_attr( (string) $audio_id ); ?>">
							<div class="bep-media-preview" id="bep_audio_preview">
								<?php if ( $audio_id > 0 && '' !== $audio_name ) : ?>
									<span class="dashicons dashicons-format-audio"></span>
									<strong class="bep-file-name"><?php echo esc_html( $audio_name ); ?></strong>
								<?php else : ?>
									<span class="bep-muted"><?php esc_html_e( 'Ningún archivo de audio seleccionado (opcional).', 'biblioteca-infant' ); ?></span>
								<?php endif; ?>
							</div>
							<div class="bep-media-actions">
								<button type="button" class="button button-secondary" id="bep_select_audio_btn">
									<?php esc_html_e( 'Seleccionar audio', 'biblioteca-infant' ); ?>
								</button>
								<button type="button" class="button" id="bep_remove_audio_btn" <?php echo $audio_id ? '' : 'style="display:none;"'; ?>>
									<?php esc_html_e( 'Quitar', 'biblioteca-infant' ); ?>
								</button>
							</div>
						</div>
						<p class="description"><?php esc_html_e( 'Activa el reproductor de audio HTML5 integrado y la insignia de audiolibro.', 'biblioteca-infant' ); ?></p>
					</div>

					<hr class="bep-divider">

					<div class="bep-field-group">
						<label class="bep-label"><?php esc_html_e( 'Tamaño personalizado de portada para esta publicación (opcional)', 'biblioteca-infant' ); ?></label>
						<div class="bep-grid-2">
							<div>
								<label for="bep_cover_width" class="description"><?php esc_html_e( 'Ancho máximo en vista individual (px)', 'biblioteca-infant' ); ?></label>
								<input type="number" id="bep_cover_width" name="bep_cover_width" min="180" max="760" class="widefat" value="<?php echo esc_attr( $cover_custom_width ); ?>" placeholder="<?php echo esc_attr( sprintf( __( 'Hereda global (%d px)', 'biblioteca-infant' ), absint( $settings['cover_single_width'] ) ) ); ?>">
							</div>
							<div>
								<label for="bep_cover_height" class="description"><?php esc_html_e( 'Alto máximo en vista individual (px, 0 = automático)', 'biblioteca-infant' ); ?></label>
								<input type="number" id="bep_cover_height" name="bep_cover_height" min="0" max="950" class="widefat" value="<?php echo esc_attr( $cover_custom_height ); ?>" placeholder="<?php esc_attr_e( 'Automático (respeta proporción PNG)', 'biblioteca-infant' ); ?>">
							</div>
						</div>
						<p class="description"><?php esc_html_e( 'La portada se muestra grande, sin bordes ni recortes (ideal para portadas PNG con fondo transparente).', 'biblioteca-infant' ); ?></p>
					</div>

					<hr class="bep-divider">

					<div class="bep-field-group">
						<label class="bep-label"><?php esc_html_e( 'Galería de Páginas / Viñetas', 'biblioteca-infant' ); ?></label>
						<input type="hidden" id="bep_gallery_ids" name="bep_gallery_ids" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>">
						<div id="bep_gallery_list" class="bep-gallery-grid">
							<?php foreach ( $gallery_ids as $img_id ) : ?>
								<?php $thumb = wp_get_attachment_image_url( $img_id, 'thumbnail' ); ?>
								<?php if ( $thumb ) : ?>
									<div class="bep-gallery-item" data-id="<?php echo esc_attr( (string) $img_id ); ?>">
										<img src="<?php echo esc_url( $thumb ); ?>" alt="">
										<button type="button" class="bep-gallery-remove" title="<?php esc_attr_e( 'Quitar imagen', 'biblioteca-infant' ); ?>">&times;</button>
									</div>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
						<div class="bep-media-actions" style="margin-top:10px;">
							<button type="button" class="button button-secondary" id="bep_add_gallery_btn">
								<?php esc_html_e( 'Añadir páginas / imágenes', 'biblioteca-infant' ); ?>
							</button>
							<button type="button" class="button" id="bep_clear_gallery_btn" <?php echo empty( $gallery_ids ) ? 'style="display:none;"' : ''; ?>>
								<?php esc_html_e( 'Vaciar galería', 'biblioteca-infant' ); ?>
							</button>
						</div>
						<p class="description"><?php esc_html_e( 'Ideal para leer historietas, folletos o trípticos página por página en el visor web. Puedes arrastrar las miniaturas para reordenar.', 'biblioteca-infant' ); ?></p>
					</div>
				</div>

				<!-- PESTAÑA 2: FICHA BIBLIOGRÁFICA COMPLETA -->
				<div id="bep-tab-biblio" class="bep-tab-panel" role="tabpanel">
					<p class="description" style="margin-top:0;margin-bottom:14px;">
						<?php esc_html_e( 'El campo "Tipo" se toma automáticamente de la taxonomía Tipos de Material (panel lateral). Todos los campos completados se mostrarán en la ficha bibliográfica desplegable sin interrumpir la lectura.', 'biblioteca-infant' ); ?>
					</p>
					<div class="bep-grid-3">
						<div class="bep-field-group">
							<label class="bep-label" for="bep_author"><?php esc_html_e( 'Autor', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_author" name="bep_author" class="widefat" value="<?php echo esc_attr( $author ); ?>" placeholder="INFANT">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_coauthor"><?php esc_html_e( 'Co-autor', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_coauthor" name="bep_coauthor" class="widefat" value="<?php echo esc_attr( $coauthor ); ?>" placeholder="<?php esc_attr_e( 'Nombre(s) de co-autor(es)', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_publisher"><?php esc_html_e( 'Derechos de Edición', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_publisher" name="bep_publisher" class="widefat" value="<?php echo esc_attr( $publisher ); ?>" placeholder="<?php esc_attr_e( 'Ej. INFANT / Fondo Editorial', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_year"><?php esc_html_e( 'Año', 'biblioteca-infant' ); ?></label>
							<input type="number" id="bep_year" name="bep_year" class="widefat" min="1800" max="2100" value="<?php echo esc_attr( $year ); ?>" placeholder="<?php echo esc_attr( gmdate( 'Y' ) ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_pages_duration"><?php esc_html_e( 'Páginas (o duración audio)', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_pages_duration" name="bep_pages_duration" class="widefat" value="<?php echo esc_attr( $pages_duration ); ?>" placeholder="<?php esc_attr_e( 'Ej. 148 páginas / 45 min', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_country"><?php esc_html_e( 'País', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_country" name="bep_country" class="widefat" value="<?php echo esc_attr( $country ); ?>" placeholder="<?php esc_attr_e( 'Ej. Perú', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_language"><?php esc_html_e( 'Idioma', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_language" name="bep_language" class="widefat" value="<?php echo esc_attr( $language ); ?>" placeholder="<?php esc_attr_e( 'Ej. Español', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_dimensions"><?php esc_html_e( 'Tamaño', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_dimensions" name="bep_dimensions" class="widefat" value="<?php echo esc_attr( $dimensions ); ?>" placeholder="<?php esc_attr_e( 'Ej. 21 x 29.7 cm (A4)', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_physical_weight"><?php esc_html_e( 'Peso', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_physical_weight" name="bep_physical_weight" class="widefat" value="<?php echo esc_attr( $physical_weight ); ?>" placeholder="<?php esc_attr_e( 'Ej. 320 g (físico) o 4.2 MB', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_edition"><?php esc_html_e( 'Ejemplares', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_edition" name="bep_edition" class="widefat" value="<?php echo esc_attr( $edition ); ?>" placeholder="<?php esc_attr_e( 'Ej. 1000 ejemplares', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_design"><?php esc_html_e( 'Diseño', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_design" name="bep_design" class="widefat" value="<?php echo esc_attr( $design ); ?>" placeholder="<?php esc_attr_e( 'Responsable de diseño y diagramación', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_illustration"><?php esc_html_e( 'Ilustración', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_illustration" name="bep_illustration" class="widefat" value="<?php echo esc_attr( $illustration ); ?>" placeholder="<?php esc_attr_e( 'Nombre del ilustrador(a)', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_version"><?php esc_html_e( 'Versión', 'biblioteca-infant' ); ?></label>
							<select id="bep_version" name="bep_version" class="widefat">
								<option value="Virtual" <?php selected( $version, 'Virtual' ); ?>><?php esc_html_e( 'Virtual', 'biblioteca-infant' ); ?></option>
								<option value="Física" <?php selected( $version, 'Física' ); ?>><?php esc_html_e( 'Física', 'biblioteca-infant' ); ?></option>
								<option value="Física y Virtual" <?php selected( $version, 'Física y Virtual' ); ?>><?php esc_html_e( 'Física y Virtual', 'biblioteca-infant' ); ?></option>
							</select>
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_printing"><?php esc_html_e( 'Impresión o Imprenta', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_printing" name="bep_printing" class="widefat" value="<?php echo esc_attr( $printing ); ?>" placeholder="<?php esc_attr_e( 'Ej. Imprenta Gráfica Lima', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_isbn"><?php esc_html_e( 'ISBN / Código interno (opcional)', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_isbn" name="bep_isbn" class="widefat" value="<?php echo esc_attr( $isbn ); ?>" placeholder="<?php esc_attr_e( 'Ej. ISBN 978-612-0000-00-0', 'biblioteca-infant' ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_text_review"><?php esc_html_e( 'Revisión de textos', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_text_review" name="bep_text_review" class="widefat" value="<?php echo esc_attr( $text_review ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_executive_direction"><?php esc_html_e( 'Dirección Ejecutiva', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_executive_direction" name="bep_executive_direction" class="widefat" value="<?php echo esc_attr( $executive_direction ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_edition_care"><?php esc_html_e( 'Cuidado de la Edición', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_edition_care" name="bep_edition_care" class="widefat" value="<?php echo esc_attr( $edition_care ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_with_support"><?php esc_html_e( 'Con el apoyo de', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_with_support" name="bep_with_support" class="widefat" value="<?php echo esc_attr( $with_support ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_with_sponsorship"><?php esc_html_e( 'Con el auspicio de', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_with_sponsorship" name="bep_with_sponsorship" class="widefat" value="<?php echo esc_attr( $with_sponsorship ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_project"><?php esc_html_e( 'Proyecto', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_project" name="bep_project" class="widefat" value="<?php echo esc_attr( $project ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_project_coordination"><?php esc_html_e( 'Coordinación del Proyecto', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_project_coordination" name="bep_project_coordination" class="widefat" value="<?php echo esc_attr( $project_coordination ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_research_coordinator"><?php esc_html_e( 'Coordinadora de la investigación', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_research_coordinator" name="bep_research_coordinator" class="widefat" value="<?php echo esc_attr( $research_coordinator ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_research_team"><?php esc_html_e( 'Equipo de Investigación', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_research_team" name="bep_research_team" class="widefat" value="<?php echo esc_attr( $research_team ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_collaborators_team"><?php esc_html_e( 'Equipo de Colaboradores', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_collaborators_team" name="bep_collaborators_team" class="widefat" value="<?php echo esc_attr( $collaborators_team ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_elaboration"><?php esc_html_e( 'Elaboración', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_elaboration" name="bep_elaboration" class="widefat" value="<?php echo esc_attr( $elaboration ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_presentations"><?php esc_html_e( 'Ponencias', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_presentations" name="bep_presentations" class="widefat" value="<?php echo esc_attr( $presentations ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_life_stories"><?php esc_html_e( 'Historias de vida', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_life_stories" name="bep_life_stories" class="widefat" value="<?php echo esc_attr( $life_stories ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_photographs"><?php esc_html_e( 'Fotografías', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_photographs" name="bep_photographs" class="widefat" value="<?php echo esc_attr( $photographs ); ?>">
						</div>

						<div class="bep-field-group">
							<label class="bep-label" for="bep_transcription"><?php esc_html_e( 'Transcripción', 'biblioteca-infant' ); ?></label>
							<input type="text" id="bep_transcription" name="bep_transcription" class="widefat" value="<?php echo esc_attr( $transcription ); ?>">
						</div>
					</div>

					<hr class="bep-divider">

					<div class="bep-field-group">
						<label class="bep-label"><?php esc_html_e( 'Campos adicionales personalizados de la Ficha Bibliográfica', 'biblioteca-infant' ); ?></label>
						<p class="description" style="margin-top:0;margin-bottom:10px;">
							<?php esc_html_e( 'Agrega cualquier dato extra que necesites mostrar en la ficha desplegable (ej. Depósito Legal, Tiraje, Auspiciador, Coordinación, etc.).', 'biblioteca-infant' ); ?>
						</p>
						<div id="bep_custom_biblio_rows" class="bep-custom-biblio-rows">
							<?php foreach ( $custom_biblio as $row ) : ?>
								<?php
								$r_label = isset( $row['label'] ) ? (string) $row['label'] : '';
								$r_value = isset( $row['value'] ) ? (string) $row['value'] : '';
								?>
								<div class="bep-custom-biblio-row">
									<input type="text" name="bep_custom_biblio_label[]" value="<?php echo esc_attr( $r_label ); ?>" placeholder="<?php esc_attr_e( 'Nombre del campo (ej. Depósito legal)', 'biblioteca-infant' ); ?>" class="regular-text">
									<input type="text" name="bep_custom_biblio_value[]" value="<?php echo esc_attr( $r_value ); ?>" placeholder="<?php esc_attr_e( 'Valor (ej. 2026-00123)', 'biblioteca-infant' ); ?>" class="regular-text">
									<button type="button" class="button bep-remove-biblio-row" title="<?php esc_attr_e( 'Eliminar campo', 'biblioteca-infant' ); ?>">&times;</button>
								</div>
							<?php endforeach; ?>
						</div>
						<button type="button" class="button button-secondary" id="bep_add_biblio_row" style="margin-top:8px;">
							+ <?php esc_html_e( 'Añadir campo personalizado', 'biblioteca-infant' ); ?>
						</button>
					</div>
				</div>

				<!-- PESTAÑA 3: MODALIDAD DE ACCESO Y PRECIO -->
				<div id="bep-tab-access" class="bep-tab-panel" role="tabpanel">
					<div class="bep-field-group">
						<label class="bep-label"><?php esc_html_e( 'Modalidad de Acceso', 'biblioteca-infant' ); ?></label>
						<div class="bep-radio-pills">
							<label class="bep-radio-pill">
								<input type="radio" name="bep_modality" value="free" <?php checked( $modality, 'free' ); ?>>
								<span><?php esc_html_e( 'Gratuito (Descarga / Lectura libre)', 'biblioteca-infant' ); ?></span>
							</label>
							<label class="bep-radio-pill">
								<input type="radio" name="bep_modality" value="paid" <?php checked( $modality, 'paid' ); ?>>
								<span><?php esc_html_e( 'Comprar (De pago)', 'biblioteca-infant' ); ?></span>
							</label>
						</div>
					</div>

					<!-- Bloque Gratuito -->
					<div id="bep_section_free" class="bep-conditional-box" <?php echo 'free' === $modality ? '' : 'style="display:none;"'; ?>>
						<h4><?php esc_html_e( 'Opciones de Publicación Gratuita', 'biblioteca-infant' ); ?></h4>
						<div class="bep-field-group">
							<label class="bep-checkbox-label">
								<input type="checkbox" id="bep_password_protected" name="bep_password_protected" value="1" <?php checked( $password_protected ); ?>>
								<span><?php esc_html_e( 'Proteger descarga y audio completo con contraseña', 'biblioteca-infant' ); ?></span>
							</label>
							<p class="description"><?php esc_html_e( 'La contraseña se guarda cifrada (hash criptográfico) y cuenta con protección anti fuerza bruta. La URL real del archivo nunca se expone.', 'biblioteca-infant' ); ?></p>
						</div>

						<div class="bep-field-group" id="bep_password_field_wrap" <?php echo $password_protected ? '' : 'style="display:none;"'; ?>>
							<label class="bep-label" for="bep_download_password">
								<?php esc_html_e( 'Contraseña de acceso', 'biblioteca-infant' ); ?>
								<?php if ( $has_password_hash ) : ?>
									<span class="bep-admin-badge bep-admin-badge--free" style="margin-left:6px;"><?php esc_html_e( 'Contraseña cifrada activa', 'biblioteca-infant' ); ?></span>
								<?php endif; ?>
							</label>
							<input type="password" id="bep_download_password" name="bep_download_password" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $has_password_hash ? esc_attr__( 'Déjalo vacío para mantener la contraseña actual', 'biblioteca-infant' ) : esc_attr__( 'Escribe una nueva contraseña...', 'biblioteca-infant' ); ?>">
						</div>
					</div>

					<!-- Bloque Comprar -->
					<div id="bep_section_paid" class="bep-conditional-box" <?php echo 'paid' === $modality ? '' : 'style="display:none;"'; ?>>
						<h4><?php esc_html_e( 'Configuración Comercial', 'biblioteca-infant' ); ?></h4>
						<div class="bep-grid-3">
							<div class="bep-field-group">
								<label class="bep-label" for="bep_price_regular"><?php esc_html_e( 'Precio Normal', 'biblioteca-infant' ); ?></label>
								<input type="number" step="0.01" min="0" id="bep_price_regular" name="bep_price_regular" class="widefat" value="<?php echo esc_attr( $price_regular ); ?>" placeholder="0.00">
							</div>

							<div class="bep-field-group">
								<label class="bep-label" for="bep_price_sale">
									<?php esc_html_e( 'Precio con Descuento', 'biblioteca-infant' ); ?>
									<span id="bep_discount_preview" class="bep-discount-badge" style="display:none;"></span>
								</label>
								<input type="number" step="0.01" min="0" id="bep_price_sale" name="bep_price_sale" class="widefat" value="<?php echo esc_attr( $price_sale ); ?>" placeholder="0.00">
							</div>

							<div class="bep-field-group">
								<label class="bep-label" for="bep_currency"><?php esc_html_e( 'Moneda (opcional)', 'biblioteca-infant' ); ?></label>
								<input type="text" id="bep_currency" name="bep_currency" class="widefat" value="<?php echo esc_attr( $currency ); ?>" placeholder="<?php echo esc_attr( sprintf( __( 'Hereda global (%s)', 'biblioteca-infant' ), $settings['currency_symbol'] ) ); ?>">
							</div>
						</div>

						<div class="bep-field-group" style="max-width:300px;">
							<label class="bep-label" for="bep_stock"><?php esc_html_e( 'Stock disponible (opcional)', 'biblioteca-infant' ); ?></label>
							<input type="number" min="0" step="1" id="bep_stock" name="bep_stock" class="widefat" value="<?php echo esc_attr( $stock ); ?>" placeholder="<?php esc_attr_e( 'Vacío = sin límite / 0 = Agotado', 'biblioteca-infant' ); ?>">
							<p class="description"><?php esc_html_e( 'Indica la cantidad disponible. Si colocas 0, aparecerá la etiqueta AGOTADO.', 'biblioteca-infant' ); ?></p>
						</div>

						<div class="bep-grid-3">
							<div class="bep-field-group">
								<label class="bep-label" for="bep_buy_text"><?php esc_html_e( 'Texto del botón', 'biblioteca-infant' ); ?></label>
								<input type="text" id="bep_buy_text" name="bep_buy_text" class="widefat" value="<?php echo esc_attr( $buy_text ); ?>" placeholder="ADQUIRIR">
							</div>

							<div class="bep-field-group">
								<label class="bep-label" for="bep_buy_type"><?php esc_html_e( 'Tipo de enlace de compra', 'biblioteca-infant' ); ?></label>
								<select id="bep_buy_type" name="bep_buy_type" class="widefat">
									<option value="whatsapp" <?php selected( $buy_type, 'whatsapp' ); ?>><?php esc_html_e( 'Enlace directo de WhatsApp con mensaje prellenado', 'biblioteca-infant' ); ?></option>
									<option value="url" <?php selected( $buy_type, 'url' ); ?>><?php esc_html_e( 'URL de pasarela de pago o tienda externa', 'biblioteca-infant' ); ?></option>
									<?php if ( $has_wc ) : ?>
										<option value="woocommerce" <?php selected( $buy_type, 'woocommerce' ); ?>><?php esc_html_e( 'Producto de WooCommerce', 'biblioteca-infant' ); ?></option>
									<?php endif; ?>
								</select>
							</div>

							<div class="bep-field-group">
								<label class="bep-label" for="bep_preview_pages"><?php esc_html_e( 'Hojas de muestra (individual)', 'biblioteca-infant' ); ?></label>
								<input type="number" id="bep_preview_pages" name="bep_preview_pages" min="0" max="50" class="widefat" value="<?php echo esc_attr( $preview_pages ); ?>" placeholder="<?php echo esc_attr( sprintf( __( 'Hereda global (%d págs.)', 'biblioteca-infant' ), (int) ( $settings['paid_preview_pages'] ?? 3 ) ) ); ?>">
								<p class="description"><?php esc_html_e( 'Vacío = hereda global. Usa 0 para ocultar muestra.', 'biblioteca-infant' ); ?></p>
							</div>
						</div>

						<div id="bep_buy_type_url" class="bep-buy-sub" <?php echo 'url' === $buy_type ? '' : 'style="display:none;"'; ?>>
							<div class="bep-field-group">
								<label class="bep-label" for="bep_buy_url"><?php esc_html_e( 'URL de compra', 'biblioteca-infant' ); ?></label>
								<input type="url" id="bep_buy_url" name="bep_buy_url" class="widefat" value="<?php echo esc_url( $buy_url ); ?>" placeholder="https://...">
							</div>
						</div>

						<div id="bep_buy_type_whatsapp" class="bep-buy-sub" <?php echo 'whatsapp' === $buy_type ? '' : 'style="display:none;"'; ?>>
							<div class="bep-grid-2">
								<div class="bep-field-group">
									<label class="bep-label" for="bep_whatsapp_phone"><?php esc_html_e( 'Número de WhatsApp (opcional)', 'biblioteca-infant' ); ?></label>
									<input type="text" id="bep_whatsapp_phone" name="bep_whatsapp_phone" class="widefat" value="<?php echo esc_attr( $whatsapp_phone ); ?>" placeholder="<?php echo esc_attr( $settings['whatsapp_number'] ?: '51999999999' ); ?>">
									<p class="description"><?php esc_html_e( 'Déjalo vacío para usar el número configurado en Personalización.', 'biblioteca-infant' ); ?></p>
								</div>
								<div class="bep-field-group">
									<label class="bep-label" for="bep_whatsapp_message"><?php esc_html_e( 'Mensaje prellenado (usa {titulo})', 'biblioteca-infant' ); ?></label>
									<input type="text" id="bep_whatsapp_message" name="bep_whatsapp_message" class="widefat" value="<?php echo esc_attr( $whatsapp_message ); ?>" placeholder="<?php echo esc_attr( $settings['whatsapp_message'] ); ?>">
								</div>
							</div>
						</div>

						<?php if ( $has_wc ) : ?>
							<div id="bep_buy_type_woocommerce" class="bep-buy-sub" <?php echo 'woocommerce' === $buy_type ? '' : 'style="display:none;"'; ?>>
								<div class="bep-field-group">
									<label class="bep-label" for="bep_wc_product_id"><?php esc_html_e( 'Seleccionar producto de WooCommerce', 'biblioteca-infant' ); ?></label>
									<select id="bep_wc_product_id" name="bep_wc_product_id" class="widefat">
										<option value="0"><?php esc_html_e( '— Selecciona un producto —', 'biblioteca-infant' ); ?></option>
										<?php
										$wc_products = get_posts(
											array(
												'post_type'      => 'product',
												'post_status'    => 'publish',
												'posts_per_page' => 200,
												'orderby'        => 'title',
												'order'          => 'ASC',
											)
										);
										foreach ( $wc_products as $wc_prod ) :
											?>
											<option value="<?php echo esc_attr( (string) $wc_prod->ID ); ?>" <?php selected( $wc_product_id, $wc_prod->ID ); ?>>
												<?php echo esc_html( $wc_prod->post_title . ' (#' . $wc_prod->ID . ')' ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- PESTAÑA 5: ESTADÍSTICAS -->
				<div id="bep-tab-stats" class="bep-tab-panel" role="tabpanel">
					<div class="bep-stats-cards">
						<div class="bep-stat-card">
							<span class="dashicons dashicons-download"></span>
							<div>
								<strong><?php echo esc_html( number_format_i18n( $downloads ) ); ?></strong>
								<span><?php esc_html_e( 'Descargas totales', 'biblioteca-infant' ); ?></span>
							</div>
						</div>
						<div class="bep-stat-card">
							<span class="dashicons dashicons-visibility"></span>
							<div>
								<strong><?php echo esc_html( number_format_i18n( $views ) ); ?></strong>
								<span><?php esc_html_e( 'Vistas / Lecturas', 'biblioteca-infant' ); ?></span>
							</div>
						</div>
						<div class="bep-stat-card">
							<span class="dashicons dashicons-cart"></span>
							<div>
								<strong><?php echo esc_html( number_format_i18n( $buy_clicks ) ); ?></strong>
								<span><?php esc_html_e( 'Clics en compra', 'biblioteca-infant' ); ?></span>
							</div>
						</div>
						<div class="bep-stat-card">
							<span class="dashicons dashicons-share"></span>
							<div>
								<strong><?php echo esc_html( number_format_i18n( $shares ) ); ?></strong>
								<span><?php esc_html_e( 'Veces compartido', 'biblioteca-infant' ); ?></span>
							</div>
						</div>
					</div>
					<p class="description" style="margin-top:12px;">
						<?php esc_html_e( 'Estos contadores son de solo lectura y se actualizan automáticamente por AJAX desde el catálogo y la ficha individual.', 'biblioteca-infant' ); ?>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Guarda y sanitiza estrictamente todos los metadatos de la publicación.
	 */
	public function save_metaboxes( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['bep_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bep_meta_nonce'] ) ), 'bep_save_publication_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// 0. Sincroniza Líneas de Acción y estado Próximamente / En proceso.
		$coming_soon = isset( $_POST['bep_coming_soon'] ) ? '1' : '0';
		update_post_meta( $post_id, '_bep_coming_soon', $coming_soon );
		$coming_soon_text = isset( $_POST['bep_coming_soon_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bep_coming_soon_text'] ) ) : '';
		update_post_meta( $post_id, '_bep_coming_soon_text', $coming_soon_text );
		$extra_notice = isset( $_POST['bep_extra_notice'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bep_extra_notice'] ) ) : '';
		update_post_meta( $post_id, '_bep_extra_notice', $extra_notice );

		if ( isset( $_POST['bep_lineas_submitted'] ) ) {
			$selected_lineas = isset( $_POST['bep_lineas_accion'] ) && is_array( $_POST['bep_lineas_accion'] )
				? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['bep_lineas_accion'] ) ) ) )
				: array();
			wp_set_object_terms( $post_id, $selected_lineas, 'bep_linea_accion', false );
		}

		// 1. Archivo descargable principal validado contra lista blanca y directorio uploads.
		$file_id   = isset( $_POST['bep_file_id'] ) ? absint( $_POST['bep_file_id'] ) : 0;
		$file_size = '';
		$file_ext  = '';
		if ( $file_id > 0 ) {
			$check = BEP_Plugin::validate_local_attachment( $file_id, BEP_Plugin::ALLOWED_FILE_EXTENSIONS );
			if ( $check['valid'] ) {
				$bytes     = filesize( $check['path'] );
				$file_size = false !== $bytes ? (string) size_format( $bytes, 1 ) : '';
				$file_ext  = $check['ext'];
			} else {
				$file_id = 0;
			}
		}
		update_post_meta( $post_id, '_bep_file_id', $file_id );
		update_post_meta( $post_id, '_bep_file_size', sanitize_text_field( $file_size ) );
		update_post_meta( $post_id, '_bep_file_ext', sanitize_text_field( $file_ext ) );

		// 1B. Enlace externo de descarga (Google Drive, Dropbox, OneDrive, MEGA, etc.).
		$ext_url  = isset( $_POST['bep_external_file_url'] ) ? esc_url_raw( wp_unslash( $_POST['bep_external_file_url'] ), array( 'http', 'https' ) ) : '';
		$ext_size = isset( $_POST['bep_external_file_size'] ) ? sanitize_text_field( wp_unslash( $_POST['bep_external_file_size'] ) ) : '';
		update_post_meta( $post_id, '_bep_external_file_url', $ext_url );
		update_post_meta( $post_id, '_bep_external_file_size', $ext_size );

		// 2. Archivo de audio validado contra lista blanca.
		$audio_id = isset( $_POST['bep_audio_id'] ) ? absint( $_POST['bep_audio_id'] ) : 0;
		if ( $audio_id > 0 ) {
			$audio_check = BEP_Plugin::validate_local_attachment( $audio_id, BEP_Plugin::ALLOWED_AUDIO_EXTENSIONS );
			if ( ! $audio_check['valid'] ) {
				$audio_id = 0;
			}
		}
		update_post_meta( $post_id, '_bep_audio_id', $audio_id );

		// 3. Tamaño personalizado de portada por publicación.
		$cover_width = isset( $_POST['bep_cover_width'] ) && '' !== $_POST['bep_cover_width']
			? max( 180, min( 760, absint( $_POST['bep_cover_width'] ) ) )
			: 0;
		$cover_height = isset( $_POST['bep_cover_height'] ) && '' !== $_POST['bep_cover_height']
			? max( 0, min( 950, absint( $_POST['bep_cover_height'] ) ) )
			: 0;
		update_post_meta( $post_id, '_bep_cover_width', $cover_width ?: '' );
		update_post_meta( $post_id, '_bep_cover_height', $cover_height ?: '' );

		// 4. Galería de páginas / viñetas (solo IDs de adjuntos de imagen válidos).
		$gallery_raw = isset( $_POST['bep_gallery_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['bep_gallery_ids'] ) ) : '';
		$gallery_ids = array();
		foreach ( array_filter( array_map( 'absint', explode( ',', $gallery_raw ) ) ) as $img_id ) {
			if ( wp_attachment_is_image( $img_id ) ) {
				$gallery_ids[] = $img_id;
			}
		}
		update_post_meta( $post_id, '_bep_gallery_ids', implode( ',', array_unique( $gallery_ids ) ) );

		// 5. Subtítulo y Ficha bibliográfica completa.
		$text_fields = array(
			'bep_subtitle'         => '_bep_subtitle',
			'bep_author'           => '_bep_author',
			'bep_coauthor'         => '_bep_coauthor',
			'bep_publisher'        => '_bep_publisher',
			'bep_pages_duration'   => '_bep_pages_duration',
			'bep_country'          => '_bep_country',
			'bep_language'         => '_bep_language',
			'bep_dimensions'       => '_bep_dimensions',
			'bep_physical_weight'  => '_bep_physical_weight',
			'bep_edition'          => '_bep_edition',
			'bep_design'           => '_bep_design',
			'bep_illustration'     => '_bep_illustration',
			'bep_printing'             => '_bep_printing',
			'bep_isbn'                 => '_bep_isbn',
			'bep_text_review'          => '_bep_text_review',
			'bep_executive_direction'  => '_bep_executive_direction',
			'bep_edition_care'         => '_bep_edition_care',
			'bep_with_support'         => '_bep_with_support',
			'bep_with_sponsorship'     => '_bep_with_sponsorship',
			'bep_project'              => '_bep_project',
			'bep_project_coordination' => '_bep_project_coordination',
			'bep_research_coordinator' => '_bep_research_coordinator',
			'bep_research_team'        => '_bep_research_team',
			'bep_collaborators_team'   => '_bep_collaborators_team',
			'bep_elaboration'          => '_bep_elaboration',
			'bep_presentations'        => '_bep_presentations',
			'bep_life_stories'         => '_bep_life_stories',
			'bep_photographs'          => '_bep_photographs',
			'bep_transcription'        => '_bep_transcription',
			'bep_currency'             => '_bep_currency',
			'bep_buy_text'         => '_bep_buy_text',
			'bep_whatsapp_phone'   => '_bep_whatsapp_phone',
			'bep_whatsapp_message' => '_bep_whatsapp_message',
		);

		foreach ( $text_fields as $input_key => $meta_key ) {
			$val = isset( $_POST[ $input_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $input_key ] ) ) : '';
			if ( '_bep_author' === $meta_key && '' === trim( $val ) ) {
				$val = 'INFANT';
			}
			update_post_meta( $post_id, $meta_key, $val );
		}

		$year = isset( $_POST['bep_year'] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['bep_year'] ) ) ) : '';
		update_post_meta( $post_id, '_bep_year', substr( $year, 0, 4 ) );

		$allowed_versions = array( 'Virtual', 'Física', 'Física y Virtual' );
		$version          = isset( $_POST['bep_version'] ) ? sanitize_text_field( wp_unslash( $_POST['bep_version'] ) ) : 'Virtual';
		if ( ! in_array( $version, $allowed_versions, true ) ) {
			$version = 'Virtual';
		}
		update_post_meta( $post_id, '_bep_version', $version );

		// 6. Campos personalizados adicionales de la Ficha Bibliográfica.
		$custom_fields = array();
		if ( isset( $_POST['bep_custom_biblio_label'], $_POST['bep_custom_biblio_value'] ) && is_array( $_POST['bep_custom_biblio_label'] ) && is_array( $_POST['bep_custom_biblio_value'] ) ) {
			$labels = wp_unslash( $_POST['bep_custom_biblio_label'] );
			$values = wp_unslash( $_POST['bep_custom_biblio_value'] );
			$count  = min( count( $labels ), count( $values ), 30 );
			for ( $i = 0; $i < $count; $i++ ) {
				$lbl = sanitize_text_field( (string) $labels[ $i ] );
				$val = sanitize_text_field( (string) $values[ $i ] );
				if ( '' !== $lbl && '' !== $val ) {
					$custom_fields[] = array(
						'label' => $lbl,
						'value' => $val,
					);
				}
			}
		}
		update_post_meta( $post_id, '_bep_custom_biblio_fields', $custom_fields );

		// 7. Modalidad y contraseña cifrada con wp_hash_password().
		$modality = isset( $_POST['bep_modality'] ) ? sanitize_key( wp_unslash( $_POST['bep_modality'] ) ) : 'free';
		if ( ! in_array( $modality, array( 'free', 'paid' ), true ) ) {
			$modality = 'free';
		}
		update_post_meta( $post_id, '_bep_modality', $modality );

		$password_protected = isset( $_POST['bep_password_protected'] ) ? '1' : '0';
		update_post_meta( $post_id, '_bep_password_protected', $password_protected );

		$raw_password = isset( $_POST['bep_download_password'] ) ? sanitize_text_field( wp_unslash( $_POST['bep_download_password'] ) ) : '';
		if ( '' !== $raw_password ) {
			update_post_meta( $post_id, '_bep_download_password_hash', wp_hash_password( $raw_password ) );
			delete_post_meta( $post_id, '_bep_download_password' );
		} elseif ( '0' === $password_protected ) {
			delete_post_meta( $post_id, '_bep_download_password_hash' );
			delete_post_meta( $post_id, '_bep_download_password' );
		}

		// 8. Precios y ordenamiento numérico efectivo.
		$price_regular = isset( $_POST['bep_price_regular'] ) && '' !== $_POST['bep_price_regular']
			? max( 0.0, (float) sanitize_text_field( wp_unslash( $_POST['bep_price_regular'] ) ) )
			: 0.0;
		$price_sale    = isset( $_POST['bep_price_sale'] ) && '' !== $_POST['bep_price_sale']
			? max( 0.0, (float) sanitize_text_field( wp_unslash( $_POST['bep_price_sale'] ) ) )
			: 0.0;

		update_post_meta( $post_id, '_bep_price_regular', $price_regular > 0 ? number_format( $price_regular, 2, '.', '' ) : '' );
		update_post_meta( $post_id, '_bep_price_sale', $price_sale > 0 ? number_format( $price_sale, 2, '.', '' ) : '' );

		$effective_price = 0.0;
		if ( 'paid' === $modality ) {
			$effective_price = ( $price_sale > 0 && $price_sale < $price_regular ) ? $price_sale : $price_regular;
		}
		update_post_meta( $post_id, '_bep_price_effective', number_format( $effective_price, 2, '.', '' ) );

		$buy_type = isset( $_POST['bep_buy_type'] ) ? sanitize_key( wp_unslash( $_POST['bep_buy_type'] ) ) : 'whatsapp';
		if ( ! in_array( $buy_type, array( 'url', 'whatsapp', 'woocommerce' ), true ) ) {
			$buy_type = 'whatsapp';
		}
		update_post_meta( $post_id, '_bep_buy_type', $buy_type );

		if ( isset( $_POST['bep_preview_pages'] ) && '' !== trim( (string) wp_unslash( $_POST['bep_preview_pages'] ) ) ) {
			$preview_pages_val = max( 0, min( 50, absint( wp_unslash( $_POST['bep_preview_pages'] ) ) ) );
			update_post_meta( $post_id, '_bep_preview_pages', (string) $preview_pages_val );
		} else {
			delete_post_meta( $post_id, '_bep_preview_pages' );
		}

		if ( isset( $_POST['bep_stock'] ) && '' !== trim( (string) wp_unslash( $_POST['bep_stock'] ) ) ) {
			update_post_meta( $post_id, '_bep_stock', (string) absint( wp_unslash( $_POST['bep_stock'] ) ) );
		} else {
			delete_post_meta( $post_id, '_bep_stock' );
		}

		$buy_url = isset( $_POST['bep_buy_url'] ) ? esc_url_raw( wp_unslash( $_POST['bep_buy_url'] ), array( 'http', 'https' ) ) : '';
		update_post_meta( $post_id, '_bep_buy_url', $buy_url );

		$wc_product_id = isset( $_POST['bep_wc_product_id'] ) ? absint( $_POST['bep_wc_product_id'] ) : 0;
		update_post_meta( $post_id, '_bep_wc_product_id', $wc_product_id );

		if ( '' === get_post_meta( $post_id, '_bep_downloads', true ) ) {
			update_post_meta( $post_id, '_bep_downloads', 0 );
		}
		if ( '' === get_post_meta( $post_id, '_bep_views', true ) ) {
			update_post_meta( $post_id, '_bep_views', 0 );
		}
		if ( '' === get_post_meta( $post_id, '_bep_buy_clicks', true ) ) {
			update_post_meta( $post_id, '_bep_buy_clicks', 0 );
		}
		if ( '' === get_post_meta( $post_id, '_bep_shares', true ) ) {
			update_post_meta( $post_id, '_bep_shares', 0 );
		}
	}
}

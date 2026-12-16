<?php
/**
 * Plantilla de página individual para Publicaciones (Biblioteca INFANT).
 *
 * @package BibliotecaINFANT
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$post_id    = get_the_ID();
	$data       = BEP_Plugin::get_publication_data( $post_id );
	$settings   = BEP_Plugin::get_settings();
	$borderless = ! empty( $settings['cover_borderless'] );
	$show_icons = ! empty( $settings['show_btn_icons'] );

	$catalog_url = (string) ( $settings['catalog_url'] ?? '' );
	if ( '' === $catalog_url ) {
		$archive_link = get_post_type_archive_link( 'bep_publicacion' );
		$catalog_url  = is_string( $archive_link ) && '' !== $archive_link ? $archive_link : home_url( '/' );
	}
	$back_btn_text   = (string) ( $settings['back_btn_text'] ?: __( 'Volver a las publicaciones', 'biblioteca-infant' ) );
	$biblio_btn_text = (string) ( $settings['biblio_btn_label'] ?: __( 'Ficha Bibliográfica', 'biblioteca-infant' ) );
	$dl_btn_text     = (string) ( $settings['btn_download_text'] ?: __( 'Descargar', 'biblioteca-infant' ) );
	$read_btn_text   = (string) ( $settings['btn_read_text'] ?: __( 'Leer en línea', 'biblioteca-infant' ) );

	$share_url   = rawurlencode( (string) $data['permalink'] );
	$share_title = rawurlencode( (string) $data['title'] );

	$single_w = $data['cover_custom_width'] > 0 ? $data['cover_custom_width'] : absint( $settings['cover_single_width'] );
	$single_h = $data['cover_custom_height'] > 0 ? $data['cover_custom_height'] : absint( $settings['cover_single_height'] );

	$hero_style = sprintf(
		'--bep-single-cover-w:%dpx;--bep-single-cover-h:%s;',
		max( 200, $single_w ),
		$single_h > 0 ? $single_h . 'px' : 'auto'
	);

	// Peso automático desde el archivo local y/o enlace externo ("Sin datos" si no existe ninguno).
	$resolved_weight = (string) ( $data['resolved_weight'] ?? __( 'Sin datos', 'biblioteca-infant' ) );

	// Ficha bibliográfica completa respetando el orden configurable desde el administrador.
	$tipos_str   = implode( ', ', wp_list_pluck( $data['tipos'], 'name' ) );
	$biblio_pool = array(
		'author'               => $data['author'],
		'coauthor'             => $data['coauthor'],
		'tipo'                 => $tipos_str,
		'publisher'            => $data['publisher'],
		'year'                 => ! empty( $settings['show_year'] ) ? $data['year'] : '',
		'pages_duration'       => $data['pages_duration'],
		'country'              => $data['country'],
		'language'             => $data['language'],
		'dimensions'           => $data['dimensions'],
		'weight'               => $resolved_weight,
		'edition'              => $data['edition'],
		'edition_care'         => $data['edition_care'] ?? '',
		'text_review'          => $data['text_review'] ?? '',
		'executive_direction'  => $data['executive_direction'] ?? '',
		'design'               => $data['design'],
		'illustration'         => $data['illustration'],
		'photographs'          => $data['photographs'] ?? '',
		'elaboration'          => $data['elaboration'] ?? '',
		'presentations'        => $data['presentations'] ?? '',
		'life_stories'         => $data['life_stories'] ?? '',
		'transcription'        => $data['transcription'] ?? '',
		'project'              => $data['project'] ?? '',
		'project_coordination' => $data['project_coordination'] ?? '',
		'research_coordinator' => $data['research_coordinator'] ?? '',
		'research_team'        => $data['research_team'] ?? '',
		'collaborators_team'   => $data['collaborators_team'] ?? '',
		'with_support'         => $data['with_support'] ?? '',
		'with_sponsorship'     => $data['with_sponsorship'] ?? '',
		'version'              => $data['version'],
		'printing'             => $data['printing'],
		'isbn'                 => $data['isbn'],
	);

	$biblio_labels = BEP_Settings::get_biblio_field_labels();
	$saved_order   = array_values( array_intersect( array_map( 'trim', explode( ',', (string) $settings['biblio_order'] ) ), array_keys( $biblio_labels ) ) );
	foreach ( array_keys( $biblio_labels ) as $k ) {
		if ( ! in_array( $k, $saved_order, true ) ) {
			$saved_order[] = $k;
		}
	}

	$biblio_items = array();
	foreach ( $saved_order as $field_key ) {
		$val = (string) ( $biblio_pool[ $field_key ] ?? '' );
		if ( '' !== trim( $val ) ) {
			$biblio_items[] = array(
				'key'   => $field_key,
				'label' => $biblio_labels[ $field_key ],
				'value' => $val,
			);
		}
	}

	// Añade campos personalizados extra definidos por el editor en la Ficha Bibliográfica.
	if ( ! empty( $data['custom_biblio'] ) && is_array( $data['custom_biblio'] ) ) {
		foreach ( $data['custom_biblio'] as $custom_row ) {
			$c_label = trim( (string) ( $custom_row['label'] ?? '' ) );
			$c_val   = trim( (string) ( $custom_row['value'] ?? '' ) );
			if ( '' !== $c_label && '' !== $c_val ) {
				$biblio_items[] = array(
					'key'   => 'custom',
					'label' => $c_label,
					'value' => $c_val,
				);
			}
		}
	}

	// Campos de personas/equipos donde comas cortas se muestran como lista vertical (evita romper textos largos con comas).
	$biblio_name_fields = array(
		'author',
		'coauthor',
		'design',
		'illustration',
		'photographs',
		'text_review',
		'executive_direction',
		'edition_care',
		'elaboration',
		'presentations',
		'life_stories',
		'transcription',
		'research_coordinator',
		'research_team',
		'collaborators_team',
		'project_coordination',
		'with_support',
		'with_sponsorship',
	);

	// Consulta de publicaciones relacionadas.
	$related_tax_query = array( 'relation' => 'OR' );
	if ( ! empty( $data['colecciones'] ) ) {
		$related_tax_query[] = array(
			'taxonomy' => 'bep_coleccion',
			'field'    => 'term_id',
			'terms'    => wp_list_pluck( $data['colecciones'], 'term_id' ),
		);
	}
	if ( ! empty( $data['tipos'] ) ) {
		$related_tax_query[] = array(
			'taxonomy' => 'bep_tipo',
			'field'    => 'term_id',
			'terms'    => wp_list_pluck( $data['tipos'], 'term_id' ),
		);
	}

	$related_count = max( 2, min( 4, absint( $settings['related_count'] ?? 3 ) ) );
	$related_args  = array(
		'post_type'      => 'bep_publicacion',
		'post_status'    => 'publish',
		'posts_per_page' => $related_count,
		'post__not_in'   => array( $post_id ),
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( count( $related_tax_query ) > 1 ) {
		$related_args['tax_query'] = $related_tax_query;
	}
	$related_query = new WP_Query( $related_args );
	?>

	<main class="bep-single-wrapper <?php echo $borderless ? 'bep-is-borderless' : ''; ?>" data-bep-single-id="<?php echo esc_attr( (string) $post_id ); ?>">
		<div class="bep-container">
			<!-- Enlace superior para volver a las publicaciones (sin breadcrumb) -->
			<div class="bep-top-back-bar">
				<a href="<?php echo esc_url( $catalog_url ); ?>" class="bep-top-back-link">
					<?php echo BEP_Plugin::render_icon( (string) $settings['icon_back'], 'bep-top-back-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $back_btn_text ); ?></span>
				</a>
			</div>

			<!-- Bloque Hero Editorial -->
			<section class="bep-single-hero" style="<?php echo esc_attr( $hero_style ); ?>">
				<div class="bep-single-cover-col">
					<div class="bep-single-cover-frame <?php echo $borderless ? 'bep-single-cover-frame--borderless' : ''; ?>">
						<?php if ( '' !== $data['cover_url'] ) : ?>
							<img src="<?php echo esc_url( $data['cover_url'] ); ?>"
								alt="<?php echo esc_attr( $data['title'] ); ?>"
								class="bep-single-cover-img bep-lightbox-trigger"
								data-bep-lightbox="<?php echo esc_url( $data['cover_url'] ); ?>"
								title="<?php esc_attr_e( 'Clic para ampliar portada', 'biblioteca-infant' ); ?>">
						<?php else : ?>
							<div class="bep-cover-placeholder bep-cover-placeholder--lg">
								<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $settings['show_badges'] ) && ! empty( $settings['show_year'] ) && '' !== $data['year'] ) : ?>
							<div class="bep-badges-left">
								<span class="bep-badge bep-badge--year"><?php echo esc_html( $data['year'] ); ?></span>
							</div>
						<?php endif; ?>
					</div>

					<!-- Ubicación estratégica de Ficha Bibliográfica: centrada debajo de la portada -->
					<?php if ( ! empty( $biblio_items ) ) : ?>
						<div class="bep-cover-biblio-slot">
							<button type="button" class="bep-biblio-trigger-btn" data-bep-open-biblio>
								<?php echo BEP_Plugin::render_icon( (string) $settings['icon_biblio'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php echo esc_html( $biblio_btn_text ); ?>
							</button>
						</div>
					<?php endif; ?>
				</div>

				<div class="bep-single-info-col">
					<?php
					$has_base_tags  = ! empty( $data['tipos'] ) || ! empty( $data['colecciones'] ) || '' !== $data['version'];
					$has_linea_tags = ! empty( $data['lineas_accion'] );
					?>
					<div class="bep-single-tags">
						<?php foreach ( $data['tipos'] as $t ) : ?>
							<span class="bep-pill-type"><?php echo esc_html( $t->name ); ?></span>
						<?php endforeach; ?>
						<?php foreach ( $data['colecciones'] as $c ) : ?>
							<span class="bep-pill-collection"><?php echo esc_html( $c->name ); ?></span>
						<?php endforeach; ?>
						<?php if ( '' !== $data['version'] ) : ?>
							<span class="bep-pill-version"><?php echo esc_html( $data['version'] ); ?></span>
						<?php endif; ?>
						<?php if ( $has_base_tags && $has_linea_tags ) : ?>
							<span class="bep-tags-sep" aria-hidden="true">|</span>
						<?php endif; ?>
						<?php foreach ( $data['lineas_accion'] as $la ) : ?>
							<span class="bep-pill-linea"><?php echo esc_html( $la->name ); ?></span>
						<?php endforeach; ?>
					</div>

					<h1 class="bep-single-title"><?php echo esc_html( $data['title'] ); ?></h1>

					<?php if ( '' !== $data['subtitle'] ) : ?>
						<p class="bep-single-subtitle"><?php echo esc_html( $data['subtitle'] ); ?></p>
					<?php endif; ?>

					<!-- Contenido de la publicación (sin encabezado "Descripción") -->
					<div class="bep-single-synopsis">
						<div class="bep-prose">
							<?php the_content(); ?>
						</div>
					</div>

					<?php if ( '' !== (string) ( $data['extra_notice'] ?? '' ) ) : ?>
						<div class="bep-extra-notice">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
							<p><?php echo nl2br( esc_html( (string) $data['extra_notice'] ) ); ?></p>
						</div>
					<?php endif; ?>

					<!-- Separador sutil entre descripción y botones alineados -->
					<div class="bep-single-actions-clean bep-desc-divider">
						<?php if ( ! empty( $data['coming_soon'] ) && ! empty( $settings['enable_coming_soon_notice'] ) ) : ?>
							<div class="bep-coming-soon-notice" role="alert">
								<div class="bep-coming-soon-icon" aria-hidden="true">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
								</div>
								<div class="bep-coming-soon-content">
									<strong class="bep-coming-soon-badge"><?php esc_html_e( 'ADVERTENCIA — PRÓXIMAMENTE', 'biblioteca-infant' ); ?></strong>
									<p><?php echo esc_html( (string) $data['coming_soon_text'] ); ?></p>
								</div>
							</div>
							<div class="bep-action-row" style="margin-top:14px;">
								<div class="bep-single-stats-inline">
									<span class="bep-single-stat-pill" title="<?php esc_attr_e( 'Vistas / Lecturas', 'biblioteca-infant' ); ?>">
										<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
										<strong><?php echo esc_html( number_format_i18n( $data['views'] ) ); ?></strong>
									</span>
								</div>
								<button type="button"
									class="bep-share-icon-btn bep-share-icon-btn--lg"
									data-bep-share-trigger
									data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
									data-share-title="<?php echo esc_attr( $data['title'] ); ?>"
									data-share-url="<?php echo esc_url( $data['permalink'] ); ?>"
									title="<?php esc_attr_e( 'Compartir publicación', 'biblioteca-infant' ); ?>"
									aria-label="<?php esc_attr_e( 'Compartir publicación', 'biblioteca-infant' ); ?>">
									<?php echo BEP_Plugin::render_icon( 'share-2', 'bep-share-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span class="bep-share-label"><?php esc_html_e( 'Compartir', 'biblioteca-infant' ); ?></span>
									<span class="bep-share-count" data-bep-share-count="<?php echo esc_attr( (string) $post_id ); ?>"><?php echo esc_html( number_format_i18n( $data['shares'] ) ); ?></span>
								</button>
							</div>
						<?php elseif ( 'paid' === $data['modality'] ) : ?>
							<div class="bep-price-stock-row" style="margin-bottom:16px;">
								<div class="bep-price-block bep-price-block--lg">
									<?php if ( $data['discount_percent'] > 0 ) : ?>
										<span class="bep-price-old"><?php echo esc_html( $data['price_regular_fmt'] ); ?></span>
									<?php endif; ?>
									<span class="bep-price-current"><?php echo esc_html( $data['effective_price_fmt'] ?: __( 'Consultar precio', 'biblioteca-infant' ) ); ?></span>
									<?php if ( $data['discount_percent'] > 0 ) : ?>
										<span class="bep-price-save">-<?php echo esc_html( (string) $data['discount_percent'] ); ?>% OFF</span>
									<?php endif; ?>
								</div>
								<?php if ( ! empty( $data['has_stock_control'] ) ) : ?>
									<?php if ( ! empty( $data['is_out_of_stock'] ) ) : ?>
										<span class="bep-stock-badge bep-stock-badge--out bep-stock-badge--lg"><?php esc_html_e( 'AGOTADO', 'biblioteca-infant' ); ?></span>
									<?php else : ?>
										<span class="bep-stock-badge bep-stock-badge--in bep-stock-badge--lg">
											<?php
											echo esc_html(
												sprintf(
													_n( 'Stock disponible: %d ejemplar', 'Stock disponible: %d ejemplares', (int) $data['stock'], 'biblioteca-infant' ),
													(int) $data['stock']
												)
											);
											?>
										</span>
									<?php endif; ?>
								<?php endif; ?>
							</div>

							<div class="bep-action-row">
								<?php if ( ! empty( $data['is_out_of_stock'] ) ) : ?>
									<span class="bep-btn bep-btn--disabled bep-btn--download-hero" aria-disabled="true">
										<?php esc_html_e( 'Ejemplar agotado', 'biblioteca-infant' ); ?>
									</span>
								<?php elseif ( '' !== $data['buy_url'] ) : ?>
									<a href="<?php echo esc_url( $data['buy_url'] ); ?>"
										target="_blank"
										rel="noopener noreferrer"
										class="bep-btn bep-btn--primary bep-btn--buy bep-btn--download-hero bep-track-buy"
										data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
										<?php echo BEP_Plugin::render_icon( (string) $settings['icon_buy'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php echo esc_html( $data['buy_text'] ); ?>
									</a>
								<?php endif; ?>

								<?php if ( $data['preview_max_pages'] > 0 && ( $data['has_gallery'] || '' !== $data['pdf_view_url'] ) ) : ?>
									<a href="#bep-single-reader" class="bep-btn bep-btn--outline bep-btn--lg">
										<?php echo BEP_Plugin::render_icon( (string) $settings['icon_read'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php
										echo esc_html(
											sprintf(
												_n( 'Ver muestra (%d pág.)', 'Ver muestra (%d págs.)', (int) $data['preview_max_pages'], 'biblioteca-infant' ),
												(int) $data['preview_max_pages']
											)
										);
										?>
									</a>
								<?php endif; ?>

								<div class="bep-single-stats-inline">
									<span class="bep-single-stat-pill" title="<?php esc_attr_e( 'Vistas / Lecturas', 'biblioteca-infant' ); ?>">
										<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
										<strong><?php echo esc_html( number_format_i18n( $data['views'] ) ); ?></strong>
									</span>
									<span class="bep-single-stat-pill" title="<?php esc_attr_e( 'Solicitudes / Compras', 'biblioteca-infant' ); ?>">
										<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" fill="none" stroke="currentColor" stroke-width="2"/></svg>
										<strong><?php echo esc_html( number_format_i18n( $data['buy_clicks'] ) ); ?></strong>
									</span>
								</div>

								<button type="button"
									class="bep-share-icon-btn bep-share-icon-btn--lg"
									data-bep-share-trigger
									data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
									data-share-title="<?php echo esc_attr( $data['title'] ); ?>"
									data-share-url="<?php echo esc_url( $data['permalink'] ); ?>"
									title="<?php esc_attr_e( 'Compartir publicación', 'biblioteca-infant' ); ?>"
									aria-label="<?php esc_attr_e( 'Compartir publicación', 'biblioteca-infant' ); ?>">
									<?php echo BEP_Plugin::render_icon( 'share-2', 'bep-share-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span class="bep-share-label"><?php esc_html_e( 'Compartir', 'biblioteca-infant' ); ?></span>
									<span class="bep-share-count" data-bep-share-count="<?php echo esc_attr( (string) $post_id ); ?>"><?php echo esc_html( number_format_i18n( $data['shares'] ) ); ?></span>
								</button>
							</div>

							<?php
							if ( ! empty( $settings['show_payment_methods'] ) && '' !== trim( (string) ( $settings['payment_methods_icons'] ?? '' ) ) ) :
								$pm_ids = array_values(
									array_filter(
										array_map( 'absint', explode( ',', (string) $settings['payment_methods_icons'] ) )
									)
								);
								if ( ! empty( $pm_ids ) ) :
									?>
									<div class="bep-payment-methods">
										<?php if ( '' !== trim( (string) ( $settings['payment_methods_title'] ?? '' ) ) ) : ?>
											<span class="bep-payment-methods-title"><?php echo esc_html( (string) $settings['payment_methods_title'] ); ?></span>
										<?php endif; ?>
										<div class="bep-payment-methods-list">
											<?php foreach ( $pm_ids as $pm_id ) : ?>
												<?php
												$pm_url = wp_get_attachment_image_url( $pm_id, 'medium' );
												$pm_alt = (string) get_post_meta( $pm_id, '_wp_attachment_image_alt', true );
												if ( '' === $pm_alt ) {
													$pm_alt = (string) get_the_title( $pm_id );
												}
												?>
												<?php if ( $pm_url ) : ?>
													<span class="bep-payment-method-badge" title="<?php echo esc_attr( $pm_alt ); ?>">
														<img src="<?php echo esc_url( $pm_url ); ?>" alt="<?php echo esc_attr( $pm_alt ); ?>" loading="lazy">
													</span>
												<?php endif; ?>
											<?php endforeach; ?>
										</div>
									</div>
									<?php
								endif;
							endif;
							?>

							<?php if ( ! empty( $settings['show_nonprofit_notice'] ) && '' !== trim( (string) $settings['nonprofit_notice_text'] ) ) : ?>
								<div class="bep-nonprofit-notice">
									<?php echo BEP_Plugin::render_icon( (string) ( $settings['nonprofit_notice_icon'] ?? 'heart-handshake' ), 'bep-nonprofit-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<p><?php echo esc_html( (string) $settings['nonprofit_notice_text'] ); ?></p>
								</div>
							<?php endif; ?>
						<?php else : ?>
							<?php if ( ! empty( $settings['show_badges'] ) ) : ?>
								<div class="bep-free-price-slot">
									<span class="bep-badge bep-badge--free bep-badge--free-hero"><?php esc_html_e( 'Gratis', 'biblioteca-infant' ); ?></span>
								</div>
							<?php endif; ?>
							<?php if ( $data['password_protected'] ) : ?>
								<div class="bep-password-box" data-bep-password-box data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
									<p class="bep-password-notice">
										<?php echo BEP_Plugin::render_icon( 'lock', 'bep-inline-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php esc_html_e( 'Esta publicación gratuita está protegida con contraseña. Ingrésala para desbloquear la descarga y el audio.', 'biblioteca-infant' ); ?>
									</p>
									<form class="bep-password-form" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
										<input type="password" name="password" class="bep-input" placeholder="<?php esc_attr_e( 'Ingresa la contraseña...', 'biblioteca-infant' ); ?>" required>
										<button type="submit" class="bep-btn bep-btn--primary">
											<?php echo BEP_Plugin::render_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<?php esc_html_e( 'Desbloquear', 'biblioteca-infant' ); ?>
										</button>
									</form>
									<div class="bep-password-feedback" aria-live="polite"></div>
									<div class="bep-unlocked-actions" style="display:none;"></div>
								</div>
							<?php else : ?>
								<div class="bep-action-row">
									<?php
									$has_alt_download = ( '' !== (string) ( $data['alt_download_url'] ?? '' ) );
									?>
									<?php if ( $data['has_file'] && '' !== $data['download_url'] ) : ?>
										<?php if ( $has_alt_download ) : ?>
											<button type="button" class="bep-btn bep-btn--primary bep-btn--download-hero" data-bep-open-dl-modal>
												<?php echo BEP_Plugin::render_icon( (string) $settings['icon_download'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<?php echo esc_html( $dl_btn_text ); ?>
												<?php if ( ! empty( $settings['show_file_size'] ) && '' !== $data['file_size'] ) : ?>
													<small>(<?php echo esc_html( $data['file_size'] ); ?>)</small>
												<?php endif; ?>
											</button>
										<?php else : ?>
											<a href="<?php echo esc_url( $data['download_url'] ); ?>"
												<?php echo ! empty( $data['is_external_file'] ) ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
												class="bep-btn bep-btn--primary bep-btn--download-hero">
												<?php echo BEP_Plugin::render_icon( (string) $settings['icon_download'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<?php echo esc_html( $dl_btn_text ); ?>
												<?php if ( ! empty( $settings['show_file_size'] ) && '' !== $data['file_size'] ) : ?>
													<small>(<?php echo esc_html( $data['file_size'] ); ?>)</small>
												<?php endif; ?>
											</a>
										<?php endif; ?>
									<?php endif; ?>

									<?php if ( $data['has_gallery'] || '' !== $data['pdf_view_url'] || '' !== (string) ( $data['external_embed_url'] ?? '' ) ) : ?>
										<a href="#bep-single-reader" class="bep-btn bep-btn--outline bep-btn--lg">
											<?php echo BEP_Plugin::render_icon( (string) $settings['icon_read'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<?php echo esc_html( $read_btn_text ); ?>
										</a>
									<?php endif; ?>

									<div class="bep-single-stats-inline">
										<span class="bep-single-stat-pill" title="<?php esc_attr_e( 'Vistas / Lecturas', 'biblioteca-infant' ); ?>">
											<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
											<strong><?php echo esc_html( number_format_i18n( $data['views'] ) ); ?></strong>
										</span>
										<?php if ( ! empty( $settings['show_downloads'] ) ) : ?>
											<span class="bep-single-stat-pill" title="<?php esc_attr_e( 'Descargas', 'biblioteca-infant' ); ?>">
												<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
												<strong><?php echo esc_html( number_format_i18n( $data['downloads'] ) ); ?></strong>
											</span>
										<?php endif; ?>
									</div>

									<button type="button"
										class="bep-share-icon-btn bep-share-icon-btn--lg"
										data-bep-share-trigger
										data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
										data-share-title="<?php echo esc_attr( $data['title'] ); ?>"
										data-share-url="<?php echo esc_url( $data['permalink'] ); ?>"
										title="<?php esc_attr_e( 'Compartir publicación', 'biblioteca-infant' ); ?>"
										aria-label="<?php esc_attr_e( 'Compartir publicación', 'biblioteca-infant' ); ?>">
										<?php echo BEP_Plugin::render_icon( 'share-2', 'bep-share-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span class="bep-share-label"><?php esc_html_e( 'Compartir', 'biblioteca-infant' ); ?></span>
										<span class="bep-share-count" data-bep-share-count="<?php echo esc_attr( (string) $post_id ); ?>"><?php echo esc_html( number_format_i18n( $data['shares'] ) ); ?></span>
									</button>
								</div>
								<?php if ( ! empty( $data['is_heavy_file'] ) ) : ?>
									<div class="bep-heavy-file-warning">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
										<span><?php esc_html_e( 'Si tarda un poco en cargar, ¡no te preocupes! El archivo es algo pesado, dale unos segundos.', 'biblioteca-infant' ); ?></span>
									</div>
								<?php endif; ?>
							<?php endif; ?>
						<?php endif; ?>
					</div>

					<!-- Modal Pop-up de Opciones de Descarga (Principal + Enlace externo con pesos) -->
					<?php if ( 'free' === $data['modality'] && ! $data['password_protected'] && $data['has_file'] && '' !== $data['download_url'] && '' !== (string) ( $data['alt_download_url'] ?? '' ) ) : ?>
						<?php
						$main_dl_size = '' !== trim( (string) ( $data['local_file_size'] ?? '' ) ) ? (string) $data['local_file_size'] : ( (string) $data['file_size'] ?: __( 'Sin datos', 'biblioteca-infant' ) );
						$ext_dl_size  = '' !== trim( (string) ( $data['external_file_size'] ?? '' ) ) ? (string) $data['external_file_size'] : __( 'Sin datos', 'biblioteca-infant' );
						?>
						<div id="bep-download-modal" class="bep-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="bep-dl-modal-title">
							<div class="bep-modal-backdrop" data-bep-dl-close></div>
							<div class="bep-modal-dialog bep-modal-dialog--dl">
								<button type="button" class="bep-modal-close" data-bep-dl-close aria-label="<?php esc_attr_e( 'Cerrar opciones de descarga', 'biblioteca-infant' ); ?>">&times;</button>
								<div class="bep-modal-body bep-dl-modal-body">
									<h2 id="bep-dl-modal-title" class="bep-biblio-modal-heading"><?php esc_html_e( 'Elige una opción de descarga', 'biblioteca-infant' ); ?></h2>
									<p class="bep-dl-modal-subtitle"><?php echo esc_html( $data['title'] ); ?></p>
									<div class="bep-dl-options-list">
										<a href="<?php echo esc_url( $data['download_url'] ); ?>" class="bep-dl-option-card bep-dl-option-card--primary">
											<div class="bep-dl-option-icon">
												<?php echo BEP_Plugin::render_icon( (string) $settings['icon_download'], 'bep-dl-opt-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</div>
											<div class="bep-dl-option-info">
												<strong><?php esc_html_e( 'Descarga directa (Servidor principal)', 'biblioteca-infant' ); ?></strong>
												<span><?php echo esc_html( sprintf( __( 'Peso del archivo: %s', 'biblioteca-infant' ), $main_dl_size ) ); ?></span>
											</div>
										</a>
										<a href="<?php echo esc_url( (string) $data['alt_download_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="bep-dl-option-card">
											<div class="bep-dl-option-icon">
												<?php echo BEP_Plugin::render_icon( 'external-link', 'bep-dl-opt-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</div>
											<div class="bep-dl-option-info">
												<strong><?php esc_html_e( 'Enlace externo (Descarga alternativa)', 'biblioteca-infant' ); ?></strong>
												<span><?php echo esc_html( sprintf( __( 'Peso del archivo: %s', 'biblioteca-infant' ), $ext_dl_size ) ); ?></span>
											</div>
										</a>
									</div>
								</div>
							</div>
						</div>
					<?php endif; ?>

					<!-- Modal Pop-up de Ficha Bibliográfica (se divide en 2 columnas si tiene más de 7 datos) -->
					<?php if ( ! empty( $biblio_items ) ) : ?>
						<?php
						$total_biblio_rows = count( $biblio_items );
						$is_two_cols       = $total_biblio_rows > 7;
						?>
						<div id="bep-biblio-modal" class="bep-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="bep-biblio-modal-title">
							<div class="bep-modal-backdrop" data-bep-biblio-close></div>
							<div class="bep-modal-dialog <?php echo $is_two_cols ? 'bep-modal-dialog--biblio-wide' : 'bep-modal-dialog--biblio'; ?>">
								<button type="button" class="bep-modal-close" data-bep-biblio-close aria-label="<?php esc_attr_e( 'Cerrar ficha bibliográfica', 'biblioteca-infant' ); ?>">&times;</button>
								<div class="bep-modal-body bep-biblio-modal-body">
									<div class="bep-biblio-modal-header">
										<h2 id="bep-biblio-modal-title" class="bep-biblio-modal-heading"><?php echo esc_html( $biblio_btn_text ); ?></h2>
										<div class="bep-biblio-export-actions"
											data-biblio-title="<?php echo esc_attr( $data['title'] ); ?>"
											data-biblio-subtitle="<?php echo esc_attr( $data['subtitle'] ); ?>"
											data-biblio-json="<?php echo esc_attr( wp_json_encode( $biblio_items ) ); ?>">
											<button type="button" class="bep-btn bep-btn--outline bep-btn--sm" data-bep-export-biblio="excel">
												<?php echo BEP_Plugin::render_icon( 'file-down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<?php esc_html_e( 'Excel', 'biblioteca-infant' ); ?>
											</button>
											<button type="button" class="bep-btn bep-btn--outline bep-btn--sm" data-bep-export-biblio="pdf">
												<?php echo BEP_Plugin::render_icon( 'file-text' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<?php esc_html_e( 'PDF', 'biblioteca-infant' ); ?>
											</button>
										</div>
									</div>
									<ul class="bep-biblio-list <?php echo $is_two_cols ? 'bep-biblio-list--two-cols' : ''; ?>">
										<?php foreach ( $biblio_items as $item ) : ?>
											<?php
											$f_key = (string) $item['key'];
											$label = (string) $item['label'];
											$value = (string) $item['value'];
											$parts = array();

											// Si usa punto y coma (;) o salto de línea, siempre se muestra como lista.
											if ( str_contains( $value, ';' ) || str_contains( $value, "\n" ) ) {
												$parts = array_values( array_filter( array_map( 'trim', preg_split( '/[;\r\n]+/', $value ) ?: array() ), static fn( string $v ): bool => '' !== $v ) );
											} elseif ( in_array( $f_key, $biblio_name_fields, true ) && str_contains( $value, ',' ) ) {
												// En campos de nombres/equipos, solo convierte a lista si cada elemento es corto (<=60 caracteres y sin punto final de oración).
												$candidate = array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), static fn( string $v ): bool => '' !== $v ) );
												$all_short = count( $candidate ) > 1;
												foreach ( $candidate as $cand ) {
													if ( mb_strlen( $cand ) > 60 || str_ends_with( $cand, '.' ) ) {
														$all_short = false;
														break;
													}
												}
												if ( $all_short ) {
													$parts = $candidate;
												}
											}
											?>
											<li class="bep-biblio-list-item">
												<span class="bep-biblio-key"><?php echo esc_html( $label ); ?></span>
												<?php if ( count( $parts ) > 1 ) : ?>
													<ul class="bep-biblio-val-list">
														<?php foreach ( $parts as $part ) : ?>
															<li><?php echo esc_html( $part ); ?></li>
														<?php endforeach; ?>
													</ul>
												<?php else : ?>
													<span class="bep-biblio-val"><?php echo esc_html( $value ); ?></span>
												<?php endif; ?>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</div>
						</div>
					<?php endif; ?>

					<!-- Reproductor de Audio HTML5 Integrado -->
					<?php if ( $data['has_audio'] && '' !== $data['audio_url'] ) : ?>
						<div class="bep-audio-player" data-bep-audio-player data-src="<?php echo esc_url( $data['audio_url'] ); ?>">
							<div class="bep-audio-header">
								<span class="bep-audio-title">
									<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 18v-6a9 9 0 0 1 18 0v6" fill="none" stroke="currentColor" stroke-width="2"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z" fill="none" stroke="currentColor" stroke-width="2"/></svg>
									<?php esc_html_e( 'Audiolibro integrado', 'biblioteca-infant' ); ?>
								</span>
								<div class="bep-audio-speeds" role="group" aria-label="<?php esc_attr_e( 'Velocidad de reproducción', 'biblioteca-infant' ); ?>">
									<button type="button" class="bep-speed-btn is-active" data-speed="1">1x</button>
									<button type="button" class="bep-speed-btn" data-speed="1.25">1.25x</button>
									<button type="button" class="bep-speed-btn" data-speed="1.5">1.5x</button>
									<button type="button" class="bep-speed-btn" data-speed="2">2x</button>
								</div>
							</div>
							<div class="bep-audio-controls">
								<button type="button" class="bep-audio-btn" data-skip="-15" title="-15s">-15s</button>
								<button type="button" class="bep-audio-play" data-toggle-play aria-label="<?php esc_attr_e( 'Reproducir o pausar', 'biblioteca-infant' ); ?>">
									<span class="bep-play-icon">&#9654;</span>
								</button>
								<button type="button" class="bep-audio-btn" data-skip="15" title="+15s">+15s</button>
								<div class="bep-audio-progress-wrap">
									<input type="range" class="bep-audio-range" min="0" max="100" value="0" step="0.1" aria-label="<?php esc_attr_e( 'Progreso del audio', 'biblioteca-infant' ); ?>">
									<div class="bep-audio-times">
										<span class="bep-time-current">00:00</span>
										<span class="bep-time-total">00:00</span>
									</div>
								</div>
							</div>
							<audio preload="metadata" src="<?php echo esc_url( $data['audio_url'] ); ?>"></audio>
						</div>
					<?php elseif ( $data['has_audio'] && $data['password_protected'] ) : ?>
						<div class="bep-audio-unlocked-slot" data-bep-audio-slot></div>
					<?php endif; ?>
				</div>
			</section>

			<!-- Visualización de la publicación (Galería de páginas o PDF.js Local; muestra configurable si es de pago) -->
			<?php if ( empty( $data['coming_soon'] ) || empty( $settings['enable_coming_soon_notice'] ) ) : ?>
			<?php if ( $data['has_gallery'] ) : ?>
				<section id="bep-single-reader" class="bep-reader-section">
					<h2>
						<?php
						echo $data['is_preview_only']
							? esc_html(
								sprintf(
									_n( 'Muestra gratuita (primera %d página)', 'Muestra gratuita (primeras %d páginas)', (int) $data['preview_max_pages'], 'biblioteca-infant' ),
									(int) $data['preview_max_pages']
								)
							)
							: esc_html__( 'Visualización de la publicación', 'biblioteca-infant' );
						?>
					</h2>
					<div class="bep-gallery-reader" data-bep-gallery-reader data-images="<?php echo esc_attr( wp_json_encode( $data['gallery'] ) ); ?>">
						<div class="bep-reader-toolbar">
							<div class="bep-reader-nav">
								<button type="button" class="bep-btn bep-btn--sm bep-btn--outline" data-gallery-prev>&laquo; <?php esc_html_e( 'Anterior', 'biblioteca-infant' ); ?></button>
								<span class="bep-reader-counter" data-gallery-counter>1 / <?php echo esc_html( (string) count( $data['gallery'] ) ); ?></span>
								<button type="button" class="bep-btn bep-btn--sm bep-btn--outline" data-gallery-next><?php esc_html_e( 'Siguiente', 'biblioteca-infant' ); ?> &raquo;</button>
							</div>
							<div class="bep-reader-zoom">
								<button type="button" class="bep-btn bep-btn--sm bep-btn--outline" data-gallery-zoom-out>-</button>
								<button type="button" class="bep-btn bep-btn--sm bep-btn--outline" data-gallery-zoom-reset>100%</button>
								<button type="button" class="bep-btn bep-btn--sm bep-btn--outline" data-gallery-zoom-in>+</button>
							</div>
						</div>
						<div class="bep-reader-stage">
							<img src="<?php echo esc_url( $data['gallery'][0]['full'] ); ?>" alt="<?php echo esc_attr( $data['gallery'][0]['alt'] ?: $data['title'] ); ?>" data-gallery-img>
						</div>
					</div>
				</section>
			<?php elseif ( '' !== $data['pdf_view_url'] ) : ?>
				<section id="bep-single-reader" class="bep-reader-section">
					<h2>
						<?php
						echo $data['is_preview_only']
							? esc_html(
								sprintf(
									_n( 'Muestra gratuita (primera %d página)', 'Muestra gratuita (primeras %d páginas)', (int) $data['preview_max_pages'], 'biblioteca-infant' ),
									(int) $data['preview_max_pages']
								)
							)
							: esc_html__( 'Visualización de la publicación', 'biblioteca-infant' );
						?>
					</h2>
					<?php if ( 'iframe' === (string) $settings['pdf_reader_mode'] && ! $data['is_preview_only'] ) : ?>
						<div class="bep-pdf-frame-wrap">
							<iframe src="<?php echo esc_url( $data['pdf_view_url'] . '#toolbar=1&navpanes=0' ); ?>" title="<?php echo esc_attr( $data['title'] ); ?>" loading="lazy"></iframe>
						</div>
					<?php else : ?>
						<div class="bep-pdfjs-reader <?php echo ( ! empty( $settings['pdf_enable_night'] ) && ! empty( $settings['pdf_night_default'] ) ) ? 'is-night' : ''; ?>"
							data-bep-pdfjs
							data-pdf-url="<?php echo esc_url( $data['pdf_view_url'] ); ?>"
							data-backup-url="<?php echo 'free' === $data['modality'] ? esc_url( (string) ( $data['external_file_url'] ?? '' ) ) : ''; ?>"
							data-backup-embed="<?php echo 'free' === $data['modality'] ? esc_url( (string) ( $data['external_embed_url'] ?? '' ) ) : ''; ?>"
							data-spread="<?php echo ( ! empty( $settings['pdf_enable_spread'] ) && ! empty( $settings['pdf_spread_default'] ) ) ? '1' : '0'; ?>"
							data-max-pages="<?php echo esc_attr( (string) $data['preview_max_pages'] ); ?>"
							data-buy-url="<?php echo esc_url( $data['buy_url'] ); ?>"
							data-buy-text="<?php echo esc_attr( $data['buy_text'] ); ?>">
							<?php if ( $data['is_preview_only'] ) : ?>
								<div class="bep-preview-banner">
									<span>
										<?php
										echo esc_html(
											sprintf(
												_n( 'Vista previa gratuita limitada a la primera %d página.', 'Vista previa gratuita limitada a las primeras %d páginas.', (int) $data['preview_max_pages'], 'biblioteca-infant' ),
												(int) $data['preview_max_pages']
											)
										);
										?>
									</span>
									<?php if ( '' !== $data['buy_url'] ) : ?>
										<a href="<?php echo esc_url( $data['buy_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="bep-btn bep-btn--sm bep-btn--primary bep-track-buy" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
											<?php echo esc_html( $data['buy_text'] ); ?>
										</a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<div class="bep-pdfjs-toolbar">
								<div class="bep-pdfjs-group">
									<button type="button" class="bep-pdfjs-btn" data-pdf-prev title="<?php esc_attr_e( 'Página anterior', 'biblioteca-infant' ); ?>">&laquo;</button>
									<span class="bep-pdfjs-page-info">
										<span class="bep-pdfjs-page-label"><?php esc_html_e( 'Pág.', 'biblioteca-infant' ); ?></span>
										<input type="number" class="bep-pdfjs-page-input" data-pdf-page-input min="1" value="1" aria-label="<?php esc_attr_e( 'Ir a página', 'biblioteca-infant' ); ?>">
										<span class="bep-pdfjs-page-sep">/ <strong data-pdf-total>1</strong></span>
									</span>
									<button type="button" class="bep-pdfjs-btn" data-pdf-next title="<?php esc_attr_e( 'Página siguiente', 'biblioteca-infant' ); ?>">&raquo;</button>
								</div>

								<?php if ( ! empty( $settings['pdf_enable_search'] ) ) : ?>
								<div class="bep-pdfjs-group bep-pdfjs-search-group">
									<input type="search" class="bep-pdfjs-search-input" data-pdf-search-input placeholder="<?php esc_attr_e( 'Buscar en el PDF...', 'biblioteca-infant' ); ?>">
									<button type="button" class="bep-pdfjs-btn" data-pdf-search-btn><?php esc_html_e( 'Buscar', 'biblioteca-infant' ); ?></button>
									<span class="bep-pdfjs-search-status" data-pdf-search-status></span>
								</div>
								<?php endif; ?>

								<div class="bep-pdfjs-group">
									<?php if ( ! empty( $settings['pdf_enable_zoom'] ) ) : ?>
										<button type="button" class="bep-pdfjs-btn" data-pdf-zoom-out title="<?php esc_attr_e( 'Reducir zoom', 'biblioteca-infant' ); ?>">-</button>
										<button type="button" class="bep-pdfjs-btn" data-pdf-zoom-reset title="<?php esc_attr_e( 'Restablecer zoom', 'biblioteca-infant' ); ?>">100%</button>
										<button type="button" class="bep-pdfjs-btn" data-pdf-zoom-in title="<?php esc_attr_e( 'Aumentar zoom', 'biblioteca-infant' ); ?>">+</button>
									<?php endif; ?>
									<?php if ( ! empty( $settings['pdf_enable_spread'] ) ) : ?>
										<button type="button" class="bep-pdfjs-btn <?php echo ! empty( $settings['pdf_spread_default'] ) ? 'is-active' : ''; ?>" data-pdf-spread title="<?php esc_attr_e( 'Modo libro (doble página)', 'biblioteca-infant' ); ?>"><?php esc_html_e( 'Libro', 'biblioteca-infant' ); ?></button>
									<?php endif; ?>
									<?php if ( ! empty( $settings['pdf_enable_night'] ) ) : ?>
										<button type="button" class="bep-pdfjs-btn <?php echo ! empty( $settings['pdf_night_default'] ) ? 'is-active' : ''; ?>" data-pdf-night title="<?php esc_attr_e( 'Modo noche', 'biblioteca-infant' ); ?>"><?php esc_html_e( 'Noche', 'biblioteca-infant' ); ?></button>
									<?php endif; ?>
									<?php if ( ! empty( $settings['pdf_enable_fullscreen'] ) ) : ?>
										<button type="button" class="bep-pdfjs-btn" data-pdf-fullscreen title="<?php esc_attr_e( 'Pantalla completa', 'biblioteca-infant' ); ?>">&#x26F6;</button>
									<?php endif; ?>
								</div>
							</div>

							<div class="bep-pdfjs-stage" data-pdf-stage>
								<div class="bep-pdfjs-status" data-pdf-status><?php esc_html_e( 'Cargando documento PDF...', 'biblioteca-infant' ); ?></div>
								<div class="bep-pdfjs-pages" data-pdf-pages></div>
							</div>
						</div>
					<?php endif; ?>
				</section>
			<?php elseif ( '' !== (string) ( $data['external_embed_url'] ?? '' ) ) : ?>
				<section id="bep-single-reader" class="bep-reader-section">
					<h2><?php esc_html_e( 'Visualización de la publicación', 'biblioteca-infant' ); ?></h2>
					<div class="bep-pdf-frame-wrap">
						<iframe src="<?php echo esc_url( (string) $data['external_embed_url'] ); ?>" title="<?php echo esc_attr( $data['title'] ); ?>" allow="autoplay" loading="lazy"></iframe>
					</div>
				</section>
			<?php endif; ?>
			<?php endif; ?>

			<!-- Cita APA y Compartir al final, después del lector -->
			<section class="bep-single-footer-tools">
				<?php if ( ! empty( $settings['show_apa_citation'] ) ) : ?>
					<div class="bep-cite-wrapper">
						<button type="button" class="bep-btn bep-btn--outline bep-toggle-cite">
							<?php echo BEP_Plugin::render_icon( 'quote' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php esc_html_e( 'Citar esta publicación (APA)', 'biblioteca-infant' ); ?>
						</button>
						<div class="bep-cite-box" style="display:none;">
							<p class="bep-cite-text"><?php echo esc_html( $data['apa_citation'] ); ?></p>
							<button type="button" class="bep-btn bep-btn--sm bep-btn--primary bep-copy-cite" data-cite="<?php echo esc_attr( $data['apa_citation'] ); ?>">
								<?php esc_html_e( 'Copiar cita APA', 'biblioteca-infant' ); ?>
							</button>
						</div>
					</div>
				<?php endif; ?>

				<div class="bep-share-row">
					<span><?php esc_html_e( 'Compartir:', 'biblioteca-infant' ); ?></span>
					<a class="bep-share-btn" data-bep-share-track="<?php echo esc_attr( (string) $post_id ); ?>" href="<?php echo esc_url( 'https://wa.me/?text=' . $share_title . '%20' . $share_url ); ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
					<a class="bep-share-btn" data-bep-share-track="<?php echo esc_attr( (string) $post_id ); ?>" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . $share_url ); ?>" target="_blank" rel="noopener noreferrer">Facebook</a>
					<a class="bep-share-btn" data-bep-share-track="<?php echo esc_attr( (string) $post_id ); ?>" href="<?php echo esc_url( 'https://twitter.com/intent/tweet?text=' . $share_title . '&url=' . $share_url ); ?>" target="_blank" rel="noopener noreferrer">X</a>
					<a class="bep-share-btn" data-bep-share-track="<?php echo esc_attr( (string) $post_id ); ?>" href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $share_url ); ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>
					<button type="button" class="bep-share-btn bep-copy-link" data-bep-share-track="<?php echo esc_attr( (string) $post_id ); ?>" data-url="<?php echo esc_url( $data['permalink'] ); ?>"><?php esc_html_e( 'Copiar enlace', 'biblioteca-infant' ); ?></button>
				</div>
			</section>

			<!-- Botón llamativo y grande al pie para volver a las publicaciones -->
			<div class="bep-back-to-catalog">
				<a href="<?php echo esc_url( $catalog_url ); ?>" class="bep-btn bep-btn--primary bep-btn--back-cta">
					<?php echo BEP_Plugin::render_icon( (string) $settings['icon_back'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo esc_html( $back_btn_text ); ?>
				</a>
			</div>

			<!-- Publicaciones Relacionadas (compactas, solo info relevante, 2, 3 o 4 columnas) -->
			<?php if ( ! empty( $settings['show_related'] ) && $related_query->have_posts() ) : ?>
				<section class="bep-related-section">
					<h2><?php esc_html_e( 'Publicaciones relacionadas', 'biblioteca-infant' ); ?></h2>
					<div class="bep-grid bep-view-grid bep-related-grid" style="--bep-cols: <?php echo esc_attr( (string) $related_count ); ?>;">
						<?php
						$shortcode = BEP_Plugin::instance()->shortcode;
						while ( $related_query->have_posts() ) :
							$related_query->the_post();
							echo $shortcode->render_related_card( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</main>

	<?php
	BEP_Shortcode::render_modal_shell();
endwhile;

get_footer();

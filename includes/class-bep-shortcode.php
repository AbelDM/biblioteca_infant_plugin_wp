<?php
/**
 * Shortcodes [biblioteca_infant] y [biblioteca_editorial], tarjetas y modal.
 *
 * @package BibliotecaINFANT
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renderiza el catálogo editorial interactivo y su modal de lectura/audio.
 */
final class BEP_Shortcode {

	/**
	 * Evita duplicar el contenedor del modal si hay múltiples shortcodes en una misma página.
	 */
	private static bool $modal_rendered = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_shortcode( 'biblioteca_infant', array( $this, 'render_shortcode' ) );
		add_shortcode( 'biblioteca_editorial', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Renderiza el shortcode [biblioteca_infant] / [biblioteca_editorial].
	 *
	 * @param array<string, mixed>|string $atts Atributos del shortcode.
	 */
	public function render_shortcode( array|string $atts = array() ): string {
		$settings   = BEP_Plugin::get_settings();
		$atts = shortcode_atts(
			array(
				'tipo'      => '',
				'coleccion' => '',
				'linea'     => '',
				'modalidad' => '',
				'columnas'  => (string) $settings['default_columns'],
				'limite'    => (string) $settings['default_limit'],
			),
			is_array( $atts ) ? $atts : array(),
			'biblioteca_infant'
		);

		wp_enqueue_style( 'bep-frontend' );
		wp_enqueue_script( 'bep-pdfjs' );
		wp_enqueue_script( 'bep-frontend' );

		$borderless   = ! empty( $settings['cover_borderless'] );
		$default_view = ( 'list' === (string) $settings['default_view'] ) ? 'list' : 'grid';
		$cover_effect = sanitize_key( (string) ( $settings['cover_hover_effect'] ?? '3d' ) );

		$tipo      = sanitize_title( (string) $atts['tipo'] );
		$coleccion = sanitize_title( (string) $atts['coleccion'] );
		$linea     = sanitize_title( (string) $atts['linea'] );
		$modalidad = sanitize_key( (string) $atts['modalidad'] );
		$columnas  = max( 1, min( 6, absint( $atts['columnas'] ) ?: 4 ) );
		$limite    = max( 1, min( 48, absint( $atts['limite'] ) ?: 12 ) );

		$tipos       = get_terms(
			array(
				'taxonomy'   => 'bep_tipo',
				'hide_empty' => false,
			)
		);
		$lineas      = get_terms(
			array(
				'taxonomy'   => 'bep_linea_accion',
				'hide_empty' => false,
			)
		);
		$years       = $this->get_available_years();
		$authors     = $this->get_available_authors();

		$query_args = array(
			'post_type'      => 'bep_publicacion',
			'post_status'    => 'publish',
			'posts_per_page' => $limite,
			'paged'          => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$tax_query = array();
		if ( '' !== $tipo ) {
			$tax_query[] = array(
				'taxonomy' => 'bep_tipo',
				'field'    => 'slug',
				'terms'    => $tipo,
			);
		}
		if ( '' !== $coleccion ) {
			$tax_query[] = array(
				'taxonomy' => 'bep_coleccion',
				'field'    => 'slug',
				'terms'    => $coleccion,
			);
		}
		if ( '' !== $linea ) {
			$tax_query[] = array(
				'taxonomy' => 'bep_linea_accion',
				'field'    => 'slug',
				'terms'    => $linea,
			);
		}
		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$query_args['tax_query'] = $tax_query;
		}

		if ( in_array( $modalidad, array( 'free', 'paid' ), true ) ) {
			$query_args['meta_query'] = array(
				array(
					'key'     => '_bep_modality',
					'value'   => $modalidad,
					'compare' => '=',
				),
			);
		}

		$query = new WP_Query( $query_args );

		ob_start();
		?>
		<div class="bep-catalog <?php echo $borderless ? 'bep-is-borderless' : ''; ?> bep-effect-<?php echo esc_attr( $cover_effect ); ?>"
			data-columns="<?php echo esc_attr( (string) $columnas ); ?>"
			data-limit="<?php echo esc_attr( (string) $limite ); ?>"
			data-view="<?php echo esc_attr( $default_view ); ?>"
			style="--bep-cols: <?php echo esc_attr( (string) $columnas ); ?>;">

			<?php if ( ! empty( $settings['show_search_bar'] ) || ! empty( $settings['show_filters'] ) || ! empty( $settings['show_view_switcher'] ) ) : ?>
			<!-- Barra minimalista y compacta de búsqueda y filtros -->
			<div class="bep-toolbar bep-toolbar--minimal" role="search">
				<div class="bep-toolbar-line">
					<?php if ( ! empty( $settings['show_search_bar'] ) ) : ?>
					<div class="bep-search-wrap">
						<svg class="bep-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-3.5-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
						<input type="search"
							class="bep-search-input"
							placeholder="<?php esc_attr_e( 'Buscar título, autor...', 'biblioteca-infant' ); ?>"
							aria-label="<?php esc_attr_e( 'Buscar publicaciones', 'biblioteca-infant' ); ?>">
					</div>
					<?php endif; ?>

					<?php if ( ! empty( $settings['show_filters'] ) ) : ?>
					<div class="bep-filters-inline">
						<select class="bep-filter-select" data-filter="tipo" aria-label="<?php esc_attr_e( 'Filtrar por tipo de material', 'biblioteca-infant' ); ?>">
							<option value="" disabled hidden <?php selected( $tipo, '' ); ?>><?php esc_html_e( 'Tipo', 'biblioteca-infant' ); ?></option>
							<option value="__all__"><?php esc_html_e( 'Todos', 'biblioteca-infant' ); ?></option>
							<?php if ( ! is_wp_error( $tipos ) ) : ?>
								<?php foreach ( $tipos as $term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $tipo, $term->slug ); ?>>
										<?php echo esc_html( $term->name ); ?>
									</option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>

						<select class="bep-filter-select" data-filter="linea" aria-label="<?php esc_attr_e( 'Filtrar por línea de acción', 'biblioteca-infant' ); ?>">
							<option value="" disabled hidden <?php selected( $linea, '' ); ?>><?php esc_html_e( 'Línea de acción', 'biblioteca-infant' ); ?></option>
							<option value="__all__"><?php esc_html_e( 'Todas', 'biblioteca-infant' ); ?></option>
							<?php if ( ! is_wp_error( $lineas ) ) : ?>
								<?php foreach ( $lineas as $term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $linea, $term->slug ); ?>>
										<?php echo esc_html( $term->name ); ?>
									</option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>

						<select class="bep-filter-select" data-filter="autor" aria-label="<?php esc_attr_e( 'Filtrar por autor', 'biblioteca-infant' ); ?>">
							<option value="" disabled hidden selected><?php esc_html_e( 'Autor', 'biblioteca-infant' ); ?></option>
							<option value="__all__"><?php esc_html_e( 'Todos', 'biblioteca-infant' ); ?></option>
							<?php foreach ( $authors as $a ) : ?>
								<option value="<?php echo esc_attr( $a ); ?>"><?php echo esc_html( $a ); ?></option>
							<?php endforeach; ?>
						</select>

						<select class="bep-filter-select" data-filter="year" aria-label="<?php esc_attr_e( 'Filtrar por año', 'biblioteca-infant' ); ?>">
							<option value="" disabled hidden selected><?php esc_html_e( 'Año', 'biblioteca-infant' ); ?></option>
							<option value="__all__"><?php esc_html_e( 'Todos', 'biblioteca-infant' ); ?></option>
							<?php foreach ( $years as $y ) : ?>
								<option value="<?php echo esc_attr( $y ); ?>"><?php echo esc_html( $y ); ?></option>
							<?php endforeach; ?>
						</select>

						<select class="bep-filter-select" data-filter="modalidad" aria-label="<?php esc_attr_e( 'Filtrar por modalidad', 'biblioteca-infant' ); ?>">
							<option value="" disabled hidden <?php selected( $modalidad, '' ); ?>><?php esc_html_e( 'Acceso', 'biblioteca-infant' ); ?></option>
							<option value="__all__"><?php esc_html_e( 'Todos', 'biblioteca-infant' ); ?></option>
							<option value="free" <?php selected( $modalidad, 'free' ); ?>><?php esc_html_e( 'Gratuitos', 'biblioteca-infant' ); ?></option>
							<option value="paid" <?php selected( $modalidad, 'paid' ); ?>><?php esc_html_e( 'De pago', 'biblioteca-infant' ); ?></option>
						</select>
					</div>
					<?php endif; ?>

					<?php if ( ! empty( $settings['show_view_switcher'] ) ) : ?>
					<div class="bep-view-switcher" role="group" aria-label="<?php esc_attr_e( 'Cambiar vista', 'biblioteca-infant' ); ?>">
						<button type="button" class="bep-view-btn <?php echo 'grid' === $default_view ? 'is-active' : ''; ?>" data-view="grid" title="<?php esc_attr_e( 'Vista cuadrícula', 'biblioteca-infant' ); ?>" aria-label="<?php esc_attr_e( 'Vista cuadrícula', 'biblioteca-infant' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
						</button>
						<button type="button" class="bep-view-btn <?php echo 'list' === $default_view ? 'is-active' : ''; ?>" data-view="list" title="<?php esc_attr_e( 'Vista lista', 'biblioteca-infant' ); ?>" aria-label="<?php esc_attr_e( 'Vista lista', 'biblioteca-infant' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="3.5" rx="1"/><rect x="3" y="10.25" width="18" height="3.5" rx="1"/><rect x="3" y="16.5" width="18" height="3.5" rx="1"/></svg>
						</button>
					</div>
					<?php endif; ?>
				</div>

				<div class="bep-toolbar-meta">
					<span class="bep-results-count">
						<?php
						printf(
							esc_html( _n( '%s publicación', '%s publicaciones', (int) $query->found_posts, 'biblioteca-infant' ) ),
							'<strong>' . esc_html( number_format_i18n( (int) $query->found_posts ) ) . '</strong>'
						);
						?>
					</span>
					<button type="button" class="bep-reset-filters" style="display:none;">
						<?php esc_html_e( 'Limpiar', 'biblioteca-infant' ); ?>
					</button>
				</div>
			</div>
			<?php endif; ?>

			<!-- Contenedor de resultados -->
			<div class="bep-grid <?php echo 'list' === $default_view ? 'bep-view-list' : 'bep-view-grid'; ?>" aria-live="polite">
				<?php
				if ( $query->have_posts() ) {
					while ( $query->have_posts() ) {
						$query->the_post();
						echo $this->render_card( get_the_ID(), $default_view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					wp_reset_postdata();
				} else {
					echo '<div class="bep-empty-state"><p>' . esc_html__( 'Aún no hay publicaciones disponibles en el catálogo.', 'biblioteca-infant' ) . '</p></div>';
				}
				?>
			</div>

			<!-- Paginación AJAX -->
			<div class="bep-pagination">
				<?php echo $this->render_pagination( 1, (int) $query->max_num_pages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>

		<?php
		self::render_modal_shell();

		return (string) ob_get_clean();
	}

	/**
	 * Renderiza una tarjeta individual (compatible con Vista Cuadrícula, Lista y Portadas PNG sin bordes).
	 */
	public function render_card( int $post_id, string $view = 'grid' ): string {
		$data     = BEP_Plugin::get_publication_data( $post_id );
		$settings = BEP_Plugin::get_settings();

		if ( empty( $data ) ) {
			return '';
		}

		$primary_type = ! empty( $data['tipos'] ) ? $data['tipos'][0]->name : '';
		$borderless   = ! empty( $settings['cover_borderless'] );

		ob_start();
		?>
		<article class="bep-card <?php echo $borderless ? 'bep-card--borderless-cover' : ''; ?>" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
			<div class="bep-card-media">
				<a href="<?php echo esc_url( $data['permalink'] ); ?>" class="bep-cover-link" aria-label="<?php echo esc_attr( $data['title'] ); ?>">
					<?php if ( '' !== $data['cover_url'] ) : ?>
						<img src="<?php echo esc_url( $data['cover_url'] ); ?>" alt="<?php echo esc_attr( $data['title'] ); ?>" loading="lazy" class="bep-cover-img">
					<?php else : ?>
						<div class="bep-cover-placeholder">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
							<span><?php echo esc_html( $primary_type ?: __( 'Publicación', 'biblioteca-infant' ) ); ?></span>
						</div>
					<?php endif; ?>
				</a>

				<?php if ( ! empty( $settings['show_badges'] ) ) : ?>
				<?php if ( ! empty( $settings['show_year'] ) && '' !== $data['year'] ) : ?>
				<div class="bep-badges-left">
					<span class="bep-badge bep-badge--year"><?php echo esc_html( $data['year'] ); ?></span>
				</div>
				<?php endif; ?>

				<div class="bep-badges-right">
					<?php if ( $data['is_new'] ) : ?>
						<span class="bep-badge bep-badge--new"><?php esc_html_e( 'Nuevo', 'biblioteca-infant' ); ?></span>
					<?php endif; ?>

					<?php if ( 'free' === $data['modality'] ) : ?>
						<span class="bep-badge bep-badge--free"><?php esc_html_e( 'Gratis', 'biblioteca-infant' ); ?></span>
					<?php elseif ( $data['discount_percent'] > 0 ) : ?>
						<span class="bep-badge bep-badge--sale">
							<?php echo esc_html( sprintf( __( 'Oferta -%d%%', 'biblioteca-infant' ), $data['discount_percent'] ) ); ?>
						</span>
					<?php endif; ?>

					<?php if ( $data['has_audio'] ) : ?>
						<span class="bep-badge-audio-inline" title="<?php esc_attr_e( 'Incluye audiolibro', 'biblioteca-infant' ); ?>" aria-label="<?php esc_attr_e( 'Incluye audiolibro', 'biblioteca-infant' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 18v-6a9 9 0 0 1 18 0v6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z" fill="none" stroke="currentColor" stroke-width="2"/></svg>
						</span>
					<?php endif; ?>
				</div>
				<?php endif; ?>

				<?php if ( ! empty( $settings['show_quickview'] ) ) : ?>
				<button type="button" class="bep-quickview-trigger" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
					<?php echo esc_html( (string) ( $settings['btn_quickview_text'] ?: __( 'Vista rápida', 'biblioteca-infant' ) ) ); ?>
				</button>
				<?php endif; ?>
			</div>

			<div class="bep-card-body">
				<div class="bep-card-tax">
					<?php if ( '' !== $primary_type ) : ?>
						<span class="bep-pill-type"><?php echo esc_html( $primary_type ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $data['lineas_accion'] ) ) : ?>
						<?php foreach ( $data['lineas_accion'] as $linea_term ) : ?>
							<span class="bep-pill-linea"><?php echo esc_html( $linea_term->name ); ?></span>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>

				<h3 class="bep-card-title">
					<a href="<?php echo esc_url( $data['permalink'] ); ?>"><?php echo esc_html( $data['title'] ); ?></a>
				</h3>

				<?php if ( ! empty( $settings['show_subtitle'] ) && '' !== $data['subtitle'] ) : ?>
					<p class="bep-card-subtitle"><?php echo esc_html( $data['subtitle'] ); ?></p>
				<?php endif; ?>

				<div class="bep-card-meta">
					<?php if ( ! empty( $settings['show_author'] ) && '' !== $data['author'] ) : ?>
						<span class="bep-meta-chip bep-meta-author" title="<?php echo esc_attr( $data['author'] ); ?>">
							<strong><?php esc_html_e( 'Autor:', 'biblioteca-infant' ); ?></strong>
							<?php echo esc_html( $data['author'] . ( '' !== $data['coauthor'] ? ' · ' . $data['coauthor'] : '' ) ); ?>
						</span>
					<?php endif; ?>
					<?php if ( ! empty( $settings['show_file_size'] ) && '' !== $data['file_size'] ) : ?>
						<span class="bep-meta-chip">
							<?php echo esc_html( trim( $data['file_ext'] . ' · ' . $data['file_size'], ' ·' ) ); ?>
						</span>
					<?php endif; ?>
					<span class="bep-meta-chip" title="<?php esc_attr_e( 'Vistas', 'biblioteca-infant' ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
						<?php echo esc_html( number_format_i18n( $data['views'] ) ); ?>
					</span>
					<?php if ( 'paid' === $data['modality'] ) : ?>
						<span class="bep-meta-chip" title="<?php esc_attr_e( 'Solicitudes / Compras', 'biblioteca-infant' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" fill="none" stroke="currentColor" stroke-width="2"/></svg>
							<?php echo esc_html( number_format_i18n( $data['buy_clicks'] ) ); ?>
						</span>
					<?php elseif ( ! empty( $settings['show_downloads'] ) ) : ?>
						<span class="bep-meta-chip" title="<?php esc_attr_e( 'Descargas', 'biblioteca-infant' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<?php echo esc_html( number_format_i18n( $data['downloads'] ) ); ?>
						</span>
					<?php endif; ?>
					<button type="button"
						class="bep-share-icon-btn"
						data-bep-share-trigger
						data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
						data-share-title="<?php echo esc_attr( $data['title'] ); ?>"
						data-share-url="<?php echo esc_url( $data['permalink'] ); ?>"
						title="<?php esc_attr_e( 'Compartir en redes sociales', 'biblioteca-infant' ); ?>"
						aria-label="<?php esc_attr_e( 'Compartir en redes sociales', 'biblioteca-infant' ); ?>">
						<?php echo BEP_Plugin::render_icon( 'share-2', 'bep-share-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="bep-share-count" data-bep-share-count="<?php echo esc_attr( (string) $post_id ); ?>"><?php echo esc_html( number_format_i18n( $data['shares'] ) ); ?></span>
					</button>
				</div>

				<div class="bep-card-footer">
					<?php if ( 'paid' === $data['modality'] ) : ?>
						<div class="bep-price-stock-wrap">
							<div class="bep-price-block">
								<?php if ( $data['discount_percent'] > 0 ) : ?>
									<span class="bep-price-old"><?php echo esc_html( $data['price_regular_fmt'] ); ?></span>
								<?php endif; ?>
								<span class="bep-price-current"><?php echo esc_html( $data['effective_price_fmt'] ?: __( 'Consultar', 'biblioteca-infant' ) ); ?></span>
								<?php if ( $data['discount_percent'] > 0 ) : ?>
									<span class="bep-price-save">-<?php echo esc_html( (string) $data['discount_percent'] ); ?>%</span>
								<?php endif; ?>
							</div>
							<?php if ( ! empty( $data['has_stock_control'] ) ) : ?>
								<?php if ( ! empty( $data['is_out_of_stock'] ) ) : ?>
									<span class="bep-stock-badge bep-stock-badge--out"><?php esc_html_e( 'Agotado', 'biblioteca-infant' ); ?></span>
								<?php else : ?>
									<span class="bep-stock-badge bep-stock-badge--in">
										<?php echo esc_html( sprintf( __( 'Stock: %d', 'biblioteca-infant' ), (int) $data['stock'] ) ); ?>
									</span>
								<?php endif; ?>
							<?php endif; ?>
						</div>
						<div class="bep-card-actions">
							<a href="<?php echo esc_url( $data['permalink'] ); ?>" class="bep-btn bep-btn--outline">
								<?php echo BEP_Plugin::render_icon( (string) $settings['icon_view'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php echo esc_html( (string) ( $settings['card_view_btn_text'] ?: 'VER MÁS' ) ); ?>
							</a>
							<?php if ( ! empty( $data['is_out_of_stock'] ) ) : ?>
								<span class="bep-btn bep-btn--disabled" aria-disabled="true"><?php esc_html_e( 'Agotado', 'biblioteca-infant' ); ?></span>
							<?php elseif ( '' !== $data['buy_url'] ) : ?>
								<a href="<?php echo esc_url( $data['buy_url'] ); ?>"
									target="_blank"
									rel="noopener noreferrer"
									class="bep-btn bep-btn--primary bep-btn--buy bep-track-buy"
									data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
									<?php echo BEP_Plugin::render_icon( (string) $settings['icon_buy'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php echo esc_html( $data['buy_text'] ); ?>
								</a>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<div class="bep-card-actions bep-card-actions--full">
							<a href="<?php echo esc_url( $data['permalink'] ); ?>" class="bep-btn bep-btn--outline">
								<?php echo BEP_Plugin::render_icon( (string) $settings['icon_view'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php echo esc_html( (string) ( $settings['card_view_btn_text'] ?: 'VER MÁS' ) ); ?>
							</a>

							<?php if ( $data['has_file'] ) : ?>
								<?php $card_dl_text = (string) ( $settings['btn_download_text'] ?: __( 'Descargar', 'biblioteca-infant' ) ); ?>
								<?php if ( $data['password_protected'] ) : ?>
									<button type="button" class="bep-btn bep-btn--primary bep-quickview-trigger" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>" data-focus-password="1">
										<?php echo BEP_Plugin::render_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php echo esc_html( $card_dl_text ); ?>
									</button>
								<?php else : ?>
									<a href="<?php echo esc_url( $data['download_url'] ); ?>" class="bep-btn bep-btn--primary">
										<?php echo BEP_Plugin::render_icon( (string) $settings['icon_download'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php echo esc_html( $card_dl_text ); ?>
									</a>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza una tarjeta limpia y compacta con solo información relevante para "Publicaciones relacionadas".
	 */
	public function render_related_card( int $post_id ): string {
		$data     = BEP_Plugin::get_publication_data( $post_id );
		$settings = BEP_Plugin::get_settings();

		if ( empty( $data ) ) {
			return '';
		}

		$primary_type = ! empty( $data['tipos'] ) ? $data['tipos'][0]->name : '';
		$borderless   = ! empty( $settings['cover_borderless'] );

		ob_start();
		?>
		<article class="bep-card bep-related-card <?php echo $borderless ? 'bep-card--borderless-cover' : ''; ?>" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
			<div class="bep-card-media">
				<a href="<?php echo esc_url( $data['permalink'] ); ?>" class="bep-cover-link" aria-label="<?php echo esc_attr( $data['title'] ); ?>">
					<?php if ( '' !== $data['cover_url'] ) : ?>
						<img src="<?php echo esc_url( $data['cover_url'] ); ?>" alt="<?php echo esc_attr( $data['title'] ); ?>" loading="lazy" class="bep-cover-img">
					<?php else : ?>
						<div class="bep-cover-placeholder">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
							<span><?php echo esc_html( $primary_type ?: __( 'Publicación', 'biblioteca-infant' ) ); ?></span>
						</div>
					<?php endif; ?>
				</a>
				<?php if ( ! empty( $settings['show_year'] ) && '' !== $data['year'] ) : ?>
					<div class="bep-badges-left">
						<span class="bep-badge bep-badge--year"><?php echo esc_html( $data['year'] ); ?></span>
					</div>
				<?php endif; ?>
			</div>

			<div class="bep-card-body">
				<?php if ( '' !== $primary_type ) : ?>
					<div class="bep-card-tax">
						<span class="bep-pill-type"><?php echo esc_html( $primary_type ); ?></span>
					</div>
				<?php endif; ?>

				<h3 class="bep-card-title">
					<a href="<?php echo esc_url( $data['permalink'] ); ?>"><?php echo esc_html( $data['title'] ); ?></a>
				</h3>

				<?php if ( ! empty( $settings['show_author'] ) && '' !== $data['author'] ) : ?>
					<p class="bep-related-author"><?php echo esc_html( $data['author'] ); ?></p>
				<?php endif; ?>

				<div class="bep-card-footer bep-related-footer">
					<?php if ( 'paid' === $data['modality'] ) : ?>
						<span class="bep-related-price"><?php echo esc_html( $data['effective_price_fmt'] ?: __( 'Consultar', 'biblioteca-infant' ) ); ?></span>
					<?php else : ?>
						<span class="bep-badge bep-badge--free"><?php esc_html_e( 'Gratis', 'biblioteca-infant' ); ?></span>
					<?php endif; ?>
					<a href="<?php echo esc_url( $data['permalink'] ); ?>" class="bep-btn bep-btn--outline bep-btn--sm">
						<?php echo BEP_Plugin::render_icon( (string) $settings['icon_view'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo esc_html( (string) ( $settings['card_view_btn_text'] ?: 'VER MÁS' ) ); ?>
					</a>
				</div>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza los botones de paginación AJAX.
	 */
	public function render_pagination( int $current_page, int $max_pages ): string {
		if ( $max_pages <= 1 ) {
			return '';
		}

		ob_start();
		echo '<nav class="bep-pagination-nav" aria-label="' . esc_attr__( 'Paginación del catálogo', 'biblioteca-infant' ) . '">';

		if ( $current_page > 1 ) {
			echo '<button type="button" class="bep-page-btn" data-page="' . esc_attr( (string) ( $current_page - 1 ) ) . '">&laquo; ' . esc_html__( 'Anterior', 'biblioteca-infant' ) . '</button>';
		}

		$start = max( 1, $current_page - 2 );
		$end   = min( $max_pages, $current_page + 2 );

		for ( $i = $start; $i <= $end; $i++ ) {
			$active = ( $i === $current_page ) ? ' is-active' : '';
			echo '<button type="button" class="bep-page-btn' . esc_attr( $active ) . '" data-page="' . esc_attr( (string) $i ) . '">' . esc_html( (string) $i ) . '</button>';
		}

		if ( $current_page < $max_pages ) {
			echo '<button type="button" class="bep-page-btn" data-page="' . esc_attr( (string) ( $current_page + 1 ) ) . '">' . esc_html__( 'Siguiente', 'biblioteca-infant' ) . ' &raquo;</button>';
		}

		echo '</nav>';
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza el contenedor único del Modal de Vista Rápida, Lector y Reproductor.
	 */
	public static function render_modal_shell(): void {
		if ( self::$modal_rendered ) {
			return;
		}
		self::$modal_rendered = true;
		?>
		<div id="bep-modal" class="bep-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="bep-modal-title">
			<div class="bep-modal-backdrop" data-bep-close></div>
			<div class="bep-modal-dialog">
				<button type="button" class="bep-modal-close" data-bep-close aria-label="<?php esc_attr_e( 'Cerrar ventana', 'biblioteca-infant' ); ?>">&times;</button>
				<div class="bep-modal-body" id="bep-modal-body">
					<div class="bep-loader"><span></span></div>
				</div>
			</div>
		</div>
		<div id="bep-lightbox" class="bep-lightbox" aria-hidden="true" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Vista ampliada de portada', 'biblioteca-infant' ); ?>">
			<div class="bep-lightbox-backdrop" data-bep-lightbox-close></div>
			<button type="button" class="bep-lightbox-close" data-bep-lightbox-close aria-label="<?php esc_attr_e( 'Cerrar vista ampliada', 'biblioteca-infant' ); ?>">&times;</button>
			<img src="" alt="" class="bep-lightbox-img" id="bep-lightbox-img">
		</div>
		<div id="bep-share-popover" class="bep-share-popover" aria-hidden="true" role="menu">
			<a href="#" class="bep-share-pop-item" data-share-net="whatsapp" target="_blank" rel="noopener noreferrer">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<span>WhatsApp</span>
			</a>
			<a href="#" class="bep-share-pop-item" data-share-net="facebook" target="_blank" rel="noopener noreferrer">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<span>Facebook</span>
			</a>
			<a href="#" class="bep-share-pop-item" data-share-net="x" target="_blank" rel="noopener noreferrer">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4l16 16M20 4L4 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				<span>X (Twitter)</span>
			</a>
			<a href="#" class="bep-share-pop-item" data-share-net="linkedin" target="_blank" rel="noopener noreferrer">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z" fill="none" stroke="currentColor" stroke-width="2"/><rect width="4" height="12" x="2" y="9" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="4" cy="4" r="2" fill="none" stroke="currentColor" stroke-width="2"/></svg>
				<span>LinkedIn</span>
			</a>
			<button type="button" class="bep-share-pop-item" data-share-net="copy">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				<span><?php esc_html_e( 'Copiar enlace', 'biblioteca-infant' ); ?></span>
			</button>
		</div>
		<?php
	}

	/**
	 * Obtiene los años distintos existentes en publicaciones activas.
	 *
	 * @return array<int, string>
	 */
	private function get_available_years(): array {
		global $wpdb;

		$results = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				AND pm.meta_value != ''
				AND p.post_type = %s
				AND p.post_status = %s
				ORDER BY CAST(pm.meta_value AS UNSIGNED) DESC",
				'_bep_year',
				'bep_publicacion',
				'publish'
			)
		);

		return is_array( $results ) ? array_values( array_filter( array_map( 'strval', $results ) ) ) : array();
	}

	/**
	 * Obtiene los autores distintos existentes en publicaciones activas.
	 *
	 * @return array<int, string>
	 */
	private function get_available_authors(): array {
		global $wpdb;

		$results = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				AND pm.meta_value != ''
				AND p.post_type = %s
				AND p.post_status = %s
				ORDER BY pm.meta_value ASC",
				'_bep_author',
				'bep_publicacion',
				'publish'
			)
		);

		return is_array( $results ) ? array_values( array_filter( array_map( 'trim', array_map( 'strval', $results ) ) ) ) : array();
	}
}

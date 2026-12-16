<?php
/**
 * Panel de Administración: Personalización organizada por Principal (Lista),
 * Vista Individual (incluyendo orden arrastrable de Ficha Bibliográfica) y Global/Comercio.
 *
 * @package BibliotecaINFANT
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestiona las páginas de submenú bajo Biblioteca INFANT.
 */
final class BEP_Settings {

	/**
	 * Mapa maestro de campos de la Ficha Bibliográfica y sus etiquetas.
	 *
	 * @return array<string, string>
	 */
	public static function get_biblio_field_labels(): array {
		return array(
			'author'               => __( 'Autor', 'biblioteca-infant' ),
			'coauthor'             => __( 'Co-autor', 'biblioteca-infant' ),
			'tipo'                 => __( 'Tipo', 'biblioteca-infant' ),
			'publisher'            => __( 'Derechos de Edición', 'biblioteca-infant' ),
			'year'                 => __( 'Año', 'biblioteca-infant' ),
			'pages_duration'       => __( 'Páginas', 'biblioteca-infant' ),
			'country'              => __( 'País', 'biblioteca-infant' ),
			'language'             => __( 'Idioma', 'biblioteca-infant' ),
			'dimensions'           => __( 'Tamaño', 'biblioteca-infant' ),
			'weight'               => __( 'Peso', 'biblioteca-infant' ),
			'edition'              => __( 'Ejemplares', 'biblioteca-infant' ),
			'edition_care'         => __( 'Cuidado de la Edición', 'biblioteca-infant' ),
			'text_review'          => __( 'Revisión de textos', 'biblioteca-infant' ),
			'executive_direction'  => __( 'Dirección Ejecutiva', 'biblioteca-infant' ),
			'design'               => __( 'Diseño', 'biblioteca-infant' ),
			'illustration'         => __( 'Ilustración', 'biblioteca-infant' ),
			'photographs'          => __( 'Fotografías', 'biblioteca-infant' ),
			'elaboration'          => __( 'Elaboración', 'biblioteca-infant' ),
			'presentations'        => __( 'Ponencias', 'biblioteca-infant' ),
			'life_stories'         => __( 'Historias de vida', 'biblioteca-infant' ),
			'transcription'        => __( 'Transcripción', 'biblioteca-infant' ),
			'project'              => __( 'Proyecto', 'biblioteca-infant' ),
			'project_coordination' => __( 'Coordinación del Proyecto', 'biblioteca-infant' ),
			'research_coordinator' => __( 'Coordinadora de la investigación', 'biblioteca-infant' ),
			'research_team'        => __( 'Equipo de Investigación', 'biblioteca-infant' ),
			'collaborators_team'   => __( 'Equipo de Colaboradores', 'biblioteca-infant' ),
			'with_support'         => __( 'Con el apoyo de', 'biblioteca-infant' ),
			'with_sponsorship'     => __( 'Con el auspicio de', 'biblioteca-infant' ),
			'version'              => __( 'Versión', 'biblioteca-infant' ),
			'printing'             => __( 'Impresión / Imprenta', 'biblioteca-infant' ),
			'isbn'                 => __( 'ISBN / Código', 'biblioteca-infant' ),
		);
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_submenus' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_bep_export_csv', array( $this, 'handle_csv_export' ) );
	}

	/**
	 * Registra los submenús de Personalización y Estadísticas.
	 */
	public function register_submenus(): void {
		add_submenu_page(
			'edit.php?post_type=bep_publicacion',
			__( 'Personalización Visual', 'biblioteca-infant' ),
			__( 'Personalización', 'biblioteca-infant' ),
			'manage_options',
			'bep-personalizacion',
			array( $this, 'render_customization_page' )
		);

		add_submenu_page(
			'edit.php?post_type=bep_publicacion',
			__( 'Estadísticas y Reportes', 'biblioteca-infant' ),
			__( 'Estadísticas', 'biblioteca-infant' ),
			'manage_options',
			'bep-estadisticas',
			array( $this, 'render_statistics_page' )
		);

		add_submenu_page(
			'edit.php?post_type=bep_publicacion',
			__( 'Acerca del Plugin — Biblioteca INFANT', 'biblioteca-infant' ),
			__( 'Acerca del Plugin', 'biblioteca-infant' ),
			'manage_options',
			'bep-acerca',
			array( $this, 'render_about_page' )
		);
	}

	/**
	 * Registra la opción bep_settings con su callback de sanitización.
	 */
	public function register_settings(): void {
		register_setting(
			'bep_settings_group',
			'bep_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => BEP_Plugin::get_default_settings(),
			)
		);
	}

	/**
	 * Sanitiza estrictamente todos los ajustes guardados.
	 *
	 * @param mixed $input Datos enviados por el formulario.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( mixed $input ): array {
		$d = BEP_Plugin::get_default_settings();
		if ( ! is_array( $input ) ) {
			return $d;
		}

		$allowed_radii   = array( '0px', '4px', '8px', '12px', '16px', '20px' );
		$allowed_ratios  = array( 'auto', '2/3', '3/4' );
		$allowed_pos     = array( 'before', 'after' );
		$allowed_fonts   = array( 'inherit', 'sans', 'serif', 'geometric' );
		$allowed_weights = array( '300', '400', '500', '600', '700', '800' );
		$allowed_aligns  = array( 'left', 'center' );
		$allowed_views   = array( 'grid', 'list' );
		$allowed_pdf     = array( 'pdfjs', 'iframe' );
		$allowed_effects = array( '3d', 'zoom', 'float', 'tilt', 'glow', 'none' );
		$allowed_icons   = array_keys( BEP_Plugin::get_icon_library() );

		$pick = static fn( string $key, array $allowed ): string =>
			isset( $input[ $key ] ) && in_array( (string) $input[ $key ], $allowed, true )
				? (string) $input[ $key ]
				: (string) $d[ $key ];

		$int_range = static fn( string $key, int $min, int $max ): int =>
			isset( $input[ $key ] )
				? max( $min, min( $max, absint( $input[ $key ] ) ) )
				: (int) $d[ $key ];

		$bool = static fn( string $key ): int => ! empty( $input[ $key ] ) ? 1 : 0;

		// Sanitiza el orden de los campos de la Ficha Bibliográfica contra la lista blanca.
		$valid_biblio_keys = array_keys( self::get_biblio_field_labels() );
		$raw_order         = isset( $input['biblio_order'] ) ? sanitize_text_field( (string) $input['biblio_order'] ) : (string) $d['biblio_order'];
		$parsed_order      = array_values( array_intersect( array_map( 'trim', explode( ',', $raw_order ) ), $valid_biblio_keys ) );
		foreach ( $valid_biblio_keys as $k ) {
			if ( ! in_array( $k, $parsed_order, true ) ) {
				$parsed_order[] = $k;
			}
		}

		return array(
			// Colores globales y etiquetas.
			'use_theme_colors'                => $bool( 'use_theme_colors' ),
			'color_primary'                   => sanitize_hex_color( $input['color_primary'] ?? '' ) ?: $d['color_primary'],
			'color_secondary'                 => sanitize_hex_color( $input['color_secondary'] ?? '' ) ?: $d['color_secondary'],
			'color_card_bg'                   => sanitize_hex_color( $input['color_card_bg'] ?? '' ) ?: $d['color_card_bg'],
			'color_surface_bg'                => sanitize_hex_color( $input['color_surface_bg'] ?? '' ) ?: $d['color_surface_bg'],
			'color_sale_badge'                => sanitize_hex_color( $input['color_sale_badge'] ?? '' ) ?: $d['color_sale_badge'],
			'badge_sale_text'                 => sanitize_hex_color( $input['badge_sale_text'] ?? '' ) ?: $d['badge_sale_text'],
			'color_free_badge'                => sanitize_hex_color( $input['color_free_badge'] ?? '' ) ?: $d['color_free_badge'],
			'badge_free_text'                 => sanitize_hex_color( $input['badge_free_text'] ?? '' ) ?: $d['badge_free_text'],
			'badge_new_bg'                    => sanitize_hex_color( $input['badge_new_bg'] ?? '' ) ?: $d['badge_new_bg'],
			'badge_new_text'                  => sanitize_hex_color( $input['badge_new_text'] ?? '' ) ?: $d['badge_new_text'],
			'badge_year_bg'                   => sanitize_hex_color( $input['badge_year_bg'] ?? '' ) ?: $d['badge_year_bg'],
			'badge_year_text'                 => sanitize_hex_color( $input['badge_year_text'] ?? '' ) ?: $d['badge_year_text'],
			'tag_tipo_bg'                     => sanitize_hex_color( $input['tag_tipo_bg'] ?? '' ) ?: $d['tag_tipo_bg'],
			'tag_tipo_text'                   => sanitize_hex_color( $input['tag_tipo_text'] ?? '' ) ?: $d['tag_tipo_text'],
			'tag_linea_bg'                    => sanitize_hex_color( $input['tag_linea_bg'] ?? '' ) ?: $d['tag_linea_bg'],
			'tag_linea_text'                  => sanitize_hex_color( $input['tag_linea_text'] ?? '' ) ?: $d['tag_linea_text'],
			'tag_version_bg'                  => sanitize_hex_color( $input['tag_version_bg'] ?? '' ) ?: $d['tag_version_bg'],
			'tag_version_text'                => sanitize_hex_color( $input['tag_version_text'] ?? '' ) ?: $d['tag_version_text'],
			'color_text'                      => sanitize_hex_color( $input['color_text'] ?? '' ) ?: $d['color_text'],
			'color_muted'                     => sanitize_hex_color( $input['color_muted'] ?? '' ) ?: $d['color_muted'],
			'color_title'                     => sanitize_hex_color( $input['color_title'] ?? '' ) ?: $d['color_title'],
			'color_card_title'                => sanitize_hex_color( $input['color_card_title'] ?? '' ) ?: '',
			'color_card_title_hover'          => sanitize_hex_color( $input['color_card_title_hover'] ?? '' ) ?: $d['color_card_title_hover'],
			'color_single_title'              => sanitize_hex_color( $input['color_single_title'] ?? '' ) ?: '',
			// Botones Principal (Lista) + Hover.
			'color_btn_primary_bg'            => sanitize_hex_color( $input['color_btn_primary_bg'] ?? '' ) ?: $d['color_btn_primary_bg'],
			'color_btn_primary_text'          => sanitize_hex_color( $input['color_btn_primary_text'] ?? '' ) ?: $d['color_btn_primary_text'],
			'color_btn_primary_hover_bg'      => sanitize_hex_color( $input['color_btn_primary_hover_bg'] ?? '' ) ?: $d['color_btn_primary_hover_bg'],
			'color_btn_primary_hover_text'    => sanitize_hex_color( $input['color_btn_primary_hover_text'] ?? '' ) ?: $d['color_btn_primary_hover_text'],
			'color_btn_secondary_bg'          => sanitize_hex_color( $input['color_btn_secondary_bg'] ?? '' ) ?: '',
			'color_btn_secondary_text'        => sanitize_hex_color( $input['color_btn_secondary_text'] ?? '' ) ?: $d['color_btn_secondary_text'],
			'color_btn_secondary_hover_bg'    => sanitize_hex_color( $input['color_btn_secondary_hover_bg'] ?? '' ) ?: $d['color_btn_secondary_hover_bg'],
			'color_btn_secondary_hover_text'  => sanitize_hex_color( $input['color_btn_secondary_hover_text'] ?? '' ) ?: $d['color_btn_secondary_hover_text'],
			// Botones Vista Individual + Hover + Ficha Bibliográfica + Íconos.
			'single_btn_primary_bg'           => sanitize_hex_color( $input['single_btn_primary_bg'] ?? '' ) ?: $d['single_btn_primary_bg'],
			'single_btn_primary_text'         => sanitize_hex_color( $input['single_btn_primary_text'] ?? '' ) ?: $d['single_btn_primary_text'],
			'single_btn_primary_hover_bg'     => sanitize_hex_color( $input['single_btn_primary_hover_bg'] ?? '' ) ?: $d['single_btn_primary_hover_bg'],
			'single_btn_primary_hover_text'   => sanitize_hex_color( $input['single_btn_primary_hover_text'] ?? '' ) ?: $d['single_btn_primary_hover_text'],
			'single_btn_secondary_bg'         => sanitize_hex_color( $input['single_btn_secondary_bg'] ?? '' ) ?: '',
			'single_btn_secondary_text'       => sanitize_hex_color( $input['single_btn_secondary_text'] ?? '' ) ?: $d['single_btn_secondary_text'],
			'single_btn_secondary_hover_bg'   => sanitize_hex_color( $input['single_btn_secondary_hover_bg'] ?? '' ) ?: $d['single_btn_secondary_hover_bg'],
			'single_btn_secondary_hover_text' => sanitize_hex_color( $input['single_btn_secondary_hover_text'] ?? '' ) ?: $d['single_btn_secondary_hover_text'],
			'biblio_btn_bg'                   => sanitize_hex_color( $input['biblio_btn_bg'] ?? '' ) ?: $d['biblio_btn_bg'],
			'biblio_btn_text'                 => sanitize_hex_color( $input['biblio_btn_text'] ?? '' ) ?: $d['biblio_btn_text'],
			'biblio_btn_hover_bg'             => sanitize_hex_color( $input['biblio_btn_hover_bg'] ?? '' ) ?: $d['biblio_btn_hover_bg'],
			'biblio_btn_hover_text'           => sanitize_hex_color( $input['biblio_btn_hover_text'] ?? '' ) ?: $d['biblio_btn_hover_text'],
			'biblio_btn_label'                => sanitize_text_field( (string) ( $input['biblio_btn_label'] ?? '' ) ) ?: $d['biblio_btn_label'],
			'biblio_btn_font_size'            => $int_range( 'biblio_btn_font_size', 11, 22 ),
			'biblio_btn_font_weight'          => $pick( 'biblio_btn_font_weight', $allowed_weights ),
			'btn_download_text'               => sanitize_text_field( (string) ( $input['btn_download_text'] ?? '' ) ) ?: $d['btn_download_text'],
			'btn_read_text'                   => sanitize_text_field( (string) ( $input['btn_read_text'] ?? '' ) ) ?: $d['btn_read_text'],
			'btn_quickview_text'              => sanitize_text_field( (string) ( $input['btn_quickview_text'] ?? '' ) ) ?: $d['btn_quickview_text'],
			'btn_font_size'                   => $int_range( 'btn_font_size', 11, 22 ),
			'btn_font_weight'                 => $pick( 'btn_font_weight', $allowed_weights ),
			'single_btn_font_size'            => $int_range( 'single_btn_font_size', 12, 24 ),
			'single_btn_font_weight'          => $pick( 'single_btn_font_weight', $allowed_weights ),
			'buy_btn_bg'                      => sanitize_hex_color( $input['buy_btn_bg'] ?? '' ) ?: $d['buy_btn_bg'],
			'buy_btn_text'                    => sanitize_hex_color( $input['buy_btn_text'] ?? '' ) ?: $d['buy_btn_text'],
			'buy_btn_hover_bg'                => sanitize_hex_color( $input['buy_btn_hover_bg'] ?? '' ) ?: $d['buy_btn_hover_bg'],
			'buy_btn_hover_text'              => sanitize_hex_color( $input['buy_btn_hover_text'] ?? '' ) ?: $d['buy_btn_hover_text'],
			'buy_btn_font_size'               => $int_range( 'buy_btn_font_size', 11, 24 ),
			'buy_btn_font_weight'             => $pick( 'buy_btn_font_weight', $allowed_weights ),
			'single_buy_btn_bg'               => sanitize_hex_color( $input['single_buy_btn_bg'] ?? '' ) ?: $d['single_buy_btn_bg'],
			'single_buy_btn_text'             => sanitize_hex_color( $input['single_buy_btn_text'] ?? '' ) ?: $d['single_buy_btn_text'],
			'single_buy_btn_hover_bg'         => sanitize_hex_color( $input['single_buy_btn_hover_bg'] ?? '' ) ?: $d['single_buy_btn_hover_bg'],
			'single_buy_btn_hover_text'       => sanitize_hex_color( $input['single_buy_btn_hover_text'] ?? '' ) ?: $d['single_buy_btn_hover_text'],
			'single_buy_btn_font_size'        => $int_range( 'single_buy_btn_font_size', 12, 28 ),
			'single_buy_btn_font_weight'      => $pick( 'single_buy_btn_font_weight', $allowed_weights ),
			'share_btn_bg'                    => sanitize_hex_color( $input['share_btn_bg'] ?? '' ) ?: $d['share_btn_bg'],
			'share_btn_text'                  => sanitize_hex_color( $input['share_btn_text'] ?? '' ) ?: $d['share_btn_text'],
			'share_btn_hover_bg'              => sanitize_hex_color( $input['share_btn_hover_bg'] ?? '' ) ?: $d['share_btn_hover_bg'],
			'share_btn_hover_text'            => sanitize_hex_color( $input['share_btn_hover_text'] ?? '' ) ?: $d['share_btn_hover_text'],
			'show_btn_icons'                  => $bool( 'show_btn_icons' ),
			'btn_icon_size'                   => $int_range( 'btn_icon_size', 12, 28 ),
			'single_icon_size'                => $int_range( 'single_icon_size', 12, 36 ),
			'btn_icon_color'                  => sanitize_hex_color( $input['btn_icon_color'] ?? '' ) ?: '',
			'icon_download'                   => $pick( 'icon_download', $allowed_icons ),
			'icon_read'                       => $pick( 'icon_read', $allowed_icons ),
			'icon_buy'                        => $pick( 'icon_buy', $allowed_icons ),
			'icon_biblio'                     => $pick( 'icon_biblio', $allowed_icons ),
			'icon_view'                       => $pick( 'icon_view', $allowed_icons ),
			'icon_back'                       => $pick( 'icon_back', $allowed_icons ),
			'catalog_url'                     => esc_url_raw( (string) ( $input['catalog_url'] ?? '' ), array( 'http', 'https' ) ),
			'back_btn_text'                   => sanitize_text_field( (string) ( $input['back_btn_text'] ?? '' ) ) ?: $d['back_btn_text'],
			// Tipografía y títulos.
			'font_family'                     => $pick( 'font_family', $allowed_fonts ),
			'card_title_size'                 => $int_range( 'card_title_size', 12, 36 ),
			'modal_title_size'                => $int_range( 'modal_title_size', 16, 42 ),
			'card_subtitle_size'              => $int_range( 'card_subtitle_size', 11, 22 ),
			'card_subtitle_weight'            => $pick( 'card_subtitle_weight', $allowed_weights ),
			'card_excerpt_size'               => $int_range( 'card_excerpt_size', 11, 20 ),
			'card_excerpt_weight'             => $pick( 'card_excerpt_weight', $allowed_weights ),
			'single_title_size'               => $int_range( 'single_title_size', 22, 56 ),
			'single_subtitle_size'            => $int_range( 'single_subtitle_size', 13, 30 ),
			'single_subtitle_weight'          => $pick( 'single_subtitle_weight', $allowed_weights ),
			'body_text_size'                  => $int_range( 'body_text_size', 12, 24 ),
			'body_text_weight'                => $pick( 'body_text_weight', $allowed_weights ),
			'title_weight'                    => $pick( 'title_weight', $allowed_weights ),
			'single_title_weight'             => $pick( 'single_title_weight', $allowed_weights ),
			'title_align'                     => $pick( 'title_align', $allowed_aligns ),
			'title_lines'                     => $int_range( 'title_lines', 0, 4 ),
			// Portadas y efectos.
			'cover_borderless'                => $bool( 'cover_borderless' ),
			'cover_card_height'               => $int_range( 'cover_card_height', 160, 700 ),
			'cover_card_width'                => $int_range( 'cover_card_width', 0, 600 ),
			'cover_single_width'              => $int_range( 'cover_single_width', 220, 680 ),
			'cover_single_height'             => $int_range( 'cover_single_height', 0, 900 ),
			'cover_ratio'                     => $pick( 'cover_ratio', $allowed_ratios ),
			'cover_hover_3d'                  => '3d' === $pick( 'cover_hover_effect', $allowed_effects ) ? 1 : 0,
			'cover_hover_effect'              => $pick( 'cover_hover_effect', $allowed_effects ),
			// Vista de publicaciones y catálogo.
			'default_view'              => $pick( 'default_view', $allowed_views ),
			'default_columns'           => $int_range( 'default_columns', 2, 6 ),
			'default_limit'             => $int_range( 'default_limit', 1, 48 ),
			'grid_gap'                  => $int_range( 'grid_gap', 10, 48 ),
			'card_radius'               => $pick( 'card_radius', $allowed_radii ),
			'card_padding'              => $int_range( 'card_padding', 8, 32 ),
			'card_shadow'               => $bool( 'card_shadow' ),
			'card_view_btn_text'        => sanitize_text_field( (string) ( $input['card_view_btn_text'] ?? '' ) ) ?: $d['card_view_btn_text'],
			'show_search_bar'           => $bool( 'show_search_bar' ),
			'show_filters'              => $bool( 'show_filters' ),
			'show_view_switcher'        => $bool( 'show_view_switcher' ),
			'show_subtitle'             => $bool( 'show_subtitle' ),
			'show_author'               => $bool( 'show_author' ),
			'show_excerpt'              => $bool( 'show_excerpt' ),
			'show_badges'               => $bool( 'show_badges' ),
			'show_quickview'            => $bool( 'show_quickview' ),
			'show_downloads'            => $bool( 'show_downloads' ),
			'show_file_size'            => $bool( 'show_file_size' ),
			'show_year'                 => $bool( 'show_year' ),
			'show_apa_citation'         => $bool( 'show_apa_citation' ),
			'show_related'              => $bool( 'show_related' ),
			'related_count'             => $int_range( 'related_count', 2, 4 ),
			'enable_coming_soon_notice' => $bool( 'enable_coming_soon_notice' ),
			'coming_soon_default_text'  => sanitize_textarea_field( (string) ( $input['coming_soon_default_text'] ?? $d['coming_soon_default_text'] ) ),
			'biblio_default_open'       => $bool( 'biblio_default_open' ),
			'biblio_order'              => implode( ',', $parsed_order ),
			// Lector PDF.js.
			'pdf_reader_mode'           => $pick( 'pdf_reader_mode', $allowed_pdf ),
			'pdf_enable_night'          => $bool( 'pdf_enable_night' ),
			'pdf_night_default'         => $bool( 'pdf_night_default' ),
			'pdf_enable_spread'         => $bool( 'pdf_enable_spread' ),
			'pdf_spread_default'        => $bool( 'pdf_spread_default' ),
			'pdf_enable_search'         => $bool( 'pdf_enable_search' ),
			'pdf_enable_zoom'           => $bool( 'pdf_enable_zoom' ),
			'pdf_enable_fullscreen'     => $bool( 'pdf_enable_fullscreen' ),
			'paid_preview_pages'        => $int_range( 'paid_preview_pages', 0, 20 ),
			// Moneda, WhatsApp, aviso solidario y medios de pago.
			'currency_symbol'           => sanitize_text_field( (string) ( $input['currency_symbol'] ?? $d['currency_symbol'] ) ),
			'currency_position'         => $pick( 'currency_position', $allowed_pos ),
			'whatsapp_number'           => preg_replace( '/[^0-9]/', '', (string) ( $input['whatsapp_number'] ?? '' ) ),
			'whatsapp_message'          => sanitize_text_field( (string) ( $input['whatsapp_message'] ?? $d['whatsapp_message'] ) ),
			'show_nonprofit_notice'       => $bool( 'show_nonprofit_notice' ),
			'nonprofit_notice_text'       => sanitize_textarea_field( (string) ( $input['nonprofit_notice_text'] ?? $d['nonprofit_notice_text'] ) ),
			'nonprofit_notice_bg'         => sanitize_hex_color( $input['nonprofit_notice_bg'] ?? '' ) ?: $d['nonprofit_notice_bg'],
			'nonprofit_notice_text_color' => sanitize_hex_color( $input['nonprofit_notice_text_color'] ?? '' ) ?: $d['nonprofit_notice_text_color'],
			'nonprofit_notice_border'     => sanitize_hex_color( $input['nonprofit_notice_border'] ?? '' ) ?: $d['nonprofit_notice_border'],
			'nonprofit_notice_icon'       => $pick( 'nonprofit_notice_icon', $allowed_icons ),
			'nonprofit_notice_icon_size'  => $int_range( 'nonprofit_notice_icon_size', 14, 44 ),
			'nonprofit_notice_icon_color' => sanitize_hex_color( $input['nonprofit_notice_icon_color'] ?? '' ) ?: $d['nonprofit_notice_icon_color'],
			'show_payment_methods'        => $bool( 'show_payment_methods' ),
			'payment_methods_title'       => sanitize_text_field( (string) ( $input['payment_methods_title'] ?? $d['payment_methods_title'] ) ) ?: $d['payment_methods_title'],
			'payment_methods_icon_height' => $int_range( 'payment_methods_icon_height', 16, 90 ),
			'payment_methods_icons'       => implode(
				',',
				array_values(
					array_filter(
						array_map( 'absint', explode( ',', (string) ( $input['payment_methods_icons'] ?? '' ) ) )
					)
				)
			),
		);
	}

	/**
	 * Renderiza la página de Personalización organizada por Principal, Vista Individual y Global.
	 */
	public function render_customization_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s            = BEP_Plugin::get_settings();
		$biblio_map   = self::get_biblio_field_labels();
		$saved_order  = array_values( array_intersect( array_map( 'trim', explode( ',', (string) $s['biblio_order'] ) ), array_keys( $biblio_map ) ) );
		foreach ( array_keys( $biblio_map ) as $key ) {
			if ( ! in_array( $key, $saved_order, true ) ) {
				$saved_order[] = $key;
			}
		}
		?>
		<div class="wrap bep-admin-page">
			<div class="bep-admin-header">
				<div>
					<h1><?php esc_html_e( 'Biblioteca INFANT — Personalización', 'biblioteca-infant' ); ?></h1>
					<p class="description"><?php esc_html_e( 'Personaliza de forma independiente la vista Principal (listado), la Vista Individual (incluyendo orden de la ficha bibliográfica) y los ajustes globales.', 'biblioteca-infant' ); ?></p>
				</div>
				<div class="bep-shortcode-box">
					<span><?php esc_html_e( 'Shortcodes disponibles:', 'biblioteca-infant' ); ?></span>
					<code>[biblioteca_infant]</code>
					<code>[biblioteca_editorial columnas="4" limite="12"]</code>
				</div>
			</div>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="bep-settings-form">
				<?php settings_fields( 'bep_settings_group' ); ?>

				<div class="bep-metabox-wrapper">
					<nav class="bep-tabs-nav" role="tablist">
						<button type="button" class="bep-tab-btn is-active" data-tab="bep-set-principal" role="tab" aria-selected="true">
							<span class="dashicons dashicons-grid-view"></span>
							<?php esc_html_e( 'Principal (Lista General)', 'biblioteca-infant' ); ?>
						</button>
						<button type="button" class="bep-tab-btn" data-tab="bep-set-single" role="tab" aria-selected="false">
							<span class="dashicons dashicons-book-alt"></span>
							<?php esc_html_e( 'Vista Individual', 'biblioteca-infant' ); ?>
						</button>
						<button type="button" class="bep-tab-btn" data-tab="bep-set-global" role="tab" aria-selected="false">
							<span class="dashicons dashicons-art"></span>
							<?php esc_html_e( 'Colores Globales y Comercio', 'biblioteca-infant' ); ?>
						</button>
					</nav>

					<div class="bep-tabs-content">
						<!-- PESTAÑA 1: PRINCIPAL (LISTA GENERAL) -->
						<div id="bep-set-principal" class="bep-tab-panel is-active" role="tabpanel">
							<div class="bep-settings-grid">
								<div class="bep-settings-card">
									<h2><span class="dashicons dashicons-editor-textcolor"></span> <?php esc_html_e( 'Títulos y Portadas del Listado', 'biblioteca-infant' ); ?></h2>
									<table class="form-table">
										<tr>
											<th><label for="bep_card_title_size"><?php esc_html_e( 'Tamaño título tarjetas / pop-up (px)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_card_title_size" name="bep_settings[card_title_size]" min="12" max="36" value="<?php echo esc_attr( (string) $s['card_title_size'] ); ?>" class="small-text"> px tarjetas &nbsp;
												<input type="number" id="bep_modal_title_size" name="bep_settings[modal_title_size]" min="16" max="42" value="<?php echo esc_attr( (string) $s['modal_title_size'] ); ?>" class="small-text"> px pop-up
											</td>
										</tr>
										<tr>
											<th><label for="bep_color_card_title"><?php esc_html_e( 'Color título / Hover', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" id="bep_color_card_title" name="bep_settings[color_card_title]" value="<?php echo esc_attr( $s['color_card_title'] ); ?>" class="bep-color-picker" data-default-color="">
												<input type="text" id="bep_color_card_title_hover" name="bep_settings[color_card_title_hover]" value="<?php echo esc_attr( $s['color_card_title_hover'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
												<p class="description"><?php esc_html_e( 'Izquierda: normal (vacío hereda del tema). Derecha: color hover.', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
										<tr>
											<th><label for="bep_card_subtitle_size"><?php esc_html_e( 'Subtítulo (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_card_subtitle_size" name="bep_settings[card_subtitle_size]" min="11" max="22" value="<?php echo esc_attr( (string) $s['card_subtitle_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[card_subtitle_weight]">
													<option value="300" <?php selected( $s['card_subtitle_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['card_subtitle_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['card_subtitle_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['card_subtitle_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['card_subtitle_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_card_excerpt_size"><?php esc_html_e( 'Descripción tarjeta (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_card_excerpt_size" name="bep_settings[card_excerpt_size]" min="11" max="20" value="<?php echo esc_attr( (string) $s['card_excerpt_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[card_excerpt_weight]">
													<option value="300" <?php selected( $s['card_excerpt_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['card_excerpt_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['card_excerpt_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['card_excerpt_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['card_excerpt_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_title_weight"><?php esc_html_e( 'Grosor de títulos', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_title_weight" name="bep_settings[title_weight]">
													<option value="300" <?php selected( $s['title_weight'], '300' ); ?>><?php esc_html_e( 'Delgado / Ligero (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['title_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['title_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['title_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['title_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
													<option value="800" <?php selected( $s['title_weight'], '800' ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_title_align"><?php esc_html_e( 'Alineación del texto', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_title_align" name="bep_settings[title_align]">
													<option value="left" <?php selected( $s['title_align'], 'left' ); ?>><?php esc_html_e( 'Izquierda', 'biblioteca-infant' ); ?></option>
													<option value="center" <?php selected( $s['title_align'], 'center' ); ?>><?php esc_html_e( 'Centrado', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_title_lines"><?php esc_html_e( 'Máximo de líneas del título', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_title_lines" name="bep_settings[title_lines]">
													<option value="0" <?php selected( (int) $s['title_lines'], 0 ); ?>><?php esc_html_e( 'Sin límite', 'biblioteca-infant' ); ?></option>
													<option value="2" <?php selected( (int) $s['title_lines'], 2 ); ?>><?php esc_html_e( 'Máximo 2 líneas', 'biblioteca-infant' ); ?></option>
													<option value="3" <?php selected( (int) $s['title_lines'], 3 ); ?>><?php esc_html_e( 'Máximo 3 líneas', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><?php esc_html_e( 'Portada PNG sin bordes', 'biblioteca-infant' ); ?></th>
											<td>
												<label>
													<input type="checkbox" name="bep_settings[cover_borderless]" value="1" <?php checked( $s['cover_borderless'], 1 ); ?>>
													<?php esc_html_e( 'Mostrar portadas grandes sin marco ni recorte', 'biblioteca-infant' ); ?>
												</label>
											</td>
										</tr>
										<tr>
											<th><label for="bep_cover_card_height"><?php esc_html_e( 'Alto de portada en tarjetas (px)', 'biblioteca-infant' ); ?></label></th>
											<td><input type="number" id="bep_cover_card_height" name="bep_settings[cover_card_height]" min="160" max="700" value="<?php echo esc_attr( (string) $s['cover_card_height'] ); ?>" class="small-text"> px</td>
										</tr>
										<tr>
											<th><label for="bep_cover_card_width"><?php esc_html_e( 'Ancho máx. portada en tarjetas (px)', 'biblioteca-infant' ); ?></label></th>
											<td><input type="number" id="bep_cover_card_width" name="bep_settings[cover_card_width]" min="0" max="600" value="<?php echo esc_attr( (string) $s['cover_card_width'] ); ?>" class="small-text"> px <span class="description">(0 = 100%)</span></td>
										</tr>
										<tr>
											<th><label for="bep_cover_hover_effect"><?php esc_html_e( 'Efecto de imagen en portada', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_cover_hover_effect" name="bep_settings[cover_hover_effect]">
													<option value="3d" <?php selected( $s['cover_hover_effect'], '3d' ); ?>><?php esc_html_e( 'Inclinación 3D editorial', 'biblioteca-infant' ); ?></option>
													<option value="zoom" <?php selected( $s['cover_hover_effect'], 'zoom' ); ?>><?php esc_html_e( 'Zoom suave progresivo', 'biblioteca-infant' ); ?></option>
													<option value="float" <?php selected( $s['cover_hover_effect'], 'float' ); ?>><?php esc_html_e( 'Elevación flotante con sombra profunda', 'biblioteca-infant' ); ?></option>
													<option value="tilt" <?php selected( $s['cover_hover_effect'], 'tilt' ); ?>><?php esc_html_e( 'Giro dinámico sutil', 'biblioteca-infant' ); ?></option>
													<option value="glow" <?php selected( $s['cover_hover_effect'], 'glow' ); ?>><?php esc_html_e( 'Brillo y realce editorial', 'biblioteca-infant' ); ?></option>
													<option value="none" <?php selected( $s['cover_hover_effect'], 'none' ); ?>><?php esc_html_e( 'Sin efecto', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
									</table>
								</div>

								<div class="bep-settings-card">
									<h2><span class="dashicons dashicons-grid-view"></span> <?php esc_html_e( 'Tarjetas, Botones y Filtros del Listado', 'biblioteca-infant' ); ?></h2>
									<table class="form-table">
										<tr>
											<th><label for="bep_default_view"><?php esc_html_e( 'Vista predeterminada', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_default_view" name="bep_settings[default_view]">
													<option value="grid" <?php selected( $s['default_view'], 'grid' ); ?>><?php esc_html_e( 'Cuadrícula', 'biblioteca-infant' ); ?></option>
													<option value="list" <?php selected( $s['default_view'], 'list' ); ?>><?php esc_html_e( 'Lista horizontal', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_default_columns"><?php esc_html_e( 'Columnas y límite', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_default_columns" name="bep_settings[default_columns]">
													<?php foreach ( array( 2, 3, 4, 5, 6 ) as $col ) : ?>
														<option value="<?php echo esc_attr( (string) $col ); ?>" <?php selected( (int) $s['default_columns'], $col ); ?>>
															<?php echo esc_html( sprintf( __( '%d columnas', 'biblioteca-infant' ), $col ) ); ?>
														</option>
													<?php endforeach; ?>
												</select>
												&nbsp;
												<input type="number" name="bep_settings[default_limit]" min="1" max="48" value="<?php echo esc_attr( (string) $s['default_limit'] ); ?>" class="small-text"> <?php esc_html_e( 'por página', 'biblioteca-infant' ); ?>
											</td>
										</tr>
										<tr>
											<th><label for="bep_grid_gap"><?php esc_html_e( 'Espaciado / Relleno / Borde', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_grid_gap" name="bep_settings[grid_gap]" min="10" max="48" value="<?php echo esc_attr( (string) $s['grid_gap'] ); ?>" class="small-text" title="Espaciado">px gap &nbsp;
												<input type="number" name="bep_settings[card_padding]" min="8" max="32" value="<?php echo esc_attr( (string) $s['card_padding'] ); ?>" class="small-text" title="Relleno">px pad &nbsp;
												<select name="bep_settings[card_radius]">
													<?php foreach ( array( '0px', '4px', '8px', '12px', '16px', '20px' ) as $r ) : ?>
														<option value="<?php echo esc_attr( $r ); ?>" <?php selected( $s['card_radius'], $r ); ?>><?php echo esc_html( $r ); ?></option>
													<?php endforeach; ?>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_card_view_btn_text"><?php esc_html_e( 'Textos de botones del listado', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" id="bep_card_view_btn_text" name="bep_settings[card_view_btn_text]" value="<?php echo esc_attr( $s['card_view_btn_text'] ); ?>" class="regular-text" placeholder="VER MÁS">
												<input type="text" name="bep_settings[btn_quickview_text]" value="<?php echo esc_attr( $s['btn_quickview_text'] ); ?>" class="regular-text" style="margin-top:6px;" placeholder="Vista rápida">
												<p class="description"><?php esc_html_e( 'Arriba: botón principal de tarjeta. Abajo: botón flotante de vista rápida.', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
										<tr>
											<th><label for="bep_btn_font_size"><?php esc_html_e( 'Tipografía de botones (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_btn_font_size" name="bep_settings[btn_font_size]" min="11" max="22" value="<?php echo esc_attr( (string) $s['btn_font_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[btn_font_weight]">
													<option value="300" <?php selected( $s['btn_font_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['btn_font_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['btn_font_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['btn_font_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['btn_font_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
													<option value="800" <?php selected( $s['btn_font_weight'], '800' ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_color_btn_primary_bg"><?php esc_html_e( 'Botón principal (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" id="bep_color_btn_primary_bg" name="bep_settings[color_btn_primary_bg]" value="<?php echo esc_attr( $s['color_btn_primary_bg'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
												<input type="text" name="bep_settings[color_btn_primary_text]" value="<?php echo esc_attr( $s['color_btn_primary_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón principal HOVER (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[color_btn_primary_hover_bg]" value="<?php echo esc_attr( $s['color_btn_primary_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#152a45">
												<input type="text" name="bep_settings[color_btn_primary_hover_text]" value="<?php echo esc_attr( $s['color_btn_primary_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label for="bep_color_btn_secondary_bg"><?php esc_html_e( 'Botón secundario (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" id="bep_color_btn_secondary_bg" name="bep_settings[color_btn_secondary_bg]" value="<?php echo esc_attr( $s['color_btn_secondary_bg'] ); ?>" class="bep-color-picker" data-default-color="">
												<input type="text" name="bep_settings[color_btn_secondary_text]" value="<?php echo esc_attr( $s['color_btn_secondary_text'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón secundario HOVER (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[color_btn_secondary_hover_bg]" value="<?php echo esc_attr( $s['color_btn_secondary_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
												<input type="text" name="bep_settings[color_btn_secondary_hover_text]" value="<?php echo esc_attr( $s['color_btn_secondary_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Adquirir lista (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[buy_btn_bg]" value="<?php echo esc_attr( $s['buy_btn_bg'] ); ?>" class="bep-color-picker" data-default-color="#4559b3">
												<input type="text" name="bep_settings[buy_btn_text]" value="<?php echo esc_attr( $s['buy_btn_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Adquirir lista HOVER (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[buy_btn_hover_bg]" value="<?php echo esc_attr( $s['buy_btn_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#354694">
												<input type="text" name="bep_settings[buy_btn_hover_text]" value="<?php echo esc_attr( $s['buy_btn_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label for="bep_buy_btn_font_size"><?php esc_html_e( 'Botón Adquirir lista (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_buy_btn_font_size" name="bep_settings[buy_btn_font_size]" min="11" max="24" value="<?php echo esc_attr( (string) $s['buy_btn_font_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[buy_btn_font_weight]">
													<option value="300" <?php selected( $s['buy_btn_font_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['buy_btn_font_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['buy_btn_font_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['buy_btn_font_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['buy_btn_font_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
													<option value="800" <?php selected( $s['buy_btn_font_weight'], '800' ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
									</table>

									<h3 style="margin:14px 0 8px;"><?php esc_html_e( 'Elementos visibles en el listado', 'biblioteca-infant' ); ?></h3>
									<fieldset class="bep-checkbox-stack">
										<label><input type="checkbox" name="bep_settings[card_shadow]" value="1" <?php checked( $s['card_shadow'], 1 ); ?>> <?php esc_html_e( 'Sombra suave en tarjetas', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_search_bar]" value="1" <?php checked( $s['show_search_bar'], 1 ); ?>> <?php esc_html_e( 'Barra de búsqueda instantánea', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_filters]" value="1" <?php checked( $s['show_filters'], 1 ); ?>> <?php esc_html_e( 'Selectores de filtros', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_view_switcher]" value="1" <?php checked( $s['show_view_switcher'], 1 ); ?>> <?php esc_html_e( 'Alternador Cuadrícula / Lista', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_subtitle]" value="1" <?php checked( $s['show_subtitle'], 1 ); ?>> <?php esc_html_e( 'Subtítulo en tarjetas', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_author]" value="1" <?php checked( $s['show_author'], 1 ); ?>> <?php esc_html_e( 'Autor en tarjetas', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_excerpt]" value="1" <?php checked( $s['show_excerpt'], 1 ); ?>> <?php esc_html_e( 'Extracto breve en tarjetas', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_badges]" value="1" <?php checked( $s['show_badges'], 1 ); ?>> <?php esc_html_e( 'Insignias (Año, Nuevo, Gratis, Oferta)', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_quickview]" value="1" <?php checked( $s['show_quickview'], 1 ); ?>> <?php esc_html_e( 'Botón Vista rápida sobre portada', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_downloads]" value="1" <?php checked( $s['show_downloads'], 1 ); ?>> <?php esc_html_e( 'Contador de descargas', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_file_size]" value="1" <?php checked( $s['show_file_size'], 1 ); ?>> <?php esc_html_e( 'Peso y formato del archivo', 'biblioteca-infant' ); ?></label>
										<label><input type="checkbox" name="bep_settings[show_year]" value="1" <?php checked( $s['show_year'], 1 ); ?>> <?php esc_html_e( 'Año de publicación', 'biblioteca-infant' ); ?></label>
									</fieldset>
								</div>
							</div>
						</div>

						<!-- PESTAÑA 2: VISTA INDIVIDUAL -->
						<div id="bep-set-single" class="bep-tab-panel" role="tabpanel">
							<div class="bep-settings-grid">
								<div class="bep-settings-card">
									<h2><span class="dashicons dashicons-book-alt"></span> <?php esc_html_e( 'Portada, Título y Botones (Vista Individual)', 'biblioteca-infant' ); ?></h2>
									<table class="form-table">
										<tr>
											<th><label for="bep_single_title_size"><?php esc_html_e( 'Tamaño del título individual (px)', 'biblioteca-infant' ); ?></label></th>
											<td><input type="number" id="bep_single_title_size" name="bep_settings[single_title_size]" min="22" max="56" value="<?php echo esc_attr( (string) $s['single_title_size'] ); ?>" class="small-text"> px</td>
										</tr>
										<tr>
											<th><label for="bep_color_single_title"><?php esc_html_e( 'Color del título individual', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" id="bep_color_single_title" name="bep_settings[color_single_title]" value="<?php echo esc_attr( $s['color_single_title'] ); ?>" class="bep-color-picker" data-default-color="">
												<p class="description"><?php esc_html_e( 'Vacío hereda el color del tema.', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
										<tr>
											<th><label for="bep_single_title_weight"><?php esc_html_e( 'Grosor del título individual', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_single_title_weight" name="bep_settings[single_title_weight]">
													<option value="300" <?php selected( $s['single_title_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['single_title_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['single_title_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['single_title_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['single_title_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
													<option value="800" <?php selected( $s['single_title_weight'], '800' ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_single_subtitle_size"><?php esc_html_e( 'Subtítulo individual (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_single_subtitle_size" name="bep_settings[single_subtitle_size]" min="13" max="30" value="<?php echo esc_attr( (string) $s['single_subtitle_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[single_subtitle_weight]">
													<option value="300" <?php selected( $s['single_subtitle_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['single_subtitle_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['single_subtitle_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['single_subtitle_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['single_subtitle_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_body_text_size"><?php esc_html_e( 'Texto descripción (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_body_text_size" name="bep_settings[body_text_size]" min="12" max="24" value="<?php echo esc_attr( (string) $s['body_text_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[body_text_weight]">
													<option value="300" <?php selected( $s['body_text_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['body_text_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['body_text_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['body_text_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['body_text_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_single_btn_font_size"><?php esc_html_e( 'Botones Vista Individual (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_single_btn_font_size" name="bep_settings[single_btn_font_size]" min="12" max="24" value="<?php echo esc_attr( (string) $s['single_btn_font_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[single_btn_font_weight]">
													<option value="300" <?php selected( $s['single_btn_font_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['single_btn_font_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['single_btn_font_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['single_btn_font_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['single_btn_font_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
													<option value="800" <?php selected( $s['single_btn_font_weight'], '800' ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'biblioteca-infant' ); ?></option>
												</select>
												<div style="margin-top:8px;">
													<input type="text" name="bep_settings[btn_download_text]" value="<?php echo esc_attr( $s['btn_download_text'] ); ?>" class="regular-text" placeholder="Descargar">
													<input type="text" name="bep_settings[btn_read_text]" value="<?php echo esc_attr( $s['btn_read_text'] ); ?>" class="regular-text" style="margin-top:6px;" placeholder="Leer en línea">
													<p class="description"><?php esc_html_e( 'Textos personalizables para los botones Descargar y Leer en línea.', 'biblioteca-infant' ); ?></p>
												</div>
											</td>
										</tr>
										<tr>
											<th><label for="bep_cover_single_width"><?php esc_html_e( 'Ancho portada individual (px)', 'biblioteca-infant' ); ?></label></th>
											<td><input type="number" id="bep_cover_single_width" name="bep_settings[cover_single_width]" min="220" max="680" value="<?php echo esc_attr( (string) $s['cover_single_width'] ); ?>" class="small-text"> px</td>
										</tr>
										<tr>
											<th><label for="bep_cover_single_height"><?php esc_html_e( 'Alto máx. portada individual (px)', 'biblioteca-infant' ); ?></label></th>
											<td><input type="number" id="bep_cover_single_height" name="bep_settings[cover_single_height]" min="0" max="900" value="<?php echo esc_attr( (string) $s['cover_single_height'] ); ?>" class="small-text"> px <span class="description">(0 = automático)</span></td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón principal (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[single_btn_primary_bg]" value="<?php echo esc_attr( $s['single_btn_primary_bg'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
												<input type="text" name="bep_settings[single_btn_primary_text]" value="<?php echo esc_attr( $s['single_btn_primary_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón principal HOVER (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[single_btn_primary_hover_bg]" value="<?php echo esc_attr( $s['single_btn_primary_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#152a45">
												<input type="text" name="bep_settings[single_btn_primary_hover_text]" value="<?php echo esc_attr( $s['single_btn_primary_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón secundario (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[single_btn_secondary_bg]" value="<?php echo esc_attr( $s['single_btn_secondary_bg'] ); ?>" class="bep-color-picker" data-default-color="">
												<input type="text" name="bep_settings[single_btn_secondary_text]" value="<?php echo esc_attr( $s['single_btn_secondary_text'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón secundario HOVER (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[single_btn_secondary_hover_bg]" value="<?php echo esc_attr( $s['single_btn_secondary_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
												<input type="text" name="bep_settings[single_btn_secondary_hover_text]" value="<?php echo esc_attr( $s['single_btn_secondary_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Adquirir individual (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[single_buy_btn_bg]" value="<?php echo esc_attr( $s['single_buy_btn_bg'] ); ?>" class="bep-color-picker" data-default-color="#4559b3">
												<input type="text" name="bep_settings[single_buy_btn_text]" value="<?php echo esc_attr( $s['single_buy_btn_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Adquirir individual HOVER (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[single_buy_btn_hover_bg]" value="<?php echo esc_attr( $s['single_buy_btn_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#354694">
												<input type="text" name="bep_settings[single_buy_btn_hover_text]" value="<?php echo esc_attr( $s['single_buy_btn_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label for="bep_single_buy_btn_font_size"><?php esc_html_e( 'Botón Adquirir individual (tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_single_buy_btn_font_size" name="bep_settings[single_buy_btn_font_size]" min="12" max="28" value="<?php echo esc_attr( (string) $s['single_buy_btn_font_size'] ); ?>" class="small-text"> px &nbsp;
												<select name="bep_settings[single_buy_btn_font_weight]">
													<option value="300" <?php selected( $s['single_buy_btn_font_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
													<option value="400" <?php selected( $s['single_buy_btn_font_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
													<option value="500" <?php selected( $s['single_buy_btn_font_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
													<option value="600" <?php selected( $s['single_buy_btn_font_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
													<option value="700" <?php selected( $s['single_buy_btn_font_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
													<option value="800" <?php selected( $s['single_buy_btn_font_weight'], '800' ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_biblio_btn_label"><?php esc_html_e( 'Botón Ficha Bibliográfica (texto / tamaño / grosor)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" id="bep_biblio_btn_label" name="bep_settings[biblio_btn_label]" value="<?php echo esc_attr( $s['biblio_btn_label'] ); ?>" class="regular-text" placeholder="Ficha Bibliográfica">
												<div style="margin-top:6px;">
													<input type="number" name="bep_settings[biblio_btn_font_size]" min="11" max="22" value="<?php echo esc_attr( (string) $s['biblio_btn_font_size'] ); ?>" class="small-text"> px &nbsp;
													<select name="bep_settings[biblio_btn_font_weight]">
														<option value="300" <?php selected( $s['biblio_btn_font_weight'], '300' ); ?>><?php esc_html_e( 'Delgado (300)', 'biblioteca-infant' ); ?></option>
														<option value="400" <?php selected( $s['biblio_btn_font_weight'], '400' ); ?>><?php esc_html_e( 'Normal (400)', 'biblioteca-infant' ); ?></option>
														<option value="500" <?php selected( $s['biblio_btn_font_weight'], '500' ); ?>><?php esc_html_e( 'Medio (500)', 'biblioteca-infant' ); ?></option>
														<option value="600" <?php selected( $s['biblio_btn_font_weight'], '600' ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'biblioteca-infant' ); ?></option>
														<option value="700" <?php selected( $s['biblio_btn_font_weight'], '700' ); ?>><?php esc_html_e( 'Negrita (700)', 'biblioteca-infant' ); ?></option>
														<option value="800" <?php selected( $s['biblio_btn_font_weight'], '800' ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'biblioteca-infant' ); ?></option>
													</select>
												</div>
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Ficha Bibliográfica (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[biblio_btn_bg]" value="<?php echo esc_attr( $s['biblio_btn_bg'] ); ?>" class="bep-color-picker" data-default-color="#f8fafc">
												<input type="text" name="bep_settings[biblio_btn_text]" value="<?php echo esc_attr( $s['biblio_btn_text'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Ficha HOVER (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[biblio_btn_hover_bg]" value="<?php echo esc_attr( $s['biblio_btn_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#4559b3">
												<input type="text" name="bep_settings[biblio_btn_hover_text]" value="<?php echo esc_attr( $s['biblio_btn_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Compartir (fondo / ícono)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[share_btn_bg]" value="<?php echo esc_attr( $s['share_btn_bg'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
												<input type="text" name="bep_settings[share_btn_text]" value="<?php echo esc_attr( $s['share_btn_text'] ); ?>" class="bep-color-picker" data-default-color="#4559b3">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Botón Compartir HOVER (fondo / ícono)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[share_btn_hover_bg]" value="<?php echo esc_attr( $s['share_btn_hover_bg'] ); ?>" class="bep-color-picker" data-default-color="#4559b3">
												<input type="text" name="bep_settings[share_btn_hover_text]" value="<?php echo esc_attr( $s['share_btn_hover_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><?php esc_html_e( 'Íconos Lucide en botones', 'biblioteca-infant' ); ?></th>
											<td>
												<label style="display:block;margin-bottom:8px;">
													<input type="checkbox" name="bep_settings[show_btn_icons]" value="1" <?php checked( $s['show_btn_icons'], 1 ); ?>>
													<?php esc_html_e( 'Mostrar íconos en todos los botones', 'biblioteca-infant' ); ?>
												</label>
												<div style="margin-bottom:10px;">
													<input type="number" name="bep_settings[btn_icon_size]" min="12" max="28" value="<?php echo esc_attr( (string) $s['btn_icon_size'] ); ?>" class="small-text"> px botones lista &nbsp;
													<input type="number" name="bep_settings[single_icon_size]" min="12" max="36" value="<?php echo esc_attr( (string) $s['single_icon_size'] ); ?>" class="small-text"> px íconos vista individual &nbsp;
													<input type="text" name="bep_settings[btn_icon_color]" value="<?php echo esc_attr( $s['btn_icon_color'] ); ?>" class="bep-color-picker" data-default-color="">
												</div>
												<?php
												$icon_lib    = BEP_Plugin::get_icon_library();
												$icon_fields = array(
													'icon_view'     => __( 'Botón VER MÁS', 'biblioteca-infant' ),
													'icon_download' => __( 'Botón Descargar', 'biblioteca-infant' ),
													'icon_read'     => __( 'Botón Leer en línea', 'biblioteca-infant' ),
													'icon_buy'      => __( 'Botón Comprar / Adquirir', 'biblioteca-infant' ),
													'icon_biblio'   => __( 'Botón Ficha Bibliográfica', 'biblioteca-infant' ),
													'icon_back'     => __( 'Botón Volver a publicaciones', 'biblioteca-infant' ),
												);
												?>
												<div class="bep-visual-icon-pickers">
													<?php foreach ( $icon_fields as $icon_key => $icon_label ) : ?>
														<div class="bep-icon-picker-group">
															<span class="bep-icon-picker-label"><?php echo esc_html( $icon_label ); ?></span>
															<div class="bep-icon-picker-grid">
																<?php foreach ( $icon_lib as $slug => $meta ) : ?>
																	<label class="bep-icon-tile" title="<?php echo esc_attr( $meta['label'] ); ?>">
																		<input type="radio" name="bep_settings[<?php echo esc_attr( $icon_key ); ?>]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $s[ $icon_key ], $slug ); ?>>
																		<span class="bep-icon-tile-box">
																			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $meta['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
																		</span>
																	</label>
																<?php endforeach; ?>
															</div>
														</div>
													<?php endforeach; ?>
												</div>
												<p class="description"><?php esc_html_e( 'Haz clic directamente en el ícono gráfico deseado para cada botón. Color vacío hereda el color del botón.', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
										<tr>
											<th><label for="bep_catalog_url"><?php esc_html_e( 'Botón "Volver a las publicaciones"', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="url" id="bep_catalog_url" name="bep_settings[catalog_url]" value="<?php echo esc_url( $s['catalog_url'] ); ?>" class="regular-text" placeholder="https://tusitio.org/publicaciones/">
												<input type="text" name="bep_settings[back_btn_text]" value="<?php echo esc_attr( $s['back_btn_text'] ); ?>" class="regular-text" style="margin-top:6px;" placeholder="Volver a las publicaciones">
												<p class="description"><?php esc_html_e( 'URL de la página donde colocaste [biblioteca_infant].', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
										<tr>
											<th><?php esc_html_e( 'Secciones de vista individual', 'biblioteca-infant' ); ?></th>
											<td>
												<fieldset class="bep-checkbox-stack">
													<label><input type="checkbox" name="bep_settings[show_apa_citation]" value="1" <?php checked( $s['show_apa_citation'], 1 ); ?>> <?php esc_html_e( 'Mostrar botón "Citar esta publicación (APA)"', 'biblioteca-infant' ); ?></label>
													<label><input type="checkbox" name="bep_settings[show_related]" value="1" <?php checked( $s['show_related'], 1 ); ?>> <?php esc_html_e( 'Mostrar sección "Publicaciones relacionadas"', 'biblioteca-infant' ); ?></label>
												</fieldset>
												<div style="margin-top:8px;">
													<label for="bep_related_count" style="font-weight:600;"><?php esc_html_e( 'Cantidad de publicaciones relacionadas:', 'biblioteca-infant' ); ?></label>
													<select id="bep_related_count" name="bep_settings[related_count]">
														<option value="2" <?php selected( (int) $s['related_count'], 2 ); ?>><?php esc_html_e( '2 publicaciones', 'biblioteca-infant' ); ?></option>
														<option value="3" <?php selected( (int) $s['related_count'], 3 ); ?>><?php esc_html_e( '3 publicaciones (recomendado)', 'biblioteca-infant' ); ?></option>
														<option value="4" <?php selected( (int) $s['related_count'], 4 ); ?>><?php esc_html_e( '4 publicaciones', 'biblioteca-infant' ); ?></option>
													</select>
												</div>
											</td>
										</tr>
										<tr>
											<th><label for="bep_coming_soon_default_text"><?php esc_html_e( 'Aviso "Próximamente / En proceso"', 'biblioteca-infant' ); ?></label></th>
											<td>
												<label style="display:block;margin-bottom:8px;">
													<input type="checkbox" name="bep_settings[enable_coming_soon_notice]" value="1" <?php checked( $s['enable_coming_soon_notice'], 1 ); ?>>
													<strong><?php esc_html_e( 'Activar aviso de advertencia para publicaciones marcadas "En proceso"', 'biblioteca-infant' ); ?></strong>
												</label>
												<textarea id="bep_coming_soon_default_text" name="bep_settings[coming_soon_default_text]" rows="3" class="large-text"><?php echo esc_textarea( $s['coming_soon_default_text'] ); ?></textarea>
												<p class="description"><?php esc_html_e( 'Texto por defecto que se muestra con ícono de advertencia cuando una publicación se marca "En proceso / Próximamente". Puede personalizarse por publicación.', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
									</table>
								</div>

								<div class="bep-settings-card">
									<h2><span class="dashicons dashicons-sort"></span> <?php esc_html_e( 'Orden de la Ficha Bibliográfica y Lector PDF.js', 'biblioteca-infant' ); ?></h2>
									<p class="description" style="margin-top:0;"><?php esc_html_e( 'Arrastra los campos para definir el orden exacto en que se mostrarán en el pop-up de la Ficha Bibliográfica:', 'biblioteca-infant' ); ?></p>
									<input type="hidden" id="bep_biblio_order" name="bep_settings[biblio_order]" value="<?php echo esc_attr( implode( ',', $saved_order ) ); ?>">
									<ul id="bep_biblio_sortable" class="bep-sortable-list">
										<?php foreach ( $saved_order as $field_key ) : ?>
											<li class="bep-sortable-item" data-key="<?php echo esc_attr( $field_key ); ?>">
												<span class="dashicons dashicons-menu"></span>
												<span><?php echo esc_html( $biblio_map[ $field_key ] ); ?></span>
											</li>
										<?php endforeach; ?>
									</ul>

									<hr class="bep-divider">
									<table class="form-table">
										<tr>
											<th><label for="bep_pdf_reader_mode"><?php esc_html_e( 'Motor de lectura PDF', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_pdf_reader_mode" name="bep_settings[pdf_reader_mode]">
													<option value="pdfjs" <?php selected( $s['pdf_reader_mode'], 'pdfjs' ); ?>><?php esc_html_e( 'PDF.js Local (recomendado)', 'biblioteca-infant' ); ?></option>
													<option value="iframe" <?php selected( $s['pdf_reader_mode'], 'iframe' ); ?>><?php esc_html_e( 'Visor nativo del navegador (iframe)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><?php esc_html_e( 'Atributos de PDF.js', 'biblioteca-infant' ); ?></th>
											<td>
												<fieldset class="bep-checkbox-stack">
													<label><input type="checkbox" name="bep_settings[pdf_enable_zoom]" value="1" <?php checked( $s['pdf_enable_zoom'], 1 ); ?>> <?php esc_html_e( 'Controles de Zoom', 'biblioteca-infant' ); ?></label>
													<label><input type="checkbox" name="bep_settings[pdf_enable_search]" value="1" <?php checked( $s['pdf_enable_search'], 1 ); ?>> <?php esc_html_e( 'Buscador dentro del PDF', 'biblioteca-infant' ); ?></label>
													<label><input type="checkbox" name="bep_settings[pdf_enable_spread]" value="1" <?php checked( $s['pdf_enable_spread'], 1 ); ?>> <?php esc_html_e( 'Modo Libro (doble página)', 'biblioteca-infant' ); ?></label>
													<label><input type="checkbox" name="bep_settings[pdf_spread_default]" value="1" <?php checked( $s['pdf_spread_default'], 1 ); ?>> <?php esc_html_e( 'Iniciar en doble página por defecto', 'biblioteca-infant' ); ?></label>
													<label><input type="checkbox" name="bep_settings[pdf_enable_fullscreen]" value="1" <?php checked( $s['pdf_enable_fullscreen'], 1 ); ?>> <?php esc_html_e( 'Pantalla completa', 'biblioteca-infant' ); ?></label>
													<label><input type="checkbox" name="bep_settings[pdf_enable_night]" value="1" <?php checked( $s['pdf_enable_night'], 1 ); ?>> <?php esc_html_e( 'Habilitar botón Modo Noche', 'biblioteca-infant' ); ?></label>
													<label><input type="checkbox" name="bep_settings[pdf_night_default]" value="1" <?php checked( $s['pdf_night_default'], 1 ); ?>> <?php esc_html_e( 'Iniciar en Modo Noche por defecto', 'biblioteca-infant' ); ?></label>
												</fieldset>
											</td>
										</tr>
										<tr>
											<th><label for="bep_paid_preview_pages"><?php esc_html_e( 'Hojas de muestra (publicaciones de pago)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="number" id="bep_paid_preview_pages" name="bep_settings[paid_preview_pages]" min="0" max="20" value="<?php echo esc_attr( (string) $s['paid_preview_pages'] ); ?>" class="small-text">
												<span><?php esc_html_e( 'páginas', 'biblioteca-infant' ); ?></span>
												<p class="description"><?php esc_html_e( 'Cantidad de páginas que se muestran como vista previa gratuita cuando una publicación está a la venta (ej. 2 o 3). Usa 0 para desactivar la muestra.', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
									</table>
								</div>
							</div>
						</div>

						<!-- PESTAÑA 3: COLORES GLOBALES Y COMERCIO -->
						<div id="bep-set-global" class="bep-tab-panel" role="tabpanel">
							<div class="bep-settings-grid">
								<div class="bep-settings-card">
									<h2><span class="dashicons dashicons-art"></span> <?php esc_html_e( 'Colores Globales y Fuente', 'biblioteca-infant' ); ?></h2>
									<table class="form-table">
										<tr>
											<th><?php esc_html_e( 'Vincular al tema WordPress', 'biblioteca-infant' ); ?></th>
											<td>
												<label>
													<input type="checkbox" name="bep_settings[use_theme_colors]" value="1" <?php checked( $s['use_theme_colors'], 1 ); ?>>
													<?php esc_html_e( 'Heredar color de texto general del tema activo', 'biblioteca-infant' ); ?>
												</label>
											</td>
										</tr>
										<tr>
											<th><label for="bep_font_family"><?php esc_html_e( 'Fuente tipográfica', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_font_family" name="bep_settings[font_family]">
													<option value="inherit" <?php selected( $s['font_family'], 'inherit' ); ?>><?php esc_html_e( 'Heredar fuente del tema WordPress', 'biblioteca-infant' ); ?></option>
													<option value="sans" <?php selected( $s['font_family'], 'sans' ); ?>><?php esc_html_e( 'Sans-serif moderna', 'biblioteca-infant' ); ?></option>
													<option value="serif" <?php selected( $s['font_family'], 'serif' ); ?>><?php esc_html_e( 'Serif editorial', 'biblioteca-infant' ); ?></option>
													<option value="geometric" <?php selected( $s['font_family'], 'geometric' ); ?>><?php esc_html_e( 'Geométrica', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_color_primary"><?php esc_html_e( 'Color primario', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_color_primary" name="bep_settings[color_primary]" value="<?php echo esc_attr( $s['color_primary'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f"></td>
										</tr>
										<tr>
											<th><label for="bep_color_secondary"><?php esc_html_e( 'Color secundario / Año', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_color_secondary" name="bep_settings[color_secondary]" value="<?php echo esc_attr( $s['color_secondary'] ); ?>" class="bep-color-picker" data-default-color="#c89b3c"></td>
										</tr>
										<tr>
											<th><label for="bep_color_card_bg"><?php esc_html_e( 'Fondo de tarjetas', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_color_card_bg" name="bep_settings[color_card_bg]" value="<?php echo esc_attr( $s['color_card_bg'] ); ?>" class="bep-color-picker" data-default-color="#ffffff"></td>
										</tr>
										<tr>
											<th><label for="bep_color_surface_bg"><?php esc_html_e( 'Fondo de paneles', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_color_surface_bg" name="bep_settings[color_surface_bg]" value="<?php echo esc_attr( $s['color_surface_bg'] ); ?>" class="bep-color-picker" data-default-color="#f8fafc"></td>
										</tr>
										<tr>
											<th><label for="bep_color_text"><?php esc_html_e( 'Color texto principal', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_color_text" name="bep_settings[color_text]" value="<?php echo esc_attr( $s['color_text'] ); ?>" class="bep-color-picker" data-default-color="#1f2937"></td>
										</tr>
										<tr>
											<th><label for="bep_color_muted"><?php esc_html_e( 'Color texto secundario', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_color_muted" name="bep_settings[color_muted]" value="<?php echo esc_attr( $s['color_muted'] ); ?>" class="bep-color-picker" data-default-color="#64748b"></td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Etiqueta Año (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[badge_year_bg]" value="<?php echo esc_attr( $s['badge_year_bg'] ); ?>" class="bep-color-picker" data-default-color="#c89b3c">
												<input type="text" name="bep_settings[badge_year_text]" value="<?php echo esc_attr( $s['badge_year_text'] ); ?>" class="bep-color-picker" data-default-color="#111827">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Etiqueta Tipo (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[tag_tipo_bg]" value="<?php echo esc_attr( $s['tag_tipo_bg'] ); ?>" class="bep-color-picker" data-default-color="#e0e7ff">
												<input type="text" name="bep_settings[tag_tipo_text]" value="<?php echo esc_attr( $s['tag_tipo_text'] ); ?>" class="bep-color-picker" data-default-color="#1e3a8a">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Etiqueta Línea de Acción (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[tag_linea_bg]" value="<?php echo esc_attr( $s['tag_linea_bg'] ); ?>" class="bep-color-picker" data-default-color="#d1fae5">
												<input type="text" name="bep_settings[tag_linea_text]" value="<?php echo esc_attr( $s['tag_linea_text'] ); ?>" class="bep-color-picker" data-default-color="#065f46">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Etiqueta Versión (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[tag_version_bg]" value="<?php echo esc_attr( $s['tag_version_bg'] ); ?>" class="bep-color-picker" data-default-color="#e0f2fe">
												<input type="text" name="bep_settings[tag_version_text]" value="<?php echo esc_attr( $s['tag_version_text'] ); ?>" class="bep-color-picker" data-default-color="#075985">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Insignia Nuevo (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[badge_new_bg]" value="<?php echo esc_attr( $s['badge_new_bg'] ); ?>" class="bep-color-picker" data-default-color="#1e3a5f">
												<input type="text" name="bep_settings[badge_new_text]" value="<?php echo esc_attr( $s['badge_new_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Insignia Gratis (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[color_free_badge]" value="<?php echo esc_attr( $s['color_free_badge'] ); ?>" class="bep-color-picker" data-default-color="#0f766e">
												<input type="text" name="bep_settings[badge_free_text]" value="<?php echo esc_attr( $s['badge_free_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
										<tr>
											<th><label><?php esc_html_e( 'Insignia Oferta (fondo / texto)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<input type="text" name="bep_settings[color_sale_badge]" value="<?php echo esc_attr( $s['color_sale_badge'] ); ?>" class="bep-color-picker" data-default-color="#dc2626">
												<input type="text" name="bep_settings[badge_sale_text]" value="<?php echo esc_attr( $s['badge_sale_text'] ); ?>" class="bep-color-picker" data-default-color="#ffffff">
											</td>
										</tr>
									</table>
								</div>

								<div class="bep-settings-card">
									<h2><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Moneda, WhatsApp y Aviso Sin Fines de Lucro', 'biblioteca-infant' ); ?></h2>
									<table class="form-table">
										<tr>
											<th><label for="bep_currency_symbol"><?php esc_html_e( 'Símbolo de moneda', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_currency_symbol" name="bep_settings[currency_symbol]" value="<?php echo esc_attr( $s['currency_symbol'] ); ?>" class="small-text" placeholder="S/"></td>
										</tr>
										<tr>
											<th><label for="bep_currency_position"><?php esc_html_e( 'Posición del símbolo', 'biblioteca-infant' ); ?></label></th>
											<td>
												<select id="bep_currency_position" name="bep_settings[currency_position]">
													<option value="before" <?php selected( $s['currency_position'], 'before' ); ?>><?php esc_html_e( 'Antes (S/ 45.00)', 'biblioteca-infant' ); ?></option>
													<option value="after" <?php selected( $s['currency_position'], 'after' ); ?>><?php esc_html_e( 'Después (45.00 €)', 'biblioteca-infant' ); ?></option>
												</select>
											</td>
										</tr>
										<tr>
											<th><label for="bep_whatsapp_number"><?php esc_html_e( 'WhatsApp predeterminado', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_whatsapp_number" name="bep_settings[whatsapp_number]" value="<?php echo esc_attr( $s['whatsapp_number'] ); ?>" class="regular-text" placeholder="51999999999"></td>
										</tr>
										<tr>
											<th><label for="bep_whatsapp_message"><?php esc_html_e( 'Plantilla de mensaje WhatsApp', 'biblioteca-infant' ); ?></label></th>
											<td><input type="text" id="bep_whatsapp_message" name="bep_settings[whatsapp_message]" value="<?php echo esc_attr( $s['whatsapp_message'] ); ?>" class="large-text"></td>
										</tr>
										<tr>
											<th><label for="bep_nonprofit_notice_text"><?php esc_html_e( 'Mensaje solidario (publicaciones de pago)', 'biblioteca-infant' ); ?></label></th>
											<td>
												<label style="display:block;margin-bottom:8px;">
													<input type="checkbox" name="bep_settings[show_nonprofit_notice]" value="1" <?php checked( $s['show_nonprofit_notice'], 1 ); ?>>
													<strong><?php esc_html_e( 'Mostrar mensaje solidario en publicaciones a la venta', 'biblioteca-infant' ); ?></strong>
												</label>
												<textarea id="bep_nonprofit_notice_text" name="bep_settings[nonprofit_notice_text]" rows="3" class="large-text"><?php echo esc_textarea( $s['nonprofit_notice_text'] ); ?></textarea>
												<div style="margin-top:8px;">
													<span class="description" style="display:block;margin-bottom:4px;"><?php esc_html_e( 'Colores del recuadro solidario (Fondo / Texto / Borde):', 'biblioteca-infant' ); ?></span>
													<input type="text" name="bep_settings[nonprofit_notice_bg]" value="<?php echo esc_attr( $s['nonprofit_notice_bg'] ); ?>" class="bep-color-picker" data-default-color="#fffdf7">
													<input type="text" name="bep_settings[nonprofit_notice_text_color]" value="<?php echo esc_attr( $s['nonprofit_notice_text_color'] ); ?>" class="bep-color-picker" data-default-color="#78350f">
													<input type="text" name="bep_settings[nonprofit_notice_border]" value="<?php echo esc_attr( $s['nonprofit_notice_border'] ); ?>" class="bep-color-picker" data-default-color="#e5c98a">
												</div>
												<div style="margin-top:10px;">
													<span class="description" style="display:block;margin-bottom:4px;"><?php esc_html_e( 'Ícono del mensaje solidario (tamaño / color / selección):', 'biblioteca-infant' ); ?></span>
													<input type="number" name="bep_settings[nonprofit_notice_icon_size]" min="14" max="44" value="<?php echo esc_attr( (string) $s['nonprofit_notice_icon_size'] ); ?>" class="small-text"> px &nbsp;
													<input type="text" name="bep_settings[nonprofit_notice_icon_color]" value="<?php echo esc_attr( $s['nonprofit_notice_icon_color'] ); ?>" class="bep-color-picker" data-default-color="#c89b3c">
													<?php $np_icon_lib = BEP_Plugin::get_icon_library(); ?>
													<div class="bep-icon-picker-grid" style="margin-top:6px;">
														<?php foreach ( $np_icon_lib as $slug => $meta ) : ?>
															<label class="bep-icon-tile" title="<?php echo esc_attr( $meta['label'] ); ?>">
																<input type="radio" name="bep_settings[nonprofit_notice_icon]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $s['nonprofit_notice_icon'], $slug ); ?>>
																<span class="bep-icon-tile-box">
																	<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $meta['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
																</span>
															</label>
														<?php endforeach; ?>
													</div>
												</div>
											</td>
										</tr>
										<tr>
											<th><?php esc_html_e( 'Opciones de pago (debajo del mensaje solidario)', 'biblioteca-infant' ); ?></th>
											<td>
												<label style="display:block;margin-bottom:10px;">
													<input type="checkbox" id="bep_show_payment_methods" name="bep_settings[show_payment_methods]" value="1" <?php checked( $s['show_payment_methods'], 1 ); ?>>
													<strong><?php esc_html_e( 'Mostrar íconos de carteras / apps de pago en publicaciones a la venta', 'biblioteca-infant' ); ?></strong>
												</label>
												<div style="margin-bottom:10px;">
													<label for="bep_payment_methods_title" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Etiqueta / título opcional', 'biblioteca-infant' ); ?></label>
													<input type="text" id="bep_payment_methods_title" name="bep_settings[payment_methods_title]" value="<?php echo esc_attr( $s['payment_methods_title'] ); ?>" class="regular-text" placeholder="Medios de pago disponibles:">
												</div>
												<div style="margin-bottom:10px;">
													<label for="bep_payment_methods_icon_height" style="font-weight:600;"><?php esc_html_e( 'Tamaño (alto) de los íconos / imágenes:', 'biblioteca-infant' ); ?></label>
													<input type="number" id="bep_payment_methods_icon_height" name="bep_settings[payment_methods_icon_height]" min="16" max="90" value="<?php echo esc_attr( (string) $s['payment_methods_icon_height'] ); ?>" class="small-text"> px
												</div>
												<?php
												$pm_ids = array_values(
													array_filter(
														array_map( 'absint', explode( ',', (string) $s['payment_methods_icons'] ) )
													)
												);
												?>
												<input type="hidden" id="bep_payment_methods_icons" name="bep_settings[payment_methods_icons]" value="<?php echo esc_attr( implode( ',', $pm_ids ) ); ?>">
												<div id="bep_payment_icons_list" class="bep-payment-icons-admin-list">
													<?php foreach ( $pm_ids as $pm_id ) : ?>
														<?php $pm_url = wp_get_attachment_image_url( $pm_id, 'thumbnail' ); ?>
														<?php if ( $pm_url ) : ?>
															<div class="bep-payment-icon-item" data-id="<?php echo esc_attr( (string) $pm_id ); ?>">
																<img src="<?php echo esc_url( $pm_url ); ?>" alt="">
																<button type="button" class="bep-payment-icon-remove" title="<?php esc_attr_e( 'Quitar', 'biblioteca-infant' ); ?>">&times;</button>
															</div>
														<?php endif; ?>
													<?php endforeach; ?>
												</div>
												<button type="button" class="button button-secondary" id="bep_add_payment_icons_btn" style="margin-top:8px;">
													+ <?php esc_html_e( 'Subir / seleccionar íconos de pago', 'biblioteca-infant' ); ?>
												</button>
												<p class="description"><?php esc_html_e( 'Sube logos de Yape, Plin, BCP, Visa, PayPal, etc. (PNG/SVG recomendados). Desactivado por defecto.', 'biblioteca-infant' ); ?></p>
											</td>
										</tr>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>

				<?php submit_button( __( 'Guardar personalización', 'biblioteca-infant' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renderiza la página de Estadísticas y Exportación CSV.
	 */
	public function render_statistics_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'      => 'bep_publicacion',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$total_publications = count( $posts );
		$total_downloads    = 0;
		$total_views        = 0;
		$total_buy_clicks   = 0;
		$total_shares       = 0;
		$rows               = array();

		foreach ( $posts as $p ) {
			$data              = BEP_Plugin::get_publication_data( $p->ID );
			$total_downloads  += (int) $data['downloads'];
			$total_views      += (int) $data['views'];
			$total_buy_clicks += (int) $data['buy_clicks'];
			$total_shares     += (int) $data['shares'];
			$rows[]            = $data;
		}

		usort(
			$rows,
			static function ( array $a, array $b ): int {
				$score_a = (int) $a['downloads'] + (int) $a['buy_clicks'];
				$score_b = (int) $b['downloads'] + (int) $b['buy_clicks'];
				if ( $score_b !== $score_a ) {
					return $score_b <=> $score_a;
				}
				return (int) $b['views'] <=> (int) $a['views'];
			}
		);

		$export_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=bep_export_csv' ),
			'bep_export_csv_action',
			'bep_export_nonce'
		);
		?>
		<div class="wrap bep-admin-page">
			<div class="bep-admin-header">
				<div>
					<h1><?php esc_html_e( 'Biblioteca INFANT — Estadísticas', 'biblioteca-infant' ); ?></h1>
					<p class="description"><?php esc_html_e( 'Resumen de rendimiento del catálogo editorial de INFANT: descargas gratuitas, clics en compra y vistas.', 'biblioteca-infant' ); ?></p>
				</div>
				<div>
					<a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary button-hero">
						<span class="dashicons dashicons-media-spreadsheet" style="vertical-align:middle;margin-right:6px;"></span>
						<?php esc_html_e( 'Exportar reporte a CSV', 'biblioteca-infant' ); ?>
					</a>
				</div>
			</div>

			<div class="bep-kpi-grid">
				<div class="bep-kpi-card">
					<span class="bep-kpi-label"><?php esc_html_e( 'Publicaciones activas', 'biblioteca-infant' ); ?></span>
					<strong class="bep-kpi-value"><?php echo esc_html( number_format_i18n( $total_publications ) ); ?></strong>
				</div>
				<div class="bep-kpi-card">
					<span class="bep-kpi-label"><?php esc_html_e( 'Descargas gratuitas', 'biblioteca-infant' ); ?></span>
					<strong class="bep-kpi-value"><?php echo esc_html( number_format_i18n( $total_downloads ) ); ?></strong>
				</div>
				<div class="bep-kpi-card">
					<span class="bep-kpi-label"><?php esc_html_e( 'Clics en compra', 'biblioteca-infant' ); ?></span>
					<strong class="bep-kpi-value"><?php echo esc_html( number_format_i18n( $total_buy_clicks ) ); ?></strong>
				</div>
				<div class="bep-kpi-card">
					<span class="bep-kpi-label"><?php esc_html_e( 'Vistas / Lecturas totales', 'biblioteca-infant' ); ?></span>
					<strong class="bep-kpi-value"><?php echo esc_html( number_format_i18n( $total_views ) ); ?></strong>
				</div>
				<div class="bep-kpi-card">
					<span class="bep-kpi-label"><?php esc_html_e( 'Veces compartido', 'biblioteca-infant' ); ?></span>
					<strong class="bep-kpi-value"><?php echo esc_html( number_format_i18n( $total_shares ) ); ?></strong>
				</div>
			</div>

			<div class="bep-settings-card" style="margin-top:20px;">
				<h2><?php esc_html_e( 'Publicaciones más descargadas y vistas', 'biblioteca-infant' ); ?></h2>
				<?php if ( empty( $rows ) ) : ?>
					<p><?php esc_html_e( 'Aún no hay publicaciones registradas.', 'biblioteca-infant' ); ?></p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:26%;"><?php esc_html_e( 'Título', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Tipo', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Versión', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Modalidad', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Precio', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Descargas', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Clics compra', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Vistas', 'biblioteca-infant' ); ?></th>
								<th><?php esc_html_e( 'Compartidos', 'biblioteca-infant' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<?php $tipos_str = implode( ', ', wp_list_pluck( $row['tipos'], 'name' ) ); ?>
								<tr>
									<td>
										<strong><a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ?: '#' ); ?>"><?php echo esc_html( $row['title'] ); ?></a></strong>
										<?php if ( '' !== $row['author'] ) : ?>
											<br><small style="color:#64748b;"><?php echo esc_html( $row['author'] ); ?></small>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $tipos_str ?: '—' ); ?></td>
									<td><?php echo esc_html( $row['version'] ); ?></td>
									<td>
										<?php if ( 'paid' === $row['modality'] ) : ?>
											<span class="bep-admin-badge bep-admin-badge--paid"><?php esc_html_e( 'De pago', 'biblioteca-infant' ); ?></span>
										<?php else : ?>
											<span class="bep-admin-badge bep-admin-badge--free"><?php esc_html_e( 'Gratuito', 'biblioteca-infant' ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( 'paid' === $row['modality'] ? ( $row['effective_price_fmt'] ?: '—' ) : __( 'Gratis', 'biblioteca-infant' ) ); ?></td>
									<td><strong><?php echo esc_html( number_format_i18n( $row['downloads'] ) ); ?></strong></td>
									<td><strong><?php echo esc_html( number_format_i18n( $row['buy_clicks'] ) ); ?></strong></td>
									<td><?php echo esc_html( number_format_i18n( $row['views'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $row['shares'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Genera y descarga el reporte CSV codificado en UTF-8 con BOM para Excel.
	 */
	public function handle_csv_export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para exportar este reporte.', 'biblioteca-infant' ), 403 );
		}

		if ( ! isset( $_GET['bep_export_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['bep_export_nonce'] ) ), 'bep_export_csv_action' ) ) {
			wp_die( esc_html__( 'Enlace de exportación caducado o inválido.', 'biblioteca-infant' ), 403 );
		}

		$posts = get_posts(
			array(
				'post_type'      => 'bep_publicacion',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$filename = 'reporte-biblioteca-infant-' . gmdate( 'Y-m-d-His' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		fwrite( $output, "\xEF\xBB\xBF" );

		fputcsv(
			$output,
			array(
				'ID',
				'Título',
				'Subtítulo',
				'Autor',
				'Co-autor',
				'Tipo',
				'Líneas de Acción',
				'Derechos de Edición',
				'Año',
				'País',
				'Idioma',
				'Versión',
				'Modalidad',
				'Precio',
				'Descargas',
				'Clics en Compra',
				'Vistas',
				'Compartidos',
			)
		);

		foreach ( $posts as $p ) {
			$data      = BEP_Plugin::get_publication_data( $p->ID );
			$tipos     = implode( ', ', wp_list_pluck( $data['tipos'], 'name' ) );
			$lineas    = implode( ', ', wp_list_pluck( $data['lineas_accion'], 'name' ) );
			$modalidad = 'paid' === $data['modality'] ? 'De pago' : 'Gratuito';
			$precio    = 'paid' === $data['modality'] ? $data['effective_price_fmt'] : 'Gratis';

			fputcsv(
				$output,
				array(
					$data['id'],
					self::escape_csv_cell( (string) $data['title'] ),
					self::escape_csv_cell( (string) $data['subtitle'] ),
					self::escape_csv_cell( (string) $data['author'] ),
					self::escape_csv_cell( (string) $data['coauthor'] ),
					self::escape_csv_cell( $tipos ),
					self::escape_csv_cell( $lineas ),
					self::escape_csv_cell( (string) $data['publisher'] ),
					self::escape_csv_cell( (string) $data['year'] ),
					self::escape_csv_cell( (string) $data['country'] ),
					self::escape_csv_cell( (string) $data['language'] ),
					self::escape_csv_cell( (string) $data['version'] ),
					$modalidad,
					self::escape_csv_cell( (string) $precio ),
					(int) $data['downloads'],
					(int) $data['buy_clicks'],
					(int) $data['views'],
					(int) $data['shares'],
				)
			);
		}

		fclose( $output );
		exit;
	}

	/**
	 * Renderiza la página interna de Autoría e Información del Plugin (solo administradores).
	 */
	public function render_about_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$icon_url = BEP_PLUGIN_URL . 'assets/images/plugin-icon.svg';
		?>
		<div class="wrap bep-admin-page">
			<div class="bep-about-hero">
				<img src="<?php echo esc_url( $icon_url ); ?>" alt="Biblioteca INFANT" class="bep-about-logo">
				<div>
					<h1><?php esc_html_e( 'Biblioteca INFANT', 'biblioteca-infant' ); ?> <span class="bep-about-version">v<?php echo esc_html( BEP_VERSION ); ?></span></h1>
					<p class="bep-about-tagline"><?php esc_html_e( 'Catálogo editorial digital y repositorio institucional autónomo para WordPress.', 'biblioteca-infant' ); ?></p>
				</div>
			</div>

			<div class="bep-about-grid">
				<div class="bep-settings-card bep-about-card">
					<h2><span class="dashicons dashicons-admin-users"></span> <?php esc_html_e( 'Autoría y Soporte Técnico', 'biblioteca-infant' ); ?></h2>
					<table class="form-table bep-about-table">
						<tr>
							<th><?php esc_html_e( 'Autor / Desarrollador', 'biblioteca-infant' ); ?></th>
							<td><strong>Abel Daza</strong></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Contacto directo (WhatsApp)', 'biblioteca-infant' ); ?></th>
							<td>
								<a href="https://wa.me/51994447715" target="_blank" rel="noopener noreferrer" class="button button-primary">
									+51 994 447 715 — <?php esc_html_e( 'Contactar por WhatsApp', 'biblioteca-infant' ); ?>
								</a>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Licencia', 'biblioteca-infant' ); ?></th>
							<td>GPL v2 or later — <?php esc_html_e( 'Desarrollado a medida para INFANT', 'biblioteca-infant' ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Versión instalada', 'biblioteca-infant' ); ?></th>
							<td><code><?php echo esc_html( BEP_VERSION ); ?></code> (PHP <?php echo esc_html( PHP_VERSION ); ?> / WP <?php echo esc_html( get_bloginfo( 'version' ) ); ?>)</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Actualizaciones automáticas', 'biblioteca-infant' ); ?></th>
							<td><?php esc_html_e( 'Conectado al servidor de actualizaciones privadas de Abel Daza (comprobación cada 6 horas).', 'biblioteca-infant' ); ?></td>
						</tr>
					</table>
				</div>

				<div class="bep-settings-card bep-about-card">
					<h2><span class="dashicons dashicons-shield-alt"></span> <?php esc_html_e( 'Seguridad y Arquitectura', 'biblioteca-infant' ); ?></h2>
					<ul class="bep-about-list">
						<li><strong><?php esc_html_e( '100% Autónomo:', 'biblioteca-infant' ); ?></strong> <?php esc_html_e( 'Sin dependencias de CDNs externos. PDF.js e íconos Lucide SVG están embebidos localmente.', 'biblioteca-infant' ); ?></li>
						<li><strong><?php esc_html_e( 'Protección anti-descarga del plugin:', 'biblioteca-infant' ); ?></strong> <?php esc_html_e( 'Reglas .htaccess + archivos index.php silenciosos impiden listar carpetas o descargar archivos fuente, ZIPs o documentación.', 'biblioteca-infant' ); ?></li>
						<li><strong><?php esc_html_e( 'Ocultamiento de versión pública:', 'biblioteca-infant' ); ?></strong> <?php esc_html_e( 'Los assets del frontend omiten el parámetro ?ver= para evitar detección automática por escáneres.', 'biblioteca-infant' ); ?></li>
						<li><strong><?php esc_html_e( 'Descargas seguras:', 'biblioteca-infant' ); ?></strong> <?php esc_html_e( 'Contraseñas cifradas con hash criptográfico, límite anti fuerza bruta y validación estricta de rutas locales y URLs externas.', 'biblioteca-infant' ); ?></li>
						<li><strong><?php esc_html_e( 'Uso del shortcode:', 'biblioteca-infant' ); ?></strong> <code>[biblioteca_infant]</code> <?php esc_html_e( '(atributos opcionales: tipo, coleccion, modalidad, columnas, limite).', 'biblioteca-infant' ); ?></li>
					</ul>
					<p class="description" style="margin-top:12px;">
						<em><?php esc_html_e( 'Nota: Esta sección de autoría es estrictamente interna y solo es visible para administradores dentro de wp-admin.', 'biblioteca-infant' ); ?></em>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Previene inyección de fórmulas (CSV Injection) en Microsoft Excel / LibreOffice.
	 */
	private static function escape_csv_cell( string $value ): string {
		$trimmed = ltrim( $value );
		if ( '' !== $trimmed && in_array( $trimmed[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}
}

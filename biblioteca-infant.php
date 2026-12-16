<?php
/**
 * Plugin Name:       Biblioteca INFANT
 * Plugin URI:        https://github.com/AbelDM/biblioteca_infant_plugin_wp
 * Description:       Catálogo editorial digital y repositorio autónomo de publicaciones de INFANT (libros, folletos, trípticos, revistas, historietas, manuales, informes y audiolibros) con lector PDF.js local, muestra configurable para publicaciones de pago, reproductor de audio integrado, ficha bibliográfica completa, personalización total y seguridad endurecida.
 * Version:           2.21.0
 * Requires at least: 6.2
 * Requires PHP:      8.2
 * Author:            Abel Daza
 * Author URI:        https://wa.me/51994447715
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       biblioteca-infant
 * Domain Path:       /languages
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BEP_VERSION', '2.21.0' );
define( 'BEP_PLUGIN_FILE', __FILE__ );
define( 'BEP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BEP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BEP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once BEP_PLUGIN_DIR . 'includes/class-bep-post-types.php';
require_once BEP_PLUGIN_DIR . 'includes/class-bep-metaboxes.php';
require_once BEP_PLUGIN_DIR . 'includes/class-bep-settings.php';
require_once BEP_PLUGIN_DIR . 'includes/class-bep-ajax.php';
require_once BEP_PLUGIN_DIR . 'includes/class-bep-shortcode.php';
require_once BEP_PLUGIN_DIR . 'includes/class-bep-updater.php';

/**
 * Clase principal del plugin Biblioteca INFANT.
 */
final class BEP_Plugin {

	/**
	 * Instancia única (Singleton).
	 */
	private static ?self $instance = null;

	/**
	 * Caché en memoria del ID de la publicación más reciente.
	 */
	private static ?int $latest_publication_id = null;

	/**
	 * Submódulos del plugin.
	 */
	public BEP_Post_Types $post_types;
	public BEP_Metaboxes $metaboxes;
	public BEP_Settings $settings;
	public BEP_Ajax $ajax;
	public BEP_Shortcode $shortcode;
	public BEP_Updater $updater;

	/**
	 * Extensiones permitidas para descarga y audio (lista blanca estricta).
	 */
	public const ALLOWED_FILE_EXTENSIONS  = array( 'pdf', 'epub', 'zip' );
	public const ALLOWED_AUDIO_EXTENSIONS = array( 'mp3', 'm4a', 'ogg', 'wav' );

	/**
	 * Obtiene la instancia única del plugin.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor privado.
	 */
	private function __construct() {
		$this->post_types = new BEP_Post_Types();
		$this->metaboxes  = new BEP_Metaboxes();
		$this->settings   = new BEP_Settings();
		$this->ajax       = new BEP_Ajax();
		$this->shortcode  = new BEP_Shortcode();
		$this->updater    = new BEP_Updater();

		$this->register_hooks();
	}

	/**
	 * Registra los hooks globales del plugin.
	 */
	private function register_hooks(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'single_template', array( $this, 'load_single_template' ) );
		add_filter( 'plugin_action_links_' . BEP_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
		add_action( 'admin_head-plugins.php', array( $this, 'render_plugin_list_icon_css' ) );
	}

	/**
	 * Muestra el ícono oficial del plugin junto a su nombre en la lista de plugins de WordPress.
	 */
	public function render_plugin_list_icon_css(): void {
		$icon_url = esc_url( BEP_PLUGIN_URL . 'assets/images/plugin-icon.svg' );
		echo '<style>'
			. 'tr[data-plugin="' . esc_attr( BEP_PLUGIN_BASENAME ) . '"] .plugin-title strong {'
			. 'display:inline-flex;align-items:center;gap:8px;'
			. '}'
			. 'tr[data-plugin="' . esc_attr( BEP_PLUGIN_BASENAME ) . '"] .plugin-title strong::before {'
			. 'content:"";display:inline-block;width:24px;height:24px;flex-shrink:0;'
			. 'background:url("' . $icon_url . '") center/contain no-repeat;border-radius:6px;'
			. '}'
			. '</style>';
	}

	/**
	 * Añade enlace directo a "Configuración" en la lista de plugins de WordPress.
	 *
	 * @param array<int|string, string> $links Enlaces existentes del plugin.
	 * @return array<int|string, string>
	 */
	public function add_plugin_action_links( array $links ): array {
		$settings_url  = admin_url( 'edit.php?post_type=bep_publicacion&page=bep-personalizacion' );
		$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Configuración', 'biblioteca-infant' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Carga el dominio de traducción.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'biblioteca-infant',
			false,
			dirname( BEP_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Registra los estilos y scripts del frontend (incluyendo PDF.js local).
	 */
	public function register_frontend_assets(): void {
		// Hash opaco para cache-busting tras actualizaciones sin exponer el número de versión real del plugin.
		$asset_ver = substr( md5( BEP_VERSION . 'bep-assets' ), 0, 8 );

		wp_register_style(
			'bep-frontend',
			BEP_PLUGIN_URL . 'assets/css/bep-frontend.css',
			array(),
			$asset_ver
		);

		// Inyecta las variables CSS SIEMPRE después de bep-frontend.css (evita que el orden del shortcode sobrescriba ajustes).
		wp_add_inline_style( 'bep-frontend', $this->build_custom_css_variables() );

		wp_register_script(
			'bep-pdfjs',
			BEP_PLUGIN_URL . 'assets/vendor/pdfjs/pdf.min.js',
			array(),
			null,
			true
		);

		wp_register_script(
			'bep-frontend',
			BEP_PLUGIN_URL . 'assets/js/bep-frontend.js',
			array( 'bep-pdfjs' ),
			$asset_ver,
			true
		);

		wp_localize_script(
			'bep-frontend',
			'bepData',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'bep_frontend_nonce' ),
				'pdfWorkerUrl' => BEP_PLUGIN_URL . 'assets/vendor/pdfjs/pdf.worker.min.js',
				'settings'     => self::get_settings(),
				'icons'        => self::get_frontend_selected_icons(),
				'i18n'         => array(
					'loading'          => __( 'Cargando publicaciones...', 'biblioteca-infant' ),
					'noResults'        => __( 'No se encontraron publicaciones con los filtros seleccionados.', 'biblioteca-infant' ),
					'errorGeneric'     => __( 'Ocurrió un error al procesar la solicitud. Intenta nuevamente.', 'biblioteca-infant' ),
					'passwordRequired' => __( 'Ingresa la contraseña para continuar.', 'biblioteca-infant' ),
					'passwordInvalid'  => __( 'La contraseña ingresada es incorrecta.', 'biblioteca-infant' ),
					'passwordUnlocked' => __( 'Acceso concedido. Preparando archivo...', 'biblioteca-infant' ),
					'copied'           => __( '¡Copiado al portapapeles!', 'biblioteca-infant' ),
					'copyCite'         => __( 'Copiar cita APA', 'biblioteca-infant' ),
					'downloadNow'      => __( 'Descargar archivo', 'biblioteca-infant' ),
					'play'             => __( 'Reproducir', 'biblioteca-infant' ),
					'pause'            => __( 'Pausar', 'biblioteca-infant' ),
					'close'            => __( 'Cerrar', 'biblioteca-infant' ),
					'pdfLoading'       => __( 'Cargando documento PDF...', 'biblioteca-infant' ),
					'pdfError'         => __( 'No se pudo cargar el documento PDF.', 'biblioteca-infant' ),
					'pdfSearchEmpty'   => __( 'Sin coincidencias en el PDF.', 'biblioteca-infant' ),
					'pdfSearchFound'   => __( 'Coincidencias encontradas en %d página(s).', 'biblioteca-infant' ),
				),
			)
		);

		if ( is_singular( 'bep_publicacion' ) ) {
			wp_enqueue_style( 'bep-frontend' );
			wp_enqueue_script( 'bep-pdfjs' );
			wp_enqueue_script( 'bep-frontend' );
		}
	}

	/**
	 * Encola los estilos y scripts del panel de administración.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_bep_post = ( 'bep_publicacion' === $screen->post_type );
		$is_bep_page = str_contains( $hook, 'bep-personalizacion' ) || str_contains( $hook, 'bep-estadisticas' ) || str_contains( $hook, 'bep-acerca' );

		if ( ! $is_bep_post && ! $is_bep_page ) {
			return;
		}

		wp_enqueue_style(
			'bep-admin',
			BEP_PLUGIN_URL . 'assets/css/bep-admin.css',
			array(),
			BEP_VERSION
		);

		if ( $is_bep_post && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'jquery-ui-sortable' );
		}

		if ( str_contains( $hook, 'bep-personalizacion' ) ) {
			wp_enqueue_media();
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
		}

		wp_enqueue_script(
			'bep-admin',
			BEP_PLUGIN_URL . 'assets/js/bep-admin.js',
			array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ),
			BEP_VERSION,
			true
		);

		wp_localize_script(
			'bep-admin',
			'bepAdminData',
			array(
				'i18n' => array(
					'selectFileTitle'    => __( 'Seleccionar archivo descargable (PDF, EPUB, ZIP)', 'biblioteca-infant' ),
					'selectFileButton'   => __( 'Usar este archivo', 'biblioteca-infant' ),
					'selectAudioTitle'   => __( 'Seleccionar archivo de audio (MP3, M4A, OGG)', 'biblioteca-infant' ),
					'selectAudioButton'  => __( 'Usar este audio', 'biblioteca-infant' ),
					'selectGalleryTitle' => __( 'Seleccionar páginas o viñetas', 'biblioteca-infant' ),
					'selectGalleryBtn'   => __( 'Añadir a la galería', 'biblioteca-infant' ),
					'remove'             => __( 'Quitar', 'biblioteca-infant' ),
					'noFile'             => __( 'Ningún archivo seleccionado.', 'biblioteca-infant' ),
				),
			)
		);
	}

	/**
	 * Construye las variables CSS personalizadas para adjuntarlas tras bep-frontend.css.
	 */
	public function build_custom_css_variables(): string {
		$s = self::get_settings();

		$shadow_value = ! empty( $s['card_shadow'] )
			? '0 10px 30px -10px rgba(15, 23, 42, 0.14), 0 4px 10px -4px rgba(15, 23, 42, 0.06)'
			: 'none';

		$cover_ratio = match ( $s['cover_ratio'] ) {
			'3/4'  => '3 / 4',
			'2/3'  => '2 / 3',
			default => 'auto',
		};

		$font_stack = match ( $s['font_family'] ) {
			'serif'     => 'Georgia, "Times New Roman", Times, serif',
			'geometric' => '"Poppins", "Montserrat", "Segoe UI", system-ui, sans-serif',
			'sans'      => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
			default     => 'inherit',
		};

		$cover_card_height   = max( 160, min( 700, absint( $s['cover_card_height'] ) ) );
		$cover_card_width    = max( 0, min( 600, absint( $s['cover_card_width'] ) ) );
		$cover_card_w_css    = $cover_card_width > 0 ? $cover_card_width . 'px' : '100%';
		$cover_single_width  = max( 220, min( 680, absint( $s['cover_single_width'] ) ) );
		$cover_single_height = max( 0, min( 900, absint( $s['cover_single_height'] ) ) );
		$single_height_css   = $cover_single_height > 0 ? $cover_single_height . 'px' : 'auto';

		$card_title_size      = max( 12, min( 36, absint( $s['card_title_size'] ) ) );
		$modal_title_size     = max( 16, min( 42, absint( $s['modal_title_size'] ) ) );
		$card_subtitle_size   = max( 11, min( 22, absint( $s['card_subtitle_size'] ) ) );
		$card_excerpt_size    = max( 11, min( 20, absint( $s['card_excerpt_size'] ) ) );
		$single_title_size    = max( 22, min( 56, absint( $s['single_title_size'] ) ) );
		$single_subtitle_size = max( 13, min( 30, absint( $s['single_subtitle_size'] ) ) );
		$body_text_size       = max( 12, min( 24, absint( $s['body_text_size'] ) ) );
		$btn_font_size        = max( 11, min( 22, absint( $s['btn_font_size'] ) ) );
		$single_btn_font_size = max( 12, min( 24, absint( $s['single_btn_font_size'] ) ) );
		$biblio_btn_font_size = max( 11, min( 22, absint( $s['biblio_btn_font_size'] ) ) );
		$buy_btn_font_size    = max( 11, min( 24, absint( $s['buy_btn_font_size'] ) ) );
		$s_buy_btn_font_size  = max( 12, min( 28, absint( $s['single_buy_btn_font_size'] ) ) );
		$grid_gap             = max( 10, min( 48, absint( $s['grid_gap'] ) ) );
		$card_padding         = max( 8, min( 32, absint( $s['card_padding'] ) ) );
		$btn_icon_size        = max( 12, min( 28, absint( $s['btn_icon_size'] ) ) );
		$single_icon_size     = max( 12, min( 36, absint( $s['single_icon_size'] ) ) );
		$payment_icon_h       = max( 16, min( 90, absint( $s['payment_methods_icon_height'] ) ) );

		$use_theme_colors   = ! empty( $s['use_theme_colors'] );
		$text_color         = $use_theme_colors ? 'inherit' : ( sanitize_hex_color( $s['color_text'] ) ?: 'inherit' );
		$card_title_color   = $use_theme_colors && empty( $s['color_card_title'] ) ? 'inherit' : ( sanitize_hex_color( $s['color_card_title'] ?: $s['color_title'] ) ?: 'inherit' );
		$card_title_hover   = sanitize_hex_color( $s['color_card_title_hover'] ) ?: ( sanitize_hex_color( $s['color_primary'] ) ?: '#4559b3' );
		$single_title_color = $use_theme_colors && empty( $s['color_single_title'] ) ? 'inherit' : ( sanitize_hex_color( $s['color_single_title'] ?: $s['color_title'] ) ?: 'inherit' );
		$primary_hex        = sanitize_hex_color( $s['color_primary'] ) ?: '#4559b3';
		$btn_pri_bg         = sanitize_hex_color( $s['color_btn_primary_bg'] ) ?: $primary_hex;
		$btn_pri_text       = sanitize_hex_color( $s['color_btn_primary_text'] ) ?: '#ffffff';
		$btn_pri_h_bg       = sanitize_hex_color( $s['color_btn_primary_hover_bg'] ) ?: '#354694';
		$btn_pri_h_text     = sanitize_hex_color( $s['color_btn_primary_hover_text'] ) ?: $btn_pri_text;
		$btn_sec_bg         = sanitize_hex_color( $s['color_btn_secondary_bg'] ) ?: 'transparent';
		$btn_sec_text       = sanitize_hex_color( $s['color_btn_secondary_text'] ) ?: $primary_hex;
		$btn_sec_h_bg       = sanitize_hex_color( $s['color_btn_secondary_hover_bg'] ) ?: $btn_sec_text;
		$btn_sec_h_text     = sanitize_hex_color( $s['color_btn_secondary_hover_text'] ) ?: '#ffffff';

		$s_btn_pri_bg       = sanitize_hex_color( $s['single_btn_primary_bg'] ) ?: $btn_pri_bg;
		$s_btn_pri_text     = sanitize_hex_color( $s['single_btn_primary_text'] ) ?: $btn_pri_text;
		$s_btn_pri_h_bg     = sanitize_hex_color( $s['single_btn_primary_hover_bg'] ) ?: $btn_pri_h_bg;
		$s_btn_pri_h_text   = sanitize_hex_color( $s['single_btn_primary_hover_text'] ) ?: $s_btn_pri_text;
		$s_btn_sec_bg       = sanitize_hex_color( $s['single_btn_secondary_bg'] ) ?: $btn_sec_bg;
		$s_btn_sec_text     = sanitize_hex_color( $s['single_btn_secondary_text'] ) ?: $btn_sec_text;
		$s_btn_sec_h_bg     = sanitize_hex_color( $s['single_btn_secondary_hover_bg'] ) ?: $s_btn_sec_text;
		$s_btn_sec_h_text   = sanitize_hex_color( $s['single_btn_secondary_hover_text'] ) ?: '#ffffff';

		$biblio_bg          = sanitize_hex_color( $s['biblio_btn_bg'] ) ?: '#f8fafc';
		$biblio_text        = sanitize_hex_color( $s['biblio_btn_text'] ) ?: $primary_hex;
		$biblio_h_bg        = sanitize_hex_color( $s['biblio_btn_hover_bg'] ) ?: $primary_hex;
		$biblio_h_text      = sanitize_hex_color( $s['biblio_btn_hover_text'] ) ?: '#ffffff';
		$share_bg           = sanitize_hex_color( $s['share_btn_bg'] ) ?: '#ffffff';
		$share_text         = sanitize_hex_color( $s['share_btn_text'] ) ?: $primary_hex;
		$share_h_bg         = sanitize_hex_color( $s['share_btn_hover_bg'] ) ?: $primary_hex;
		$share_h_text       = sanitize_hex_color( $s['share_btn_hover_text'] ) ?: '#ffffff';
		$buy_bg             = sanitize_hex_color( $s['buy_btn_bg'] ) ?: $btn_pri_bg;
		$buy_text           = sanitize_hex_color( $s['buy_btn_text'] ) ?: $btn_pri_text;
		$buy_h_bg           = sanitize_hex_color( $s['buy_btn_hover_bg'] ) ?: $btn_pri_h_bg;
		$buy_h_text         = sanitize_hex_color( $s['buy_btn_hover_text'] ) ?: $btn_pri_h_text;
		$s_buy_bg           = sanitize_hex_color( $s['single_buy_btn_bg'] ) ?: $s_btn_pri_bg;
		$s_buy_text         = sanitize_hex_color( $s['single_buy_btn_text'] ) ?: $s_btn_pri_text;
		$s_buy_h_bg         = sanitize_hex_color( $s['single_buy_btn_hover_bg'] ) ?: $s_btn_pri_h_bg;
		$s_buy_h_text       = sanitize_hex_color( $s['single_buy_btn_hover_text'] ) ?: $s_btn_pri_h_text;
		$btn_icon_color       = sanitize_hex_color( $s['btn_icon_color'] ) ?: 'currentColor';
		$nonprofit_bg         = sanitize_hex_color( $s['nonprofit_notice_bg'] ) ?: '#fffdf7';
		$nonprofit_text       = sanitize_hex_color( $s['nonprofit_notice_text_color'] ) ?: '#78350f';
		$nonprofit_border     = sanitize_hex_color( $s['nonprofit_notice_border'] ) ?: '#e5c98a';
		$nonprofit_icon_size  = max( 14, min( 44, absint( $s['nonprofit_notice_icon_size'] ?? 20 ) ) );
		$nonprofit_icon_color = sanitize_hex_color( $s['nonprofit_notice_icon_color'] ?? '' ) ?: '#c89b3c';

		$vars = array(
			'--bep-primary'                  => $primary_hex,
			'--bep-secondary'                => sanitize_hex_color( $s['color_secondary'] ) ?: '#c89b3c',
			'--bep-card-bg'                  => sanitize_hex_color( $s['color_card_bg'] ) ?: '#ffffff',
			'--bep-surface'                  => sanitize_hex_color( $s['color_surface_bg'] ) ?: '#f8fafc',
			'--bep-sale-badge'               => sanitize_hex_color( $s['color_sale_badge'] ) ?: '#dc2626',
			'--bep-sale-text'                => sanitize_hex_color( $s['badge_sale_text'] ) ?: '#ffffff',
			'--bep-free-badge'               => sanitize_hex_color( $s['color_free_badge'] ) ?: '#0f766e',
			'--bep-free-text'                => sanitize_hex_color( $s['badge_free_text'] ) ?: '#ffffff',
			'--bep-new-badge'                => sanitize_hex_color( $s['badge_new_bg'] ) ?: '#4559b3',
			'--bep-new-text'                 => sanitize_hex_color( $s['badge_new_text'] ) ?: '#ffffff',
			'--bep-year-badge'               => sanitize_hex_color( $s['badge_year_bg'] ) ?: '#c89b3c',
			'--bep-year-text'                => sanitize_hex_color( $s['badge_year_text'] ) ?: '#111827',
			'--bep-tag-tipo-bg'              => sanitize_hex_color( $s['tag_tipo_bg'] ) ?: '#e0e7ff',
			'--bep-tag-tipo-text'            => sanitize_hex_color( $s['tag_tipo_text'] ) ?: '#1e3a8a',
			'--bep-tag-linea-bg'             => sanitize_hex_color( $s['tag_linea_bg'] ) ?: '#d1fae5',
			'--bep-tag-linea-text'           => sanitize_hex_color( $s['tag_linea_text'] ) ?: '#065f46',
			'--bep-tag-version-bg'           => sanitize_hex_color( $s['tag_version_bg'] ) ?: '#e0f2fe',
			'--bep-tag-version-text'         => sanitize_hex_color( $s['tag_version_text'] ) ?: '#075985',
			'--bep-text'                     => $text_color,
			'--bep-muted'                    => sanitize_hex_color( $s['color_muted'] ) ?: '#64748b',
			'--bep-title-color'              => $card_title_color,
			'--bep-card-title-color'         => $card_title_color,
			'--bep-card-title-hover'         => $card_title_hover,
			'--bep-single-title-color'       => $single_title_color,
			'--bep-font'                     => $font_stack,
			'--bep-card-title-size'          => $card_title_size . 'px',
			'--bep-modal-title-size'         => $modal_title_size . 'px',
			'--bep-card-subtitle-size'       => $card_subtitle_size . 'px',
			'--bep-card-subtitle-weight'     => esc_attr( (string) $s['card_subtitle_weight'] ),
			'--bep-card-excerpt-size'        => $card_excerpt_size . 'px',
			'--bep-card-excerpt-weight'      => esc_attr( (string) $s['card_excerpt_weight'] ),
			'--bep-single-title-size'        => $single_title_size . 'px',
			'--bep-single-subtitle-size'     => $single_subtitle_size . 'px',
			'--bep-single-subtitle-weight'   => esc_attr( (string) $s['single_subtitle_weight'] ),
			'--bep-body-text-size'           => $body_text_size . 'px',
			'--bep-body-text-weight'         => esc_attr( (string) $s['body_text_weight'] ),
			'--bep-btn-font-size'            => $btn_font_size . 'px',
			'--bep-btn-font-weight'          => esc_attr( (string) $s['btn_font_weight'] ),
			'--bep-single-btn-font-size'     => $single_btn_font_size . 'px',
			'--bep-single-btn-font-weight'   => esc_attr( (string) $s['single_btn_font_weight'] ),
			'--bep-biblio-btn-size'          => $biblio_btn_font_size . 'px',
			'--bep-biblio-btn-weight'        => esc_attr( (string) $s['biblio_btn_font_weight'] ),
			'--bep-buy-btn-bg'               => $buy_bg,
			'--bep-buy-btn-text'             => $buy_text,
			'--bep-buy-btn-hover-bg'         => $buy_h_bg,
			'--bep-buy-btn-hover-text'       => $buy_h_text,
			'--bep-buy-btn-size'             => $buy_btn_font_size . 'px',
			'--bep-buy-btn-weight'           => esc_attr( (string) $s['buy_btn_font_weight'] ),
			'--bep-single-buy-btn-bg'        => $s_buy_bg,
			'--bep-single-buy-btn-text'      => $s_buy_text,
			'--bep-single-buy-btn-hover-bg'  => $s_buy_h_bg,
			'--bep-single-buy-btn-hover-tx'  => $s_buy_h_text,
			'--bep-single-buy-btn-size'      => $s_buy_btn_font_size . 'px',
			'--bep-single-buy-btn-weight'    => esc_attr( (string) $s['single_buy_btn_font_weight'] ),
			'--bep-title-weight'             => esc_attr( (string) $s['title_weight'] ),
			'--bep-single-title-weight'      => esc_attr( (string) $s['single_title_weight'] ),
			'--bep-title-align'              => esc_attr( (string) $s['title_align'] ),
			'--bep-radius'                   => esc_attr( (string) $s['card_radius'] ),
			'--bep-shadow'                   => $shadow_value,
			'--bep-grid-gap'                 => $grid_gap . 'px',
			'--bep-card-padding'             => $card_padding . 'px',
			'--bep-cover-ratio'              => $cover_ratio,
			'--bep-cover-card-height'        => $cover_card_height . 'px',
			'--bep-cover-card-width'         => esc_attr( $cover_card_w_css ),
			'--bep-cover-single-width'       => $cover_single_width . 'px',
			'--bep-cover-single-height'      => esc_attr( $single_height_css ),
			'--bep-btn-primary-bg'           => $btn_pri_bg,
			'--bep-btn-primary-text'         => $btn_pri_text,
			'--bep-btn-primary-hover-bg'     => $btn_pri_h_bg,
			'--bep-btn-primary-hover-text'   => $btn_pri_h_text,
			'--bep-btn-secondary-bg'         => $btn_sec_bg,
			'--bep-btn-secondary-text'       => $btn_sec_text,
			'--bep-btn-secondary-hover-bg'   => $btn_sec_h_bg,
			'--bep-btn-secondary-hover-text' => $btn_sec_h_text,
			'--bep-single-btn-primary-bg'    => $s_btn_pri_bg,
			'--bep-single-btn-primary-text'  => $s_btn_pri_text,
			'--bep-single-btn-primary-h-bg'  => $s_btn_pri_h_bg,
			'--bep-single-btn-primary-h-tx'  => $s_btn_pri_h_text,
			'--bep-single-btn-sec-bg'        => $s_btn_sec_bg,
			'--bep-single-btn-sec-text'      => $s_btn_sec_text,
			'--bep-single-btn-sec-h-bg'      => $s_btn_sec_h_bg,
			'--bep-single-btn-sec-h-tx'      => $s_btn_sec_h_text,
			'--bep-biblio-btn-bg'            => $biblio_bg,
			'--bep-biblio-btn-text'          => $biblio_text,
			'--bep-biblio-btn-hover-bg'      => $biblio_h_bg,
			'--bep-biblio-btn-hover-text'    => $biblio_h_text,
			'--bep-share-btn-bg'             => $share_bg,
			'--bep-share-btn-text'           => $share_text,
			'--bep-share-btn-hover-bg'       => $share_h_bg,
			'--bep-share-btn-hover-text'     => $share_h_text,
			'--bep-btn-icon-size'            => $btn_icon_size . 'px',
			'--bep-single-icon-size'         => $single_icon_size . 'px',
			'--bep-payment-icon-h'           => $payment_icon_h . 'px',
			'--bep-btn-icon-color'           => $btn_icon_color,
			'--bep-nonprofit-bg'             => $nonprofit_bg,
			'--bep-nonprofit-text'           => $nonprofit_text,
			'--bep-nonprofit-border'         => $nonprofit_border,
			'--bep-nonprofit-icon-size'      => $nonprofit_icon_size . 'px',
			'--bep-nonprofit-icon-color'     => $nonprofit_icon_color,
		);

		$declarations = array();
		foreach ( $vars as $prop => $val ) {
			$declarations[] = $prop . ':' . $val;
		}
		$css = ':root{' . implode( ';', $declarations ) . ';}';

		$title_lines = absint( $s['title_lines'] );
		if ( $title_lines > 0 ) {
			$css .= sprintf(
				'.bep-card-title a{display:-webkit-box;-webkit-line-clamp:%d;-webkit-box-orient:vertical;overflow:hidden;}',
				$title_lines
			);
		}

		return $css;
	}

	/**
	 * Carga la plantilla individual del plugin para bep_publicacion.
	 */
	public function load_single_template( string $template ): string {
		if ( ! is_singular( 'bep_publicacion' ) ) {
			return $template;
		}

		$theme_override = locate_template( array( 'single-bep_publicacion.php' ) );
		if ( ! empty( $theme_override ) ) {
			return $theme_override;
		}

		$plugin_template = BEP_PLUGIN_DIR . 'templates/single-publicacion.php';
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}

		return $template;
	}

	/**
	 * Valores predeterminados de configuración completa.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			// Colores globales y etiquetas.
			'use_theme_colors'                => 1,
			'color_primary'                   => '#4559b3',
			'color_secondary'                 => '#c89b3c',
			'color_card_bg'                   => '#ffffff',
			'color_surface_bg'                => '#f8fafc',
			'color_sale_badge'                => '#dc2626',
			'badge_sale_text'                 => '#ffffff',
			'color_free_badge'                => '#0f766e',
			'badge_free_text'                 => '#ffffff',
			'badge_new_bg'                    => '#4559b3',
			'badge_new_text'                  => '#ffffff',
			'badge_year_bg'                   => '#c89b3c',
			'badge_year_text'                 => '#111827',
			'tag_tipo_bg'                     => '#e0e7ff',
			'tag_tipo_text'                   => '#1e3a8a',
			'tag_linea_bg'                    => '#d1fae5',
			'tag_linea_text'                  => '#065f46',
			'tag_version_bg'                  => '#e0f2fe',
			'tag_version_text'                => '#075985',
			'color_text'                      => '#1f2937',
			'color_muted'                     => '#64748b',
			'color_title'                     => '#111827',
			'color_card_title'                => '',
			'color_card_title_hover'          => '#4559b3',
			'color_single_title'              => '',
			// Botones Principal (Lista) + Hover.
			'color_btn_primary_bg'            => '#4559b3',
			'color_btn_primary_text'          => '#ffffff',
			'color_btn_primary_hover_bg'      => '#354694',
			'color_btn_primary_hover_text'    => '#ffffff',
			'color_btn_secondary_bg'          => '',
			'color_btn_secondary_text'        => '#4559b3',
			'color_btn_secondary_hover_bg'    => '#4559b3',
			'color_btn_secondary_hover_text'  => '#ffffff',
			// Botones Vista Individual + Hover + Ficha Bibliográfica + Íconos Lucide.
			'single_btn_primary_bg'           => '#4559b3',
			'single_btn_primary_text'         => '#ffffff',
			'single_btn_primary_hover_bg'     => '#354694',
			'single_btn_primary_hover_text'   => '#ffffff',
			'single_btn_secondary_bg'         => '',
			'single_btn_secondary_text'       => '#4559b3',
			'single_btn_secondary_hover_bg'   => '#4559b3',
			'single_btn_secondary_hover_text' => '#ffffff',
			'biblio_btn_bg'                   => '#f8fafc',
			'biblio_btn_text'                 => '#4559b3',
			'biblio_btn_hover_bg'             => '#4559b3',
			'biblio_btn_hover_text'           => '#ffffff',
			'biblio_btn_label'                => 'Ficha Bibliográfica',
			'biblio_btn_font_size'            => 14,
			'biblio_btn_font_weight'          => '400',
			'btn_download_text'               => 'Descargar',
			'btn_read_text'                   => 'Leer en línea',
			'btn_quickview_text'              => 'Vista rápida',
			'btn_font_size'                   => 14,
			'btn_font_weight'                 => '400',
			'single_btn_font_size'            => 15,
			'single_btn_font_weight'          => '400',
			'buy_btn_bg'                      => '#4559b3',
			'buy_btn_text'                    => '#ffffff',
			'buy_btn_hover_bg'                => '#354694',
			'buy_btn_hover_text'              => '#ffffff',
			'buy_btn_font_size'               => 14,
			'buy_btn_font_weight'             => '400',
			'single_buy_btn_bg'               => '#4559b3',
			'single_buy_btn_text'             => '#ffffff',
			'single_buy_btn_hover_bg'         => '#354694',
			'single_buy_btn_hover_text'       => '#ffffff',
			'single_buy_btn_font_size'        => 17,
			'single_buy_btn_font_weight'      => '400',
			'share_btn_bg'                    => '#ffffff',
			'share_btn_text'                  => '#4559b3',
			'share_btn_hover_bg'              => '#4559b3',
			'share_btn_hover_text'            => '#ffffff',
			'show_btn_icons'                  => 1,
			'btn_icon_size'                   => 16,
			'single_icon_size'                => 16,
			'btn_icon_color'                  => '',
			'icon_download'                   => 'download',
			'icon_read'                       => 'book-open',
			'icon_buy'                        => 'shopping-cart',
			'icon_biblio'                     => 'book-marked',
			'icon_view'                       => 'arrow-right',
			'icon_back'                       => 'arrow-left',
			// Volver al catálogo.
			'catalog_url'                     => '',
			'back_btn_text'                   => 'Volver a las publicaciones',
			// Orden de la Ficha Bibliográfica.
			'biblio_order'                    => 'author,coauthor,tipo,publisher,year,pages_duration,country,language,dimensions,weight,edition,edition_care,text_review,executive_direction,design,illustration,photographs,elaboration,presentations,life_stories,transcription,project,project_coordination,research_coordinator,research_team,collaborators_team,with_support,with_sponsorship,version,printing,isbn',
			// Tipografía y títulos.
			'font_family'                     => 'inherit',
			'card_title_size'                 => 18,
			'modal_title_size'                => 26,
			'card_subtitle_size'              => 14,
			'card_subtitle_weight'            => '400',
			'card_excerpt_size'               => 13,
			'card_excerpt_weight'             => '400',
			'single_title_size'               => 40,
			'single_subtitle_size'            => 18,
			'single_subtitle_weight'          => '400',
			'body_text_size'                  => 15,
			'body_text_weight'                => '400',
			'title_weight'                    => '400',
			'single_title_weight'             => '400',
			'title_align'                     => 'left',
			'title_lines'                     => 0,
			// Portadas PNG y efectos.
			'cover_borderless'                => 1,
			'cover_card_height'               => 400,
			'cover_card_width'                => 0,
			'cover_single_width'              => 520,
			'cover_single_height'             => 0,
			'cover_ratio'                     => 'auto',
			'cover_hover_3d'                  => 1,
			'cover_hover_effect'              => '3d',
			// Vista de publicaciones y catálogo.
			'default_view'             => 'grid',
			'default_columns'          => 4,
			'default_limit'            => 12,
			'grid_gap'                 => 24,
			'card_radius'              => '8px',
			'card_padding'             => 16,
			'card_shadow'              => 1,
			'card_view_btn_text'       => 'VER MÁS',
			'show_search_bar'          => 1,
			'show_filters'             => 1,
			'show_view_switcher'       => 1,
			'show_subtitle'            => 1,
			'show_author'              => 1,
			'show_excerpt'             => 1,
			'show_badges'              => 1,
			'show_quickview'           => 1,
			'show_downloads'           => 1,
			'show_file_size'           => 1,
			'show_year'                => 1,
			'show_apa_citation'        => 1,
			'show_related'             => 1,
			'related_count'            => 3,
			'enable_coming_soon_notice' => 1,
			'coming_soon_default_text' => 'LA PRESENTE PUBLICACIÓN SE ENCUENTRA EN PROCESO DE SER INCORPORADO EN ESTE SITIO WEB. NOS DISCULPAMOS POR LAS INCONVENIENCIAS, ¡VUELVA PRONTO!',
			'biblio_default_open'      => 0,
			// Lector PDF.js local.
			'pdf_reader_mode'          => 'pdfjs',
			'pdf_enable_night'         => 0,
			'pdf_night_default'        => 0,
			'pdf_enable_spread'        => 1,
			'pdf_spread_default'       => 0,
			'pdf_enable_search'        => 1,
			'pdf_enable_zoom'          => 1,
			'pdf_enable_fullscreen'    => 1,
			'paid_preview_pages'       => 3,
			// Moneda, WhatsApp, aviso solidario y medios de pago.
			'currency_symbol'          => 'S/',
			'currency_position'        => 'before',
			'whatsapp_number'          => '',
			'whatsapp_message'         => 'Hola, estoy interesado en adquirir la publicación de INFANT: {titulo}',
			'show_nonprofit_notice'       => 1,
			'nonprofit_notice_text'       => 'La venta de nuestras publicaciones tiene como único fin recaudar fondos para sostener nuestras acciones a favor de la niñez y adolescencia. Somos una organización sin fines de lucro; cada ejemplar adquirido impulsa directamente nuestros programas.',
			'nonprofit_notice_bg'         => '#fffdf7',
			'nonprofit_notice_text_color' => '#78350f',
			'nonprofit_notice_border'     => '#e5c98a',
			'nonprofit_notice_icon'       => 'heart-handshake',
			'nonprofit_notice_icon_size'  => 20,
			'nonprofit_notice_icon_color' => '#c89b3c',
			'show_payment_methods'        => 0,
			'payment_methods_title'       => 'Medios de pago disponibles:',
			'payment_methods_icons'       => '',
			'payment_methods_icon_height' => 28,
		);
	}

	/**
	 * Biblioteca local open-source de íconos Lucide (MIT) para botones sin dependencias externas.
	 *
	 * @return array<string, array{label:string, svg:string}>
	 */
	public static function get_icon_library(): array {
		return array(
			'download'           => array(
				'label' => 'Descargar (flecha)',
				'svg'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
			),
			'file-down'          => array(
				'label' => 'Archivo descargar',
				'svg'   => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/>',
			),
			'cloud-download'     => array(
				'label' => 'Nube descargar',
				'svg'   => '<path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M12 12v9"/><path d="m8 17 4 4 4-4"/>',
			),
			'book-open'          => array(
				'label' => 'Libro abierto',
				'svg'   => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
			),
			'book-marked'        => array(
				'label' => 'Libro con marcador',
				'svg'   => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><polyline points="10 2 10 10 13 7 16 10 16 2"/>',
			),
			'eye'                => array(
				'label' => 'Ojo (Ver)',
				'svg'   => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
			),
			'file-text'          => array(
				'label' => 'Documento',
				'svg'   => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
			),
			'shopping-cart'      => array(
				'label' => 'Carrito de compra',
				'svg'   => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
			),
			'shopping-bag'       => array(
				'label' => 'Bolsa de compra',
				'svg'   => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
			),
			'heart-handshake'    => array(
				'label' => 'Apoyo solidario',
				'svg'   => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
			),
			'message-circle'     => array(
				'label' => 'Mensaje / WhatsApp',
				'svg'   => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
			),
			'info'               => array(
				'label' => 'Información',
				'svg'   => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
			),
			'list-checks'        => array(
				'label' => 'Lista de ficha',
				'svg'   => '<path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/>',
			),
			'library'            => array(
				'label' => 'Biblioteca',
				'svg'   => '<path d="m16 6 4 14"/><path d="M12 6v14"/><path d="M8 8v12"/><path d="M4 4v16"/>',
			),
			'arrow-right'        => array(
				'label' => 'Flecha derecha',
				'svg'   => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
			),
			'arrow-left'         => array(
				'label' => 'Flecha izquierda',
				'svg'   => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
			),
			'layout-grid'        => array(
				'label' => 'Cuadrícula catálogo',
				'svg'   => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
			),
			'external-link'      => array(
				'label' => 'Abrir enlace',
				'svg'   => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
			),
			'quote'              => array(
				'label' => 'Cita bibliográfica',
				'svg'   => '<path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>',
			),
			'lock'               => array(
				'label' => 'Candado',
				'svg'   => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			),
			'share-2'            => array(
				'label' => 'Compartir',
				'svg'   => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
			),
		);
	}

	/**
	 * Renderiza un ícono SVG Lucide inline según el nombre configurado.
	 */
	public static function render_icon( string $name, string $class = 'bep-btn-icon' ): string {
		$settings = self::get_settings();
		if ( empty( $settings['show_btn_icons'] ) && 'bep-btn-icon' === $class ) {
			return '';
		}
		$lib = self::get_icon_library();
		if ( ! isset( $lib[ $name ] ) ) {
			return '';
		}
		return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $lib[ $name ]['svg'] . '</svg>';
	}

	/**
	 * Devuelve los SVGs seleccionados para usarlos también en el modal JS del frontend.
	 *
	 * @return array<string, string>
	 */
	public static function get_frontend_selected_icons(): array {
		$s = self::get_settings();
		return array(
			'download' => self::render_icon( (string) $s['icon_download'] ),
			'read'     => self::render_icon( (string) $s['icon_read'] ),
			'buy'      => self::render_icon( (string) $s['icon_buy'] ),
			'view'     => self::render_icon( (string) $s['icon_view'] ),
			'biblio'   => self::render_icon( (string) $s['icon_biblio'] ),
			'back'     => self::render_icon( (string) $s['icon_back'] ),
		);
	}

	/**
	 * Obtiene la configuración combinada con valores por defecto.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$saved = get_option( 'bep_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_default_settings() );
	}

	/**
	 * Verifica que un archivo adjunto sea seguro, exista dentro de wp-content/uploads y cumpla la lista blanca.
	 *
	 * @param int                $attachment_id ID del adjunto.
	 * @param array<int, string> $allowed_exts  Extensiones permitidas.
	 * @return array{valid:bool, path:string, ext:string, mime:string}
	 */
	public static function validate_local_attachment( int $attachment_id, array $allowed_exts ): array {
		$invalid = array(
			'valid' => false,
			'path'  => '',
			'ext'   => '',
			'mime'  => '',
		);

		if ( $attachment_id <= 0 ) {
			return $invalid;
		}

		$file_path = get_attached_file( $attachment_id );
		if ( ! is_string( $file_path ) || '' === $file_path || ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
			return $invalid;
		}

		$uploads   = wp_upload_dir();
		$base_dir  = isset( $uploads['basedir'] ) ? realpath( (string) $uploads['basedir'] ) : false;
		$real_file = realpath( $file_path );

		if ( false === $base_dir || false === $real_file ) {
			return $invalid;
		}

		$normalized_base = wp_normalize_path( trailingslashit( $base_dir ) );
		$normalized_file = wp_normalize_path( $real_file );
		if ( ! str_starts_with( $normalized_file, $normalized_base ) ) {
			return $invalid;
		}

		$checked = wp_check_filetype_and_ext( $real_file, basename( $real_file ) );
		$ext     = strtolower( (string) ( $checked['ext'] ?: pathinfo( $real_file, PATHINFO_EXTENSION ) ) );

		if ( ! in_array( $ext, $allowed_exts, true ) ) {
			return $invalid;
		}

		$mime = (string) ( $checked['type'] ?: get_post_mime_type( $attachment_id ) );
		if ( '' === $mime ) {
			$mime = 'application/octet-stream';
		}

		return array(
			'valid' => true,
			'path'  => $real_file,
			'ext'   => $ext,
			'mime'  => $mime,
		);
	}

	/**
	 * Devuelve el ID de la publicación más reciente publicada (solo esa lleva la etiqueta NUEVO).
	 */
	public static function get_latest_publication_id(): int {
		if ( null !== self::$latest_publication_id ) {
			return self::$latest_publication_id;
		}
		$latest = get_posts(
			array(
				'post_type'      => 'bep_publicacion',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		self::$latest_publication_id = ! empty( $latest ) ? absint( $latest[0] ) : 0;
		return self::$latest_publication_id;
	}

	/**
	 * Formatea el campo de páginas agregando "página" o "páginas" cuando es puramente numérico.
	 */
	public static function format_pages_label( string $raw ): string {
		$trimmed = trim( $raw );
		if ( '' === $trimmed ) {
			return '';
		}
		if ( preg_match( '/^\d+$/', $trimmed ) ) {
			$num = (int) $trimmed;
			return $num . ' ' . ( 1 === $num ? __( 'página', 'biblioteca-infant' ) : __( 'páginas', 'biblioteca-infant' ) );
		}
		return $trimmed;
	}

	/**
	 * Convierte una cadena de tamaño (ej. "12.4 MB") a bytes aproximados para alertas de peso.
	 */
	public static function parse_size_to_bytes( string $size_str ): int {
		if ( ! preg_match( '/([\d.,]+)\s*(B|KB|MB|GB)/i', $size_str, $m ) ) {
			return 0;
		}
		$val  = (float) str_replace( ',', '.', $m[1] );
		$unit = strtoupper( $m[2] );
		return match ( $unit ) {
			'GB' => (int) round( $val * 1024 * 1024 * 1024 ),
			'MB' => (int) round( $val * 1024 * 1024 ),
			'KB' => (int) round( $val * 1024 ),
			default => (int) round( $val ),
		};
	}

	/**
	 * Recopila todos los metadatos estructurados de una publicación.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_publication_data( int $post_id ): array {
		$settings = self::get_settings();
		$post     = get_post( $post_id );

		if ( ! $post instanceof WP_Post ) {
			return array();
		}

		$modality          = (string) get_post_meta( $post_id, '_bep_modality', true ) ?: 'free';
		$file_id           = absint( get_post_meta( $post_id, '_bep_file_id', true ) );
		$file_size         = (string) get_post_meta( $post_id, '_bep_file_size', true );
		$file_ext          = (string) get_post_meta( $post_id, '_bep_file_ext', true );
		$external_file_url = esc_url_raw( (string) get_post_meta( $post_id, '_bep_external_file_url', true ), array( 'http', 'https' ) );
		$external_size     = (string) get_post_meta( $post_id, '_bep_external_file_size', true );
		$local_check       = $file_id > 0 ? self::validate_local_attachment( $file_id, self::ALLOWED_FILE_EXTENSIONS ) : array( 'valid' => false, 'path' => '' );
		$local_file_valid  = ! empty( $local_check['valid'] );

		// Seguridad estricta: en publicaciones de pago NUNCA exponer enlaces externos (Drive/Dropbox/etc.) ni descarga directa.
		if ( 'paid' === $modality ) {
			$external_file_url = '';
		}

		if ( ! $local_file_valid && '' !== $external_file_url ) {
			$file_id = 0;
		}
		$is_external_file  = ( 0 === $file_id && '' !== $external_file_url );

		$local_file_size = $local_file_valid ? trim( $file_size ) : '';
		if ( $local_file_valid && '' === $local_file_size && ! empty( $local_check['path'] ) ) {
			$raw_b = @filesize( $local_check['path'] );
			if ( false !== $raw_b ) {
				$local_file_size = (string) size_format( $raw_b, 1 );
				$file_size       = $local_file_size;
			}
		}
		$ext_size_clean = trim( $external_size );

		if ( '' !== $local_file_size && '' !== $ext_size_clean && 'free' === $modality ) {
			$resolved_weight = ( $local_file_size === $ext_size_clean )
				? $local_file_size
				: sprintf( '%s (Enlace externo: %s)', $local_file_size, $ext_size_clean );
		} elseif ( '' !== $local_file_size ) {
			$resolved_weight = $local_file_size;
		} elseif ( '' !== $ext_size_clean ) {
			$resolved_weight = $ext_size_clean;
		} else {
			$resolved_weight = __( 'Sin datos', 'biblioteca-infant' );
		}

		if ( $is_external_file && '' === $file_size && '' !== $ext_size_clean ) {
			$file_size = $ext_size_clean;
		}

		$file_size_bytes = 0;
		if ( $local_file_valid && ! empty( $local_check['path'] ) ) {
			$bytes           = @filesize( $local_check['path'] );
			$file_size_bytes = false !== $bytes ? (int) $bytes : 0;
		}
		if ( 0 === $file_size_bytes && '' !== $file_size ) {
			$file_size_bytes = self::parse_size_to_bytes( $file_size );
		}
		$is_heavy_file = ( $file_size_bytes > ( 10 * 1024 * 1024 ) );

		$coming_soon      = '1' === (string) get_post_meta( $post_id, '_bep_coming_soon', true );
		$coming_soon_text = trim( (string) get_post_meta( $post_id, '_bep_coming_soon_text', true ) );
		if ( '' === $coming_soon_text ) {
			$coming_soon_text = (string) ( $settings['coming_soon_default_text'] ?? '' );
		}
		$extra_notice = trim( (string) get_post_meta( $post_id, '_bep_extra_notice', true ) );

		$stock_raw         = trim( (string) get_post_meta( $post_id, '_bep_stock', true ) );
		$has_stock_control = ( 'paid' === $modality && '' !== $stock_raw && is_numeric( $stock_raw ) );
		$stock_qty         = $has_stock_control ? absint( $stock_raw ) : 0;
		$is_out_of_stock   = ( $has_stock_control && 0 === $stock_qty );
		$audio_id    = absint( get_post_meta( $post_id, '_bep_audio_id', true ) );
		$gallery_raw = (string) get_post_meta( $post_id, '_bep_gallery_ids', true );
		$gallery_ids = array_values( array_filter( array_map( 'absint', explode( ',', $gallery_raw ) ) ) );

		$cover_custom_width  = absint( get_post_meta( $post_id, '_bep_cover_width', true ) );
		$cover_custom_height = absint( get_post_meta( $post_id, '_bep_cover_height', true ) );

		$subtitle = (string) get_post_meta( $post_id, '_bep_subtitle', true );
		$author   = (string) get_post_meta( $post_id, '_bep_author', true );
		if ( '' === trim( $author ) ) {
			$author = 'INFANT';
		}
		$coauthor        = (string) get_post_meta( $post_id, '_bep_coauthor', true );
		$publisher       = (string) get_post_meta( $post_id, '_bep_publisher', true );
		$year            = (string) get_post_meta( $post_id, '_bep_year', true );
		$pages_duration  = (string) get_post_meta( $post_id, '_bep_pages_duration', true );
		$country         = (string) get_post_meta( $post_id, '_bep_country', true );
		$language        = (string) get_post_meta( $post_id, '_bep_language', true );
		$dimensions      = (string) get_post_meta( $post_id, '_bep_dimensions', true );
		$physical_weight = (string) get_post_meta( $post_id, '_bep_physical_weight', true );
		$edition         = (string) get_post_meta( $post_id, '_bep_edition', true );
		$design          = (string) get_post_meta( $post_id, '_bep_design', true );
		$illustration    = (string) get_post_meta( $post_id, '_bep_illustration', true );
		$version         = (string) get_post_meta( $post_id, '_bep_version', true ) ?: 'Virtual';
		$printing             = (string) get_post_meta( $post_id, '_bep_printing', true );
		$isbn                 = (string) get_post_meta( $post_id, '_bep_isbn', true );
		$text_review          = (string) get_post_meta( $post_id, '_bep_text_review', true );
		$executive_direction  = (string) get_post_meta( $post_id, '_bep_executive_direction', true );
		$edition_care         = (string) get_post_meta( $post_id, '_bep_edition_care', true );
		$with_support         = (string) get_post_meta( $post_id, '_bep_with_support', true );
		$with_sponsorship     = (string) get_post_meta( $post_id, '_bep_with_sponsorship', true );
		$project              = (string) get_post_meta( $post_id, '_bep_project', true );
		$project_coordination = (string) get_post_meta( $post_id, '_bep_project_coordination', true );
		$research_coordinator = (string) get_post_meta( $post_id, '_bep_research_coordinator', true );
		$research_team        = (string) get_post_meta( $post_id, '_bep_research_team', true );
		$collaborators_team   = (string) get_post_meta( $post_id, '_bep_collaborators_team', true );
		$elaboration          = (string) get_post_meta( $post_id, '_bep_elaboration', true );
		$presentations        = (string) get_post_meta( $post_id, '_bep_presentations', true );
		$life_stories         = (string) get_post_meta( $post_id, '_bep_life_stories', true );
		$photographs          = (string) get_post_meta( $post_id, '_bep_photographs', true );
		$transcription        = (string) get_post_meta( $post_id, '_bep_transcription', true );
		$additional_info      = (string) get_post_meta( $post_id, '_bep_additional_info', true );

		$has_pw_hash        = '' !== (string) get_post_meta( $post_id, '_bep_download_password_hash', true );
		$password_protected = ( 'free' === $modality ) && ( '1' === (string) get_post_meta( $post_id, '_bep_password_protected', true ) ) && $has_pw_hash;

		$price_regular = (float) get_post_meta( $post_id, '_bep_price_regular', true );
		$price_sale    = (float) get_post_meta( $post_id, '_bep_price_sale', true );
		$currency      = (string) get_post_meta( $post_id, '_bep_currency', true );
		if ( '' === $currency ) {
			$currency = (string) $settings['currency_symbol'];
		}

		$discount_percent = 0;
		if ( 'paid' === $modality && $price_regular > 0 && $price_sale > 0 && $price_sale < $price_regular ) {
			$discount_percent = (int) round( ( ( $price_regular - $price_sale ) / $price_regular ) * 100 );
		}

		$effective_price = ( $discount_percent > 0 ) ? $price_sale : $price_regular;

		$buy_text = (string) get_post_meta( $post_id, '_bep_buy_text', true );
		if ( '' === trim( $buy_text ) ) {
			$buy_text = __( 'ADQUIRIR', 'biblioteca-infant' );
		}

		$buy_url = self::resolve_buy_url( $post_id, $post->post_title );

		$downloads  = absint( get_post_meta( $post_id, '_bep_downloads', true ) );
		$views      = absint( get_post_meta( $post_id, '_bep_views', true ) );
		$buy_clicks = absint( get_post_meta( $post_id, '_bep_buy_clicks', true ) );
		$shares     = absint( get_post_meta( $post_id, '_bep_shares', true ) );

		$is_new = ( $post_id === self::get_latest_publication_id() );

		$tipos         = wp_get_post_terms( $post_id, 'bep_tipo', array( 'fields' => 'all' ) );
		$colecciones   = wp_get_post_terms( $post_id, 'bep_coleccion', array( 'fields' => 'all' ) );
		$etiquetas     = wp_get_post_terms( $post_id, 'bep_etiqueta', array( 'fields' => 'all' ) );
		$lineas_accion = wp_get_post_terms( $post_id, 'bep_linea_accion', array( 'fields' => 'all' ) );
		$custom_biblio = get_post_meta( $post_id, '_bep_custom_biblio_fields', true );
		if ( ! is_array( $custom_biblio ) ) {
			$custom_biblio = array();
		}

		$cover_url = get_the_post_thumbnail_url( $post_id, 'full' );
		if ( ! $cover_url ) {
			$cover_url = '';
		}

		$gallery_images = array();
		foreach ( $gallery_ids as $img_id ) {
			$full  = wp_get_attachment_image_url( $img_id, 'full' );
			$thumb = wp_get_attachment_image_url( $img_id, 'medium' );
			if ( $full ) {
				$gallery_images[] = array(
					'id'    => $img_id,
					'full'  => $full,
					'thumb' => $thumb ?: $full,
					'alt'   => (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ),
				);
			}
		}

		$download_url     = '';
		$alt_download_url = '';
		$pdf_view_url     = '';
		$external_embed   = '';
		$audio_url        = '';
		$is_preview_only  = false;

		if ( 'free' === $modality && '' !== $external_file_url && preg_match( '#drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#', $external_file_url, $gd_match ) ) {
			$external_embed = 'https://drive.google.com/file/d/' . $gd_match[1] . '/preview';
		}

		$post_preview_meta = get_post_meta( $post_id, '_bep_preview_pages', true );
		if ( '' !== $post_preview_meta && is_numeric( $post_preview_meta ) ) {
			$preview_limit = max( 0, min( 50, absint( $post_preview_meta ) ) );
		} else {
			$preview_limit = max( 0, min( 50, absint( $settings['paid_preview_pages'] ?? 3 ) ) );
		}

		if ( 'free' === $modality && ! $password_protected ) {
			$dl_nonce = wp_create_nonce( 'bep_download_' . $post_id );
			if ( $file_id > 0 || $is_external_file ) {
				$download_url = add_query_arg(
					array(
						'action'   => 'bep_secure_download',
						'post_id'  => $post_id,
						'_wpnonce' => $dl_nonce,
					),
					admin_url( 'admin-ajax.php' )
				);

				if ( $local_file_valid && '' !== $external_file_url ) {
					$alt_download_url = add_query_arg(
						array(
							'action'   => 'bep_secure_download',
							'post_id'  => $post_id,
							'alt'      => '1',
							'_wpnonce' => $dl_nonce,
						),
						admin_url( 'admin-ajax.php' )
					);
				}

				if ( $file_id > 0 && 'pdf' === strtolower( $file_ext ) ) {
					$pdf_view_url = add_query_arg(
						array(
							'action'   => 'bep_secure_download',
							'post_id'  => $post_id,
							'inline'   => '1',
							'_wpnonce' => $dl_nonce,
						),
						admin_url( 'admin-ajax.php' )
					);
				}
			}

			if ( $audio_id > 0 ) {
				$audio_url = add_query_arg(
					array(
						'action'   => 'bep_secure_download',
						'post_id'  => $post_id,
						'media'    => 'audio',
						'inline'   => '1',
						'_wpnonce' => $dl_nonce,
					),
					admin_url( 'admin-ajax.php' )
				);
			}
		} elseif ( 'paid' === $modality ) {
			// Muestra gratuita configurable (por defecto 3 páginas) para publicaciones marcadas para comprar.
			$is_preview_only = true;
			if ( $preview_limit > 0 && $file_id > 0 && 'pdf' === strtolower( $file_ext ) ) {
				$preview_nonce = wp_create_nonce( 'bep_download_' . $post_id );
				$pdf_view_url  = add_query_arg(
					array(
						'action'   => 'bep_secure_download',
						'post_id'  => $post_id,
						'inline'   => '1',
						'preview'  => '1',
						'_wpnonce' => $preview_nonce,
					),
					admin_url( 'admin-ajax.php' )
				);
			}
			if ( 0 === $preview_limit ) {
				$gallery_images = array();
			} elseif ( count( $gallery_images ) > $preview_limit ) {
				$gallery_images = array_slice( $gallery_images, 0, $preview_limit );
			}
		}

		$full_author = trim( $author . ( '' !== trim( $coauthor ) ? ', ' . trim( $coauthor ) : '' ) );

		return array(
			'id'                  => $post_id,
			'title'               => get_the_title( $post_id ),
			'subtitle'            => $subtitle,
			'permalink'           => get_permalink( $post_id ),
			'excerpt'             => has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 26, '...' ),
			'content'             => wp_kses_post( apply_filters( 'the_content', $post->post_content ) ),
			'additional_info'     => wp_kses_post( wpautop( $additional_info ) ),
			'cover_url'           => $cover_url,
			'cover_custom_width'  => $cover_custom_width,
			'cover_custom_height' => $cover_custom_height,
			'file_id'             => $file_id,
			'has_file'            => ( $file_id > 0 || $is_external_file ),
			'is_external_file'    => $is_external_file,
			'external_file_url'   => $external_file_url,
			'external_embed_url'  => $external_embed,
			'alt_download_url'    => $alt_download_url,
			'file_size_bytes'     => $file_size_bytes,
			'is_heavy_file'       => $is_heavy_file,
			'coming_soon'         => $coming_soon,
			'coming_soon_text'    => $coming_soon_text,
			'extra_notice'        => $extra_notice,
			'has_stock_control'   => $has_stock_control,
			'stock'               => $stock_qty,
			'is_out_of_stock'     => $is_out_of_stock,
			'file_size'           => $file_size,
			'local_file_size'     => $local_file_size,
			'external_file_size'  => $ext_size_clean,
			'resolved_weight'     => $resolved_weight,
			'file_ext'            => strtoupper( $file_ext ),
			'is_pdf'              => 'pdf' === strtolower( $file_ext ),
			'audio_id'            => $audio_id,
			'has_audio'           => $audio_id > 0,
			'gallery'             => $gallery_images,
			'has_gallery'         => ! empty( $gallery_images ),
			'author'              => $author,
			'coauthor'            => $coauthor,
			'publisher'           => $publisher,
			'year'                => $year,
			'pages_duration'      => self::format_pages_label( $pages_duration ),
			'country'             => $country,
			'language'            => $language,
			'dimensions'          => $dimensions,
			'physical_weight'     => $physical_weight,
			'edition'             => $edition,
			'design'              => $design,
			'illustration'        => $illustration,
			'version'             => $version,
			'printing'             => $printing,
			'isbn'                 => $isbn,
			'text_review'          => $text_review,
			'executive_direction'  => $executive_direction,
			'edition_care'         => $edition_care,
			'with_support'         => $with_support,
			'with_sponsorship'     => $with_sponsorship,
			'project'              => $project,
			'project_coordination' => $project_coordination,
			'research_coordinator' => $research_coordinator,
			'research_team'        => $research_team,
			'collaborators_team'   => $collaborators_team,
			'elaboration'          => $elaboration,
			'presentations'        => $presentations,
			'life_stories'         => $life_stories,
			'photographs'          => $photographs,
			'transcription'        => $transcription,
			'modality'            => $modality,
			'password_protected'  => $password_protected,
			'price_regular'       => $price_regular,
			'price_sale'          => $price_sale,
			'effective_price'     => $effective_price,
			'price_regular_fmt'   => $price_regular > 0 ? self::format_price( $price_regular, $currency, (string) $settings['currency_position'] ) : '',
			'price_sale_fmt'      => $price_sale > 0 ? self::format_price( $price_sale, $currency, (string) $settings['currency_position'] ) : '',
			'effective_price_fmt' => $effective_price > 0 ? self::format_price( $effective_price, $currency, (string) $settings['currency_position'] ) : '',
			'discount_percent'    => $discount_percent,
			'currency'            => $currency,
			'buy_text'            => $buy_text,
			'buy_url'             => $buy_url,
			'download_url'        => $download_url,
			'pdf_view_url'        => $pdf_view_url,
			'audio_url'           => $audio_url,
			'is_preview_only'     => $is_preview_only,
			'preview_max_pages'   => $is_preview_only ? $preview_limit : 0,
			'downloads'           => $downloads,
			'views'               => $views,
			'buy_clicks'          => $buy_clicks,
			'shares'              => $shares,
			'is_new'              => $is_new,
			'tipos'               => is_wp_error( $tipos ) ? array() : $tipos,
			'colecciones'         => is_wp_error( $colecciones ) ? array() : $colecciones,
			'etiquetas'           => is_wp_error( $etiquetas ) ? array() : $etiquetas,
			'lineas_accion'       => is_wp_error( $lineas_accion ) ? array() : $lineas_accion,
			'custom_biblio'       => $custom_biblio,
			'apa_citation'        => self::build_apa_citation( $post_id, $full_author, $year, $publisher ),
		);
	}

	/**
	 * Resuelve el enlace de compra (URL directa, WhatsApp o producto WooCommerce).
	 */
	public static function resolve_buy_url( int $post_id, string $title ): string {
		$settings = self::get_settings();
		$buy_type = (string) get_post_meta( $post_id, '_bep_buy_type', true ) ?: 'whatsapp';

		if ( 'woocommerce' === $buy_type && class_exists( 'WooCommerce' ) ) {
			$wc_product_id = absint( get_post_meta( $post_id, '_bep_wc_product_id', true ) );
			if ( $wc_product_id > 0 ) {
				$wc_url = get_permalink( $wc_product_id );
				if ( $wc_url ) {
					return esc_url_raw( $wc_url );
				}
			}
		}

		if ( 'whatsapp' === $buy_type ) {
			$phone = preg_replace( '/[^0-9]/', '', (string) get_post_meta( $post_id, '_bep_whatsapp_phone', true ) );
			if ( '' === $phone ) {
				$phone = preg_replace( '/[^0-9]/', '', (string) $settings['whatsapp_number'] );
			}
			if ( '' !== $phone ) {
				$template = (string) get_post_meta( $post_id, '_bep_whatsapp_message', true );
				if ( '' === $template ) {
					$template = (string) $settings['whatsapp_message'];
				}
				$message = str_replace( '{titulo}', $title, $template );
				return 'https://wa.me/' . rawurlencode( $phone ) . '?text=' . rawurlencode( $message );
			}
		}

		$raw_url = (string) get_post_meta( $post_id, '_bep_buy_url', true );
		return esc_url_raw( $raw_url, array( 'http', 'https' ) );
	}

	/**
	 * Formatea un precio con moneda y posición.
	 */
	public static function format_price( float $amount, string $symbol, string $position = 'before' ): string {
		$formatted = number_format( $amount, 2, '.', ',' );
		if ( 'after' === $position ) {
			return $formatted . ' ' . $symbol;
		}
		return $symbol . ' ' . $formatted;
	}

	/**
	 * Genera la cita bibliográfica en formato APA 7.ª edición.
	 */
	public static function build_apa_citation( int $post_id, string $author, string $year, string $publisher ): string {
		$title     = wp_strip_all_tags( get_the_title( $post_id ) );
		$subtitle  = trim( (string) get_post_meta( $post_id, '_bep_subtitle', true ) );
		$permalink = get_permalink( $post_id );

		$full_title     = '' !== $subtitle ? rtrim( $title, '.' ) . ': ' . rtrim( $subtitle, '.' ) : rtrim( $title, '.' );
		$author_part    = '' !== trim( $author ) ? trim( $author ) : 'INFANT';
		$year_part      = '' !== trim( $year ) ? trim( $year ) : 's. f.';
		$publisher_part = '' !== trim( $publisher ) ? trim( $publisher ) . '. ' : '';

		return sprintf(
			'%1$s (%2$s). %3$s. %4$s%5$s',
			rtrim( $author_part, '.' ),
			$year_part,
			$full_title,
			$publisher_part,
			$permalink
		);
	}

	/**
	 * Activación del plugin.
	 */
	public static function activate(): void {
		$post_types = new BEP_Post_Types();
		$post_types->register_post_type();
		$post_types->register_taxonomies();
		$post_types->seed_default_terms();

		if ( false === get_option( 'bep_settings' ) ) {
			add_option( 'bep_settings', self::get_default_settings() );
		}

		flush_rewrite_rules();
	}

	/**
	 * Desactivación del plugin.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}

register_activation_hook( __FILE__, array( 'BEP_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BEP_Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		BEP_Plugin::instance();
	}
);

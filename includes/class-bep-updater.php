<?php
/**
 * Sistema nativo de actualizaciones automáticas desde GitHub para Biblioteca INFANT.
 *
 * Consulta el manifiesto JSON remoto mediante wp_remote_get() con caché transient de 6 horas
 * e integra los filtros nativos pre_set_site_transient_update_plugins y plugins_api.
 *
 * @package BibliotecaINFANT
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestiona la detección y entrega de actualizaciones del plugin Biblioteca INFANT.
 */
final class BEP_Updater {

	/**
	 * URL del manifiesto JSON de actualizaciones en GitHub.
	 */
	private const INFO_JSON_URL = 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/biblioteca-infant/info.json';

	/**
	 * Clave del transient para cachear la respuesta remota.
	 */
	private const TRANSIENT_KEY = 'bep_plugin_update_info';

	/**
	 * Duración de la caché remota: 6 horas.
	 */
	private const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * Slug del plugin.
	 */
	private const PLUGIN_SLUG = 'biblioteca-infant';

	/**
	 * Dominios confiables permitidos para el paquete ZIP de descarga.
	 */
	private const ALLOWED_DOWNLOAD_HOSTS = array(
		'github.com',
		'raw.githubusercontent.com',
		'objects.githubusercontent.com',
		'codeload.github.com',
		'release-assets.githubusercontent.com',
	);

	/**
	 * Constructor: registra los hooks nativos de actualización de WordPress.
	 */
	public function __construct() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_cache' ), 10, 2 );
		add_action( 'load-update-core.php', array( $this, 'maybe_force_refresh' ) );
	}

	/**
	 * Inyecta la nueva versión en el transient de actualizaciones de WordPress.
	 *
	 * @param mixed $transient Objeto transient de update_plugins.
	 * @return mixed
	 */
	public function check_for_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->get_remote_info();
		if ( ! is_array( $remote ) ) {
			return $transient;
		}

		$current_version = BEP_VERSION;
		$remote_version  = (string) $remote['version'];
		$requires_wp     = (string) $remote['requires'];
		$requires_php    = (string) $remote['requires_php'];

		$wp_compatible  = '' === $requires_wp || version_compare( get_bloginfo( 'version' ), $requires_wp, '>=' );
		$php_compatible = '' === $requires_php || version_compare( PHP_VERSION, $requires_php, '>=' );

		$update_obj               = new stdClass();
		$update_obj->id           = self::INFO_JSON_URL;
		$update_obj->slug         = self::PLUGIN_SLUG;
		$update_obj->plugin       = BEP_PLUGIN_BASENAME;
		$update_obj->new_version  = $remote_version;
		$update_obj->url          = (string) $remote['homepage'];
		$update_obj->package      = (string) $remote['download_url'];
		$update_obj->tested       = (string) $remote['tested'];
		$update_obj->requires     = $requires_wp;
		$update_obj->requires_php = $requires_php;

		if ( ! empty( $remote['icons'] ) ) {
			$update_obj->icons = $remote['icons'];
		}
		if ( ! empty( $remote['banners'] ) ) {
			$update_obj->banners = $remote['banners'];
		}

		if ( version_compare( $current_version, $remote_version, '<' ) && $wp_compatible && $php_compatible ) {
			$transient->response[ BEP_PLUGIN_BASENAME ] = $update_obj;
			unset( $transient->no_update[ BEP_PLUGIN_BASENAME ] );
		} else {
			$transient->no_update[ BEP_PLUGIN_BASENAME ] = $update_obj;
			unset( $transient->response[ BEP_PLUGIN_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Proporciona los detalles de la versión para el modal "Ver detalles de la versión" en wp-admin.
	 *
	 * @param mixed  $result Resultado previo del filtro.
	 * @param string $action Acción solicitada a plugins_api.
	 * @param object $args   Argumentos de la consulta.
	 * @return mixed
	 */
	public function plugin_info( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( empty( $args->slug ) || self::PLUGIN_SLUG !== (string) $args->slug ) {
			return $result;
		}

		$remote = $this->get_remote_info();
		if ( ! is_array( $remote ) ) {
			return $result;
		}

		$info                = new stdClass();
		$info->name          = (string) $remote['name'];
		$info->slug          = self::PLUGIN_SLUG;
		$info->version       = (string) $remote['version'];
		$info->author        = (string) $remote['author'];
		$info->homepage      = (string) $remote['homepage'];
		$info->requires      = (string) $remote['requires'];
		$info->tested        = (string) $remote['tested'];
		$info->requires_php  = (string) $remote['requires_php'];
		$info->last_updated  = (string) $remote['last_updated'];
		$info->download_link = (string) $remote['download_url'];
		$info->trunk         = (string) $remote['download_url'];
		$info->sections      = (array) $remote['sections'];

		if ( ! empty( $remote['banners'] ) ) {
			$info->banners = (array) $remote['banners'];
		}
		if ( ! empty( $remote['icons'] ) ) {
			$info->icons = (array) $remote['icons'];
		}

		return $info;
	}

	/**
	 * Limpia la caché transient después de completar una actualización de plugins.
	 *
	 * @param WP_Upgrader          $upgrader Instancia del actualizador.
	 * @param array<string, mixed> $options  Opciones del proceso de actualización.
	 */
	public function purge_cache( WP_Upgrader $upgrader, array $options ): void {
		if ( 'update' === ( $options['action'] ?? '' ) && 'plugin' === ( $options['type'] ?? '' ) ) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}

	/**
	 * Permite forzar una nueva consulta cuando el administrador pulsa "Comprobar de nuevo".
	 */
	public function maybe_force_refresh(): void {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		if ( isset( $_GET['force-check'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['force-check'] ) ) ) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}

	/**
	 * Obtiene y sanitiza la información remota desde GitHub usando wp_remote_get() con caché de 6 horas.
	 *
	 * @return array<string, mixed>|null
	 */
	private function get_remote_info(): ?array {
		$cached = get_transient( self::TRANSIENT_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( 'error' === $cached ) {
			return null;
		}

		$response = wp_remote_get(
			self::INFO_JSON_URL,
			array(
				'timeout'   => 10,
				'sslverify' => true,
				'headers'   => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! is_array( $data ) || empty( $data['version'] ) || empty( $data['download_url'] ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$download_url = esc_url_raw( (string) $data['download_url'], array( 'https' ) );
		if ( ! $this->is_trusted_download_url( $download_url ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$sections_raw = isset( $data['sections'] ) && is_array( $data['sections'] ) ? $data['sections'] : array();
		$sections     = array(
			'description'  => wp_kses_post( (string) ( $sections_raw['description'] ?? __( 'Catálogo editorial digital y repositorio autónomo de publicaciones de INFANT.', 'biblioteca-infant' ) ) ),
			'installation' => wp_kses_post( (string) ( $sections_raw['installation'] ?? '' ) ),
			'changelog'    => wp_kses_post( (string) ( $sections_raw['changelog'] ?? '' ) ),
		);

		$banners = array();
		if ( isset( $data['banners'] ) && is_array( $data['banners'] ) ) {
			foreach ( array( 'low', 'high' ) as $size ) {
				if ( ! empty( $data['banners'][ $size ] ) ) {
					$banners[ $size ] = esc_url_raw( (string) $data['banners'][ $size ], array( 'https' ) );
				}
			}
		}

		$icons = array();
		if ( isset( $data['icons'] ) && is_array( $data['icons'] ) ) {
			foreach ( array( '1x', '2x', 'svg' ) as $size ) {
				if ( ! empty( $data['icons'][ $size ] ) ) {
					$icons[ $size ] = esc_url_raw( (string) $data['icons'][ $size ], array( 'https' ) );
				}
			}
		}
		if ( empty( $icons ) ) {
			$icons['svg'] = BEP_PLUGIN_URL . 'assets/images/plugin-icon.svg';
		}

		$sanitized = array(
			'name'         => sanitize_text_field( (string) ( $data['name'] ?? 'Biblioteca INFANT' ) ),
			'slug'         => self::PLUGIN_SLUG,
			'version'      => sanitize_text_field( (string) $data['version'] ),
			'author'       => wp_kses_post( (string) ( $data['author'] ?? '<a href="https://wa.me/51994447715">Abel Daza</a>' ) ),
			'homepage'     => esc_url_raw( (string) ( $data['homepage'] ?? 'https://github.com/AbelDM/biblioteca_infant_plugin_wp' ), array( 'http', 'https' ) ),
			'requires'     => sanitize_text_field( (string) ( $data['requires'] ?? '6.2' ) ),
			'tested'       => sanitize_text_field( (string) ( $data['tested'] ?? '6.7' ) ),
			'requires_php' => sanitize_text_field( (string) ( $data['requires_php'] ?? '8.2' ) ),
			'last_updated' => sanitize_text_field( (string) ( $data['last_updated'] ?? '' ) ),
			'download_url' => $download_url,
			'sections'     => array_filter( $sections, static fn( string $v ): bool => '' !== trim( $v ) ),
			'banners'      => $banners,
			'icons'        => $icons,
		);

		set_transient( self::TRANSIENT_KEY, $sanitized, self::CACHE_TTL );

		return $sanitized;
	}

	/**
	 * Verifica que la URL de descarga del paquete pertenezca a un host HTTPS confiable de GitHub.
	 */
	private function is_trusted_download_url( string $url ): bool {
		if ( '' === $url ) {
			return false;
		}
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || 'https' !== strtolower( (string) ( $parsed['scheme'] ?? '' ) ) ) {
			return false;
		}
		$host = strtolower( (string) ( $parsed['host'] ?? '' ) );
		return in_array( $host, self::ALLOWED_DOWNLOAD_HOSTS, true );
	}
}

<?php
/**
 * Controlador AJAX endurecido (anti fuerza bruta, validación de rutas y lista blanca MIME).
 *
 * @package BibliotecaINFANT
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestiona todas las peticiones AJAX del frontend con endurecimiento de seguridad.
 */
final class BEP_Ajax {

	/**
	 * Término de búsqueda actual para extender búsqueda a metadatos.
	 */
	private string $current_search = '';

	/**
	 * Máximo de intentos fallidos de contraseña en 15 minutos por IP y publicación.
	 */
	private const MAX_PASSWORD_ATTEMPTS = 5;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$endpoints = array(
			'bep_filter_publications',
			'bep_get_publication_modal',
			'bep_verify_password',
			'bep_secure_download',
			'bep_track_event',
		);

		foreach ( $endpoints as $action ) {
			add_action( 'wp_ajax_' . $action, array( $this, $action ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Filtra publicaciones por búsqueda, taxonomías, año, modalidad, orden y paginación.
	 */
	public function bep_filter_publications(): void {
		check_ajax_referer( 'bep_frontend_nonce', 'nonce' );

		$search    = isset( $_POST['search'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['search'] ) ), 0, 120 ) : '';
		$tipo      = isset( $_POST['tipo'] ) ? sanitize_title( wp_unslash( $_POST['tipo'] ) ) : '';
		$coleccion = isset( $_POST['coleccion'] ) ? sanitize_title( wp_unslash( $_POST['coleccion'] ) ) : '';
		$linea     = isset( $_POST['linea'] ) ? sanitize_title( wp_unslash( $_POST['linea'] ) ) : '';
		$autor     = isset( $_POST['autor'] ) ? sanitize_text_field( wp_unslash( $_POST['autor'] ) ) : '';
		$year      = isset( $_POST['year'] ) ? substr( preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['year'] ) ) ), 0, 4 ) : '';
		$modalidad = isset( $_POST['modalidad'] ) ? sanitize_key( wp_unslash( $_POST['modalidad'] ) ) : '';
		$orderby   = isset( $_POST['orderby'] ) ? sanitize_key( wp_unslash( $_POST['orderby'] ) ) : 'recent';
		$page      = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
		$limite    = isset( $_POST['limite'] ) ? max( 1, min( 48, absint( $_POST['limite'] ) ) ) : 12;
		$view      = isset( $_POST['view'] ) && 'list' === $_POST['view'] ? 'list' : 'grid';

		$args = array(
			'post_type'      => 'bep_publicacion',
			'post_status'    => 'publish',
			'posts_per_page' => $limite,
			'paged'          => $page,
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
			$args['tax_query'] = $tax_query;
		}

		$meta_query = array();
		if ( '' !== $autor ) {
			$meta_query[] = array(
				'key'     => '_bep_author',
				'value'   => $autor,
				'compare' => '=',
			);
		}
		if ( '' !== $year ) {
			$meta_query[] = array(
				'key'     => '_bep_year',
				'value'   => $year,
				'compare' => '=',
			);
		}
		if ( in_array( $modalidad, array( 'free', 'paid' ), true ) ) {
			$meta_query[] = array(
				'key'     => '_bep_modality',
				'value'   => $modalidad,
				'compare' => '=',
			);
		}
		if ( ! empty( $meta_query ) ) {
			if ( count( $meta_query ) > 1 ) {
				$meta_query['relation'] = 'AND';
			}
			$args['meta_query'] = $meta_query;
		}

		switch ( $orderby ) {
			case 'downloads':
				$args['meta_key'] = '_bep_downloads';
				$args['orderby']  = array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				);
				break;

			case 'title_asc':
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
				break;

			case 'price_asc':
				$args['meta_key'] = '_bep_price_effective';
				$args['orderby']  = array(
					'meta_value_num' => 'ASC',
					'title'          => 'ASC',
				);
				break;

			case 'recent':
			default:
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;
		}

		if ( '' !== $search ) {
			$this->current_search = $search;
			add_filter( 'posts_where', array( $this, 'extend_search_where' ), 10, 2 );
			add_filter( 'posts_distinct', array( $this, 'extend_search_distinct' ) );
		}

		$query = new WP_Query( $args );

		if ( '' !== $search ) {
			remove_filter( 'posts_where', array( $this, 'extend_search_where' ), 10 );
			remove_filter( 'posts_distinct', array( $this, 'extend_search_distinct' ) );
			$this->current_search = '';
		}

		$shortcode = BEP_Plugin::instance()->shortcode;
		ob_start();
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				echo $shortcode->render_card( get_the_ID(), $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			wp_reset_postdata();
		} else {
			echo '<div class="bep-empty-state"><p>' . esc_html__( 'No se encontraron publicaciones con los filtros seleccionados.', 'biblioteca-infant' ) . '</p></div>';
		}
		$cards_html = ob_get_clean();

		$pagination_html = $shortcode->render_pagination( $page, (int) $query->max_num_pages );

		wp_send_json_success(
			array(
				'html'       => $cards_html,
				'pagination' => $pagination_html,
				'total'      => (int) $query->found_posts,
				'max_pages'  => (int) $query->max_num_pages,
				'page'       => $page,
			)
		);
	}

	/**
	 * Extiende la búsqueda SQL de forma 100% parametrizada (anti SQL Injection).
	 */
	public function extend_search_where( string $where, WP_Query $query ): string {
		global $wpdb;

		if ( '' === $this->current_search || 'bep_publicacion' !== $query->get( 'post_type' ) ) {
			return $where;
		}

		$like = '%' . $wpdb->esc_like( $this->current_search ) . '%';

		$where .= $wpdb->prepare(
			" AND (
				{$wpdb->posts}.post_title LIKE %s
				OR {$wpdb->posts}.post_content LIKE %s
				OR {$wpdb->posts}.post_excerpt LIKE %s
				OR EXISTS (
					SELECT 1 FROM {$wpdb->postmeta} bep_pm
					WHERE bep_pm.post_id = {$wpdb->posts}.ID
					AND bep_pm.meta_key IN ('_bep_subtitle', '_bep_author', '_bep_coauthor', '_bep_publisher', '_bep_isbn')
					AND bep_pm.meta_value LIKE %s
				)
			)",
			$like,
			$like,
			$like,
			$like
		);

		return $where;
	}

	/**
	 * Garantiza filas únicas al buscar con subconsultas.
	 */
	public function extend_search_distinct( string $distinct ): string {
		return 'DISTINCT';
	}

	/**
	 * Devuelve los datos JSON para el modal de Vista Rápida, Lector y Reproductor.
	 */
	public function bep_get_publication_modal(): void {
		check_ajax_referer( 'bep_frontend_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$post    = get_post( $post_id );

		if ( ! $post instanceof WP_Post || 'bep_publicacion' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Publicación no encontrada.', 'biblioteca-infant' ) ), 404 );
		}

		$views = $this->increment_counter( $post_id, '_bep_views' );
		$data  = BEP_Plugin::get_publication_data( $post_id );

		$data['views']       = $views;
		$data['tipos']       = wp_list_pluck( $data['tipos'], 'name' );
		$data['colecciones'] = wp_list_pluck( $data['colecciones'], 'name' );
		$data['etiquetas']   = wp_list_pluck( $data['etiquetas'], 'name' );

		// Seguridad: nunca exponer URLs de archivos, enlaces externos o PDFs en el JSON de publicaciones de pago.
		if ( 'paid' === (string) ( $data['modality'] ?? '' ) ) {
			$data['download_url']       = '';
			$data['alt_download_url']   = '';
			$data['pdf_view_url']       = '';
			$data['external_file_url']  = '';
			$data['external_embed_url'] = '';
			$data['audio_url']          = '';
		}

		wp_send_json_success( $data );
	}

	/**
	 * Valida la contraseña cifrada con limitación de intentos (anti fuerza bruta) y entrega tokens CSPRNG vinculados al cliente.
	 */
	public function bep_verify_password(): void {
		check_ajax_referer( 'bep_frontend_nonce', 'nonce' );

		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$password = isset( $_POST['password'] ) ? sanitize_text_field( wp_unslash( $_POST['password'] ) ) : '';

		if ( $post_id <= 0 || '' === $password ) {
			wp_send_json_error( array( 'message' => __( 'Debes ingresar una contraseña válida.', 'biblioteca-infant' ) ), 400 );
		}

		// Control anti fuerza bruta (máximo 5 intentos cada 15 minutos por IP y publicación).
		$rate_key = 'bep_pw_rate_' . md5( $this->get_client_fingerprint() . '|' . $post_id );
		$attempts = absint( get_transient( $rate_key ) );
		if ( $attempts >= self::MAX_PASSWORD_ATTEMPTS ) {
			wp_send_json_error(
				array( 'message' => __( 'Demasiados intentos fallidos. Por seguridad, espera 15 minutos antes de volver a intentarlo.', 'biblioteca-infant' ) ),
				429
			);
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || 'bep_publicacion' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Publicación no encontrada.', 'biblioteca-infant' ) ), 404 );
		}

		$stored_hash = (string) get_post_meta( $post_id, '_bep_download_password_hash', true );
		if ( '' === $stored_hash || ! wp_check_password( $password, $stored_hash ) ) {
			set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
			wp_send_json_error( array( 'message' => __( 'La contraseña ingresada es incorrecta.', 'biblioteca-infant' ) ), 403 );
		}

		// Restablece el contador tras éxito.
		delete_transient( $rate_key );

		// Genera token criptográficamente seguro (256 bits) vinculado al cliente.
		try {
			$token = bin2hex( random_bytes( 32 ) );
		} catch ( \Throwable ) {
			$token = wp_generate_password( 48, false, false );
		}

		set_transient(
			'bep_dl_token_' . $token,
			array(
				'post_id'     => $post_id,
				'fingerprint' => $this->get_client_fingerprint(),
				'created'     => time(),
			),
			15 * MINUTE_IN_SECONDS
		);

		$file_id  = absint( get_post_meta( $post_id, '_bep_file_id', true ) );
		$file_ext = strtolower( (string) get_post_meta( $post_id, '_bep_file_ext', true ) );
		$ext_url  = esc_url_raw( (string) get_post_meta( $post_id, '_bep_external_file_url', true ), array( 'http', 'https' ) );
		$audio_id = absint( get_post_meta( $post_id, '_bep_audio_id', true ) );

		$download_url = '';
		$pdf_view_url = '';
		$audio_url    = '';

		if ( $file_id > 0 || '' !== $ext_url ) {
			$download_url = add_query_arg(
				array(
					'action'  => 'bep_secure_download',
					'post_id' => $post_id,
					'token'   => $token,
				),
				admin_url( 'admin-ajax.php' )
			);

			if ( $file_id > 0 && 'pdf' === $file_ext ) {
				$pdf_view_url = add_query_arg(
					array(
						'action'  => 'bep_secure_download',
						'post_id' => $post_id,
						'token'   => $token,
						'inline'  => '1',
					),
					admin_url( 'admin-ajax.php' )
				);
			}
		}

		if ( $audio_id > 0 ) {
			$audio_url = add_query_arg(
				array(
					'action'  => 'bep_secure_download',
					'post_id' => $post_id,
					'media'   => 'audio',
					'inline'  => '1',
					'token'   => $token,
				),
				admin_url( 'admin-ajax.php' )
			);
		}

		wp_send_json_success(
			array(
				'message'      => __( 'Contraseña verificada correctamente.', 'biblioteca-infant' ),
				'download_url' => $download_url,
				'pdf_view_url' => $pdf_view_url,
				'audio_url'    => $audio_url,
			)
		);
	}

	/**
	 * Sirve archivos descargables, PDF embebido y streaming de audio con validación estricta
	 * de directorio uploads, lista blanca de extensiones y cabeceras HTTP de seguridad.
	 */
	public function bep_secure_download(): void {
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		$media   = isset( $_GET['media'] ) && 'audio' === $_GET['media'] ? 'audio' : 'file';
		$inline  = isset( $_GET['inline'] ) && '1' === (string) $_GET['inline'];
		$preview = isset( $_GET['preview'] ) && '1' === (string) $_GET['preview'];
		$alt     = isset( $_GET['alt'] ) && '1' === (string) $_GET['alt'];
		$token   = isset( $_GET['token'] ) ? preg_replace( '/[^a-zA-Z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['token'] ) ) ) : '';
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || 'bep_publicacion' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_die( esc_html__( 'Publicación no disponible.', 'biblioteca-infant' ), 404 );
		}

		$modality           = (string) get_post_meta( $post_id, '_bep_modality', true ) ?: 'free';
		$has_pw_hash        = '' !== (string) get_post_meta( $post_id, '_bep_download_password_hash', true );
		$password_protected = ( 'free' === $modality ) && ( '1' === (string) get_post_meta( $post_id, '_bep_password_protected', true ) ) && $has_pw_hash;

		if ( 'paid' === $modality ) {
			// Seguridad reforzada: solo permite carga desde el lector PDF.js interno (cabecera X-BEP-Reader), bloquea descarga directa o abrir URL en nueva pestaña.
			$reader_header = isset( $_SERVER['HTTP_X_BEP_READER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_BEP_READER'] ) ) : '';
			if ( ! $inline || ! $preview || 'file' !== $media || '1' !== $reader_header ) {
				wp_die( esc_html__( 'Esta publicación requiere compra para acceder al archivo completo.', 'biblioteca-infant' ), 403 );
			}
			if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'bep_download_' . $post_id ) ) {
				wp_die( esc_html__( 'Enlace de muestra inválido o caducado.', 'biblioteca-infant' ), 403 );
			}
		} elseif ( $password_protected ) {
			if ( '' === $token ) {
				wp_die( esc_html__( 'Se requiere autorización con contraseña para descargar este archivo.', 'biblioteca-infant' ), 403 );
			}
			$token_data = get_transient( 'bep_dl_token_' . $token );
			if (
				! is_array( $token_data )
				|| (int) ( $token_data['post_id'] ?? 0 ) !== $post_id
				|| ! hash_equals( (string) ( $token_data['fingerprint'] ?? '' ), $this->get_client_fingerprint() )
			) {
				wp_die( esc_html__( 'El enlace temporal de descarga ha expirado o no corresponde a tu sesión. Vuelve a ingresar la contraseña.', 'biblioteca-infant' ), 403 );
			}
		} else {
			if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'bep_download_' . $post_id ) ) {
				wp_die( esc_html__( 'Enlace de descarga inválido o caducado. Recarga la página e inténtalo nuevamente.', 'biblioteca-infant' ), 403 );
			}
		}

		$attachment_id = ( 'audio' === $media )
			? absint( get_post_meta( $post_id, '_bep_audio_id', true ) )
			: absint( get_post_meta( $post_id, '_bep_file_id', true ) );

		// Descarga alternativa explícita (enlace externo) o cuando no hay archivo local (solo publicaciones gratuitas).
		if ( 'free' === $modality && 'file' === $media && ( $alt || $attachment_id <= 0 ) ) {
			$external_url = esc_url_raw( (string) get_post_meta( $post_id, '_bep_external_file_url', true ), array( 'http', 'https' ) );
			if ( '' !== $external_url ) {
				if ( ! $inline ) {
					$this->increment_counter( $post_id, '_bep_downloads' );
				}
				wp_redirect( $external_url, 302 );
				exit;
			}
		}

		$allowed_exts = ( 'audio' === $media )
			? BEP_Plugin::ALLOWED_AUDIO_EXTENSIONS
			: BEP_Plugin::ALLOWED_FILE_EXTENSIONS;

		$validated = BEP_Plugin::validate_local_attachment( $attachment_id, $allowed_exts );
		if ( ! $validated['valid'] ) {
			// Respaldo automático solo para publicaciones gratuitas (nunca en publicaciones de pago).
			if ( 'free' === $modality && 'file' === $media ) {
				$fallback_url = esc_url_raw( (string) get_post_meta( $post_id, '_bep_external_file_url', true ), array( 'http', 'https' ) );
				if ( '' !== $fallback_url ) {
					if ( ! $inline ) {
						$this->increment_counter( $post_id, '_bep_downloads' );
					}
					wp_redirect( $fallback_url, 302 );
					exit;
				}
			}
			wp_die( esc_html__( 'Archivo no encontrado o tipo de archivo no permitido.', 'biblioteca-infant' ), 404 );
		}

		$file_path = $validated['path'];
		$mime_type = $validated['mime'];

		// Solo suma descarga cuando es descarga directa (no streaming inline).
		if ( ! $inline && 'file' === $media ) {
			$this->increment_counter( $post_id, '_bep_downloads' );
		}

		$file_size = (int) filesize( $file_path );
		$file_name = sanitize_file_name( basename( $file_path ) );

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		header( 'Content-Type: ' . $mime_type );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'Accept-Ranges: bytes' );

		if ( $password_protected ) {
			header( 'Cache-Control: private, no-store, no-cache, must-revalidate' );
		}

		if ( $inline ) {
			header( 'Content-Disposition: inline; filename="' . rawurlencode( $file_name ) . '"' );
		} else {
			header( 'Content-Disposition: attachment; filename="' . rawurlencode( $file_name ) . '"' );
		}

		if ( isset( $_SERVER['HTTP_RANGE'] ) && preg_match( '/bytes=(\d*)-(\d*)/', sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ), $matches ) ) {
			$start = '' !== $matches[1] ? (int) $matches[1] : 0;
			$end   = '' !== $matches[2] ? (int) $matches[2] : ( $file_size - 1 );

			if ( $end >= $file_size ) {
				$end = $file_size - 1;
			}
			if ( $start > $end || $start < 0 ) {
				status_header( 416 );
				header( 'Content-Range: bytes */' . $file_size );
				exit;
			}

			$length = $end - $start + 1;
			status_header( 206 );
			header( 'Content-Length: ' . $length );
			header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $file_size );

			$handle = fopen( $file_path, 'rb' );
			if ( false !== $handle ) {
				fseek( $handle, $start );
				$remaining = $length;
				while ( $remaining > 0 && ! feof( $handle ) ) {
					$chunk = fread( $handle, min( 8192, $remaining ) );
					if ( false === $chunk ) {
						break;
					}
					echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					flush();
					$remaining -= strlen( $chunk );
				}
				fclose( $handle );
			}
			exit;
		}

		header( 'Content-Length: ' . $file_size );
		readfile( $file_path );
		exit;
	}

	/**
	 * Registra eventos de analítica (vistas, descargas o clics en compra).
	 */
	public function bep_track_event(): void {
		check_ajax_referer( 'bep_frontend_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$event   = isset( $_POST['event'] ) ? sanitize_key( wp_unslash( $_POST['event'] ) ) : '';

		$map = array(
			'view'      => '_bep_views',
			'download'  => '_bep_downloads',
			'buy_click' => '_bep_buy_clicks',
			'share'     => '_bep_shares',
		);

		if ( $post_id <= 0 || ! isset( $map[ $event ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Evento inválido.', 'biblioteca-infant' ) ), 400 );
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || 'bep_publicacion' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Publicación inválida.', 'biblioteca-infant' ) ), 404 );
		}

		$new_value = $this->increment_counter( $post_id, $map[ $event ] );

		wp_send_json_success(
			array(
				'post_id' => $post_id,
				'event'   => $event,
				'count'   => $new_value,
			)
		);
	}

	/**
	 * Genera una huella cifrada del cliente (IP + User-Agent con salt de WordPress) sin almacenar PII.
	 */
	private function get_client_fingerprint(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return hash_hmac( 'sha256', $ip . '|' . $ua, wp_salt( 'auth' ) );
	}

	/**
	 * Incrementa un contador numérico en postmeta.
	 */
	private function increment_counter( int $post_id, string $meta_key ): int {
		$current = absint( get_post_meta( $post_id, $meta_key, true ) );
		$updated = $current + 1;
		update_post_meta( $post_id, $meta_key, $updated );
		return $updated;
	}
}

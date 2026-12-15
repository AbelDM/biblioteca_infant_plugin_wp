<?php
/**
 * Registro del Custom Post Type, Taxonomías y columnas del administrador.
 *
 * @package BibliotecaINFANT
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestiona el CPT bep_publicacion y sus taxonomías para Biblioteca INFANT.
 */
final class BEP_Post_Types {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ), 5 );
		add_action( 'init', array( $this, 'register_taxonomies' ), 6 );
		add_action( 'init', array( $this, 'maybe_seed_lineas_accion' ), 20 );

		add_filter( 'manage_bep_publicacion_posts_columns', array( $this, 'add_admin_columns' ) );
		add_action( 'manage_bep_publicacion_posts_custom_column', array( $this, 'render_admin_columns' ), 10, 2 );
		add_filter( 'manage_edit-bep_publicacion_sortable_columns', array( $this, 'sortable_admin_columns' ) );
		add_action( 'pre_get_posts', array( $this, 'handle_admin_column_sorting' ) );
	}

	/**
	 * Registra el Custom Post Type bep_publicacion.
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'                  => _x( 'Publicaciones', 'Post type general name', 'biblioteca-infant' ),
			'singular_name'         => _x( 'Publicación', 'Post type singular name', 'biblioteca-infant' ),
			'menu_name'             => _x( 'Biblioteca INFANT', 'Admin Menu text', 'biblioteca-infant' ),
			'name_admin_bar'        => _x( 'Publicación', 'Add New on Toolbar', 'biblioteca-infant' ),
			'add_new'               => __( 'Añadir nueva', 'biblioteca-infant' ),
			'add_new_item'          => __( 'Añadir nueva publicación', 'biblioteca-infant' ),
			'new_item'              => __( 'Nueva publicación', 'biblioteca-infant' ),
			'edit_item'             => __( 'Editar publicación', 'biblioteca-infant' ),
			'view_item'             => __( 'Ver publicación', 'biblioteca-infant' ),
			'all_items'             => __( 'Todas las publicaciones', 'biblioteca-infant' ),
			'search_items'          => __( 'Buscar publicaciones', 'biblioteca-infant' ),
			'not_found'             => __( 'No se encontraron publicaciones.', 'biblioteca-infant' ),
			'not_found_in_trash'    => __( 'No hay publicaciones en la papelera.', 'biblioteca-infant' ),
			'featured_image'        => __( 'Portada de la publicación (PNG recomendado)', 'biblioteca-infant' ),
			'set_featured_image'    => __( 'Establecer portada PNG', 'biblioteca-infant' ),
			'remove_featured_image' => __( 'Quitar portada', 'biblioteca-infant' ),
			'use_featured_image'    => __( 'Usar como portada', 'biblioteca-infant' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => true,
			'rewrite'            => array(
				'slug'       => 'publicacion',
				'with_front' => false,
			),
			'capability_type'    => 'post',
			'has_archive'        => 'biblioteca',
			'hierarchical'       => false,
			'menu_position'      => 25,
			'menu_icon'          => 'dashicons-book-alt',
			'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'bep_publicacion', $args );
	}

	/**
	 * Registra las taxonomías personalizadas.
	 */
	public function register_taxonomies(): void {
		// 1. Tipo de Material (jerárquica).
		register_taxonomy(
			'bep_tipo',
			array( 'bep_publicacion' ),
			array(
				'hierarchical'      => true,
				'labels'            => array(
					'name'              => _x( 'Tipos de Material', 'taxonomy general name', 'biblioteca-infant' ),
					'singular_name'     => _x( 'Tipo de Material', 'taxonomy singular name', 'biblioteca-infant' ),
					'search_items'      => __( 'Buscar tipos', 'biblioteca-infant' ),
					'all_items'         => __( 'Todos los tipos', 'biblioteca-infant' ),
					'parent_item'       => __( 'Tipo superior', 'biblioteca-infant' ),
					'parent_item_colon' => __( 'Tipo superior:', 'biblioteca-infant' ),
					'edit_item'         => __( 'Editar tipo', 'biblioteca-infant' ),
					'update_item'       => __( 'Actualizar tipo', 'biblioteca-infant' ),
					'add_new_item'      => __( 'Añadir nuevo tipo', 'biblioteca-infant' ),
					'new_item_name'     => __( 'Nombre del nuevo tipo', 'biblioteca-infant' ),
					'menu_name'         => __( 'Tipos de Material', 'biblioteca-infant' ),
				),
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'tipo-material' ),
			)
		);

		// 2. Temática / Colección (jerárquica).
		register_taxonomy(
			'bep_coleccion',
			array( 'bep_publicacion' ),
			array(
				'hierarchical'      => true,
				'labels'            => array(
					'name'              => _x( 'Colecciones', 'taxonomy general name', 'biblioteca-infant' ),
					'singular_name'     => _x( 'Colección', 'taxonomy singular name', 'biblioteca-infant' ),
					'search_items'      => __( 'Buscar colecciones', 'biblioteca-infant' ),
					'all_items'         => __( 'Todas las colecciones', 'biblioteca-infant' ),
					'parent_item'       => __( 'Colección superior', 'biblioteca-infant' ),
					'parent_item_colon' => __( 'Colección superior:', 'biblioteca-infant' ),
					'edit_item'         => __( 'Editar colección', 'biblioteca-infant' ),
					'update_item'       => __( 'Actualizar colección', 'biblioteca-infant' ),
					'add_new_item'      => __( 'Añadir nueva colección', 'biblioteca-infant' ),
					'new_item_name'     => __( 'Nombre de la colección', 'biblioteca-infant' ),
					'menu_name'         => __( 'Colecciones', 'biblioteca-infant' ),
				),
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'coleccion' ),
			)
		);

		// 3. Etiquetas (no jerárquica).
		register_taxonomy(
			'bep_etiqueta',
			array( 'bep_publicacion' ),
			array(
				'hierarchical'      => false,
				'labels'            => array(
					'name'                       => _x( 'Etiquetas editoriales', 'taxonomy general name', 'biblioteca-infant' ),
					'singular_name'              => _x( 'Etiqueta', 'taxonomy singular name', 'biblioteca-infant' ),
					'search_items'               => __( 'Buscar etiquetas', 'biblioteca-infant' ),
					'popular_items'              => __( 'Etiquetas populares', 'biblioteca-infant' ),
					'all_items'                  => __( 'Todas las etiquetas', 'biblioteca-infant' ),
					'edit_item'                  => __( 'Editar etiqueta', 'biblioteca-infant' ),
					'update_item'                => __( 'Actualizar etiqueta', 'biblioteca-infant' ),
					'add_new_item'               => __( 'Añadir nueva etiqueta', 'biblioteca-infant' ),
					'new_item_name'              => __( 'Nombre de la etiqueta', 'biblioteca-infant' ),
					'separate_items_with_commas' => __( 'Separa las etiquetas con comas', 'biblioteca-infant' ),
					'add_or_remove_items'        => __( 'Añadir o quitar etiquetas', 'biblioteca-infant' ),
					'choose_from_most_used'      => __( 'Elegir entre las más usadas', 'biblioteca-infant' ),
					'menu_name'                  => __( 'Etiquetas', 'biblioteca-infant' ),
				),
				'show_ui'           => true,
				'show_admin_column' => false,
				'query_var'         => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'etiqueta-editorial' ),
			)
		);
		// 4. Líneas de Acción de INFANT (jerárquica, extensible desde el admin).
		register_taxonomy(
			'bep_linea_accion',
			array( 'bep_publicacion' ),
			array(
				'hierarchical'      => true,
				'labels'            => array(
					'name'              => _x( 'Líneas de Acción', 'taxonomy general name', 'biblioteca-infant' ),
					'singular_name'     => _x( 'Línea de Acción', 'taxonomy singular name', 'biblioteca-infant' ),
					'search_items'      => __( 'Buscar líneas de acción', 'biblioteca-infant' ),
					'all_items'         => __( 'Todas las líneas de acción', 'biblioteca-infant' ),
					'parent_item'       => __( 'Línea superior', 'biblioteca-infant' ),
					'parent_item_colon' => __( 'Línea superior:', 'biblioteca-infant' ),
					'edit_item'         => __( 'Editar línea de acción', 'biblioteca-infant' ),
					'update_item'       => __( 'Actualizar línea de acción', 'biblioteca-infant' ),
					'add_new_item'      => __( 'Añadir nueva línea de acción', 'biblioteca-infant' ),
					'new_item_name'     => __( 'Nombre de la línea de acción', 'biblioteca-infant' ),
					'menu_name'         => __( 'Líneas de Acción', 'biblioteca-infant' ),
				),
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'linea-de-accion' ),
			)
		);
	}

	/**
	 * Inserta términos por defecto en Tipo de Material y Líneas de Acción al activar el plugin.
	 */
	public function seed_default_terms(): void {
		$defaults = array(
			'Libros',
			'Folletos',
			'Trípticos',
			'Revistas',
			'Historietas',
			'Manuales',
			'Informes',
			'Audiolibros',
		);

		foreach ( $defaults as $term_name ) {
			if ( ! term_exists( $term_name, 'bep_tipo' ) ) {
				wp_insert_term( $term_name, 'bep_tipo' );
			}
		}

		$this->seed_lineas_accion();
	}

	/**
	 * Garantiza que las 4 Líneas de Acción iniciales de INFANT existan tras actualizar el plugin.
	 */
	public function maybe_seed_lineas_accion(): void {
		if ( get_option( 'bep_lineas_seeded_v1' ) ) {
			return;
		}
		$this->seed_lineas_accion();
		update_option( 'bep_lineas_seeded_v1', '1', true );
	}

	/**
	 * Crea las 4 Líneas de Acción principales de INFANT.
	 */
	private function seed_lineas_accion(): void {
		$lineas = array(
			'Educación',
			'Naturaleza',
			'Infancia sin violencia',
			'Movilización e incidencia',
		);

		foreach ( $lineas as $linea ) {
			if ( ! term_exists( $linea, 'bep_linea_accion' ) ) {
				wp_insert_term( $linea, 'bep_linea_accion' );
			}
		}
	}

	/**
	 * Añade columnas útiles en el listado de publicaciones del administrador.
	 *
	 * @param array<string, string> $columns Columnas existentes.
	 * @return array<string, string>
	 */
	public function add_admin_columns( array $columns ): array {
		$new_columns = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new_columns['bep_cover'] = __( 'Portada', 'biblioteca-infant' );
			}
			$new_columns[ $key ] = $label;
			if ( 'taxonomy-bep_coleccion' === $key ) {
				$new_columns['bep_version']   = __( 'Versión', 'biblioteca-infant' );
				$new_columns['bep_modality']  = __( 'Modalidad / Precio', 'biblioteca-infant' );
				$new_columns['bep_downloads'] = __( 'Descargas', 'biblioteca-infant' );
				$new_columns['bep_views']     = __( 'Vistas', 'biblioteca-infant' );
			}
		}
		return $new_columns;
	}

	/**
	 * Renderiza el contenido de las columnas personalizadas del administrador.
	 */
	public function render_admin_columns( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'bep_cover':
				if ( has_post_thumbnail( $post_id ) ) {
					echo get_the_post_thumbnail( $post_id, array( 48, 68 ), array( 'style' => 'object-fit:contain;background:transparent;' ) );
				} else {
					echo '<span class="dashicons dashicons-book-alt" style="font-size:28px;color:#94a3b8;"></span>';
				}
				break;

			case 'bep_version':
				$version = (string) get_post_meta( $post_id, '_bep_version', true ) ?: 'Virtual';
				echo esc_html( $version );
				break;

			case 'bep_modality':
				$data = BEP_Plugin::get_publication_data( $post_id );
				if ( 'paid' === $data['modality'] ) {
					echo '<span class="bep-admin-badge bep-admin-badge--paid">' . esc_html( $data['effective_price_fmt'] ?: __( 'De pago', 'biblioteca-infant' ) ) . '</span>';
					if ( $data['discount_percent'] > 0 ) {
						echo ' <small style="color:#dc2626;font-weight:600;">-' . esc_html( (string) $data['discount_percent'] ) . '%</small>';
					}
				} else {
					echo '<span class="bep-admin-badge bep-admin-badge--free">' . esc_html__( 'Gratuito', 'biblioteca-infant' ) . '</span>';
					if ( $data['password_protected'] ) {
						echo ' <span class="dashicons dashicons-lock" title="' . esc_attr__( 'Protegido con contraseña', 'biblioteca-infant' ) . '" style="font-size:15px;color:#64748b;vertical-align:middle;"></span>';
					}
				}
				break;

			case 'bep_downloads':
				echo '<strong>' . esc_html( number_format_i18n( absint( get_post_meta( $post_id, '_bep_downloads', true ) ) ) ) . '</strong>';
				break;

			case 'bep_views':
				echo esc_html( number_format_i18n( absint( get_post_meta( $post_id, '_bep_views', true ) ) ) );
				break;
		}
	}

	/**
	 * Define columnas ordenables.
	 *
	 * @param array<string, string> $columns Columnas ordenables.
	 * @return array<string, string>
	 */
	public function sortable_admin_columns( array $columns ): array {
		$columns['bep_downloads'] = 'bep_downloads';
		$columns['bep_views']     = 'bep_views';
		return $columns;
	}

	/**
	 * Aplica el ordenamiento de columnas personalizadas en el admin.
	 */
	public function handle_admin_column_sorting( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || 'bep_publicacion' !== $query->get( 'post_type' ) ) {
			return;
		}

		$orderby = $query->get( 'orderby' );
		if ( 'bep_downloads' === $orderby ) {
			$query->set( 'meta_key', '_bep_downloads' );
			$query->set( 'orderby', 'meta_value_num' );
		} elseif ( 'bep_views' === $orderby ) {
			$query->set( 'meta_key', '_bep_views' );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}
}

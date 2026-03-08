<?php
/**
 * Endpoint REST API personalizado para crear recetas.
 *
 * RUTA: /wp-json/alegra/v1/recipes
 * MÉTODO: POST
 *
 * AUTENTICACIÓN:
 * Se utiliza Application Passwords de WordPress (disponible desde WP 5.6).
 * 
 * DECISIÓN TÉCNICA - ¿Por qué Application Passwords?
 * 1. Es nativo de WordPress (no requiere plugins adicionales)
 * 2. Cada aplicación (n8n, Postman, etc.) puede tener su propia contraseña
 * 3. Se pueden revocar individualmente sin afectar al usuario
 * 4. Funciona con HTTP Basic Auth, compatible con la mayoría de herramientas
 * 5. WordPress maneja la verificación internamente
 *
 * ESTRUCTURA DEL PAYLOAD (JSON):
 * {
 *   "title": "Nombre de la receta" (requerido),
 *   "content": "Descripción detallada de la receta" (requerido),
 *   "excerpt": "Resumen corto para las cards" (opcional),
 *   "ingredients": ["ingrediente 1", "ingrediente 2", ...] (requerido),
 *   "steps": ["paso 1", "paso 2", ...] (requerido),
 *   "featured_image": "https://url-imagen-destacada.jpg" (opcional),
 *   "gallery": ["https://url1.jpg", "https://url2.jpg", ...] (opcional),
 *   "categories": ["Postres", "Fácil"] (opcional),
 *   "status": "publish" o "draft" (opcional, default: "publish")
 * }
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_REST_API {

    private static $instance = null;

    /** @var string Namespace del endpoint */
    private $namespace = 'alegra/v1';

    /** @var string Ruta del endpoint */
    private $route = '/recipes';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Registrar las rutas del endpoint.
     * 
     * Se registran dos rutas:
     * - POST /wp-json/alegra/v1/recipes → Crear nueva receta
     * - GET  /wp-json/alegra/v1/recipes → Listar recetas (útil para verificar)
     */
    public function register_routes() {
        // POST - Crear receta
        register_rest_route( $this->namespace, $this->route, array(
            'methods'             => WP_REST_Server::CREATABLE, // POST
            'callback'            => array( $this, 'create_recipe' ),
            'permission_callback' => array( $this, 'check_permissions' ),
            'args'                => $this->get_create_args(),
        ) );

        // GET - Listar recetas
        register_rest_route( $this->namespace, $this->route, array(
            'methods'             => WP_REST_Server::READABLE, // GET
            'callback'            => array( $this, 'get_recipes' ),
            'permission_callback' => '__return_true', // Público
        ) );

        // GET - Obtener receta individual
        register_rest_route( $this->namespace, $this->route . '/(?P<id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_recipe' ),
            'permission_callback' => '__return_true',
        ) );
    }

    /**
     * Verificar permisos de autenticación.
     * 
     * Requiere que el usuario esté autenticado y tenga capacidad de publicar posts.
     * Con Application Passwords, WordPress maneja la autenticación Basic Auth
     * automáticamente y establece el current_user.
     *
     * @param WP_REST_Request $request
     * @return bool|WP_Error
     */
    public function check_permissions( $request ) {
        // Verificar que el usuario esté autenticado
        if ( ! is_user_logged_in() ) {
            return new WP_Error(
                'rest_not_authorized',
                'Autenticación requerida. Usa Application Passwords con Basic Auth.',
                array( 'status' => 401 )
            );
        }

        // Verificar que tenga permisos para publicar
        if ( ! current_user_can( 'publish_posts' ) ) {
            return new WP_Error(
                'rest_forbidden',
                'No tienes permisos para crear recetas.',
                array( 'status' => 403 )
            );
        }

        return true;
    }

    /**
     * Definir los argumentos esperados para el endpoint POST.
     * Incluye validación y sanitización de cada campo.
     *
     * @return array
     */
    private function get_create_args() {
        return array(
            'title' => array(
                'required'          => true,
                'type'              => 'string',
                'description'       => 'Título de la receta',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function( $value ) {
                    if ( empty( trim( $value ) ) ) {
                        return new WP_Error( 'invalid_title', 'El título no puede estar vacío.' );
                    }
                    return true;
                },
            ),
            'content' => array(
                'required'          => true,
                'type'              => 'string',
                'description'       => 'Contenido/descripción de la receta',
                'sanitize_callback' => 'wp_kses_post', // Permite HTML seguro
                'validate_callback' => function( $value ) {
                    if ( empty( trim( $value ) ) ) {
                        return new WP_Error( 'invalid_content', 'El contenido no puede estar vacío.' );
                    }
                    return true;
                },
            ),
            'excerpt' => array(
                'required'          => false,
                'type'              => 'string',
                'description'       => 'Extracto corto de la receta',
                'sanitize_callback' => 'sanitize_textarea_field',
                'default'           => '',
            ),
            'ingredients' => array(
                'required'          => true,
                'type'              => 'array',
                'description'       => 'Lista de ingredientes',
                'validate_callback' => function( $value ) {
                    if ( ! is_array( $value ) || empty( $value ) ) {
                        return new WP_Error( 'invalid_ingredients', 'Los ingredientes deben ser un array no vacío.' );
                    }
                    return true;
                },
                'sanitize_callback' => function( $value ) {
                    return array_map( 'sanitize_text_field', $value );
                },
            ),
            'steps' => array(
                'required'          => true,
                'type'              => 'array',
                'description'       => 'Pasos de preparación',
                'validate_callback' => function( $value ) {
                    if ( ! is_array( $value ) || empty( $value ) ) {
                        return new WP_Error( 'invalid_steps', 'Los pasos deben ser un array no vacío.' );
                    }
                    return true;
                },
                'sanitize_callback' => function( $value ) {
                    return array_map( 'sanitize_textarea_field', $value );
                },
            ),
            'featured_image' => array(
                'required'          => false,
                'type'              => 'string',
                'description'       => 'URL de la imagen destacada',
                'sanitize_callback' => 'esc_url_raw',
                'default'           => '',
            ),
            'gallery' => array(
                'required'          => false,
                'type'              => 'array',
                'description'       => 'Array de URLs de imágenes para la galería',
                'default'           => array(),
                'sanitize_callback' => function( $value ) {
                    if ( ! is_array( $value ) ) return array();
                    return array_map( 'esc_url_raw', $value );
                },
            ),
            'categories' => array(
                'required'          => false,
                'type'              => 'array',
                'description'       => 'Categorías de la receta',
                'default'           => array(),
                'sanitize_callback' => function( $value ) {
                    if ( ! is_array( $value ) ) return array();
                    return array_map( 'sanitize_text_field', $value );
                },
            ),
            'status' => array(
                'required'          => false,
                'type'              => 'string',
                'description'       => 'Estado del post: publish o draft',
                'default'           => 'publish',
                'validate_callback' => function( $value ) {
                    if ( ! in_array( $value, array( 'publish', 'draft', 'pending' ), true ) ) {
                        return new WP_Error( 'invalid_status', 'Status debe ser: publish, draft o pending.' );
                    }
                    return true;
                },
            ),
        );
    }

    /**
     * CALLBACK PRINCIPAL: Crear una nueva receta.
     *
     * Flujo:
     * 1. Extraer y validar los datos del request
     * 2. Crear el post en WordPress
     * 3. Guardar meta datos (ingredientes, pasos)
     * 4. Procesar imagen destacada (descargar si es URL)
     * 5. Procesar galería de imágenes
     * 6. Asignar categorías
     * 7. Retornar respuesta con el ID y permalink
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function create_recipe( $request ) {
        // 1. Extraer datos del request
        $title          = $request->get_param( 'title' );
        $content        = $request->get_param( 'content' );
        $excerpt        = $request->get_param( 'excerpt' );
        $ingredients    = $request->get_param( 'ingredients' );
        $steps          = $request->get_param( 'steps' );
        $featured_image = $request->get_param( 'featured_image' );
        $gallery        = $request->get_param( 'gallery' );
        $categories     = $request->get_param( 'categories' );
        $status         = $request->get_param( 'status' );

        // 2. Crear el post
        $post_data = array(
            'post_title'   => $title,
            'post_content' => $content,
            'post_excerpt' => $excerpt ?: wp_trim_words( wp_strip_all_tags( $content ), 30 ),
            'post_status'  => $status ?: 'publish',
            'post_type'    => 'recipe',
            'post_author'  => get_current_user_id(),
        );

        $post_id = wp_insert_post( $post_data, true );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error(
                'create_failed',
                'Error al crear la receta: ' . $post_id->get_error_message(),
                array( 'status' => 500 )
            );
        }

        // 3. Guardar meta datos
        update_post_meta( $post_id, '_recipe_ingredients', $ingredients );
        update_post_meta( $post_id, '_recipe_steps', $steps );

        // 4. Procesar imagen destacada
        $featured_image_id = 0;
        if ( ! empty( $featured_image ) ) {
            $image_handler = Alegra_Image_Handler::get_instance();
            $result = $image_handler->download_and_attach( $featured_image, $post_id, $title );
            
            if ( ! is_wp_error( $result ) ) {
                set_post_thumbnail( $post_id, $result );
                $featured_image_id = $result;
            }
        }

        // 5. Procesar galería
        $gallery_ids = array();
        if ( ! empty( $gallery ) ) {
            $image_handler = Alegra_Image_Handler::get_instance();
            $gallery_ids = $image_handler->process_gallery( $gallery, $post_id );
            
            if ( ! empty( $gallery_ids ) ) {
                update_post_meta( $post_id, '_recipe_gallery', $gallery_ids );
            }
        }

        // 6. Asignar categorías
        if ( ! empty( $categories ) ) {
            $term_ids = array();
            foreach ( $categories as $cat_name ) {
                // Buscar o crear la categoría
                $term = term_exists( $cat_name, 'recipe_category' );
                if ( ! $term ) {
                    $term = wp_insert_term( $cat_name, 'recipe_category' );
                }
                if ( ! is_wp_error( $term ) ) {
                    $term_ids[] = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
                }
            }
            if ( ! empty( $term_ids ) ) {
                wp_set_object_terms( $post_id, $term_ids, 'recipe_category' );
            }
        }

        // 7. Preparar y enviar respuesta exitosa
        $response_data = array(
            'success'           => true,
            'message'           => 'Receta creada exitosamente.',
            'data'              => array(
                'id'                => $post_id,
                'title'             => $title,
                'status'            => $status ?: 'publish',
                'permalink'         => get_permalink( $post_id ),
                'edit_link'         => get_edit_post_link( $post_id, 'raw' ),
                'featured_image_id' => $featured_image_id,
                'gallery_ids'       => $gallery_ids,
                'ingredients_count' => count( $ingredients ),
                'steps_count'       => count( $steps ),
            ),
        );

        return new WP_REST_Response( $response_data, 201 );
    }

    /**
     * GET: Listar todas las recetas publicadas.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function get_recipes( $request ) {
        $args = array(
            'post_type'      => 'recipe',
            'post_status'    => 'publish',
            'posts_per_page' => 20,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        $query = new WP_Query( $args );
        $recipes = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id = get_the_ID();
                
                $recipes[] = array(
                    'id'          => $post_id,
                    'title'       => get_the_title(),
                    'excerpt'     => get_the_excerpt(),
                    'permalink'   => get_permalink(),
                    'thumbnail'   => get_the_post_thumbnail_url( $post_id, 'medium_large' ),
                    'date'        => get_the_date( 'c' ),
                    'ingredients' => get_post_meta( $post_id, '_recipe_ingredients', true ) ?: array(),
                    'steps'       => get_post_meta( $post_id, '_recipe_steps', true ) ?: array(),
                    'gallery'     => get_post_meta( $post_id, '_recipe_gallery', true ) ?: array(),
                );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array(
            'success' => true,
            'count'   => count( $recipes ),
            'data'    => $recipes,
        ), 200 );
    }

    /**
     * GET: Obtener una receta individual por ID.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function get_recipe( $request ) {
        $post_id = (int) $request->get_param( 'id' );
        $post = get_post( $post_id );

        if ( ! $post || 'recipe' !== $post->post_type ) {
            return new WP_Error(
                'not_found',
                'Receta no encontrada.',
                array( 'status' => 404 )
            );
        }

        $gallery_ids = get_post_meta( $post_id, '_recipe_gallery', true ) ?: array();
        $gallery_urls = array();
        foreach ( $gallery_ids as $att_id ) {
            $url = wp_get_attachment_image_url( $att_id, 'large' );
            if ( $url ) {
                $gallery_urls[] = $url;
            }
        }

        $recipe = array(
            'id'          => $post_id,
            'title'       => $post->post_title,
            'content'     => apply_filters( 'the_content', $post->post_content ),
            'excerpt'     => $post->post_excerpt,
            'permalink'   => get_permalink( $post_id ),
            'thumbnail'   => get_the_post_thumbnail_url( $post_id, 'full' ),
            'date'        => get_the_date( 'c', $post_id ),
            'ingredients' => get_post_meta( $post_id, '_recipe_ingredients', true ) ?: array(),
            'steps'       => get_post_meta( $post_id, '_recipe_steps', true ) ?: array(),
            'gallery'     => $gallery_urls,
            'categories'  => wp_get_post_terms( $post_id, 'recipe_category', array( 'fields' => 'names' ) ),
        );

        return new WP_REST_Response( array(
            'success' => true,
            'data'    => $recipe,
        ), 200 );
    }
}

// Inicializar
Alegra_REST_API::get_instance();

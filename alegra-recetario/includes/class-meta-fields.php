<?php
/**
 * Exponer los campos meta de las recetas al REST API.
 *
 * DECISIÓN TÉCNICA:
 * Al registrar los meta fields con 'show_in_rest' => true,
 * Gutenberg y la REST API pueden leer estos datos.
 * Esto permite que los bloques dinámicos accedan a ingredientes,
 * pasos y galería sin consultas extra.
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_Meta_Fields {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'register_meta_fields' ) );
        add_action( 'rest_api_init', array( $this, 'register_rest_fields' ) );
    }

    /**
     * Registrar meta fields para que sean accesibles vía REST API.
     */
    public function register_meta_fields() {
        // Ingredientes
        register_post_meta( 'recipe', '_recipe_ingredients', array(
            'show_in_rest'  => array(
                'schema' => array(
                    'type'  => 'array',
                    'items' => array( 'type' => 'string' ),
                ),
            ),
            'single'        => true,
            'type'          => 'array',
            'auth_callback' => function() {
                return current_user_can( 'edit_posts' );
            },
        ) );

        // Pasos
        register_post_meta( 'recipe', '_recipe_steps', array(
            'show_in_rest'  => array(
                'schema' => array(
                    'type'  => 'array',
                    'items' => array( 'type' => 'string' ),
                ),
            ),
            'single'        => true,
            'type'          => 'array',
            'auth_callback' => function() {
                return current_user_can( 'edit_posts' );
            },
        ) );

        // Galería (IDs de attachments)
        register_post_meta( 'recipe', '_recipe_gallery', array(
            'show_in_rest'  => array(
                'schema' => array(
                    'type'  => 'array',
                    'items' => array( 'type' => 'integer' ),
                ),
            ),
            'single'        => true,
            'type'          => 'array',
            'auth_callback' => function() {
                return current_user_can( 'edit_posts' );
            },
        ) );
    }

    /**
     * Registrar campos adicionales en la respuesta REST del CPT recipe.
     * Estos campos "virtuales" agregan datos procesados
     * (como URLs de galería y conteos) directamente en la respuesta.
     */
    public function register_rest_fields() {
        // Agregar campo con URLs de la galería (no solo IDs)
        register_rest_field( 'recipe', 'recipe_gallery_urls', array(
            'get_callback' => function( $post ) {
                $gallery = get_post_meta( $post['id'], '_recipe_gallery', true );
                if ( ! is_array( $gallery ) ) return array();
                
                $urls = array();
                foreach ( $gallery as $att_id ) {
                    $url = wp_get_attachment_image_url( $att_id, 'large' );
                    if ( $url ) {
                        $urls[] = array(
                            'id'        => $att_id,
                            'url'       => $url,
                            'thumbnail' => wp_get_attachment_image_url( $att_id, 'thumbnail' ),
                        );
                    }
                }
                return $urls;
            },
            'schema' => array(
                'type' => 'array',
            ),
        ) );

        // Agregar conteo de ingredientes
        register_rest_field( 'recipe', 'recipe_ingredients_count', array(
            'get_callback' => function( $post ) {
                $ingredients = get_post_meta( $post['id'], '_recipe_ingredients', true );
                return is_array( $ingredients ) ? count( $ingredients ) : 0;
            },
            'schema' => array( 'type' => 'integer' ),
        ) );

        // Agregar conteo de pasos
        register_rest_field( 'recipe', 'recipe_steps_count', array(
            'get_callback' => function( $post ) {
                $steps = get_post_meta( $post['id'], '_recipe_steps', true );
                return is_array( $steps ) ? count( $steps ) : 0;
            },
            'schema' => array( 'type' => 'integer' ),
        ) );
    }
}

// Inicializar
Alegra_Meta_Fields::get_instance();

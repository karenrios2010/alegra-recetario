<?php
/**
 * Registro del Custom Post Type "recipe" y taxonomía "recipe_category".
 *
 * Este archivo se encarga de:
 * - Registrar el CPT con todos los labels en español
 * - Registrar una taxonomía jerárquica para categorizar recetas
 * - Habilitar soporte para thumbnail, excerpt, etc.
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_CPT_Recipe {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
        add_action( 'init', array( $this, 'register_taxonomy' ) );
    }

    /**
     * Registrar el Custom Post Type "recipe".
     * 
     * DECISIÓN TÉCNICA:
     * - Se usa 'recipe' como slug para mantener URLs limpias (/recipe/nombre-receta/)
     * - Se habilita 'rest_base' para que sea accesible vía REST API nativa
     * - Se habilita 'thumbnail' y 'excerpt' para las cards del grid
     * - has_archive = true permite tener una página de archivo /recipe/
     * - show_in_rest = true habilita el editor Gutenberg y acceso REST
     */
    public function register_post_type() {

        $labels = array(
            'name'                  => 'Recetas',
            'singular_name'         => 'Receta',
            'menu_name'             => 'Recetas',
            'name_admin_bar'        => 'Receta',
            'add_new'               => 'Añadir Nueva',
            'add_new_item'          => 'Añadir Nueva Receta',
            'new_item'              => 'Nueva Receta',
            'edit_item'             => 'Editar Receta',
            'view_item'             => 'Ver Receta',
            'all_items'             => 'Todas las Recetas',
            'search_items'          => 'Buscar Recetas',
            'parent_item_colon'     => 'Receta Padre:',
            'not_found'             => 'No se encontraron recetas.',
            'not_found_in_trash'    => 'No se encontraron recetas en la papelera.',
            'featured_image'        => 'Imagen Destacada de la Receta',
            'set_featured_image'    => 'Establecer imagen destacada',
            'remove_featured_image' => 'Eliminar imagen destacada',
            'use_featured_image'    => 'Usar como imagen destacada',
            'archives'              => 'Archivo de Recetas',
            'filter_items_list'     => 'Filtrar lista de recetas',
            'items_list_navigation' => 'Navegación de lista de recetas',
            'items_list'            => 'Lista de recetas',
        );

        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_rest'       => true,        // Habilita Gutenberg y REST API nativa
            'rest_base'          => 'recipes',   // Base URL para REST: /wp-json/wp/v2/recipes
            'query_var'          => true,
            'rewrite'            => array( 'slug' => 'recipe', 'with_front' => false ),
            'capability_type'    => 'post',
            'has_archive'        => true,         // Habilita /recipe/ como página de archivo
            'hierarchical'       => false,
            'menu_position'      => 5,
            'menu_icon'          => 'dashicons-food',  // Ícono de comida en el menú admin
            'supports'           => array(
                'title',           // Título de la receta
                'editor',          // Contenido/descripción
                'thumbnail',       // Imagen destacada
                'excerpt',         // Extracto para las cards
                'revisions',       // Historial de revisiones
                'custom-fields',   // Campos personalizados (meta)
            ),
            'taxonomies'         => array( 'recipe_category' ),
        );

        register_post_type( 'recipe', $args );
    }

    /**
     * Registrar taxonomía "recipe_category" (Categorías de Recetas).
     *
     * DECISIÓN TÉCNICA:
     * - Es jerárquica (como categorías, no tags) para permitir subcategorías
     *   Ejemplo: Postres > Pasteles, Platos Fuertes > Carnes
     * - show_in_rest = true para que funcione con Gutenberg y sea accesible vía API
     */
    public function register_taxonomy() {

        $labels = array(
            'name'              => 'Categorías de Recetas',
            'singular_name'     => 'Categoría de Receta',
            'search_items'      => 'Buscar Categorías',
            'all_items'         => 'Todas las Categorías',
            'parent_item'       => 'Categoría Padre',
            'parent_item_colon' => 'Categoría Padre:',
            'edit_item'         => 'Editar Categoría',
            'update_item'       => 'Actualizar Categoría',
            'add_new_item'      => 'Añadir Nueva Categoría',
            'new_item_name'     => 'Nombre de Nueva Categoría',
            'menu_name'         => 'Categorías',
        );

        $args = array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'query_var'         => true,
            'rewrite'           => array( 'slug' => 'recipe-category' ),
        );

        register_taxonomy( 'recipe_category', array( 'recipe' ), $args );
    }
}

// Inicializar
Alegra_CPT_Recipe::get_instance();

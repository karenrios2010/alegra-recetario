<?php
/**
 * Bloques de Gutenberg personalizados para Recetas.
 *
 * DECISIÓN TÉCNICA:
 * Se usan bloques con "render_callback" (Server-Side Rendering).
 * Esto significa que el HTML se genera en PHP al cargar la página,
 * no en JavaScript. Ventajas:
 * - No necesita build tools (webpack, etc.)
 * - Los datos siempre están actualizados
 * - Funciona con cualquier versión de WordPress que soporte bloques
 * - El editor muestra una preview con ServerSideRender
 *
 * Bloques disponibles:
 * - alegra/recipe-hero       → Banner hero
 * - alegra/recipe-grid       → Grid de recetas
 * - alegra/recipe-featured   → Grid estilo magazine
 * - alegra/recipe-categories → Categorías en círculos
 * - alegra/recipe-carousel   → Carrusel horizontal
 * - alegra/recipe-latest     → Grid compacto
 * - alegra/recipe-newsletter → Sección newsletter
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_Gutenberg_Blocks {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'register_blocks' ) );
        add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
    }

    /**
     * Registrar todos los bloques con sus atributos y render callbacks.
     */
    public function register_blocks() {

        // Bloque: Recipe Hero
        register_block_type( 'alegra/recipe-hero', array(
            'attributes'      => array(
                'count' => array( 'type' => 'number', 'default' => 2 ),
            ),
            'render_callback' => array( $this, 'render_hero' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );

        // Bloque: Recipe Grid
        register_block_type( 'alegra/recipe-grid', array(
            'attributes'      => array(
                'columns' => array( 'type' => 'number', 'default' => 3 ),
                'count'   => array( 'type' => 'number', 'default' => 6 ),
                'title'   => array( 'type' => 'string', 'default' => '' ),
            ),
            'render_callback' => array( $this, 'render_grid' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );

        // Bloque: Recipe Featured
        register_block_type( 'alegra/recipe-featured', array(
            'attributes'      => array(
                'count' => array( 'type' => 'number', 'default' => 4 ),
                'title' => array( 'type' => 'string', 'default' => 'Recetas Populares' ),
            ),
            'render_callback' => array( $this, 'render_featured' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );

        // Bloque: Recipe Categories
        register_block_type( 'alegra/recipe-categories', array(
            'attributes'      => array(
                'title' => array( 'type' => 'string', 'default' => '' ),
            ),
            'render_callback' => array( $this, 'render_categories' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );

        // Bloque: Recipe Carousel
        register_block_type( 'alegra/recipe-carousel', array(
            'attributes'      => array(
                'count' => array( 'type' => 'number', 'default' => 7 ),
                'title' => array( 'type' => 'string', 'default' => 'Explora Recetas' ),
            ),
            'render_callback' => array( $this, 'render_carousel' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );

        // Bloque: Recipe Latest
        register_block_type( 'alegra/recipe-latest', array(
            'attributes'      => array(
                'count' => array( 'type' => 'number', 'default' => 6 ),
                'title' => array( 'type' => 'string', 'default' => 'Últimas Recetas' ),
            ),
            'render_callback' => array( $this, 'render_latest' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );

        // Bloque: Newsletter
        register_block_type( 'alegra/recipe-newsletter', array(
            'attributes'      => array(
                'title'       => array( 'type' => 'string', 'default' => 'Recibe las Últimas Recetas' ),
                'description' => array( 'type' => 'string', 'default' => 'Suscríbete y recibe nuevas recetas en tu email.' ),
            ),
            'render_callback' => array( $this, 'render_newsletter' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );

        // Bloque: Recent Recipes + Sidebar
        register_block_type( 'alegra/recipe-recent-sidebar', array(
            'attributes'      => array(
                'count'   => array( 'type' => 'number', 'default' => 4 ),
                'popular' => array( 'type' => 'number', 'default' => 3 ),
                'title'   => array( 'type' => 'string', 'default' => 'Recent Recipes' ),
            ),
            'render_callback' => array( $this, 'render_recent_sidebar' ),
            'editor_script'   => 'alegra-blocks-editor',
        ) );
    }

    /**
     * Cargar JavaScript y CSS del editor para los bloques en Gutenberg.
     * Se cargan tanto los scripts del editor como los estilos del frontend
     * para que la preview (ServerSideRender) se vea igual que en el sitio.
     */
    public function enqueue_editor_assets() {
        // JS del editor (registra los bloques)
        wp_enqueue_script(
            'alegra-blocks-editor',
            ALEGRA_RECETARIO_URL . 'assets/js/blocks-editor.js',
            array( 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-server-side-render', 'wp-block-editor' ),
            ALEGRA_RECETARIO_VERSION,
            true
        );

        // CSS del editor (estilos propios del editor)
        wp_enqueue_style(
            'alegra-blocks-editor-style',
            ALEGRA_RECETARIO_URL . 'assets/css/blocks-editor.css',
            array(),
            ALEGRA_RECETARIO_VERSION
        );

        // Google Fonts + Material Icons (necesarios para la preview)
        wp_enqueue_style(
            'alegra-google-fonts-editor',
            'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@400;500;700&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap',
            array(),
            null
        );

        // CSS del homepage (para que la preview se vea igual que el frontend)
        wp_enqueue_style(
            'alegra-homepage-editor',
            ALEGRA_RECETARIO_URL . 'assets/css/homepage.css',
            array(),
            ALEGRA_RECETARIO_VERSION
        );
    }

    // =============================================
    // HELPERS
    // =============================================

    private function get_recipes( $args = array() ) {
        $defaults = array(
            'post_type'      => 'recipe',
            'post_status'    => 'publish',
            'posts_per_page' => 6,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        return new WP_Query( wp_parse_args( $args, $defaults ) );
    }

    private function get_recipe_data( $post_id ) {
        $ingredients = get_post_meta( $post_id, '_recipe_ingredients', true );
        $steps       = get_post_meta( $post_id, '_recipe_steps', true );
        $categories  = get_the_terms( $post_id, 'recipe_category' );

        return array(
            'id'                => $post_id,
            'title'             => get_the_title( $post_id ),
            'excerpt'           => wp_trim_words( get_the_excerpt( $post_id ), 15, '...' ),
            'permalink'         => get_permalink( $post_id ),
            'thumbnail'         => get_the_post_thumbnail_url( $post_id, 'large' ),
            'thumbnail_medium'  => get_the_post_thumbnail_url( $post_id, 'medium' ),
            'date'              => get_the_date( 'j M, Y', $post_id ),
            'ingredients_count' => is_array( $ingredients ) ? count( $ingredients ) : 0,
            'steps_count'       => is_array( $steps ) ? count( $steps ) : 0,
            'category'          => ( $categories && ! is_wp_error( $categories ) ) ? $categories[0]->name : '',
            'category_link'     => ( $categories && ! is_wp_error( $categories ) ) ? get_term_link( $categories[0] ) : '',
        );
    }

    // =============================================
    // RENDER CALLBACKS
    // Cada uno genera el HTML dinámico para el frontend
    // =============================================

    /**
     * Render: Hero Banner
     */
    public function render_hero( $attributes ) {
        $count = isset( $attributes['count'] ) ? intval( $attributes['count'] ) : 2;
        $query = $this->get_recipes( array( 'posts_per_page' => $count ) );
        if ( ! $query->have_posts() ) return '<p>No hay recetas disponibles.</p>';

        // Build slides
        $slides = array();
        while ( $query->have_posts() ) {
            $query->the_post();
            $slides[] = $this->get_recipe_data( get_the_ID() );
        }
        wp_reset_postdata();

        $slides_html = '';
        $dots_html = '';
        foreach ( $slides as $i => $r ) {
            $active = $i === 0 ? ' active' : '';
            $cat = $r['category'] ? sprintf( '<span class="ar-hero-category">%s</span>', esc_html( $r['category'] ) ) : '';
            $slides_html .= sprintf(
                '<div class="ar-hero-slide%s" style="background-image:url(\'%s\');" data-slide="%d">
                    <div class="ar-hero-overlay"></div>
                    <div class="ar-hero-content">
                        %s
                        <h1 class="ar-hero-title">%s</h1>
                        <div class="ar-hero-meta">
                            <span><span class="material-symbols-outlined">restaurant</span> %d Ingredientes</span>
                            <span><span class="material-symbols-outlined">soup_kitchen</span> %d Pasos</span>
                        </div>
                        <a href="%s" class="ar-hero-btn">Ver Receta</a>
                    </div>
                </div>',
                $active, esc_url( $r['thumbnail'] ), $i, $cat,
                esc_html( $r['title'] ), $r['ingredients_count'], $r['steps_count'],
                esc_url( $r['permalink'] )
            );
            $dots_html .= sprintf( '<button class="ar-hero-dot%s" data-slide="%d"></button>', $active, $i );
        }

        // Thumbnails
        $thumbs_query = $this->get_recipes( array( 'posts_per_page' => 4 ) );
        $thumbs_html = '';
        if ( $thumbs_query->have_posts() ) {
            $thumbs_html = '<div class="ar-hero-thumbs">';
            while ( $thumbs_query->have_posts() ) {
                $thumbs_query->the_post();
                $td = $this->get_recipe_data( get_the_ID() );
                $thumbs_html .= sprintf(
                    '<a href="%s" class="ar-hero-thumb"><img src="%s" alt="%s" loading="lazy" /></a>',
                    esc_url( $td['permalink'] ), esc_url( $td['thumbnail_medium'] ), esc_attr( $td['title'] )
                );
            }
            $thumbs_html .= '</div>';
            wp_reset_postdata();
        }

        $dots_section = count( $slides ) > 1 ? '<div class="ar-hero-dots">' . $dots_html . '</div>' : '';

        return sprintf(
            '<section class="ar-hero"><div class="ar-hero-slider">%s%s</div>%s</section>',
            $slides_html, $dots_section, $thumbs_html
        );
    }

    /**
     * Render: Recipe Grid
     */
    public function render_grid( $attributes ) {
        $cols  = isset( $attributes['columns'] ) ? intval( $attributes['columns'] ) : 4;
        $count = isset( $attributes['count'] ) ? intval( $attributes['count'] ) : 8;
        $title = isset( $attributes['title'] ) ? $attributes['title'] : '';

        $query = $this->get_recipes( array( 'posts_per_page' => $count ) );
        if ( ! $query->have_posts() ) return '';

        $archive_link = get_post_type_archive_link( 'recipe' );
        $title_html = $title ? sprintf(
            '<div class="ar-section-header"><h2 class="ar-section-label">%s</h2><a href="%s" class="ar-section-link">VIEW ALL →</a></div>',
            esc_html( $title ),
            esc_url( $archive_link )
        ) : '';

        $heart_svg = '<span class="ar-card-fav"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></span>';

        $cards = '';
        while ( $query->have_posts() ) {
            $query->the_post();
            $r = $this->get_recipe_data( get_the_ID() );
            $badge = $r['category'] ? sprintf( '<span class="ar-card-badge">%s</span>', esc_html( strtoupper( $r['category'] ) ) ) : '';

            $cards .= sprintf(
                '<article class="ar-card">
                    <a href="%s" class="ar-card-img-link">
                        <div class="ar-card-img">
                            <img src="%s" alt="%s" loading="lazy" />
                            %s
                            %s
                        </div>
                    </a>
                    <div class="ar-card-body">
                        <h3 class="ar-card-title"><a href="%s">%s</a></h3>
                        <div class="ar-card-meta-row">
                            <span class="ar-card-meta-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
                                %d pasos
                            </span>
                            <span class="ar-card-meta-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
                                %d ingredientes
                            </span>
                        </div>
                        <p class="ar-card-excerpt">%s</p>
                    </div>
                </article>',
                esc_url( $r['permalink'] ),
                esc_url( $r['thumbnail_medium'] ),
                esc_attr( $r['title'] ),
                $badge,
                $heart_svg,
                esc_url( $r['permalink'] ),
                esc_html( $r['title'] ),
                $r['steps_count'],
                $r['ingredients_count'],
                esc_html( $r['excerpt'] )
            );
        }
        wp_reset_postdata();

        return sprintf(
            '<section class="ar-grid-section"><div class="ar-container">%s<div class="ar-grid ar-grid--%d">%s</div></div></section>',
            $title_html,
            $cols,
            $cards
        );
    }

    /**
     * Render: Featured (Magazine Grid)
     */
    public function render_featured( $attributes ) {
        $count = isset( $attributes['count'] ) ? intval( $attributes['count'] ) : 4;
        $title = isset( $attributes['title'] ) ? $attributes['title'] : 'Recetas Populares';

        $query = $this->get_recipes( array( 'posts_per_page' => $count ) );
        if ( ! $query->have_posts() ) return '';

        $cards = '';
        $i = 1;
        while ( $query->have_posts() ) {
            $query->the_post();
            $r = $this->get_recipe_data( get_the_ID() );
            $cat_meta = $r['category'] ? sprintf( '<span><span class="material-symbols-outlined">folder</span> %s</span>', esc_html( $r['category'] ) ) : '';

            $cards .= sprintf(
                '<a href="%s" class="ar-featured-card ar-featured-card--%d">
                    <div class="ar-featured-img"><img src="%s" alt="%s" loading="lazy" /></div>
                    <div class="ar-featured-info">
                        <h3>%s</h3>
                        <div class="ar-featured-meta">
                            <span><span class="material-symbols-outlined">restaurant</span> %d Ingredientes</span>
                            <span><span class="material-symbols-outlined">soup_kitchen</span> %d Pasos</span>
                            %s
                        </div>
                    </div>
                </a>',
                esc_url( $r['permalink'] ),
                $i,
                esc_url( $r['thumbnail'] ),
                esc_attr( $r['title'] ),
                esc_html( $r['title'] ),
                $r['ingredients_count'],
                $r['steps_count'],
                $cat_meta
            );
            $i++;
        }
        wp_reset_postdata();

        return sprintf(
            '<section class="ar-featured"><div class="ar-container"><h2 class="ar-section-heading">%s</h2><div class="ar-featured-grid">%s</div></div></section>',
            esc_html( $title ),
            $cards
        );
    }

    /**
     * Render: Categories with minimalist SVG icons
     */
    public function render_categories( $attributes ) {
        $title = isset( $attributes['title'] ) ? $attributes['title'] : '';
        $categories = get_terms( array( 'taxonomy' => 'recipe_category', 'hide_empty' => true ) );

        if ( empty( $categories ) || is_wp_error( $categories ) ) return '';

        $title_html = $title ? sprintf( '<h2 class="ar-section-heading">%s</h2>', esc_html( $title ) ) : '';

        $icon_map = array(
            'cocina italiana'    => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M20 14v36M32 14v10c0 6-12 6-12 0V14M26 24v26M44 14v6a8 8 0 01-8 8v0M44 28v22"/></svg>',
            'cocina mexicana'   => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M12 38c0-12 8-22 20-24 12 2 20 12 20 24H12z"/><path d="M8 38h48v4a4 4 0 01-4 4H12a4 4 0 01-4-4v-4z"/><circle cx="24" cy="30" r="2"/><circle cx="32" cy="26" r="2"/><circle cx="38" cy="32" r="2"/></svg>',
            'cocina peruana'    => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><ellipse cx="32" cy="36" rx="22" ry="12"/><path d="M10 36c0-6 10-20 22-20s22 14 22 20"/><path d="M22 34l4-4 4 4 4-4 4 4"/></svg>',
            'cocina tailandesa' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M16 42a16 16 0 0132 0"/><path d="M16 42H48"/><path d="M20 42v-8c0-2 4-6 12-6s12 4 12 6v8"/><path d="M28 18c0-4 8-4 8 0s-8 8-8 8"/><path d="M12 46h40v2a2 2 0 01-2 2H14a2 2 0 01-2-2v-2z"/></svg>',
            'mariscos'          => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M8 36c0 0 6 14 24 14s24-14 24-14"/><path d="M12 36c4-16 16-22 20-22s16 6 20 22"/><path d="M32 14v8M24 18l2 6M40 18l-2 6M20 36v6M32 36v8M44 36v6"/></svg>',
            'pastas'            => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M14 16c4 16 8 24 18 28M22 16c3 14 6 22 16 28M30 16c2 12 4 20 14 28M38 16c1 10 3 18 10 24"/><ellipse cx="32" cy="48" rx="20" ry="4"/></svg>',
            'platos principales'=> '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="32" cy="34" r="18"/><circle cx="32" cy="34" r="12"/><path d="M26 32a6 6 0 0112 0"/><path d="M32 16v-4M50 34h4"/></svg>',
            'postres'           => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M18 44h28l-2 8H20l-2-8z"/><path d="M18 44c0-8 6-16 14-16s14 8 14 16"/><path d="M32 28v-6"/><circle cx="32" cy="18" r="3"/><path d="M24 36c2-4 6-4 8 0s6 0 8 0"/></svg>',
            'salsas y dips'     => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M20 22h24v4a16 16 0 01-12 15.5A16 16 0 0120 26v-4z"/><path d="M24 22v-6h16v6"/><path d="M26 30c2 2 4 2 6 0s4-2 6 0"/><path d="M42 16l8-6M44 22l6-2"/></svg>',
            'tacos'             => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M10 42C10 42 16 18 32 18s22 24 22 24"/><path d="M10 42c0 4 10 8 22 8s22-4 22-8"/><circle cx="22" cy="32" r="2"/><circle cx="32" cy="28" r="2"/><circle cx="40" cy="34" r="2"/></svg>',
        );
        $default_icon = '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="32" cy="34" r="18"/><circle cx="32" cy="34" r="10"/><path d="M32 16v-4M20 22l-2-3M44 22l2-3"/></svg>';

        $items = '';
        foreach ( $categories as $cat ) {
            $slug = strtolower( $cat->name );
            $icon = isset( $icon_map[ $slug ] ) ? $icon_map[ $slug ] : $default_icon;

            $items .= sprintf(
                '<a href="%s" class="ar-category-circle"><div class="ar-category-icon">%s</div><span class="ar-category-name">%s</span><span class="ar-category-count">%d recetas</span></a>',
                esc_url( get_term_link( $cat ) ),
                $icon,
                esc_html( $cat->name ),
                $cat->count
            );
        }

        return sprintf(
            '<section class="ar-categories-section"><div class="ar-container">%s<div class="ar-categories-scroll">%s</div></div></section>',
            $title_html,
            $items
        );
    }

    /**
     * Render: Carousel
     */
    public function render_carousel( $attributes ) {
        $count = isset( $attributes['count'] ) ? intval( $attributes['count'] ) : 5;
        $title = isset( $attributes['title'] ) ? $attributes['title'] : 'Explora Recetas';

        $query = $this->get_recipes( array( 'posts_per_page' => $count ) );
        if ( ! $query->have_posts() ) return '';

        $cards = '';
        while ( $query->have_posts() ) {
            $query->the_post();
            $r = $this->get_recipe_data( get_the_ID() );
            $cards .= sprintf(
                '<a href="%s" class="ar-carousel-card">
                    <div class="ar-carousel-img">
                        <img src="%s" alt="%s" loading="lazy" />
                        <div class="ar-carousel-overlay"><h3>%s</h3></div>
                    </div>
                </a>',
                esc_url( $r['permalink'] ),
                esc_url( $r['thumbnail'] ),
                esc_attr( $r['title'] ),
                esc_html( $r['title'] )
            );
        }
        wp_reset_postdata();

        return sprintf(
            '<section class="ar-carousel-section">
                <div class="ar-container">
                    <div class="ar-carousel-header">
                        <h2 class="ar-section-heading">%s</h2>
                        <div class="ar-carousel-nav">
                            <button class="ar-carousel-btn ar-carousel-prev" aria-label="Anterior">&#10094;</button>
                            <button class="ar-carousel-btn ar-carousel-next" aria-label="Siguiente">&#10095;</button>
                        </div>
                    </div>
                </div>
                <div class="ar-carousel-track">%s</div>
            </section>',
            esc_html( $title ),
            $cards
        );
    }

    /**
     * Render: Latest Recipes
     */
    public function render_latest( $attributes ) {
        $count = isset( $attributes['count'] ) ? intval( $attributes['count'] ) : 6;
        $title = isset( $attributes['title'] ) ? $attributes['title'] : 'Últimas Recetas';

        $query = $this->get_recipes( array( 'posts_per_page' => $count ) );
        if ( ! $query->have_posts() ) return '';

        $cards = '';
        while ( $query->have_posts() ) {
            $query->the_post();
            $r = $this->get_recipe_data( get_the_ID() );
            $cards .= sprintf(
                '<a href="%s" class="ar-latest-card">
                    <div class="ar-latest-img"><img src="%s" alt="%s" loading="lazy" /></div>
                    <div class="ar-latest-info">
                        <h3>%s</h3>
                        <span class="ar-latest-meta"><span class="material-symbols-outlined">restaurant</span> %d ing. · %s</span>
                    </div>
                </a>',
                esc_url( $r['permalink'] ),
                esc_url( $r['thumbnail_medium'] ),
                esc_attr( $r['title'] ),
                esc_html( $r['title'] ),
                $r['ingredients_count'],
                esc_html( $r['date'] )
            );
        }
        wp_reset_postdata();

        return sprintf(
            '<section class="ar-latest"><div class="ar-container"><h2 class="ar-section-heading">%s</h2><div class="ar-latest-grid">%s</div></div></section>',
            esc_html( $title ),
            $cards
        );
    }

    /**
     * Render: Newsletter
     */
    public function render_newsletter( $attributes ) {
        $title = isset( $attributes['title'] ) ? $attributes['title'] : 'Recibe las Últimas Recetas';
        $desc  = isset( $attributes['description'] ) ? $attributes['description'] : 'Suscríbete y recibe nuevas recetas en tu email.';

        return sprintf(
            '<section class="ar-newsletter"><div class="ar-container"><div class="ar-newsletter-box">
                <div class="ar-newsletter-icon"><span class="material-symbols-outlined">mail</span></div>
                <h2>%s</h2>
                <p>%s</p>
                <div class="ar-newsletter-form">
                    <input type="email" placeholder="Tu email aquí..." class="ar-newsletter-input" />
                    <button class="ar-newsletter-btn">Suscribirme</button>
                </div>
            </div></div></section>',
            esc_html( $title ),
            esc_html( $desc )
        );
    }

    /**
     * Render: Recent Recipes + Sidebar
     */
    public function render_recent_sidebar( $attributes ) {
        $count   = isset( $attributes['count'] ) ? intval( $attributes['count'] ) : 4;
        $popular = isset( $attributes['popular'] ) ? intval( $attributes['popular'] ) : 3;
        $title   = isset( $attributes['title'] ) ? $attributes['title'] : 'Recent Recipes';

        $recent_query  = $this->get_recipes( array( 'posts_per_page' => $count ) );
        $popular_query = $this->get_recipes( array( 'posts_per_page' => $popular, 'orderby' => 'comment_count', 'order' => 'DESC' ) );
        $categories    = get_terms( array( 'taxonomy' => 'recipe_category', 'hide_empty' => true ) );

        if ( ! $recent_query->have_posts() ) return '<p>No hay recetas disponibles.</p>';

        // Build recent cards
        $recent_html = '';
        while ( $recent_query->have_posts() ) {
            $recent_query->the_post();
            $r = $this->get_recipe_data( get_the_ID() );
            $cats = get_the_terms( get_the_ID(), 'recipe_category' );
            $tags_html = '';
            if ( $cats && ! is_wp_error( $cats ) ) {
                $tags_html = '<div class="ar-recent-tags">';
                foreach ( $cats as $c ) {
                    $tags_html .= sprintf( '<a href="%s" class="ar-recent-tag">%s</a>', esc_url( get_term_link( $c ) ), esc_html( $c->name ) );
                }
                $tags_html .= '</div>';
            }

            $recent_html .= sprintf(
                '<article class="ar-recent-card">
                    <a href="%s" class="ar-recent-card-img"><img src="%s" alt="%s" loading="lazy" /></a>
                    <div class="ar-recent-card-content">
                        %s
                        <h3 class="ar-recent-card-title"><a href="%s">%s</a></h3>
                        <div class="ar-recent-card-meta"><span><span class="material-symbols-outlined">calendar_today</span> %s</span></div>
                        <p class="ar-recent-card-excerpt">%s</p>
                        <div class="ar-recent-card-footer">
                            <a href="%s" class="ar-recent-readmore">Read More →</a>
                            <div class="ar-recent-card-stats"><span><span class="material-symbols-outlined">schedule</span> %d pasos</span><span><span class="material-symbols-outlined">grocery</span> %d ing.</span></div>
                        </div>
                    </div>
                </article>',
                esc_url( $r['permalink'] ), esc_url( $r['thumbnail'] ), esc_attr( $r['title'] ),
                $tags_html,
                esc_url( $r['permalink'] ), esc_html( $r['title'] ),
                esc_html( $r['date'] ), esc_html( $r['excerpt'] ),
                esc_url( $r['permalink'] ), $r['steps_count'], $r['ingredients_count']
            );
        }
        wp_reset_postdata();

        // Build popular items
        $popular_html = '';
        if ( $popular_query->have_posts() ) {
            while ( $popular_query->have_posts() ) {
                $popular_query->the_post();
                $p = $this->get_recipe_data( get_the_ID() );
                $popular_html .= sprintf(
                    '<a href="%s" class="ar-popular-item">
                        <div class="ar-popular-img"><img src="%s" alt="%s" loading="lazy" /></div>
                        <div class="ar-popular-info"><h4>%s</h4><span class="ar-popular-meta"><span class="material-symbols-outlined">schedule</span> %d pasos · <span class="material-symbols-outlined">restaurant</span> %d ing.</span></div>
                    </a>',
                    esc_url( $p['permalink'] ), esc_url( $p['thumbnail_medium'] ), esc_attr( $p['title'] ),
                    esc_html( $p['title'] ), $p['steps_count'], $p['ingredients_count']
                );
            }
            wp_reset_postdata();
        }

        // Build categories
        $cats_html = '';
        if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
            foreach ( $categories as $cat ) {
                $cq = new WP_Query( array( 'post_type' => 'recipe', 'posts_per_page' => 1, 'tax_query' => array( array( 'taxonomy' => 'recipe_category', 'field' => 'term_id', 'terms' => $cat->term_id ) ) ) );
                $ci = '';
                if ( $cq->have_posts() ) { $cq->the_post(); $ci = get_the_post_thumbnail_url( get_the_ID(), 'thumbnail' ); }
                wp_reset_postdata();
                $img_tag = $ci ? sprintf( '<img src="%s" alt="%s" />', esc_url( $ci ), esc_attr( $cat->name ) ) : '<span class="material-symbols-outlined">restaurant</span>';
                $cats_html .= sprintf(
                    '<a href="%s" class="ar-sidebar-cat"><div class="ar-sidebar-cat-icon">%s<span class="ar-sidebar-cat-count">%d</span></div><span class="ar-sidebar-cat-name">%s</span></a>',
                    esc_url( get_term_link( $cat ) ), $img_tag, $cat->count, esc_html( $cat->name )
                );
            }
        }

        return sprintf(
            '<section class="ar-recent-section"><div class="ar-container"><div class="ar-recent-layout">
                <div class="ar-recent-main">
                    <h2 class="ar-recent-title">%s</h2>
                    <div class="ar-recent-list">%s</div>
                </div>
                <aside class="ar-recent-sidebar">
                    <div class="ar-sidebar-block"><h3 class="ar-sidebar-title">Popular Recipes</h3><div class="ar-sidebar-popular">%s</div></div>
                    <div class="ar-sidebar-block"><h3 class="ar-sidebar-title">Recipe Categories</h3><div class="ar-sidebar-categories">%s</div></div>
                </aside>
            </div></div></section>',
            esc_html( $title ), $recent_html, $popular_html, $cats_html
        );
    }
}

// Inicializar
Alegra_Gutenberg_Blocks::get_instance();

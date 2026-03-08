<?php
/**
 * Shortcodes para mostrar recetas en el frontend.
 *
 * Shortcodes disponibles:
 * 
 * [recipe_hero]                    - Hero slider con la receta más reciente
 * [recipe_grid cols="3" count="6"] - Grid de recetas (cols: 2,3,4 | count: número)
 * [recipe_featured count="4"]      - Recetas destacadas estilo magazine
 * [recipe_latest count="6"]        - Últimas recetas en grid compacto
 * [recipe_categories]              - Carrusel circular de categorías
 * [recipe_carousel count="5"]      - Carrusel horizontal de recetas
 * [recipe_newsletter]              - Formulario de newsletter (decorativo)
 * [recipe_about]                   - Sección "Sobre el autor"
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_Shortcodes {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Registrar todos los shortcodes
        add_shortcode( 'recipe_hero', array( $this, 'render_hero' ) );
        add_shortcode( 'recipe_grid', array( $this, 'render_grid' ) );
        add_shortcode( 'recipe_featured', array( $this, 'render_featured' ) );
        add_shortcode( 'recipe_latest', array( $this, 'render_latest' ) );
        add_shortcode( 'recipe_categories', array( $this, 'render_categories' ) );
        add_shortcode( 'recipe_recent_sidebar', array( $this, 'render_recent_sidebar' ) );
        add_shortcode( 'recipe_carousel', array( $this, 'render_carousel' ) );
        add_shortcode( 'recipe_newsletter', array( $this, 'render_newsletter' ) );
        add_shortcode( 'recipe_about', array( $this, 'render_about' ) );
        // Assets se cargan desde la clase principal (alegra-recetario.php)
    }

    /**
     * Cargar CSS y JS para los shortcodes en todas las páginas
     * (necesario porque los shortcodes pueden estar en cualquier página)
     */
    public function enqueue_assets() {
        // Google Fonts
        wp_enqueue_style(
            'alegra-google-fonts',
            'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap',
            array(),
            null
        );

        wp_enqueue_style(
            'alegra-homepage-style',
            ALEGRA_RECETARIO_URL . 'assets/css/homepage.css',
            array(),
            ALEGRA_RECETARIO_VERSION
        );

        wp_enqueue_script(
            'alegra-homepage-script',
            ALEGRA_RECETARIO_URL . 'assets/js/homepage.js',
            array(),
            ALEGRA_RECETARIO_VERSION,
            true
        );
    }

    /**
     * Inyectar el JavaScript del carrusel directamente en el footer.
     * Se usa wp_footer en lugar de un archivo externo para garantizar
     * que el script se ejecute DESPUÉS de que todo el HTML esté renderizado.
     */
    public function render_carousel_script() {
        ?>
        <script id="alegra-carousel-js">
        (function() {
            function initCarousel() {
                var prevBtns = document.querySelectorAll('.ar-carousel-prev');
                var nextBtns = document.querySelectorAll('.ar-carousel-next');

                if (prevBtns.length === 0 && nextBtns.length === 0) return;

                // Botones prev/next
                prevBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        var section = btn.closest('.ar-carousel-section');
                        if (!section) return;
                        var track = section.querySelector('.ar-carousel-track');
                        if (track) track.scrollBy({ left: -320, behavior: 'smooth' });
                    });
                });

                nextBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        var section = btn.closest('.ar-carousel-section');
                        if (!section) return;
                        var track = section.querySelector('.ar-carousel-track');
                        if (track) track.scrollBy({ left: 320, behavior: 'smooth' });
                    });
                });

                // Drag con mouse
                document.querySelectorAll('.ar-carousel-track').forEach(function(track) {
                    var isDown = false, startX, scrollLeft;
                    track.addEventListener('mousedown', function(e) {
                        isDown = true; startX = e.pageX - track.offsetLeft; scrollLeft = track.scrollLeft;
                        track.style.cursor = 'grabbing';
                    });
                    track.addEventListener('mouseleave', function() { isDown = false; track.style.cursor = 'grab'; });
                    track.addEventListener('mouseup', function() { isDown = false; track.style.cursor = 'grab'; });
                    track.addEventListener('mousemove', function(e) {
                        if (!isDown) return; e.preventDefault();
                        var x = e.pageX - track.offsetLeft;
                        track.scrollLeft = scrollLeft - (x - startX);
                    });
                    track.style.cursor = 'grab';
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initCarousel);
            } else {
                initCarousel();
            }
        })();
        </script>
        <?php
    }

    /**
     * Helper: Obtener recetas con WP_Query
     */
    private function get_recipes( $args = array() ) {
        $defaults = array(
            'post_type'      => 'recipe',
            'post_status'    => 'publish',
            'posts_per_page' => 6,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        $query_args = wp_parse_args( $args, $defaults );
        return new WP_Query( $query_args );
    }

    /**
     * Helper: Obtener datos de una receta
     */
    private function get_recipe_data( $post_id ) {
        $ingredients = get_post_meta( $post_id, '_recipe_ingredients', true );
        $steps = get_post_meta( $post_id, '_recipe_steps', true );
        $categories = get_the_terms( $post_id, 'recipe_category' );
        
        return array(
            'id'               => $post_id,
            'title'            => get_the_title( $post_id ),
            'excerpt'          => wp_trim_words( get_the_excerpt( $post_id ), 15, '...' ),
            'permalink'        => get_permalink( $post_id ),
            'thumbnail'        => get_the_post_thumbnail_url( $post_id, 'large' ),
            'thumbnail_medium' => get_the_post_thumbnail_url( $post_id, 'medium' ),
            'date'             => get_the_date( 'j M, Y', $post_id ),
            'ingredients_count'=> is_array( $ingredients ) ? count( $ingredients ) : 0,
            'steps_count'      => is_array( $steps ) ? count( $steps ) : 0,
            'category'         => ( $categories && ! is_wp_error( $categories ) ) ? $categories[0]->name : '',
            'category_link'    => ( $categories && ! is_wp_error( $categories ) ) ? get_term_link( $categories[0] ) : '',
        );
    }

    // =============================================
    // SHORTCODE: [recipe_hero]
    // Hero banner con la receta más reciente
    // =============================================
    public function render_hero( $atts ) {
        $atts = shortcode_atts( array(
            'count' => 2,
        ), $atts );

        $query = $this->get_recipes( array( 'posts_per_page' => (int) $atts['count'] ) );
        
        if ( ! $query->have_posts() ) return '';

        $slides = array();
        while ( $query->have_posts() ) {
            $query->the_post();
            $slides[] = $this->get_recipe_data( get_the_ID() );
        }
        wp_reset_postdata();

        // Thumbnails
        $thumbs_query = $this->get_recipes( array( 'posts_per_page' => 4 ) );
        $thumbs = array();
        while ( $thumbs_query->have_posts() ) {
            $thumbs_query->the_post();
            $thumbs[] = $this->get_recipe_data( get_the_ID() );
        }
        wp_reset_postdata();

        ob_start();
        ?>
        <section class="ar-hero">
            <div class="ar-hero-slider">
                <?php foreach ( $slides as $index => $recipe ) : ?>
                <div class="ar-hero-slide <?php echo $index === 0 ? 'active' : ''; ?>" 
                     style="background-image: url('<?php echo esc_url( $recipe['thumbnail'] ); ?>');"
                     data-slide="<?php echo $index; ?>">
                    <div class="ar-hero-overlay"></div>
                    <div class="ar-hero-content">
                        <?php if ( $recipe['category'] ) : ?>
                            <span class="ar-hero-category"><?php echo esc_html( $recipe['category'] ); ?></span>
                        <?php endif; ?>
                        <h1 class="ar-hero-title"><?php echo esc_html( $recipe['title'] ); ?></h1>
                        <div class="ar-hero-meta">
                            <span><span class="material-symbols-outlined">restaurant</span> <?php echo $recipe['ingredients_count']; ?> Ingredientes</span>
                            <span><span class="material-symbols-outlined">soup_kitchen</span> <?php echo $recipe['steps_count']; ?> Pasos</span>
                        </div>
                        <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" class="ar-hero-btn">Ver Receta</a>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if ( count( $slides ) > 1 ) : ?>
                <div class="ar-hero-dots">
                    <?php foreach ( $slides as $index => $s ) : ?>
                    <button class="ar-hero-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if ( ! empty( $thumbs ) ) : ?>
            <div class="ar-hero-thumbs">
                <?php foreach ( $thumbs as $td ) : ?>
                <a href="<?php echo esc_url( $td['permalink'] ); ?>" class="ar-hero-thumb">
                    <img src="<?php echo esc_url( $td['thumbnail_medium'] ); ?>" 
                         alt="<?php echo esc_attr( $td['title'] ); ?>" loading="lazy" />
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_featured count="4" title="Most Popular Recipes"]
    // Estilo magazine con cards grandes
    // =============================================
    public function render_featured( $atts ) {
        $atts = shortcode_atts( array(
            'count' => 4,
            'title' => 'Recetas Populares',
        ), $atts );

        $query = $this->get_recipes( array( 'posts_per_page' => (int) $atts['count'] ) );
        if ( ! $query->have_posts() ) return '';

        $recipes = array();
        while ( $query->have_posts() ) {
            $query->the_post();
            $recipes[] = $this->get_recipe_data( get_the_ID() );
        }
        wp_reset_postdata();

        ob_start();
        ?>
        <section class="ar-featured">
            <div class="ar-container">
                <h2 class="ar-section-heading"><?php echo esc_html( $atts['title'] ); ?></h2>
                <div class="ar-featured-grid">
                    <?php foreach ( $recipes as $index => $recipe ) : ?>
                        <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" 
                           class="ar-featured-card ar-featured-card--<?php echo $index + 1; ?>">
                            <div class="ar-featured-img">
                                <img src="<?php echo esc_url( $recipe['thumbnail'] ); ?>" 
                                     alt="<?php echo esc_attr( $recipe['title'] ); ?>" loading="lazy" />
                            </div>
                            <div class="ar-featured-info">
                                <h3><?php echo esc_html( $recipe['title'] ); ?></h3>
                                <div class="ar-featured-meta">
                                    <span><span class="material-symbols-outlined">restaurant</span> <?php echo $recipe['ingredients_count']; ?> Ingredientes</span>
                                    <span><span class="material-symbols-outlined">soup_kitchen</span> <?php echo $recipe['steps_count']; ?> Pasos</span>
                                    <?php if ( $recipe['category'] ) : ?>
                                        <span><span class="material-symbols-outlined">folder</span> <?php echo esc_html( $recipe['category'] ); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_grid cols="3" count="6" title=""]
    // Grid responsive de recetas
    // =============================================
    public function render_grid( $atts ) {
        $atts = shortcode_atts( array(
            'cols'     => 4,
            'count'    => 8,
            'title'    => '',
            'category' => '',
            'link'     => '',
            'link_text'=> 'VIEW ALL',
        ), $atts );

        $query_args = array( 'posts_per_page' => (int) $atts['count'] );
        
        if ( ! empty( $atts['category'] ) ) {
            $query_args['tax_query'] = array(
                array(
                    'taxonomy' => 'recipe_category',
                    'field'    => 'slug',
                    'terms'    => $atts['category'],
                ),
            );
        }

        $query = $this->get_recipes( $query_args );
        if ( ! $query->have_posts() ) return '';

        $cols = intval( $atts['cols'] );
        $archive_link = ! empty( $atts['link'] ) ? $atts['link'] : get_post_type_archive_link( 'recipe' );
        
        ob_start();
        ?>
        <section class="ar-grid-section">
            <div class="ar-container">
                <?php if ( ! empty( $atts['title'] ) ) : ?>
                    <div class="ar-section-header">
                        <h2 class="ar-section-label"><?php echo esc_html( $atts['title'] ); ?></h2>
                        <a href="<?php echo esc_url( $archive_link ); ?>" class="ar-section-link">
                            <?php echo esc_html( $atts['link_text'] ); ?> →
                        </a>
                    </div>
                <?php endif; ?>
                <div class="ar-grid ar-grid--<?php echo $cols; ?>">
                    <?php while ( $query->have_posts() ) : $query->the_post();
                        $recipe = $this->get_recipe_data( get_the_ID() );
                    ?>
                        <article class="ar-card">
                            <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" class="ar-card-img-link">
                                <div class="ar-card-img">
                                    <?php if ( $recipe['thumbnail_medium'] ) : ?>
                                        <img src="<?php echo esc_url( $recipe['thumbnail_medium'] ); ?>" 
                                             alt="<?php echo esc_attr( $recipe['title'] ); ?>" loading="lazy" />
                                    <?php endif; ?>
                                    <?php if ( $recipe['category'] ) : ?>
                                        <span class="ar-card-badge"><?php echo esc_html( strtoupper( $recipe['category'] ) ); ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="ar-card-body">
                                <div class="ar-card-meta-row">
                                    <span><?php echo $recipe['date']; ?></span>
                                    <span>·</span>
                                    <span><?php echo $recipe['ingredients_count']; ?> INGREDIENTES</span>
                                </div>
                                <h3 class="ar-card-title">
                                    <a href="<?php echo esc_url( $recipe['permalink'] ); ?>">
                                        <?php echo esc_html( $recipe['title'] ); ?>
                                    </a>
                                </h3>
                                <p class="ar-card-excerpt"><?php echo esc_html( $recipe['excerpt'] ); ?></p>
                                <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" class="ar-card-link">
                                    Ver receta →
                                </a>
                            </div>
                        </article>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_recent_sidebar count="4" popular="3"]
    // Recetas recientes con sidebar de populares y categorías
    // =============================================
    public function render_recent_sidebar( $atts ) {
        $atts = shortcode_atts( array(
            'count'   => 4,
            'popular' => 3,
            'title'   => 'Recent Recipes',
        ), $atts );

        // Recetas recientes
        $recent_query = $this->get_recipes( array( 'posts_per_page' => (int) $atts['count'] ) );
        
        // Recetas populares (por defecto las más recientes, se podría usar comment_count o views)
        $popular_query = $this->get_recipes( array( 
            'posts_per_page' => (int) $atts['popular'],
            'orderby'        => 'comment_count',
            'order'          => 'DESC',
        ) );

        // Categorías
        $categories = get_terms( array(
            'taxonomy'   => 'recipe_category',
            'hide_empty' => true,
        ) );

        if ( ! $recent_query->have_posts() ) return '';

        ob_start();
        ?>
        <section class="ar-recent-section">
            <div class="ar-container">
                <div class="ar-recent-layout">
                    
                    <!-- Columna principal: Recetas Recientes -->
                    <div class="ar-recent-main">
                        <h2 class="ar-recent-title"><?php echo esc_html( $atts['title'] ); ?></h2>
                        
                        <div class="ar-recent-list">
                            <?php while ( $recent_query->have_posts() ) : $recent_query->the_post();
                                $recipe = $this->get_recipe_data( get_the_ID() );
                                $categories_list = get_the_terms( get_the_ID(), 'recipe_category' );
                            ?>
                                <article class="ar-recent-card">
                                    <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" class="ar-recent-card-img">
                                        <img src="<?php echo esc_url( $recipe['thumbnail'] ); ?>" 
                                             alt="<?php echo esc_attr( $recipe['title'] ); ?>" loading="lazy" />
                                    </a>
                                    <div class="ar-recent-card-content">
                                        <?php if ( $categories_list && ! is_wp_error( $categories_list ) ) : ?>
                                            <div class="ar-recent-tags">
                                                <?php foreach ( $categories_list as $cat ) : ?>
                                                    <a href="<?php echo esc_url( get_term_link( $cat ) ); ?>" class="ar-recent-tag">
                                                        <?php echo esc_html( $cat->name ); ?>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <h3 class="ar-recent-card-title">
                                            <a href="<?php echo esc_url( $recipe['permalink'] ); ?>">
                                                <?php echo esc_html( $recipe['title'] ); ?>
                                            </a>
                                        </h3>
                                        
                                        <div class="ar-recent-card-meta">
                                            <span><span class="material-symbols-outlined">calendar_today</span> <?php echo $recipe['date']; ?></span>
                                        </div>
                                        
                                        <p class="ar-recent-card-excerpt"><?php echo esc_html( $recipe['excerpt'] ); ?></p>
                                        
                                        <div class="ar-recent-card-footer">
                                            <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" class="ar-recent-readmore">
                                                Read More →
                                            </a>
                                            <div class="ar-recent-card-stats">
                                                <span><span class="material-symbols-outlined">schedule</span> <?php echo $recipe['steps_count']; ?> pasos</span>
                                                <span><span class="material-symbols-outlined">grocery</span> <?php echo $recipe['ingredients_count']; ?> ing.</span>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endwhile; wp_reset_postdata(); ?>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <aside class="ar-recent-sidebar">
                        
                        <!-- Popular Recipes -->
                        <?php if ( $popular_query->have_posts() ) : ?>
                        <div class="ar-sidebar-block">
                            <h3 class="ar-sidebar-title">Popular Recipes</h3>
                            <div class="ar-sidebar-popular">
                                <?php while ( $popular_query->have_posts() ) : $popular_query->the_post();
                                    $pop = $this->get_recipe_data( get_the_ID() );
                                ?>
                                    <a href="<?php echo esc_url( $pop['permalink'] ); ?>" class="ar-popular-item">
                                        <div class="ar-popular-img">
                                            <img src="<?php echo esc_url( $pop['thumbnail_medium'] ); ?>" 
                                                 alt="<?php echo esc_attr( $pop['title'] ); ?>" loading="lazy" />
                                        </div>
                                        <div class="ar-popular-info">
                                            <h4><?php echo esc_html( $pop['title'] ); ?></h4>
                                            <span class="ar-popular-meta">
                                                <span class="material-symbols-outlined">schedule</span> <?php echo $pop['steps_count']; ?> pasos · 
                                                <span class="material-symbols-outlined">restaurant</span> <?php echo $pop['ingredients_count']; ?> ing.
                                            </span>
                                        </div>
                                    </a>
                                <?php endwhile; wp_reset_postdata(); ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Recipe Categories -->
                        <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                        <div class="ar-sidebar-block">
                            <h3 class="ar-sidebar-title">Recipe Categories</h3>
                            <div class="ar-sidebar-categories">
                                <?php foreach ( $categories as $cat ) :
                                    $cat_count = $cat->count;
                                    // Imagen de la categoría
                                    $cat_query = new WP_Query( array(
                                        'post_type' => 'recipe', 'posts_per_page' => 1,
                                        'tax_query' => array( array( 'taxonomy' => 'recipe_category', 'field' => 'term_id', 'terms' => $cat->term_id ) ),
                                    ) );
                                    $cat_img = '';
                                    if ( $cat_query->have_posts() ) {
                                        $cat_query->the_post();
                                        $cat_img = get_the_post_thumbnail_url( get_the_ID(), 'thumbnail' );
                                    }
                                    wp_reset_postdata();
                                ?>
                                    <a href="<?php echo esc_url( get_term_link( $cat ) ); ?>" class="ar-sidebar-cat">
                                        <div class="ar-sidebar-cat-icon">
                                            <?php if ( $cat_img ) : ?>
                                                <img src="<?php echo esc_url( $cat_img ); ?>" alt="<?php echo esc_attr( $cat->name ); ?>" />
                                            <?php else : ?>
                                                <span class="material-symbols-outlined">restaurant</span>
                                            <?php endif; ?>
                                            <span class="ar-sidebar-cat-count"><?php echo $cat_count; ?></span>
                                        </div>
                                        <span class="ar-sidebar-cat-name"><?php echo esc_html( $cat->name ); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </aside>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_latest count="6" title="Latest Recipes"]
    // Grid compacto de últimas recetas
    // =============================================
    public function render_latest( $atts ) {
        $atts = shortcode_atts( array(
            'count' => 6,
            'title' => 'Últimas Recetas',
        ), $atts );

        $query = $this->get_recipes( array( 'posts_per_page' => (int) $atts['count'] ) );
        if ( ! $query->have_posts() ) return '';

        ob_start();
        ?>
        <section class="ar-latest">
            <div class="ar-container">
                <h2 class="ar-section-heading"><?php echo esc_html( $atts['title'] ); ?></h2>
                <div class="ar-latest-grid">
                    <?php while ( $query->have_posts() ) : $query->the_post();
                        $recipe = $this->get_recipe_data( get_the_ID() );
                    ?>
                        <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" class="ar-latest-card">
                            <div class="ar-latest-img">
                                <img src="<?php echo esc_url( $recipe['thumbnail_medium'] ); ?>" 
                                     alt="<?php echo esc_attr( $recipe['title'] ); ?>" loading="lazy" />
                            </div>
                            <div class="ar-latest-info">
                                <h3><?php echo esc_html( $recipe['title'] ); ?></h3>
                                <span class="ar-latest-meta">
                                    <span class="material-symbols-outlined">restaurant</span> <?php echo $recipe['ingredients_count']; ?> ing. · 
                                    <?php echo $recipe['date']; ?>
                                </span>
                            </div>
                        </a>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_categories]
    // Muestra categorías con íconos minimalistas
    // =============================================
    public function render_categories( $atts ) {
        $atts = shortcode_atts( array(
            'title' => '',
        ), $atts );

        $categories = get_terms( array(
            'taxonomy'   => 'recipe_category',
            'hide_empty' => true,
        ) );

        if ( empty( $categories ) || is_wp_error( $categories ) ) return '';

        // Mapa de íconos SVG minimalistas por categoría
        $icon_map = array(
            'cocina italiana'    => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14v36M32 14v10c0 6-12 6-12 0V14M26 24v26M44 14v6a8 8 0 01-8 8v0M44 28v22"/></svg>',
            'cocina mexicana'   => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 38c0-12 8-22 20-24 12 2 20 12 20 24H12z"/><path d="M8 38h48v4a4 4 0 01-4 4H12a4 4 0 01-4-4v-4z"/><circle cx="24" cy="30" r="2"/><circle cx="32" cy="26" r="2"/><circle cx="38" cy="32" r="2"/></svg>',
            'cocina peruana'    => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="32" cy="36" rx="22" ry="12"/><path d="M10 36c0-6 10-20 22-20s22 14 22 20"/><path d="M22 34l4-4 4 4 4-4 4 4"/><circle cx="20" cy="38" r="1.5"/><circle cx="44" cy="38" r="1.5"/></svg>',
            'cocina tailandesa' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 42a16 16 0 0132 0"/><path d="M16 42H48"/><path d="M20 42v-8c0-2 4-6 12-6s12 4 12 6v8"/><path d="M28 18c0-4 8-4 8 0s-8 8-8 8"/><line x1="32" y1="26" x2="32" y2="28"/><path d="M12 46h40v2a2 2 0 01-2 2H14a2 2 0 01-2-2v-2z"/></svg>',
            'mariscos'          => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8 36c0 0 6 14 24 14s24-14 24-14"/><path d="M12 36c4-16 16-22 20-22s16 6 20 22"/><path d="M32 14v8"/><path d="M24 18l2 6"/><path d="M40 18l-2 6"/><path d="M20 36v6"/><path d="M32 36v8"/><path d="M44 36v6"/></svg>',
            'pastas'            => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 16c4 16 8 24 18 28M22 16c3 14 6 22 16 28M30 16c2 12 4 20 14 28M38 16c1 10 3 18 10 24"/><ellipse cx="32" cy="48" rx="20" ry="4"/><path d="M12 48c0 2 9 6 20 6s20-4 20-6"/></svg>',
            'platos principales'=> '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="32" cy="34" r="18"/><circle cx="32" cy="34" r="12"/><path d="M26 32a6 6 0 0112 0"/><path d="M32 16v-4"/><path d="M50 34h4"/><line x1="14" y1="52" x2="50" y2="52"/></svg>',
            'postres'           => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 44h28l-2 8H20l-2-8z"/><path d="M18 44c0-8 6-16 14-16s14 8 14 16"/><path d="M32 28v-6"/><circle cx="32" cy="18" r="3"/><path d="M24 36c2-4 6-4 8 0s6 0 8 0"/></svg>',
            'salsas y dips'     => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 22h24v4a16 16 0 01-12 15.5A16 16 0 0120 26v-4z"/><path d="M24 22v-6h16v6"/><path d="M26 30c2 2 4 2 6 0s4-2 6 0"/><path d="M42 16l8-6"/><path d="M44 22l6-2"/></svg>',
            'tacos'             => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 42C10 42 16 18 32 18s22 24 22 24"/><path d="M10 42c0 4 10 8 22 8s22-4 22-8"/><circle cx="22" cy="32" r="2"/><circle cx="32" cy="28" r="2"/><circle cx="40" cy="34" r="2"/><path d="M26 38h12"/></svg>',
        );

        // Ícono por defecto
        $default_icon = '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="32" cy="34" r="18"/><circle cx="32" cy="34" r="10"/><path d="M32 16v-4"/><path d="M20 22l-2-3"/><path d="M44 22l2-3"/></svg>';

        ob_start();
        ?>
        <section class="ar-categories-section">
            <div class="ar-container">
                <?php if ( ! empty( $atts['title'] ) ) : ?>
                    <h2 class="ar-section-heading"><?php echo esc_html( $atts['title'] ); ?></h2>
                <?php endif; ?>
                <div class="ar-categories-scroll">
                    <?php foreach ( $categories as $cat ) : 
                        $cat_slug = strtolower( $cat->name );
                        $icon = isset( $icon_map[ $cat_slug ] ) ? $icon_map[ $cat_slug ] : $default_icon;
                    ?>
                        <a href="<?php echo esc_url( get_term_link( $cat ) ); ?>" class="ar-category-circle">
                            <div class="ar-category-icon">
                                <?php echo $icon; ?>
                            </div>
                            <span class="ar-category-name"><?php echo esc_html( $cat->name ); ?></span>
                            <span class="ar-category-count"><?php echo $cat->count; ?> recetas</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_carousel count="7"]
    // Carrusel horizontal de recetas
    // =============================================
    public function render_carousel( $atts ) {
        $atts = shortcode_atts( array(
            'count' => 7,
            'title' => 'Explora Recetas',
        ), $atts );

        $query = $this->get_recipes( array( 'posts_per_page' => (int) $atts['count'] ) );
        if ( ! $query->have_posts() ) return '';

        ob_start();
        ?>
        <section class="ar-carousel-section">
            <div class="ar-container">
                <div class="ar-carousel-header">
                    <h2 class="ar-section-heading"><?php echo esc_html( $atts['title'] ); ?></h2>
                    <div class="ar-carousel-nav">
                        <button class="ar-carousel-btn ar-carousel-prev" aria-label="Anterior">&#10094;</button>
                        <button class="ar-carousel-btn ar-carousel-next" aria-label="Siguiente">&#10095;</button>
                    </div>
                </div>
            </div>
            <div class="ar-carousel-track">
                <?php while ( $query->have_posts() ) : $query->the_post();
                    $recipe = $this->get_recipe_data( get_the_ID() );
                ?>
                    <a href="<?php echo esc_url( $recipe['permalink'] ); ?>" class="ar-carousel-card">
                        <div class="ar-carousel-img">
                            <img src="<?php echo esc_url( $recipe['thumbnail'] ); ?>" 
                                 alt="<?php echo esc_attr( $recipe['title'] ); ?>" loading="lazy" />
                            <div class="ar-carousel-overlay">
                                <h3><?php echo esc_html( $recipe['title'] ); ?></h3>
                            </div>
                        </div>
                    </a>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_newsletter]
    // Sección de suscripción (decorativa)
    // =============================================
    public function render_newsletter( $atts ) {
        $atts = shortcode_atts( array(
            'title'       => 'Recibe las Últimas Recetas',
            'description' => 'Suscríbete a nuestro newsletter y recibe nuevas recetas directamente en tu email.',
        ), $atts );

        ob_start();
        ?>
        <section class="ar-newsletter">
            <div class="ar-container">
                <div class="ar-newsletter-box">
                    <div class="ar-newsletter-icon"><span class="material-symbols-outlined">mail</span></div>
                    <h2><?php echo esc_html( $atts['title'] ); ?></h2>
                    <p><?php echo esc_html( $atts['description'] ); ?></p>
                    <div class="ar-newsletter-form">
                        <input type="email" placeholder="Tu email aquí..." class="ar-newsletter-input" />
                        <button class="ar-newsletter-btn">Suscribirme</button>
                    </div>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    // =============================================
    // SHORTCODE: [recipe_about name="" bio="" image=""]
    // Sección "Sobre el autor"
    // =============================================
    public function render_about( $atts ) {
        $atts = shortcode_atts( array(
            'name'  => 'Karen Ríos',
            'bio'   => 'Apasionada por la cocina y la tecnología. Creo recetas que combinan tradición con innovación, siempre buscando sabores que cuenten una historia.',
            'image' => '',
        ), $atts );

        ob_start();
        ?>
        <aside class="ar-about-card">
            <h3 class="ar-about-label">Autora</h3>
            <?php if ( ! empty( $atts['image'] ) ) : ?>
                <img src="<?php echo esc_url( $atts['image'] ); ?>" alt="<?php echo esc_attr( $atts['name'] ); ?>" class="ar-about-avatar" />
            <?php else : ?>
                <div class="ar-about-avatar-placeholder"><span class="material-symbols-outlined">person</span></div>
            <?php endif; ?>
            <h4 class="ar-about-name"><?php echo esc_html( $atts['name'] ); ?></h4>
            <p class="ar-about-bio"><?php echo esc_html( $atts['bio'] ); ?></p>
        </aside>
        <?php
        return ob_get_clean();
    }
}

// Inicializar
Alegra_Shortcodes::get_instance();

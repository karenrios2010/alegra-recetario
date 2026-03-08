<?php
/**
 * Registrador de Templates de Bloque para FSE.
 *
 * DECISIÓN TÉCNICA:
 * Para temas de bloques (FSE) como Twenty Twenty-Five, los templates
 * se registran como HTML con bloques, no como PHP.
 * Esto permite que sean editables desde el Editor de Sitio.
 *
 * Se registran dos templates:
 * - archive-recipe: Para el listado de recetas (/recipe/)
 * - single-recipe: Para la vista individual (/recipe/nombre/)
 *
 * Cada template usa bloques personalizados que renderizan el contenido
 * dinámicamente en PHP (Server-Side Rendering).
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_Template_Loader {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Registrar bloques de contenido para los templates
        add_action( 'init', array( $this, 'register_content_blocks' ) );

        // Registrar templates de bloque para FSE
        add_filter( 'get_block_templates', array( $this, 'register_block_templates' ), 10, 3 );
        add_filter( 'pre_get_block_file_template', array( $this, 'get_block_template' ), 10, 3 );

        // Registrar tamaños de imagen
        add_action( 'after_setup_theme', array( $this, 'register_image_sizes' ) );
        
        // Ajustar query del archive
        add_action( 'pre_get_posts', array( $this, 'modify_recipe_archive_query' ) );
    }

    /**
     * Registrar bloques de contenido que renderizan archive y single.
     */
    public function register_content_blocks() {
        // Bloque: Archive Content
        register_block_type( 'alegra/recipe-archive-content', array(
            'render_callback' => array( $this, 'render_archive_content' ),
        ) );

        // Bloque: Single Content
        register_block_type( 'alegra/recipe-single-content', array(
            'render_callback' => array( $this, 'render_single_content' ),
        ) );
    }

    /**
     * Inyectar templates del plugin en la lista de templates de bloques.
     */
    public function register_block_templates( $query_result, $query, $template_type ) {
        if ( 'wp_template' !== $template_type ) {
            return $query_result;
        }

        $templates_to_register = array(
            'archive-recipe' => array(
                'title'       => 'Archivo: Recetas',
                'description' => 'Muestra el listado de todas las recetas con filtros por categoría.',
                'post_types'  => array( 'recipe' ),
            ),
            'single-recipe' => array(
                'title'       => 'Single: Receta',
                'description' => 'Muestra una receta individual con ingredientes, pasos y galería.',
                'post_types'  => array( 'recipe' ),
            ),
        );

        foreach ( $templates_to_register as $slug => $data ) {
            // No agregar si ya existe (el usuario ya lo personalizó en el Site Editor)
            $exists = false;
            foreach ( $query_result as $existing ) {
                if ( $existing->slug === $slug ) {
                    $exists = true;
                    break;
                }
            }

            if ( ! $exists ) {
                $template_file = ALEGRA_RECETARIO_PATH . 'templates/' . $slug . '.html';
                if ( file_exists( $template_file ) ) {
                    $template = new WP_Block_Template();
                    $template->id             = 'alegra-recetario//' . $slug;
                    $template->theme          = 'alegra-recetario';
                    $template->slug           = $slug;
                    $template->source         = 'plugin';
                    $template->type           = 'wp_template';
                    $template->title          = $data['title'];
                    $template->description    = $data['description'];
                    $template->status         = 'publish';
                    $template->has_theme_file = true;
                    $template->is_custom      = false;
                    $template->post_types     = $data['post_types'];
                    $template->content        = file_get_contents( $template_file );
                    $template->origin         = 'plugin';

                    $query_result[] = $template;
                }
            }
        }

        return $query_result;
    }

    /**
     * Proveer el contenido del template cuando WordPress lo solicite.
     */
    public function get_block_template( $template, $id, $template_type ) {
        if ( 'wp_template' !== $template_type ) {
            return $template;
        }

        $slug_map = array(
            'alegra-recetario//archive-recipe' => 'archive-recipe',
            'alegra-recetario//single-recipe'  => 'single-recipe',
        );

        // También manejar cuando el theme lo busca
        $theme = get_stylesheet();
        $slug_map[ $theme . '//archive-recipe' ] = 'archive-recipe';
        $slug_map[ $theme . '//single-recipe' ]  = 'single-recipe';

        if ( ! isset( $slug_map[ $id ] ) ) {
            return $template;
        }

        $slug = $slug_map[ $id ];
        $template_file = ALEGRA_RECETARIO_PATH . 'templates/' . $slug . '.html';

        if ( ! file_exists( $template_file ) ) {
            return $template;
        }

        $titles = array(
            'archive-recipe' => 'Archivo: Recetas',
            'single-recipe'  => 'Single: Receta',
        );

        $template = new WP_Block_Template();
        $template->id             = 'alegra-recetario//' . $slug;
        $template->theme          = 'alegra-recetario';
        $template->slug           = $slug;
        $template->source         = 'plugin';
        $template->type           = 'wp_template';
        $template->title          = $titles[ $slug ] ?? $slug;
        $template->status         = 'publish';
        $template->has_theme_file = true;
        $template->is_custom      = false;
        $template->post_types     = array( 'recipe' );
        $template->content        = file_get_contents( $template_file );
        $template->origin         = 'plugin';

        return $template;
    }

    /**
     * Render: Archive de recetas (contenido del bloque).
     */
    public function render_archive_content() {
        if ( ! is_post_type_archive( 'recipe' ) && ! is_tax( 'recipe_category' ) ) {
            // En el editor, mostrar preview
            $query = new WP_Query( array( 'post_type' => 'recipe', 'posts_per_page' => 6 ) );
        } else {
            global $wp_query;
            $query = $wp_query;
        }

        ob_start();
        ?>
        <div class="alegra-recetario-archive">
            <header class="alegra-archive-header">
                <div class="alegra-container">
                    <span class="alegra-archive-label">Descubre & Saborea</span>
                    <h1 class="alegra-archive-title">
                        <?php echo is_tax('recipe_category') ? single_term_title('', false) : 'Nuestras Recetas'; ?>
                    </h1>
                    <?php $cats = get_terms(array('taxonomy'=>'recipe_category','hide_empty'=>true));
                    if (!empty($cats) && !is_wp_error($cats)) : ?>
                    <nav class="alegra-category-filters">
                        <a href="<?php echo get_post_type_archive_link('recipe'); ?>" class="alegra-filter-btn <?php echo !is_tax() ? 'active' : ''; ?>">Todas</a>
                        <?php foreach ($cats as $cat) : ?>
                        <a href="<?php echo get_term_link($cat); ?>" class="alegra-filter-btn <?php echo is_tax('recipe_category',$cat->slug) ? 'active' : ''; ?>"><?php echo esc_html($cat->name); ?></a>
                        <?php endforeach; ?>
                    </nav>
                    <?php endif; ?>
                </div>
            </header>
            <div class="alegra-container">
                <?php if ($query->have_posts()) : ?>
                <div class="alegra-recipes-grid">
                    <?php while ($query->have_posts()) : $query->the_post();
                        $rid = get_the_ID();
                        $ing = get_post_meta($rid,'_recipe_ingredients',true);
                        $terms = get_the_terms($rid,'recipe_category');
                    ?>
                    <article class="alegra-recipe-card">
                        <a href="<?php the_permalink(); ?>" class="alegra-card-image-link">
                            <div class="alegra-card-image">
                                <?php if (has_post_thumbnail()) the_post_thumbnail('recipe-card',array('alt'=>get_the_title(),'loading'=>'lazy')); ?>
                                <?php if ($terms && !is_wp_error($terms)) : ?>
                                <span class="alegra-card-category"><?php echo esc_html(strtoupper($terms[0]->name)); ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="alegra-card-content">
                            <div class="alegra-card-meta">
                                <span><?php echo get_the_date('j M'); ?></span>
                                <span>·</span>
                                <span><?php echo is_array($ing) ? count($ing) : 0; ?> INGREDIENTES</span>
                            </div>
                            <h2 class="alegra-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                            <p class="alegra-card-excerpt"><?php echo wp_trim_words(get_the_excerpt(),18,'...'); ?></p>
                            <a href="<?php the_permalink(); ?>" class="alegra-card-link">Ver receta →</a>
                        </div>
                    </article>
                    <?php endwhile; ?>
                </div>
                <nav class="alegra-pagination">
                    <?php the_posts_pagination(array('mid_size'=>2,'prev_text'=>'‹','next_text'=>'›')); ?>
                </nav>
                <?php wp_reset_postdata(); ?>
                <?php else : ?>
                <div class="alegra-no-recipes">
                    <span class="material-symbols-outlined" style="font-size:4rem;color:#D4A574">skillet</span>
                    <h2>Aún no hay recetas</h2>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render: Receta individual (contenido del bloque).
     */
    public function render_single_content() {
        $rid = get_the_ID();
        if ( ! $rid || get_post_type( $rid ) !== 'recipe' ) {
            // Preview en el editor
            $q = new WP_Query(array('post_type'=>'recipe','posts_per_page'=>1));
            if ($q->have_posts()) { $q->the_post(); $rid = get_the_ID(); }
            else return '<p>No hay recetas.</p>';
        }

        $ingredients = get_post_meta($rid, '_recipe_ingredients', true) ?: array();
        $steps       = get_post_meta($rid, '_recipe_steps', true) ?: array();
        $gallery     = get_post_meta($rid, '_recipe_gallery', true) ?: array();
        $categories  = get_the_terms($rid, 'recipe_category');

        ob_start();
        ?>
        <div class="alegra-single-recipe">
            <!-- HERO -->
            <header class="alegra-recipe-hero">
                <?php if (has_post_thumbnail()) : ?>
                <div class="alegra-hero-image">
                    <?php the_post_thumbnail('recipe-hero', array('alt' => get_the_title())); ?>
                    <div class="alegra-hero-overlay"></div>
                </div>
                <?php endif; ?>
                <div class="alegra-hero-content">
                    <div class="alegra-container">
                        <?php if ($categories && !is_wp_error($categories)) : ?>
                        <div class="alegra-recipe-categories">
                            <?php foreach ($categories as $cat) : ?>
                            <a href="<?php echo get_term_link($cat); ?>" class="alegra-recipe-tag"><?php echo esc_html($cat->name); ?></a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <h1 class="alegra-recipe-title"><?php the_title(); ?></h1>
                    </div>
                </div>
            </header>

            <!-- INFO BAR -->
            <div class="alegra-recipe-infobar">
                <div class="alegra-container">
                    <div class="alegra-infobar-items">
                        <div class="alegra-infobar-item">
                            <span class="material-symbols-outlined">schedule</span>
                            <div><span class="alegra-infobar-label">TIEMPO</span><span class="alegra-infobar-value"><?php echo count($steps) * 5; ?> min</span></div>
                        </div>
                        <div class="alegra-infobar-item">
                            <span class="material-symbols-outlined">group</span>
                            <div><span class="alegra-infobar-label">PORCIONES</span><span class="alegra-infobar-value">4 personas</span></div>
                        </div>
                        <div class="alegra-infobar-item">
                            <span class="material-symbols-outlined">local_fire_department</span>
                            <div><span class="alegra-infobar-label">INGREDIENTES</span><span class="alegra-infobar-value"><?php echo count($ingredients); ?> items</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BODY -->
            <div class="alegra-recipe-body">
                <div class="alegra-container">
                    <?php if (get_the_content()) : ?>
                    <section class="alegra-recipe-about">
                        <h2 class="alegra-section-title">Sobre esta receta</h2>
                        <div class="alegra-recipe-quote">
                            <div class="alegra-recipe-content"><?php the_content(); ?></div>
                        </div>
                    </section>
                    <?php endif; ?>

                    <div class="alegra-recipe-layout">
                        <?php if (!empty($ingredients)) : ?>
                        <aside class="alegra-recipe-sidebar">
                            <div class="alegra-ingredients-card">
                                <h2 class="alegra-section-title"><span class="material-symbols-outlined">grocery</span> Ingredientes</h2>
                                <ul class="alegra-ingredients-list">
                                    <?php foreach ($ingredients as $ing) : ?>
                                    <li class="alegra-ingredient-item">
                                        <label class="alegra-checkbox-label">
                                            <input type="checkbox" class="alegra-ingredient-check" />
                                            <span class="alegra-checkmark"></span>
                                            <span class="alegra-ingredient-text"><?php echo esc_html($ing); ?></span>
                                        </label>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </aside>
                        <?php endif; ?>

                        <?php if (!empty($steps)) : ?>
                        <div class="alegra-recipe-main">
                            <section class="alegra-recipe-steps">
                                <h2 class="alegra-section-title"><span class="material-symbols-outlined">soup_kitchen</span> Preparación</h2>
                                <ol class="alegra-steps-list">
                                    <?php foreach ($steps as $i => $step) : ?>
                                    <li class="alegra-step-item">
                                        <div class="alegra-step-number"><span><?php echo $i+1; ?></span></div>
                                        <div class="alegra-step-content">
                                            <h3 class="alegra-step-title">Paso <?php echo $i+1; ?></h3>
                                            <p><?php echo esc_html($step); ?></p>
                                        </div>
                                    </li>
                                    <?php endforeach; ?>
                                </ol>
                            </section>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($gallery)) : ?>
                    <section class="alegra-recipe-gallery">
                        <h2 class="alegra-section-title"><span class="material-symbols-outlined">photo_camera</span> Galería</h2>
                        <div class="alegra-gallery-grid">
                            <?php foreach ($gallery as $att_id) :
                                $url = wp_get_attachment_image_url($att_id, 'large');
                                $thumb = wp_get_attachment_image_url($att_id, 'recipe-gallery-thumb');
                                if ($url) : ?>
                            <a href="<?php echo esc_url($url); ?>" class="alegra-gallery-item" data-lightbox="recipe-gallery">
                                <img src="<?php echo esc_url($thumb ?: $url); ?>" alt="" loading="lazy" />
                            </a>
                            <?php endif; endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Nav -->
            <nav class="alegra-recipe-nav">
                <div class="alegra-container">
                    <div class="alegra-nav-links">
                        <?php $prev = get_previous_post(); $next = get_next_post(); ?>
                        <?php if ($prev) : ?>
                        <a href="<?php echo get_permalink($prev->ID); ?>" class="alegra-nav-prev">
                            <span class="alegra-nav-arrow"><span class="material-symbols-outlined">chevron_left</span></span>
                            <div><span class="alegra-nav-label">ANTERIOR</span><span class="alegra-nav-title"><?php echo esc_html($prev->post_title); ?></span></div>
                        </a>
                        <?php endif; ?>
                        <?php if ($next) : ?>
                        <a href="<?php echo get_permalink($next->ID); ?>" class="alegra-nav-next">
                            <div><span class="alegra-nav-label">SIGUIENTE</span><span class="alegra-nav-title"><?php echo esc_html($next->post_title); ?></span></div>
                            <span class="alegra-nav-arrow"><span class="material-symbols-outlined">chevron_right</span></span>
                        </a>
                        <?php endif; ?>
                        <a href="<?php echo get_post_type_archive_link('recipe'); ?>" class="alegra-nav-all">
                            <span class="material-symbols-outlined">grid_view</span> Ver todas las recetas
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Lightbox -->
            <div class="alegra-lightbox" id="alegra-lightbox">
                <button class="alegra-lightbox-close">&times;</button>
                <button class="alegra-lightbox-prev">&#10094;</button>
                <button class="alegra-lightbox-next">&#10095;</button>
                <div class="alegra-lightbox-content"><img src="" alt="" id="alegra-lightbox-img" /></div>
            </div>
        </div>
        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }

    /**
     * Registrar tamaños de imagen.
     */
    public function register_image_sizes() {
        add_image_size( 'recipe-card', 400, 300, true );
        add_image_size( 'recipe-hero', 1200, 600, true );
        add_image_size( 'recipe-gallery-thumb', 300, 300, true );
    }

    /**
     * Modificar query del archive.
     */
    public function modify_recipe_archive_query( $query ) {
        if ( ! is_admin() && $query->is_main_query() ) {
            if ( is_post_type_archive( 'recipe' ) || is_tax( 'recipe_category' ) ) {
                $query->set( 'posts_per_page', 12 );
                $query->set( 'orderby', 'date' );
                $query->set( 'order', 'DESC' );
            }
        }
    }
}

Alegra_Template_Loader::get_instance();

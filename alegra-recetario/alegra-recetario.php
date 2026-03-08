<?php
/**
 * Plugin Name: Alegra Recetario
 * Plugin URI: https://reto.karenrios.com
 * Description: Sistema automatizado de recetas con Custom Post Type, endpoint REST personalizado y visualización responsive. Desarrollado como reto técnico para Alegra.
 * Version: 1.3.0
 * Author: Karen Ríos
 * Author URI: https://karenrios.com
 * Text Domain: alegra-recetario
 * Domain Path: /languages
 * License: GPL v2 or later
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

// Evitar acceso directo al archivo
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Constantes del plugin
define( 'ALEGRA_RECETARIO_VERSION', '1.6.0' );
define( 'ALEGRA_RECETARIO_PATH', plugin_dir_path( __FILE__ ) );
define( 'ALEGRA_RECETARIO_URL', plugin_dir_url( __FILE__ ) );
define( 'ALEGRA_RECETARIO_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Clase principal del plugin Alegra Recetario.
 * 
 * Utiliza el patrón Singleton para asegurar una única instancia.
 * Carga todos los módulos necesarios: CPT, metaboxes, API REST y templates.
 */
class Alegra_Recetario {

    /** @var Alegra_Recetario|null Instancia única del plugin */
    private static $instance = null;

    /**
     * Obtener la instancia única del plugin (Singleton).
     *
     * @return Alegra_Recetario
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor privado: carga dependencias y registra hooks.
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Cargar todos los archivos de módulos del plugin.
     */
    private function load_dependencies() {
        // Registro del Custom Post Type y Taxonomía
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-cpt-recipe.php';
        
        // Metaboxes personalizados en el admin
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-metaboxes.php';
        
        // Endpoint REST API personalizado
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-rest-api.php';
        
        // Manejo y descarga de imágenes
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-image-handler.php';
        
        // Carga de templates personalizados (archive y single)
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-template-loader.php';
        
        // Shortcodes para la homepage
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-shortcodes.php';
        
        // Campos meta expuestos al REST API
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-meta-fields.php';
        
        // Bloques de Gutenberg personalizados
        require_once ALEGRA_RECETARIO_PATH . 'includes/class-gutenberg-blocks.php';
    }

    /**
     * Registrar hooks de activación, desactivación y carga de assets.
     */
    private function init_hooks() {
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        // Cargar estilos y scripts en el frontend
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        
        // Cargar estilos y scripts en el admin
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        
        // Inyectar scripts inline en el footer
        add_action( 'wp_footer', array( $this, 'render_footer_scripts' ) );
    }

    /**
     * Acciones al activar el plugin.
     * Registra el CPT y limpia los permalinks para que funcionen las URLs.
     */
    public function activate() {
        // Registrar CPT antes de flush para que WordPress reconozca las reglas
        Alegra_CPT_Recipe::get_instance();
        flush_rewrite_rules();
    }

    /**
     * Acciones al desactivar el plugin.
     * Limpia los permalinks.
     */
    public function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Cargar CSS y JS en el frontend.
     * 
     * ESTRATEGIA DE CARGA:
     * - Assets de recetas (archive/single): solo en páginas de recetas
     * - Assets de homepage (shortcodes/bloques): en todas las páginas
     *   porque los shortcodes/bloques pueden estar en cualquier página.
     *   Se usa wp_enqueue_style que evita duplicados automáticamente.
     */
    public function enqueue_frontend_assets() {
        
        // Google Fonts + Material Icons
        wp_enqueue_style(
            'alegra-google-fonts',
            'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@400;500;700&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap',
            array(),
            null
        );

        // Homepage CSS y JS (shortcodes + bloques Gutenberg)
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

        // Assets específicos de páginas de recetas (archive y single)
        if ( is_post_type_archive( 'recipe' ) || is_singular( 'recipe' ) || is_tax( 'recipe_category' ) ) {
            
            wp_enqueue_style(
                'alegra-recetario-style',
                ALEGRA_RECETARIO_URL . 'assets/css/recetario.css',
                array(),
                ALEGRA_RECETARIO_VERSION
            );

            wp_enqueue_style(
                'alegra-lightbox-style',
                ALEGRA_RECETARIO_URL . 'assets/css/lightbox.css',
                array(),
                ALEGRA_RECETARIO_VERSION
            );

            wp_enqueue_script(
                'alegra-recetario-script',
                ALEGRA_RECETARIO_URL . 'assets/js/recetario.js',
                array(),
                ALEGRA_RECETARIO_VERSION,
                true
            );
        }
    }

    /**
     * Cargar CSS y JS en el panel de administración (solo en la pantalla de recetas).
     */
    public function enqueue_admin_assets( $hook ) {
        global $post_type;

        if ( 'recipe' === $post_type ) {
            wp_enqueue_style(
                'alegra-admin-style',
                ALEGRA_RECETARIO_URL . 'assets/css/admin.css',
                array(),
                ALEGRA_RECETARIO_VERSION
            );

            // Cargar media uploader de WordPress para las imágenes
            wp_enqueue_media();

            wp_enqueue_script(
                'alegra-admin-script',
                ALEGRA_RECETARIO_URL . 'assets/js/admin.js',
                array( 'jquery', 'jquery-ui-sortable' ),
                ALEGRA_RECETARIO_VERSION,
                true
            );
        }
    }

    /**
     * Inyectar scripts directamente en el footer del HTML.
     * Incluye: carrusel (flechas + drag)
     */
    public function render_footer_scripts() {
        ?>
        <script>
        (function() {
            function initAlegra() {
                // CAROUSEL
                var prevBtns = document.querySelectorAll('.ar-carousel-prev');
                var nextBtns = document.querySelectorAll('.ar-carousel-next');
                var tracks = document.querySelectorAll('.ar-carousel-track');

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

                tracks.forEach(function(track) {
                    var isDown = false, startX, sl;
                    track.addEventListener('mousedown', function(e) { isDown = true; startX = e.pageX - track.offsetLeft; sl = track.scrollLeft; track.style.cursor = 'grabbing'; });
                    track.addEventListener('mouseleave', function() { isDown = false; track.style.cursor = 'grab'; });
                    track.addEventListener('mouseup', function() { isDown = false; track.style.cursor = 'grab'; });
                    track.addEventListener('mousemove', function(e) { if (!isDown) return; e.preventDefault(); track.scrollLeft = sl - (e.pageX - track.offsetLeft - startX); });
                    track.style.cursor = 'grab';
                });

                // HERO SLIDER
                var sliders = document.querySelectorAll('.ar-hero-slider');
                sliders.forEach(function(slider) {
                    var slides = slider.querySelectorAll('.ar-hero-slide');
                    var dots = slider.querySelectorAll('.ar-hero-dot');
                    if (slides.length <= 1) return;

                    var current = 0;
                    var total = slides.length;
                    var interval;

                    function goTo(index) {
                        slides[current].classList.remove('active');
                        if (dots[current]) dots[current].classList.remove('active');
                        current = index % total;
                        slides[current].classList.add('active');
                        if (dots[current]) dots[current].classList.add('active');
                    }

                    function next() { goTo(current + 1); }

                    function startAuto() {
                        interval = setInterval(next, 5000);
                    }

                    function stopAuto() {
                        clearInterval(interval);
                    }

                    dots.forEach(function(dot) {
                        dot.addEventListener('click', function() {
                            stopAuto();
                            goTo(parseInt(dot.getAttribute('data-slide')));
                            startAuto();
                        });
                    });

                    slider.addEventListener('mouseenter', stopAuto);
                    slider.addEventListener('mouseleave', startAuto);

                    startAuto();
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAlegra);
            } else {
                initAlegra();
            }
        })();
        </script>
        <?php
    }
}

// Inicializar el plugin
Alegra_Recetario::get_instance();

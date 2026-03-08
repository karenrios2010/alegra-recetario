<?php
/**
 * Metaboxes personalizados para el CPT Recipe.
 *
 * Agrega campos editables en el panel de administración:
 * - Ingredientes (lista dinámica con botón agregar/eliminar)
 * - Pasos de preparación (lista dinámica ordenable)
 * - Galería de imágenes (selector múltiple usando el Media Library)
 *
 * Los datos se almacenan como post meta usando las claves:
 * - _recipe_ingredients (array serializado)
 * - _recipe_steps (array serializado)
 * - _recipe_gallery (array de IDs de attachment)
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_Metaboxes {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_recipe', array( $this, 'save_meta_boxes' ), 10, 2 );
    }

    /**
     * Registrar los metaboxes en la pantalla de edición de recetas.
     */
    public function add_meta_boxes() {
        // Metabox de Ingredientes
        add_meta_box(
            'recipe_ingredients',
            'Ingredientes',
            array( $this, 'render_ingredients_metabox' ),
            'recipe',
            'normal',
            'high'
        );

        // Metabox de Pasos de Preparación
        add_meta_box(
            'recipe_steps',
            'Pasos de Preparación',
            array( $this, 'render_steps_metabox' ),
            'recipe',
            'normal',
            'high'
        );

        // Metabox de Galería de Imágenes
        add_meta_box(
            'recipe_gallery',
            'Galería de Imágenes',
            array( $this, 'render_gallery_metabox' ),
            'recipe',
            'normal',
            'high'
        );
    }

    /**
     * Renderizar el metabox de ingredientes.
     * Muestra una lista dinámica donde se pueden agregar/eliminar ingredientes.
     */
    public function render_ingredients_metabox( $post ) {
        wp_nonce_field( 'alegra_recipe_nonce', 'alegra_recipe_nonce_field' );
        $ingredients = get_post_meta( $post->ID, '_recipe_ingredients', true );
        if ( ! is_array( $ingredients ) ) {
            $ingredients = array( '' );
        }
        ?>
        <div id="recipe-ingredients-wrapper">
            <p class="description">Añade cada ingrediente de la receta. Puedes reordenarlos arrastrando.</p>
            <ul id="recipe-ingredients-list" class="alegra-sortable-list">
                <?php foreach ( $ingredients as $index => $ingredient ) : ?>
                    <li class="alegra-repeater-item">
                        <span class="dashicons dashicons-menu alegra-drag-handle"></span>
                        <input type="text" 
                               name="recipe_ingredients[]" 
                               value="<?php echo esc_attr( $ingredient ); ?>" 
                               placeholder="Ej: 2 tazas de harina de trigo"
                               class="widefat" />
                        <button type="button" class="button alegra-remove-item" title="Eliminar">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="button button-primary" id="add-ingredient">
                <span class="dashicons dashicons-plus-alt2"></span> Añadir Ingrediente
            </button>
        </div>
        <?php
    }

    /**
     * Renderizar el metabox de pasos de preparación.
     * Cada paso tiene un número automático y textarea para la instrucción.
     */
    public function render_steps_metabox( $post ) {
        $steps = get_post_meta( $post->ID, '_recipe_steps', true );
        if ( ! is_array( $steps ) ) {
            $steps = array( '' );
        }
        ?>
        <div id="recipe-steps-wrapper">
            <p class="description">Describe cada paso de la preparación. Se numerarán automáticamente.</p>
            <ul id="recipe-steps-list" class="alegra-sortable-list">
                <?php foreach ( $steps as $index => $step ) : ?>
                    <li class="alegra-repeater-item">
                        <span class="dashicons dashicons-menu alegra-drag-handle"></span>
                        <span class="step-number"><?php echo $index + 1; ?></span>
                        <textarea name="recipe_steps[]" 
                                  rows="2" 
                                  placeholder="Describe este paso..."
                                  class="widefat"><?php echo esc_textarea( $step ); ?></textarea>
                        <button type="button" class="button alegra-remove-item" title="Eliminar">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="button button-primary" id="add-step">
                <span class="dashicons dashicons-plus-alt2"></span> Añadir Paso
            </button>
        </div>
        <?php
    }

    /**
     * Renderizar el metabox de galería de imágenes.
     * Usa el Media Library de WordPress para seleccionar múltiples imágenes.
     */
    public function render_gallery_metabox( $post ) {
        $gallery = get_post_meta( $post->ID, '_recipe_gallery', true );
        if ( ! is_array( $gallery ) ) {
            $gallery = array();
        }
        ?>
        <div id="recipe-gallery-wrapper">
            <p class="description">Selecciona imágenes para la galería/secuencia de la receta.</p>
            <div id="recipe-gallery-preview" class="alegra-gallery-grid">
                <?php foreach ( $gallery as $attachment_id ) : 
                    $img_url = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
                    if ( $img_url ) :
                ?>
                    <div class="alegra-gallery-item" data-id="<?php echo esc_attr( $attachment_id ); ?>">
                        <img src="<?php echo esc_url( $img_url ); ?>" alt="" />
                        <button type="button" class="alegra-gallery-remove">&times;</button>
                        <input type="hidden" name="recipe_gallery[]" value="<?php echo esc_attr( $attachment_id ); ?>" />
                    </div>
                <?php endif; endforeach; ?>
            </div>
            <input type="hidden" id="recipe-gallery-ids" name="recipe_gallery_ids" 
                   value="<?php echo esc_attr( implode( ',', $gallery ) ); ?>" />
            <button type="button" class="button button-primary" id="add-gallery-images">
                <span class="dashicons dashicons-format-gallery"></span> Seleccionar Imágenes
            </button>
        </div>
        <?php
    }

    /**
     * Guardar los datos de los metaboxes al guardar la receta.
     * 
     * Incluye verificaciones de seguridad:
     * - Nonce verification
     * - Autosave check
     * - Capability check
     */
    public function save_meta_boxes( $post_id, $post ) {
        // Verificar nonce de seguridad
        if ( ! isset( $_POST['alegra_recipe_nonce_field'] ) || 
             ! wp_verify_nonce( $_POST['alegra_recipe_nonce_field'], 'alegra_recipe_nonce' ) ) {
            return;
        }

        // No guardar en autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Verificar permisos del usuario
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Guardar ingredientes (sanitizar cada elemento del array)
        if ( isset( $_POST['recipe_ingredients'] ) ) {
            $ingredients = array_map( 'sanitize_text_field', $_POST['recipe_ingredients'] );
            $ingredients = array_filter( $ingredients ); // Eliminar vacíos
            update_post_meta( $post_id, '_recipe_ingredients', $ingredients );
        }

        // Guardar pasos (sanitizar cada textarea)
        if ( isset( $_POST['recipe_steps'] ) ) {
            $steps = array_map( 'sanitize_textarea_field', $_POST['recipe_steps'] );
            $steps = array_filter( $steps ); // Eliminar vacíos
            update_post_meta( $post_id, '_recipe_steps', $steps );
        }

        // Guardar galería (array de IDs de attachment, solo números)
        if ( isset( $_POST['recipe_gallery'] ) ) {
            $gallery = array_map( 'absint', $_POST['recipe_gallery'] );
            $gallery = array_filter( $gallery ); // Eliminar ceros
            update_post_meta( $post_id, '_recipe_gallery', $gallery );
        }
    }
}

// Inicializar
Alegra_Metaboxes::get_instance();

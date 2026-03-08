<?php
/**
 * Manejador de imágenes para el Recetario.
 *
 * DECISIÓN TÉCNICA - ¿Por qué descargar imágenes como Media Attachments?
 * 
 * Se eligió DESCARGAR las imágenes y registrarlas como attachments de WordPress
 * en lugar de renderizarlas desde URLs externas. Razones:
 * 
 * 1. RENDIMIENTO: WordPress puede generar múltiples tamaños (thumbnail, medium, large)
 *    optimizados para cada contexto (cards, galería, single).
 * 2. CONFIABILIDAD: Las URLs externas pueden romperse, cambiar o ser bloqueadas.
 *    Al descargar, la imagen siempre estará disponible.
 * 3. SEO: Las imágenes locales permiten añadir alt text, título y descripción
 *    correctamente indexados por los motores de búsqueda.
 * 4. CDN/CACHE: Las imágenes locales se benefician del caché del servidor
 *    y pueden servirse desde CDN fácilmente.
 * 5. SEGURIDAD: Al descargar, se valida el tipo MIME y se sanitiza el archivo,
 *    evitando inyecciones o contenido malicioso.
 *
 * Desventaja: Consume más espacio en disco, pero los beneficios superan este costo.
 *
 * @package Alegra_Recetario
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Alegra_Image_Handler {

    private static $instance = null;

    /** @var array Tipos MIME permitidos para imágenes */
    private $allowed_mime_types = array(
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    );

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    /**
     * Descargar una imagen desde URL y registrarla como attachment de WordPress.
     *
     * Proceso:
     * 1. Descarga la imagen usando wp_remote_get()
     * 2. Valida el tipo MIME
     * 3. Guarda el archivo en /wp-content/uploads/
     * 4. Crea el registro de attachment en la base de datos
     * 5. Genera los tamaños (thumbnail, medium, large, etc.)
     *
     * @param string $image_url URL de la imagen a descargar.
     * @param int    $post_id   ID del post al que se asociará la imagen.
     * @param string $title     Título opcional para el attachment.
     * @return int|WP_Error ID del attachment creado o WP_Error si falla.
     */
    public function download_and_attach( $image_url, $post_id = 0, $title = '' ) {
        // Validar que la URL no esté vacía
        if ( empty( $image_url ) ) {
            return new WP_Error( 'empty_url', 'La URL de la imagen está vacía.' );
        }

        // Sanitizar la URL
        $image_url = esc_url_raw( $image_url );

        // Validar formato de URL
        if ( ! filter_var( $image_url, FILTER_VALIDATE_URL ) ) {
            return new WP_Error( 'invalid_url', 'La URL de la imagen no es válida.' );
        }

        // Necesitamos las funciones de manejo de archivos de WordPress
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Descargar el archivo a un directorio temporal
        $temp_file = download_url( $image_url, 30 ); // 30 segundos de timeout

        if ( is_wp_error( $temp_file ) ) {
            return new WP_Error( 
                'download_failed', 
                'No se pudo descargar la imagen: ' . $temp_file->get_error_message() 
            );
        }

        // Obtener el nombre del archivo desde la URL
        $file_name = $this->get_filename_from_url( $image_url );

        // Preparar el array de archivo para wp_handle_sideload
        $file_array = array(
            'name'     => $file_name,
            'tmp_name' => $temp_file,
        );

        // Validar tipo MIME del archivo descargado
        $file_type = wp_check_filetype( $file_name );
        if ( ! in_array( $file_type['type'], $this->allowed_mime_types, true ) ) {
            // Intentar detectar el tipo MIME real del archivo
            $real_mime = mime_content_type( $temp_file );
            if ( ! in_array( $real_mime, $this->allowed_mime_types, true ) ) {
                @unlink( $temp_file ); // Eliminar el archivo temporal
                return new WP_Error( 
                    'invalid_mime', 
                    'Tipo de archivo no permitido: ' . $real_mime 
                );
            }
            // Corregir la extensión si el MIME real es diferente
            $ext_map = array(
                'image/jpeg' => '.jpg',
                'image/png'  => '.png',
                'image/gif'  => '.gif',
                'image/webp' => '.webp',
            );
            if ( isset( $ext_map[ $real_mime ] ) ) {
                $file_array['name'] = pathinfo( $file_name, PATHINFO_FILENAME ) . $ext_map[ $real_mime ];
            }
        }

        // Mover el archivo al directorio de uploads y crear el attachment
        $attachment_id = media_handle_sideload( $file_array, $post_id );

        if ( is_wp_error( $attachment_id ) ) {
            @unlink( $temp_file ); // Limpiar archivo temporal si falla
            return $attachment_id;
        }

        // Actualizar título y alt text si se proporcionó
        if ( ! empty( $title ) ) {
            wp_update_post( array(
                'ID'         => $attachment_id,
                'post_title' => sanitize_text_field( $title ),
            ) );
            update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $title ) );
        }

        return $attachment_id;
    }

    /**
     * Procesar un array de URLs de imágenes y descargarlas todas.
     *
     * @param array $image_urls Array de URLs de imágenes.
     * @param int   $post_id    ID del post asociado.
     * @return array Array de IDs de attachments creados exitosamente.
     */
    public function process_gallery( $image_urls, $post_id = 0 ) {
        $attachment_ids = array();

        if ( ! is_array( $image_urls ) ) {
            return $attachment_ids;
        }

        foreach ( $image_urls as $index => $url ) {
            $url = is_array( $url ) ? ( isset( $url['url'] ) ? $url['url'] : '' ) : $url;
            
            if ( empty( $url ) ) {
                continue;
            }

            $result = $this->download_and_attach( $url, $post_id, 'Receta imagen ' . ( $index + 1 ) );
            
            if ( ! is_wp_error( $result ) ) {
                $attachment_ids[] = $result;
            }
        }

        return $attachment_ids;
    }

    /**
     * Extraer un nombre de archivo limpio desde una URL.
     *
     * @param string $url URL de la imagen.
     * @return string Nombre de archivo sanitizado.
     */
    private function get_filename_from_url( $url ) {
        $path = wp_parse_url( $url, PHP_URL_PATH );
        $filename = basename( $path );

        // Si no tiene extensión válida, añadir .jpg por defecto
        $extension = pathinfo( $filename, PATHINFO_EXTENSION );
        if ( empty( $extension ) || ! in_array( strtolower( $extension ), array( 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true ) ) {
            $filename = sanitize_file_name( $filename ) . '.jpg';
        } else {
            $filename = sanitize_file_name( $filename );
        }

        return $filename;
    }
}

// Inicializar
Alegra_Image_Handler::get_instance();

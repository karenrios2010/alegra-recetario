/**
 * Alegra Recetario - Admin JavaScript
 * 
 * Maneja los campos repetidores (ingredientes, pasos) y el selector de galería.
 * Usa jQuery y jQuery UI Sortable (incluidos en WordPress admin).
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        // =============================================
        // INGREDIENTES - Agregar / Eliminar / Reordenar
        // =============================================
        
        // Hacer la lista sortable (drag & drop)
        $('#recipe-ingredients-list').sortable({
            handle: '.alegra-drag-handle',
            placeholder: 'alegra-sortable-placeholder',
            opacity: 0.7,
        });

        // Agregar nuevo ingrediente
        $('#add-ingredient').on('click', function() {
            var newItem = `
                <li class="alegra-repeater-item">
                    <span class="dashicons dashicons-menu alegra-drag-handle"></span>
                    <input type="text" name="recipe_ingredients[]" value="" 
                           placeholder="Ej: 2 tazas de harina de trigo" class="widefat" />
                    <button type="button" class="button alegra-remove-item" title="Eliminar">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </li>`;
            $('#recipe-ingredients-list').append(newItem);
            // Focus en el nuevo input
            $('#recipe-ingredients-list li:last input').focus();
        });

        // =============================================
        // PASOS - Agregar / Eliminar / Reordenar
        // =============================================
        
        $('#recipe-steps-list').sortable({
            handle: '.alegra-drag-handle',
            placeholder: 'alegra-sortable-placeholder',
            opacity: 0.7,
            update: function() {
                updateStepNumbers();
            }
        });

        // Agregar nuevo paso
        $('#add-step').on('click', function() {
            var stepNum = $('#recipe-steps-list li').length + 1;
            var newItem = `
                <li class="alegra-repeater-item">
                    <span class="dashicons dashicons-menu alegra-drag-handle"></span>
                    <span class="step-number">${stepNum}</span>
                    <textarea name="recipe_steps[]" rows="2" 
                              placeholder="Describe este paso..." class="widefat"></textarea>
                    <button type="button" class="button alegra-remove-item" title="Eliminar">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </li>`;
            $('#recipe-steps-list').append(newItem);
            $('#recipe-steps-list li:last textarea').focus();
        });

        // Actualizar números de pasos
        function updateStepNumbers() {
            $('#recipe-steps-list .step-number').each(function(index) {
                $(this).text(index + 1);
            });
        }

        // =============================================
        // ELIMINAR ITEMS (compartido)
        // =============================================
        
        $(document).on('click', '.alegra-remove-item', function() {
            var $list = $(this).closest('ul');
            var itemCount = $list.find('li').length;
            
            // Mantener al menos 1 item
            if (itemCount <= 1) {
                $(this).closest('li').find('input, textarea').val('');
                return;
            }
            
            $(this).closest('li').fadeOut(200, function() {
                $(this).remove();
                updateStepNumbers();
            });
        });

        // =============================================
        // GALERÍA DE IMÁGENES
        // =============================================
        
        var galleryFrame;

        $('#add-gallery-images').on('click', function(e) {
            e.preventDefault();

            // Si el frame ya existe, abrirlo
            if (galleryFrame) {
                galleryFrame.open();
                return;
            }

            // Crear nuevo frame del Media Library
            galleryFrame = wp.media({
                title: 'Seleccionar Imágenes para la Galería',
                button: { text: 'Añadir a la Galería' },
                library: { type: 'image' },
                multiple: true, // Permitir selección múltiple
            });

            // Al seleccionar imágenes
            galleryFrame.on('select', function() {
                var selection = galleryFrame.state().get('selection');
                
                selection.each(function(attachment) {
                    var data = attachment.toJSON();
                    var thumbUrl = data.sizes && data.sizes.thumbnail 
                        ? data.sizes.thumbnail.url 
                        : data.url;

                    var itemHtml = `
                        <div class="alegra-gallery-item" data-id="${data.id}">
                            <img src="${thumbUrl}" alt="${data.alt || ''}" />
                            <button type="button" class="alegra-gallery-remove">&times;</button>
                            <input type="hidden" name="recipe_gallery[]" value="${data.id}" />
                        </div>`;
                    
                    $('#recipe-gallery-preview').append(itemHtml);
                });
            });

            galleryFrame.open();
        });

        // Eliminar imagen de la galería
        $(document).on('click', '.alegra-gallery-remove', function() {
            $(this).closest('.alegra-gallery-item').fadeOut(200, function() {
                $(this).remove();
            });
        });

    });

})(jQuery);

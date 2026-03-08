/**
 * Alegra Recetario - Frontend JavaScript
 * 
 * Lightbox para la galería de imágenes de las recetas.
 * No depende de jQuery - usa Vanilla JS.
 */

(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {

        // =============================================
        // LIGHTBOX
        // =============================================
        
        var lightbox = document.getElementById('alegra-lightbox');
        if (!lightbox) return;

        var lightboxImg = document.getElementById('alegra-lightbox-img');
        var closeBtn = lightbox.querySelector('.alegra-lightbox-close');
        var prevBtn = lightbox.querySelector('.alegra-lightbox-prev');
        var nextBtn = lightbox.querySelector('.alegra-lightbox-next');

        var galleryItems = document.querySelectorAll('[data-lightbox="recipe-gallery"]');
        var currentIndex = 0;
        var images = [];

        // Recoger todas las URLs de las imágenes de la galería
        galleryItems.forEach(function(item, index) {
            images.push({
                src: item.getAttribute('href'),
                alt: item.getAttribute('data-alt') || '',
            });

            // Abrir lightbox al hacer click
            item.addEventListener('click', function(e) {
                e.preventDefault();
                currentIndex = index;
                openLightbox();
            });
        });

        function openLightbox() {
            if (images.length === 0) return;
            lightboxImg.src = images[currentIndex].src;
            lightboxImg.alt = images[currentIndex].alt;
            lightbox.classList.add('active');
            document.body.style.overflow = 'hidden';

            // Mostrar/ocultar flechas
            prevBtn.style.display = images.length > 1 ? 'flex' : 'none';
            nextBtn.style.display = images.length > 1 ? 'flex' : 'none';
        }

        function closeLightbox() {
            lightbox.classList.remove('active');
            document.body.style.overflow = '';
        }

        function showPrev() {
            currentIndex = (currentIndex - 1 + images.length) % images.length;
            lightboxImg.src = images[currentIndex].src;
            lightboxImg.alt = images[currentIndex].alt;
        }

        function showNext() {
            currentIndex = (currentIndex + 1) % images.length;
            lightboxImg.src = images[currentIndex].src;
            lightboxImg.alt = images[currentIndex].alt;
        }

        // Event listeners
        if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
        if (prevBtn) prevBtn.addEventListener('click', showPrev);
        if (nextBtn) nextBtn.addEventListener('click', showNext);

        // Cerrar con click fuera de la imagen
        lightbox.addEventListener('click', function(e) {
            if (e.target === lightbox || e.target === lightbox.querySelector('.alegra-lightbox-content')) {
                closeLightbox();
            }
        });

        // Navegación con teclado
        document.addEventListener('keydown', function(e) {
            if (!lightbox.classList.contains('active')) return;
            
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft') showPrev();
            if (e.key === 'ArrowRight') showNext();
        });

    });

})();

/**
 * Alegra Recetario - Homepage JavaScript
 * Carousel navigation
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        // Carousel Navigation
        var prevBtns = document.querySelectorAll('.ar-carousel-prev');
        var nextBtns = document.querySelectorAll('.ar-carousel-next');

        prevBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var section = btn.closest('.ar-carousel-section');
                var track = section.querySelector('.ar-carousel-track');
                track.scrollBy({ left: -300, behavior: 'smooth' });
            });
        });

        nextBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var section = btn.closest('.ar-carousel-section');
                var track = section.querySelector('.ar-carousel-track');
                track.scrollBy({ left: 300, behavior: 'smooth' });
            });
        });
    });
})();

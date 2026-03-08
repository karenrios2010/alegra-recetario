/**
 * Alegra Recetario - Bloques de Gutenberg
 *
 * Registra los bloques personalizados en el editor.
 * Usa ServerSideRender para mostrar la preview en el editor
 * (el HTML se genera en PHP, no en JS).
 */

( function( blocks, element, serverSideRender, blockEditor, components ) {
    var el = element.createElement;
    var InspectorControls = blockEditor.InspectorControls;
    var PanelBody = components.PanelBody;
    var RangeControl = components.RangeControl;
    var TextControl = components.TextControl;
    var SSR = serverSideRender;

    // =============================================
    // BLOQUE: Recipe Hero
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-hero', {
        title: '🍽 Receta Hero',
        description: 'Banner hero con slider de las últimas recetas.',
        icon: 'format-image',
        category: 'widgets',
        keywords: [ 'receta', 'hero', 'banner', 'slider', 'alegra' ],
        attributes: {
            count: { type: 'number', default: 2 },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración del Hero', initialOpen: true },
                        el( RangeControl, {
                            label: 'Número de slides',
                            value: attrs.count,
                            onChange: function( val ) { props.setAttributes( { count: val } ); },
                            min: 1, max: 5
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-hero', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

    // =============================================
    // BLOQUE: Recipe Grid
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-grid', {
        title: '🍽 Recetas Grid',
        description: 'Grid responsive de recetas con columnas configurables.',
        icon: 'grid-view',
        category: 'widgets',
        keywords: [ 'receta', 'grid', 'tarjetas', 'alegra' ],
        attributes: {
            columns: { type: 'number', default: 3 },
            count:   { type: 'number', default: 6 },
            title:   { type: 'string', default: '' },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración del Grid', initialOpen: true },
                        el( TextControl, {
                            label: 'Título de la sección',
                            value: attrs.title,
                            onChange: function( val ) { props.setAttributes( { title: val } ); }
                        } ),
                        el( RangeControl, {
                            label: 'Columnas',
                            value: attrs.columns,
                            onChange: function( val ) { props.setAttributes( { columns: val } ); },
                            min: 1, max: 4
                        } ),
                        el( RangeControl, {
                            label: 'Número de recetas',
                            value: attrs.count,
                            onChange: function( val ) { props.setAttributes( { count: val } ); },
                            min: 1, max: 12
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-grid', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

    // =============================================
    // BLOQUE: Recipe Featured
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-featured', {
        title: '🍽 Recetas Destacadas',
        description: 'Grid estilo magazine con recetas destacadas.',
        icon: 'star-filled',
        category: 'widgets',
        keywords: [ 'receta', 'destacadas', 'magazine', 'alegra' ],
        attributes: {
            count: { type: 'number', default: 4 },
            title: { type: 'string', default: 'Recetas Populares' },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración', initialOpen: true },
                        el( TextControl, {
                            label: 'Título',
                            value: attrs.title,
                            onChange: function( val ) { props.setAttributes( { title: val } ); }
                        } ),
                        el( RangeControl, {
                            label: 'Número de recetas',
                            value: attrs.count,
                            onChange: function( val ) { props.setAttributes( { count: val } ); },
                            min: 2, max: 6
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-featured', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

    // =============================================
    // BLOQUE: Recipe Categories
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-categories', {
        title: '🍽 Categorías de Recetas',
        description: 'Muestra categorías de recetas en círculos.',
        icon: 'category',
        category: 'widgets',
        keywords: [ 'receta', 'categorías', 'alegra' ],
        attributes: {
            title: { type: 'string', default: '' },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración', initialOpen: true },
                        el( TextControl, {
                            label: 'Título (opcional)',
                            value: attrs.title,
                            onChange: function( val ) { props.setAttributes( { title: val } ); }
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-categories', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

    // =============================================
    // BLOQUE: Recipe Carousel
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-carousel', {
        title: '🍽 Carrusel de Recetas',
        description: 'Carrusel horizontal de recetas.',
        icon: 'slides',
        category: 'widgets',
        keywords: [ 'receta', 'carrusel', 'slider', 'alegra' ],
        attributes: {
            count: { type: 'number', default: 5 },
            title: { type: 'string', default: 'Explora Recetas' },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración', initialOpen: true },
                        el( TextControl, {
                            label: 'Título',
                            value: attrs.title,
                            onChange: function( val ) { props.setAttributes( { title: val } ); }
                        } ),
                        el( RangeControl, {
                            label: 'Número de recetas',
                            value: attrs.count,
                            onChange: function( val ) { props.setAttributes( { count: val } ); },
                            min: 3, max: 10
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-carousel', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

    // =============================================
    // BLOQUE: Recipe Latest
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-latest', {
        title: '🍽 Últimas Recetas',
        description: 'Grid compacto con las últimas recetas.',
        icon: 'clock',
        category: 'widgets',
        keywords: [ 'receta', 'últimas', 'recientes', 'alegra' ],
        attributes: {
            count: { type: 'number', default: 6 },
            title: { type: 'string', default: 'Últimas Recetas' },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración', initialOpen: true },
                        el( TextControl, {
                            label: 'Título',
                            value: attrs.title,
                            onChange: function( val ) { props.setAttributes( { title: val } ); }
                        } ),
                        el( RangeControl, {
                            label: 'Número de recetas',
                            value: attrs.count,
                            onChange: function( val ) { props.setAttributes( { count: val } ); },
                            min: 3, max: 12
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-latest', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

    // =============================================
    // BLOQUE: Newsletter
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-newsletter', {
        title: '🍽 Newsletter Recetas',
        description: 'Sección de suscripción al newsletter.',
        icon: 'email',
        category: 'widgets',
        keywords: [ 'newsletter', 'email', 'suscripción', 'alegra' ],
        attributes: {
            title:       { type: 'string', default: 'Recibe las Últimas Recetas' },
            description: { type: 'string', default: 'Suscríbete y recibe nuevas recetas en tu email.' },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración', initialOpen: true },
                        el( TextControl, {
                            label: 'Título',
                            value: attrs.title,
                            onChange: function( val ) { props.setAttributes( { title: val } ); }
                        } ),
                        el( TextControl, {
                            label: 'Descripción',
                            value: attrs.description,
                            onChange: function( val ) { props.setAttributes( { description: val } ); }
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-newsletter', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

    // =============================================
    // BLOQUE: Recent Recipes + Sidebar
    // =============================================
    blocks.registerBlockType( 'alegra/recipe-recent-sidebar', {
        title: '🍽 Recetas Recientes + Sidebar',
        description: 'Recetas recientes con sidebar de populares y categorías.',
        icon: 'layout',
        category: 'widgets',
        keywords: [ 'receta', 'recientes', 'sidebar', 'popular', 'alegra' ],
        attributes: {
            count:   { type: 'number', default: 4 },
            popular: { type: 'number', default: 3 },
            title:   { type: 'string', default: 'Recent Recipes' },
        },
        edit: function( props ) {
            var attrs = props.attributes;
            return el( element.Fragment, {},
                el( InspectorControls, {},
                    el( PanelBody, { title: 'Configuración', initialOpen: true },
                        el( TextControl, {
                            label: 'Título',
                            value: attrs.title,
                            onChange: function( val ) { props.setAttributes( { title: val } ); }
                        } ),
                        el( RangeControl, {
                            label: 'Recetas recientes',
                            value: attrs.count,
                            onChange: function( val ) { props.setAttributes( { count: val } ); },
                            min: 2, max: 8
                        } ),
                        el( RangeControl, {
                            label: 'Recetas populares (sidebar)',
                            value: attrs.popular,
                            onChange: function( val ) { props.setAttributes( { popular: val } ); },
                            min: 2, max: 6
                        } )
                    )
                ),
                el( 'div', { className: 'alegra-block-preview' },
                    el( SSR, { block: 'alegra/recipe-recent-sidebar', attributes: attrs } )
                )
            );
        },
        save: function() { return null; }
    } );

} )(
    window.wp.blocks,
    window.wp.element,
    window.wp.serverSideRender,
    window.wp.blockEditor,
    window.wp.components
);

# 🍽 Alegra Recetario

**Plugin WordPress** — Sistema automatizado de recetas con Custom Post Type, endpoint REST personalizado, automatización con n8n y visualización responsive.

Desarrollado como reto técnico para **Alegra** — Webmaster / Full Stack WordPress Developer.

![WordPress](https://img.shields.io/badge/WordPress-6.0+-blue?logo=wordpress)
![PHP](https://img.shields.io/badge/PHP-7.4+-purple?logo=php)
![License](https://img.shields.io/badge/License-GPLv2-green)

---

## 🚀 Demo

**Sitio:** [https://reto.karenrios.com](https://reto.karenrios.com)

---

## 📋 Características

### Custom Post Type
- CPT `recipe` con soporte completo para Gutenberg
- Taxonomía jerárquica `recipe_category`
- Metaboxes personalizados: ingredientes, pasos, galería
- Campos meta expuestos al REST API

### Endpoint REST API
- **Ruta:** `/wp-json/alegra/v1/recipes`
- **Método:** POST (crear) + GET (listar)
- **Autenticación:** Application Passwords (Basic Auth)
- **Validación** y sanitización de todos los campos
- **Descarga automática** de imágenes como media attachments

### Automatización n8n
- Flujo: Telegram Bot → n8n → WordPress API
- Procesamiento de JSON y texto estructurado
- Notificación de éxito/error al usuario
- Creación automatizada de recetas end-to-end

### Bloques de Gutenberg (FSE)
- 🍽 **Receta Hero** — Slider con las últimas recetas (configurable)
- 🍽 **Recetas Grid** — Grid responsive (1-4 columnas)
- 🍽 **Recetas Destacadas** — Layout estilo magazine
- 🍽 **Categorías** — Íconos SVG minimalistas
- 🍽 **Carrusel** — Scroll horizontal con drag
- 🍽 **Últimas Recetas** — Grid compacto
- 🍽 **Recetas Recientes + Sidebar** — Layout 2 columnas con populares y categorías
- 🍽 **Newsletter** — Sección de suscripción

### Templates FSE
- **Archive** y **Single** como templates de bloques nativos
- Editables desde el Editor de Sitio
- Compatible con Twenty Twenty-Five y temas FSE
- Header y footer del tema se cargan automáticamente

### Diseño
- Google Fonts (Playfair Display + DM Sans)
- Material Symbols Outlined (Google Icons)
- Íconos SVG minimalistas para categorías
- Responsive: mobile, tablet, desktop
- Lightbox para galería de imágenes
- Animaciones y transiciones CSS

---

## 📁 Estructura del Plugin

```
alegra-recetario/
├── alegra-recetario.php           # Archivo principal (bootstrap)
├── readme.txt                      # Readme estándar WordPress
├── includes/
│   ├── class-cpt-recipe.php        # Registro del CPT y taxonomía
│   ├── class-metaboxes.php         # Metaboxes del admin
│   ├── class-rest-api.php          # Endpoint REST personalizado
│   ├── class-image-handler.php     # Descarga de imágenes
│   ├── class-template-loader.php   # Templates FSE + bloques de contenido
│   ├── class-meta-fields.php       # Campos meta en REST API
│   ├── class-gutenberg-blocks.php  # Bloques de Gutenberg
│   └── class-shortcodes.php        # Shortcodes (compatibilidad)
├── templates/
│   ├── archive-recipe.html         # Template FSE: archivo de recetas
│   └── single-recipe.html          # Template FSE: receta individual
└── assets/
    ├── css/
    │   ├── homepage.css             # Estilos de la homepage
    │   ├── recetario.css            # Estilos archive + single
    │   ├── lightbox.css             # Lightbox de galería
    │   ├── admin.css                # Estilos del admin
    │   └── blocks-editor.css        # Estilos del editor Gutenberg
    └── js/
        ├── blocks-editor.js         # Registro de bloques Gutenberg
        ├── recetario.js              # Lightbox frontend
        ├── homepage.js               # Interacciones homepage
        └── admin.js                  # Repeaters y galería admin
```

---

## ⚙️ Instalación

1. Descarga el ZIP o clona este repositorio
2. Sube el archivo ZIP desde **Plugins → Añadir nuevo → Subir plugin**
3. Activa el plugin
4. Ve a **Ajustes → Enlaces permanentes** y haz clic en **Guardar cambios**
5. El menú **Recetas** aparecerá en el sidebar del admin

---

## 🔌 API Endpoint

### Crear receta

```bash
curl -X POST "https://tu-sitio.com/wp-json/alegra/v1/recipes" \
  -H "Content-Type: application/json" \
  -u "usuario:application-password" \
  -d '{
    "title": "Nombre de la receta",
    "content": "<p>Descripción</p>",
    "ingredients": ["ingrediente 1", "ingrediente 2"],
    "steps": ["paso 1", "paso 2"],
    "featured_image": "https://url-imagen.jpg",
    "gallery": ["https://url1.jpg", "https://url2.jpg"],
    "categories": ["Categoría"],
    "status": "publish"
  }'
```

### Respuesta (201 Created)

```json
{
  "success": true,
  "message": "Receta creada exitosamente.",
  "data": {
    "id": 42,
    "title": "Nombre de la receta",
    "permalink": "https://tu-sitio.com/recipe/nombre-de-la-receta/",
    "ingredients_count": 2,
    "steps_count": 2
  }
}
```

---

## 🔐 Autenticación

Se utiliza **Application Passwords** (nativo de WordPress 5.6+):

1. Ir a **Usuarios → Tu perfil**
2. En "Contraseñas de aplicación", crear una nueva
3. Usar como Basic Auth: `usuario:password-generado`

---

## 🤖 Automatización n8n

El workflow de n8n incluye:

1. **Telegram Trigger** — Recibe mensajes del bot
2. **Code (JavaScript)** — Procesa y valida datos
3. **HTTP Request** — POST al endpoint de WordPress
4. **Telegram Send** — Notifica resultado al usuario

---

## 🛠 Decisiones Técnicas

| Decisión | Justificación |
|---|---|
| Plugin propio vs. theme | Portabilidad, separación de responsabilidades, escalabilidad |
| Application Passwords | Nativo de WP, revocable, compatible con n8n |
| Descargar imágenes | Rendimiento, confiabilidad, SEO, CDN/caché |
| Templates FSE (HTML) | Compatible con temas de bloques, editable desde Site Editor |
| Server-Side Rendering | Sin build tools, datos siempre actualizados |
| Material Icons | Consistencia, rendimiento, profesional |

---

## 📝 Autor

**Karen Ríos** — [karenrios.com](https://karenrios.com)

---

*Desarrollado como parte del reto técnico para Alegra.*

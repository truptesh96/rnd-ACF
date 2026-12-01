---
name: acf-wordpress-standards
description: WordPress PHP coding standards, security escaping rules, template hierarchy patterns, HTML standards, and prohibited practices. All project-specific values from project-config.json.
---

> DEV Command plugin root: `/Users/trupteshpatel/.claude/plugins/cache/dev-command/dev-command/0.1.5`. Bare `scripts/...`, `skills/...`, `builder-skills/...` and `builder-agents/...` paths in this file are relative to it, never to the project.


# Skill: WordPress Coding Standards

Reusable WordPress development standards. Used by **backend**, **template-builder**, and **frontend** agents.

## Configuration

Read from `project-config.json`:
- `theme.package_name` → for PHPDoc `@package`
- `theme.prefix` → for function prefixing
- `theme.flexible_content_field` → FC field name
- `theme.path` → theme directory

## PHP Standards

- Follow WordPress PHP Coding Standards
- Prefix custom functions with theme prefix (from config)
- Use `__()` or `esc_html__()` for translatable strings
- Never use `<?= ?>` — always `<?php echo ?>`

## Internationalization (i18n) — REQUIRED

All user-facing strings in templates MUST be wrapped in WordPress i18n functions. Read the text-domain from `project-config.json` → `theme.slug`.

```php
// Static text content — use esc_html__()
<h1><?php echo esc_html__('Page Not Found', 'theme-slug'); ?></h1>

// Text with HTML — use wp_kses_post() + __()
<p><?php echo wp_kses_post(__('Sorry, this page <strong>does not exist</strong>.', 'theme-slug')); ?></p>

// Text with variables — use sprintf + esc_html__()
<p><?php echo sprintf(esc_html__('Search results for: %s', 'theme-slug'), get_search_query()); ?></p>

// Attribute text — use esc_attr__()
<input placeholder="<?php echo esc_attr__('Search...', 'theme-slug'); ?>">

// Screen reader text — use esc_html__()
<span class="screen-reader-text"><?php echo esc_html__('Skip to content', 'theme-slug'); ?></span>
```

**Rules:**
- Replace `'theme-slug'` with the actual theme slug from `project-config.json` → `theme.slug`
- ACF field values are user-entered content — do NOT wrap them in `__()` (they are already in the user's language)
- Only wrap static strings that are part of the template (headings, labels, placeholders, button text, error messages)

## Security (CRITICAL)

```php
esc_html()      // Text content between HTML tags
esc_attr()      // HTML attribute values
esc_url()       // URLs (href, src, action)
wp_kses_post()  // Rich content from WYSIWYG
wp_kses()       // Embed codes with custom allowed tags
```

- Escape ALL output — no exceptions
- Never echo raw field data
- Never use `eval()`, `unserialize()` on user data

## Template Hierarchy

```
page.php → content-page.php → flex-blocks/{layout}.php
```

### FC Loop (content-page.php)

```php
<?php
if (have_rows('<fc_field>', get_the_ID())) :
    while (have_rows('<fc_field>', get_the_ID())) : the_row();
        get_template_part('template-parts/flex-blocks/' . get_row_layout());
    endwhile;
endif;
?>
```

### Flex Block Template Pattern

```php
<?php get_template_part('template-parts/common/common', 'section_settings'); ?>
<section id="<?php echo esc_attr($sec_id); ?>"
         class="<layoutname> <?php echo esc_attr($sec_classes); ?>"
         style="<?php echo esc_attr($section_style); ?>">
    <div class="wrapper">
        <?php get_template_part('template-parts/common/common', 'headings'); ?>
        <?php
        // Use get_sub_field() inside FC templates
        $items = get_sub_field('section_items');
        ?>
    </div>
</section>
```

**Use `get_template_part()` instead of `require(locate_template())`** — it supports child theme overrides and fires WP action hooks.

## Image Handling

Use WordPress-native `wp_get_attachment_image()` — generates `srcset`/`sizes` automatically:

```php
$image = get_sub_field('section_image');
if ($image) {
    echo wp_get_attachment_image($image['ID'], 'full', false, [
        'class'   => 'optional-class',
        'loading' => 'lazy',
        'alt'     => !empty($image['alt']) ? $image['alt'] : esc_attr($image['title']),
    ]);
}
```

## HTML Standards

- Semantic HTML5: `<section>`, `<article>`, `<nav>`, `<figure>`
- One `<h1>` per page, sequential headings
- Accessible: alt text, ARIA labels, sufficient contrast

## Prohibited

- No hardcoded content in templates
- No `echo` without escaping
- No `<?= ?>` shorthand
- No `get_field()` inside FC templates (use `get_sub_field()`)
- No inline CSS/JS for dynamic content (section settings are the exception)
- No generic field names (`field_1`, `text_2`)
- **Never modify the homepage**
- **Never set default_value on ACF fields**

<?php
/**
 * Plugin Name: Simple SEO Meta Tags
 * Description: Легковесный плагин для управления Title, Description и Open Graph без тяжелых SEO-комбайнов.
 * Version: 1.6.1
 * Author: 4SEO
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simple-seo-meta
 */

if (!defined('ABSPATH')) {
    exit; // Защита от прямого доступа
}

/**
 * Title, meta description, Open Graph and Twitter tags for singular
 * content, and meta description, canonical, Open Graph and Twitter tags
 * for category and tag archives, without a full SEO plugin. Author
 * archives are left out of the built-in WordPress sitemap.
 *
 * When another SEO plugin manages these tags (Yoast SEO, Rank Math,
 * All in One SEO, SEOPress, The SEO Framework), this plugin stays out
 * of the way completely: no editor box, no title filter, no tags.
 */
final class Simple_SEO_Meta {

    /** Post meta: SEO title. */
    const META_TITLE = '_simple_seo_title';

    /** Post meta: meta description. */
    const META_DESCRIPTION = '_simple_seo_description';

    /** Maximum length of the automatic description, in characters. */
    const DESCRIPTION_LENGTH = 160;

    /** Smallest preview image side shown by Facebook / VK, in pixels. */
    const MIN_IMAGE_SIZE = 200;

    /** @var string Name of the active SEO plugin that takes over ('' = none). */
    private $conflict = '';

    public function __construct() {
        $this->conflict = self::conflicting_seo_plugin();

        if ($this->conflict !== '') {
            // Другой SEO-плагин управляет title и мета-тегами: не мешаем ему.
            add_action('admin_notices', array($this, 'conflict_notice'));
            return;
        }

        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        add_action('save_post', array($this, 'save_meta_data'));

        // Title подменяется через фильтр WordPress: тема выводит один <title>.
        add_filter('pre_get_document_title', array($this, 'filter_document_title'), 20);

        // Вывод мета-тегов, Open Graph и Twitter.
        add_action('wp_head', array($this, 'output_meta_tags'), 1);

        // Встроенная карта сайта WordPress (wp-sitemap.xml) — без архивов авторов.
        add_filter('wp_sitemaps_add_provider', array($this, 'filter_sitemap_provider'), 10, 2);
    }

    /**
     * Leaves author archives out of the built-in WordPress sitemap
     * (wp-sitemap.xml): on most sites they have no content of their own,
     * and their URLs show the author's user name. Posts, pages, categories
     * and tags stay. Return true from simple_seo_meta_sitemap_users to keep
     * the authors.
     *
     * @param WP_Sitemaps_Provider|false $provider Sitemap provider.
     * @param string                     $name     Provider name.
     *
     * @return WP_Sitemaps_Provider|false
     */
    public function filter_sitemap_provider($provider, $name) {
        if ('users' === $name && !apply_filters('simple_seo_meta_sitemap_users', false)) {
            return false;
        }

        return $provider;
    }

    /**
     * Name of an active SEO plugin that outputs its own title / meta tags.
     *
     * Detected by the plugins' own constants and classes, not by folder
     * names (a renamed folder or a network-activated plugin is still
     * found). Called on plugins_loaded, when all plugins are loaded.
     *
     * @return string Plugin name, or '' when none is active.
     */
    public static function conflicting_seo_plugin() {
        $checks = array(
            'Yoast SEO'         => defined('WPSEO_VERSION'),
            'Rank Math'         => defined('RANK_MATH_VERSION') || class_exists('RankMath'),
            'All in One SEO'    => defined('AIOSEO_VERSION') || function_exists('aioseo'),
            'SEOPress'          => defined('SEOPRESS_VERSION'),
            'The SEO Framework' => defined('THE_SEO_FRAMEWORK_VERSION'),
        );

        $found = '';
        foreach ($checks as $name => $active) {
            if ($active) {
                $found = $name;
                break;
            }
        }

        return (string) apply_filters('simple_seo_meta_conflicting_plugin', $found);
    }

    /**
     * Notice on the Plugins screen while another SEO plugin is active.
     */
    public function conflict_notice() {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || 'plugins' !== $screen->id) {
            return;
        }

        printf(
            '<div class="notice notice-info"><p>%s</p></div>',
            esc_html(
                sprintf(
                    /* translators: %s: name of the active SEO plugin. */
                    __('Simple SEO Meta Tags на паузе: на сайте активен %s, мета-теги выводит он. Поля Title и Description в редакторе скрыты, сохранённые значения не удаляются.', 'simple-seo-meta'),
                    $this->conflict
                )
            )
        );
    }

    /**
     * Добавление мета-бокса в админку
     */
    public function add_meta_box() {
        $post_types = (array) apply_filters('simple_seo_meta_post_types', array('post', 'page'));

        foreach ($post_types as $type) {
            add_meta_box(
                'simple_seo_meta_box',
                __('SEO: Title, Description и OG', 'simple-seo-meta'),
                array($this, 'render_meta_box'),
                $type,
                'normal',
                'high'
            );
        }
    }

    /**
     * Отрисовка полей ввода
     *
     * @param WP_Post $post Post being edited.
     */
    public function render_meta_box($post) {
        wp_nonce_field('simple_seo_meta_nonce', 'simple_seo_meta_nonce_field');

        $title = get_post_meta($post->ID, self::META_TITLE, true);
        $desc  = get_post_meta($post->ID, self::META_DESCRIPTION, true);
        ?>
        <p>
            <label for="simple_seo_title"><strong>Title:</strong></label><br>
            <input type="text" id="simple_seo_title" name="simple_seo_title" value="<?php echo esc_attr($title); ?>" style="width: 100%;" placeholder="Заголовок для поисковых систем">
            <span class="description">Рекомендуемая длина: 50–60 символов. Если пусто — обычный заголовок WordPress.</span>
        </p>
        <p>
            <label for="simple_seo_description"><strong>Description:</strong></label><br>
            <textarea id="simple_seo_description" name="simple_seo_description" rows="3" style="width: 100%;" placeholder="Краткое описание для сниппета"><?php echo esc_textarea($desc); ?></textarea>
            <span class="description">Рекомендуемая длина: 150–160 символов. Если пусто — берётся отрывок или начало текста (до 160 символов, без кавычек).</span>
        </p>
        <?php
    }

    /**
     * Сохранение данных
     *
     * An emptied field removes its meta value instead of storing ''.
     *
     * @param int $post_id Post ID.
     */
    public function save_meta_data($post_id) {
        if (!isset($_POST['simple_seo_meta_nonce_field'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['simple_seo_meta_nonce_field'])), 'simple_seo_meta_nonce')
        ) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (wp_is_post_revision($post_id)) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $values = array();

        if (isset($_POST['simple_seo_title'])) {
            $values[self::META_TITLE] = sanitize_text_field(wp_unslash($_POST['simple_seo_title']));
        }

        if (isset($_POST['simple_seo_description'])) {
            $values[self::META_DESCRIPTION] = sanitize_textarea_field(wp_unslash($_POST['simple_seo_description']));
        }

        foreach ($values as $meta_key => $value) {
            $value = trim($value);

            if ($value === '') {
                delete_post_meta($post_id, $meta_key);
            } else {
                // The meta API expects slashed data.
                update_post_meta($post_id, $meta_key, wp_slash($value));
            }
        }
    }

    /**
     * Фильтрация заголовка документа
     *
     * @param string $title Title computed so far ('' = WordPress default).
     *
     * @return string
     */
    public function filter_document_title($title) {
        if (is_singular()) {
            $custom = trim((string) get_post_meta(get_queried_object_id(), self::META_TITLE, true));
            if ($custom !== '') {
                return $custom;
            }
        }
        return $title;
    }

    /**
     * Вывод метатегов, Open Graph и Twitter в head
     */
    public function output_meta_tags() {
        if (is_category() || is_tag()) {
            $this->output_term_tags();
            return;
        }

        if (!is_singular()) {
            return;
        }

        $post = get_post(get_queried_object_id());
        if (!$post instanceof WP_Post) {
            return;
        }

        $description = $this->description($post);
        $title       = $this->social_title($post);
        $image       = $this->image($post);
        $is_article  = is_singular('post');

        $tags = array();

        if ($description !== '') {
            $tags[] = array('name', 'description', $description);
        }

        $tags[] = array('property', 'og:locale', get_locale());
        $tags[] = array('property', 'og:type', $is_article ? 'article' : 'website');
        $tags[] = array('property', 'og:title', $title);
        if ($description !== '') {
            $tags[] = array('property', 'og:description', $description);
        }
        $tags[] = array('property', 'og:url', (string) get_permalink($post));
        $tags[] = array('property', 'og:site_name', get_bloginfo('name'));

        if ($is_article) {
            $tags[] = array('property', 'article:published_time', (string) get_post_time('c', false, $post));
            $tags[] = array('property', 'article:modified_time', (string) get_post_modified_time('c', false, $post));
        }

        if ($image) {
            $tags[] = array('property', 'og:image', $image['url']);
            if ($image['width'] > 0 && $image['height'] > 0) {
                $tags[] = array('property', 'og:image:width', (string) $image['width']);
                $tags[] = array('property', 'og:image:height', (string) $image['height']);
            }
            if ($image['alt'] !== '') {
                $tags[] = array('property', 'og:image:alt', $image['alt']);
            }
        }

        $tags[] = array('name', 'twitter:card', $image ? self::twitter_card($image) : 'summary');
        $tags[] = array('name', 'twitter:title', $title);
        if ($description !== '') {
            $tags[] = array('name', 'twitter:description', $description);
        }
        if ($image) {
            $tags[] = array('name', 'twitter:image', $image['url']);
        }

        self::print_tags($tags);
    }

    /**
     * Prints <meta> tags; tags with an empty value are skipped.
     *
     * @param array $tags List of { attribute, key, value }.
     */
    private static function print_tags($tags) {
        $url_keys = array('og:url', 'og:image', 'twitter:image');

        foreach ($tags as $tag) {
            if ($tag[2] === '') {
                continue;
            }

            if (in_array($tag[1], $url_keys, true)) {
                printf('<meta %s="%s" content="%s">' . "\n", esc_attr($tag[0]), esc_attr($tag[1]), esc_url($tag[2]));
            } else {
                printf('<meta %s="%s" content="%s">' . "\n", esc_attr($tag[0]), esc_attr($tag[1]), esc_attr($tag[2]));
            }
        }
    }

    /**
     * Tags of a category or tag archive page (pages 2, 3 … too):
     * - meta description: the term's own Description field (a category
     *   never takes the parent's), with " — страница N" from page 2 on; an
     *   empty field prints no description tags (and no lone suffix);
     * - canonical: the absolute URL of this very archive page
     *   (/page/2/ points to itself); WordPress prints no canonical on
     *   archives, so there is no second one; no rel prev / next;
     * - Open Graph and Twitter: og:type website, the term name as the
     *   title (with the same page suffix), the description, this page URL,
     *   the site logo or icon as the image when there is one.
     * The document <title> stays the WordPress one.
     */
    private function output_term_tags() {
        $term = get_queried_object();
        if (!$term instanceof WP_Term) {
            return;
        }

        $page        = max(1, (int) get_query_var('paged'));
        $description = self::term_description($term, $page);
        $url         = self::term_page_url($term, $page);
        $title       = self::plain_text($term->name) . self::page_suffix($page);
        $image       = self::site_image();

        if ($description !== '') {
            printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
        }

        if ($url !== '') {
            printf('<link rel="canonical" href="%s">' . "\n", esc_url($url));
        }

        $tags   = array();
        $tags[] = array('property', 'og:locale', get_locale());
        $tags[] = array('property', 'og:type', 'website');
        $tags[] = array('property', 'og:title', $title);
        $tags[] = array('property', 'og:description', $description);
        $tags[] = array('property', 'og:url', $url);
        $tags[] = array('property', 'og:site_name', get_bloginfo('name'));

        if ($image) {
            $tags[] = array('property', 'og:image', $image['url']);
            if ($image['width'] > 0 && $image['height'] > 0) {
                $tags[] = array('property', 'og:image:width', (string) $image['width']);
                $tags[] = array('property', 'og:image:height', (string) $image['height']);
            }
            if ($image['alt'] !== '') {
                $tags[] = array('property', 'og:image:alt', $image['alt']);
            }
        }

        $tags[] = array('name', 'twitter:card', $image ? self::twitter_card($image) : 'summary');
        $tags[] = array('name', 'twitter:title', $title);
        $tags[] = array('name', 'twitter:description', $description);
        if ($image) {
            $tags[] = array('name', 'twitter:image', $image['url']);
        }

        self::print_tags($tags);
    }

    /**
     * Absolute URL of a page of a term archive: the term link for page 1,
     * …/page/N/ (or ?paged=N with plain permalinks) for the others.
     * Built from the term, so query strings of the request (utm_…) never
     * get into it.
     *
     * @param WP_Term $term Term.
     * @param int     $page Archive page number (1 = first page).
     *
     * @return string '' when the term has no link.
     */
    private static function term_page_url($term, $page) {
        $url = get_term_link($term);
        if (is_wp_error($url) || !is_string($url)) {
            return '';
        }

        if ($page <= 1) {
            return $url;
        }

        global $wp_rewrite;
        if ($wp_rewrite instanceof WP_Rewrite && $wp_rewrite->using_permalinks()) {
            return trailingslashit($url) . user_trailingslashit($wp_rewrite->pagination_base . '/' . $page, 'paged');
        }

        return add_query_arg('paged', $page, $url);
    }

    /**
     * Suffix of archive pages 2, 3 …: " — страница N"; '' for page 1.
     *
     * @param int $page Archive page number.
     *
     * @return string
     */
    private static function page_suffix($page) {
        return $page > 1
            /* translators: %d: archive page number. */
            ? sprintf(__(' — страница %d', 'simple-seo-meta'), $page)
            : '';
    }

    /**
     * Description of a term archive page: the term's Description field as
     * plain text (no shortcodes, tags or extra spaces), quotation marks
     * removed, 160 characters at most including the page suffix. From
     * page 2 on the suffix " — страница N" is kept whole; a text too long
     * for the rest ends at its last whole sentence that fits, or, when
     * none fits, is cut at a word with "…". '' when the field is empty.
     *
     * @param WP_Term $term Term.
     * @param int     $page Archive page number (1 = first page).
     *
     * @return string
     */
    private static function term_description($term, $page) {
        $text = self::strip_quotes(self::plain_text((string) $term->description));
        if ($text === '') {
            return '';
        }

        $suffix = self::page_suffix($page);

        $description = self::shorten_to_sentence($text, self::DESCRIPTION_LENGTH - mb_strlen($suffix)) . $suffix;

        return trim((string) apply_filters('simple_seo_meta_term_description', $description, $term, $page));
    }

    /**
     * Shortens text to $limit characters, ending at the last whole
     * sentence (". ", "! ", "? ", "… ") that fits; when no sentence fits,
     * falls back to shorten() (cut at a word, "…").
     *
     * @param string $text  Plain text.
     * @param int    $limit Maximum length.
     *
     * @return string
     */
    private static function shorten_to_sentence($text, $limit) {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        // Up to $limit + 1 characters: the space after a sentence that ends exactly at $limit.
        if (preg_match('/^(.*[.!?…])\s/us', mb_substr($text, 0, $limit + 1), $matches)) {
            return $matches[1];
        }

        return self::shorten($text, $limit);
    }

    /**
     * Meta description of a post: the text this plugin prints in
     * <meta name="description"> (and og:description / twitter:description).
     *
     * Public for other plugins: AEG for WordPress puts the same text into
     * the Schema.org description, so the two match byte for byte (AEG
     * TECH-017). Returns '' while the plugin is paused by another SEO
     * plugin (it then prints nothing).
     *
     * @param WP_Post|int $post Post or post ID.
     *
     * @return string
     */
    public static function get_description($post) {
        $post = get_post($post);
        if (!$post instanceof WP_Post || self::conflicting_seo_plugin() !== '') {
            return '';
        }

        return self::build_description($post);
    }

    /**
     * Meta description: the Description field (line breaks turned into
     * spaces); when empty, the manual excerpt, the AEG lead section
     * (data-ai-block="lead") or the first paragraphs of the text — up to
     * 160 characters, cut at a word, quotation marks removed.
     *
     * @param WP_Post $post Post.
     *
     * @return string
     */
    private function description($post) {
        return self::build_description($post);
    }

    /**
     * Description chain shared by the tags and get_description().
     *
     * @param WP_Post $post Post.
     *
     * @return string
     */
    private static function build_description($post) {
        $manual = trim((string) preg_replace('/\s+/u', ' ', (string) get_post_meta($post->ID, self::META_DESCRIPTION, true)));

        if ($manual !== '') {
            $description = $manual;
        } else {
            if (has_excerpt($post)) {
                $text = self::plain_text($post->post_excerpt);
            } else {
                $text = self::ai_lead_text($post->post_content);
                if ($text === '') {
                    $text = self::lead_text($post->post_content, self::DESCRIPTION_LENGTH);
                }
            }
            $description = self::strip_quotes(self::shorten($text, self::DESCRIPTION_LENGTH));
        }

        return trim((string) apply_filters('simple_seo_meta_description', $description, $post, $manual !== ''));
    }

    /**
     * Text of the AEG lead section — the first element with
     * data-ai-block="lead" (the editor's summary for AEG for WordPress);
     * headings inside it are dropped. '' when the text has no such section.
     *
     * @param string $content Raw post content.
     *
     * @return string
     */
    private static function ai_lead_text($content) {
        if (!preg_match(
            '/<([a-z][a-z0-9]*)\b[^>]*\bdata-ai-block\s*=\s*(["\'])lead\2[^>]*>(.*?)<\/\1\s*>/is',
            (string) $content,
            $matches
        )) {
            return '';
        }

        return self::plain_text((string) preg_replace('/<h([1-6])\b[^>]*>.*?<\/h\1\s*>/is', ' ', $matches[3]));
    }

    /**
     * Title for social previews: the Title field, otherwise the post
     * title — without the site name (that goes to og:site_name).
     *
     * @param WP_Post $post Post.
     *
     * @return string
     */
    private function social_title($post) {
        $custom = trim((string) get_post_meta($post->ID, self::META_TITLE, true));
        $title  = $custom !== '' ? $custom : self::plain_text($post->post_title);

        return (string) apply_filters('simple_seo_meta_social_title', $title, $post);
    }

    /**
     * Preview image: featured image → site logo (Customizer) when it is at
     * least 200×200 → site icon when it is → whichever of the two exists.
     *
     * Facebook and VK ignore images smaller than 200×200, so a small wide
     * logo yields to the (square) site icon; a small image is still
     * better than none.
     *
     * @param WP_Post $post Post.
     *
     * @return array|null { url, width, height, alt } or null.
     */
    private function image($post) {
        $image = self::attachment_image((int) get_post_thumbnail_id($post));

        if (!$image) {
            $image = self::site_image();
        }

        $image = apply_filters('simple_seo_meta_image', $image, $post);

        return is_array($image) && !empty($image['url']) ? $image : null;
    }

    /**
     * Fallback preview image of the site: logo (Customizer) when it is at
     * least 200×200 → site icon when it is → whichever of the two exists.
     *
     * @return array|null { url, width, height, alt } or null.
     */
    private static function site_image() {
        $logo = self::attachment_image((int) get_theme_mod('custom_logo'));
        $icon = self::attachment_image((int) get_option('site_icon'));

        if ($logo && self::is_large_enough($logo)) {
            return $logo;
        }
        if ($icon && self::is_large_enough($icon)) {
            return $icon;
        }

        return $logo ? $logo : $icon;
    }

    /**
     * Whether an image meets the 200×200 minimum of Facebook / VK.
     *
     * @param array $image { url, width, height, alt }.
     *
     * @return bool
     */
    private static function is_large_enough($image) {
        return (int) $image['width'] >= self::MIN_IMAGE_SIZE && (int) $image['height'] >= self::MIN_IMAGE_SIZE;
    }

    /**
     * Twitter card type for an image: summary_large_image for a landscape
     * image of at least 300×157 (the large card minimum) or of unknown
     * size, summary otherwise (square icons, small logos).
     *
     * @param array $image { url, width, height, alt }.
     *
     * @return string
     */
    private static function twitter_card($image) {
        $width  = isset($image['width']) ? (int) $image['width'] : 0;
        $height = isset($image['height']) ? (int) $image['height'] : 0;

        if ($width === 0 || $height === 0) {
            return 'summary_large_image';
        }

        return ($width >= 300 && $height >= 157 && $width > $height) ? 'summary_large_image' : 'summary';
    }

    /**
     * Full-size attachment image with its size and alt text.
     *
     * @param int $attachment_id Attachment ID (0 = none).
     *
     * @return array|null
     */
    private static function attachment_image($attachment_id) {
        if ($attachment_id <= 0) {
            return null;
        }

        $src = wp_get_attachment_image_src($attachment_id, 'full');
        if (!$src || empty($src[0])) {
            return null;
        }

        return array(
            'url'    => (string) $src[0],
            'width'  => (int) $src[1],
            'height' => (int) $src[2],
            'alt'    => trim((string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true)),
        );
    }

    /**
     * Readable start of the content for the automatic description.
     *
     * Text of the first paragraphs (<p>) only: headings, forms, buttons,
     * field labels, captions and scripts are dropped, as are paragraphs
     * without letters or digits ("***"). Paragraphs are collected until
     * $limit characters. Content without <p> (classic editor) goes through
     * wpautop() first; with still no paragraphs, the whole cleaned text
     * is used.
     *
     * @param string $content Raw post content.
     * @param int    $limit   Characters to collect.
     *
     * @return string
     */
    private static function lead_text($content, $limit) {
        $html = strip_shortcodes((string) $content);
        $html = (string) preg_replace(
            '#<(script|style|noscript|form|button|label|select|textarea|figcaption|h[1-6])\b[^>]*>.*?</\1\s*>#is',
            ' ',
            $html
        );

        if (!preg_match('#<p[\s>]#i', $html) && function_exists('wpautop')) {
            $html = wpautop($html);
        }

        $parts  = array();
        $length = 0;

        if (preg_match_all('#<p\b[^>]*>(.*?)</p\s*>#is', $html, $matches)) {
            foreach ($matches[1] as $paragraph) {
                $text = self::plain_text($paragraph);
                if ($text === '' || !preg_match('/[\p{L}\p{N}]/u', $text)) {
                    continue;
                }
                $parts[] = $text;
                $length += mb_strlen($text) + 1;
                if ($length >= $limit) {
                    break;
                }
            }
        }

        return $parts ? implode(' ', $parts) : self::plain_text($html);
    }

    /**
     * Plain text: no shortcodes, tags or entities; single spaces.
     *
     * @param string $text Raw text or HTML.
     *
     * @return string
     */
    private static function plain_text($text) {
        $text = strip_shortcodes((string) $text);
        $text = wp_strip_all_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }

    /**
     * Shortens text to $limit characters at a word boundary, adding "…".
     *
     * @param string $text  Plain text.
     * @param int    $limit Maximum length.
     *
     * @return string
     */
    private static function shorten($text, $limit) {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut   = mb_substr($text, 0, $limit - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > (int) ($limit * 0.6)) {
            $cut = mb_substr($cut, 0, $space);
        }

        // /u: multibyte-safe (rtrim() with "–—" would cut UTF-8 bytes of Cyrillic letters).
        return (string) preg_replace('/[\s,.;:\-–—]+$/u', '', $cut) . '…';
    }

    /**
     * Removes quotation marks from automatically built text: some
     * checking services stop at a quote and report the tag missing.
     * A description typed by the editor is kept as is.
     *
     * @param string $text Text.
     *
     * @return string
     */
    private static function strip_quotes($text) {
        $text = str_replace(array('«', '»', '„', '“', '”', '"'), '', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}

add_action(
    'plugins_loaded',
    static function () {
        new Simple_SEO_Meta();
    }
);

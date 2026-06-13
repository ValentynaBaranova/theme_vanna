<?php
/**
 * Output background image style
 *
 * @param array|string $img Image array or url
 * @param string $size Image size to retrieve
 * @param bool $echo Whether to output the style tag or return it.
 *
 * @return string|void String when retrieving.
 */
function bg($img = '', $size = '', $echo = true)
{
    if (empty($img)) {
        return false;
    }

    if (is_array($img)) {
        $url = $size && !empty($img['sizes'][$size]) ? $img['sizes'][$size] : $img['url'];
    } else {
        $url = $img;
    }

    $string = 'style="background-image: url(' . $url . ')"';

    if ($echo) {
        echo $string;
    } else {
        return $string;
    }
}

/**
 * Format phone number, trim all unnecessary characters
 *
 * @param string $string Phone number
 *
 * @return string Formatted phone number
 */
function sanitize_number($string)
{
    return preg_replace('/[^+\d]+/', '', $string);
}

/**
 * Convert file url to path
 *
 * @param string $url Link to file
 *
 * @return bool|mixed|string
 */
function convert_url_to_path($url)
{
    if (!$url) {
        return false;
    }

    $url = str_replace(['https://', 'http://'], '', $url);
    $home_url = str_replace(['https://', 'http://'], '', site_url());
    $file_part = ABSPATH . str_replace($home_url, '', $url);
    $file_part = str_replace('//', '/', $file_part);

    if (file_exists($file_part)) {
        return $file_part;
    }

    return false;
}

/**
 * Return/Output SVG as html
 *
 * @param array|string $img Image link or array
 * @param string $class Additional class attribute for img tag
 * @param string $size Image size if $img is array
 *
 * @return void
 */
function display_svg($img, $class = '', $size = 'medium')
{
    echo return_svg($img, $class, $size);
}

function return_svg($img, $class = '', $size = 'medium')
{
    if (!$img) {
        return '';
    }

    $file_url = is_array($img) ? $img['url'] : $img;

    $file_info = pathinfo($file_url);
    if ($file_info['extension'] == 'svg') {
        $file_path = convert_url_to_path($file_url);

        if (!$file_path) {
            return '';
        }

        $arrContextOptions = [
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false,
            ],
        ];
        $image = file_get_contents($file_path, false, stream_context_create($arrContextOptions));
        if ($class) {
            $image = str_replace('<svg ', '<svg class="' . esc_attr($class) . '" ', $image);
        }
        $image = preg_replace('/^.?(<svg.+<\/svg>).?$/is', '$1', $image);
    } elseif (is_array($img)) {
        $image = wp_get_attachment_image($img['id'], $size, false, ['class' => $class]);
    } else {
        $image = sprintf(
            '<img class="%1$s" src="%2$s" alt="%3$s"/>',
            esc_attr($class),
            esc_url($img),
            esc_attr($file_info['filename'])
        );
    };

    return $image;
}

/**
 * Output HTML markup of template with passed args
 *
 * @param string $file File name without extension (.php)
 * @param array $args Array with args ($key=>$value)
 * @param string $default_folder Requested file folder
 */
function show_template($file, $args = null, $default_folder = 'parts')
{
    echo return_template($file, $args, $default_folder);
}

/**
 * Return HTML markup of template with passed args
 *
 * @param string $file File name without extension (.php)
 * @param array $args Array with args ($key=>$value)
 * @param string $default_folder Requested file folder
 *
 * @return string template HTML
 */

 function vk_get_found_products_text( $total ) {
    $total = (int) $total;
    if ( $total <= 0 ) {
        return __( 'Товари не знайдено', 'ad-wp' );
    }
    return sprintf(
        _n(
            'Знайдено %s видотип',
            'Знайдено %s видотипи',
            $total,
            'ad-wp'
        ),
        number_format_i18n( $total )
    );
}

function vk_get_flrt_total_for_current_page() {
    if ( isset( $GLOBALS['wp_query']->found_posts ) ) {
        return (int) $GLOBALS['wp_query']->found_posts;
    }
    return 0;
}

function return_template($file, $args = null, $default_folder = 'parts')
{
    $file = $default_folder . '/' . $file . '.php';
    if ($args) {
        extract($args);
    }
    if (locate_template($file)) {
        ob_start();
        include(locate_template($file)); //Theme Check free. Child themes support.
        $template_content = ob_get_clean();

        return $template_content;
    }

    return '';
}

function get_file_extension($url) {
    $path = parse_url($url, PHP_URL_PATH);
    return strtolower(pathinfo($path, PATHINFO_EXTENSION));
}
<?php
/**
 * Custom styles in TinyMCE
 */
add_filter(
    'mce_buttons_2',
    function ($buttons) {
        array_unshift($buttons, 'styleselect');
        return $buttons;
    }
);

add_filter(
    'tiny_mce_before_init',
    function ($init_array) {
        // Define the style_formats array
        $headings = [
            'title' => __('Headings', 'ad-wp'),
            'items' => [
                [
                    'title' => 'Heading 1',
                    'classes' => 'h1',
                    'selector' => 'h1,h2,h3,h4,h5,h6,p,li',
                    'wrapper' => false,
                ],
                [
                    'title' => 'Heading 2',
                    'classes' => 'h2',
                    'selector' => 'h1,h2,h3,h4,h5,h6,p,li',
                    'wrapper' => false,
                ],
                [
                    'title' => 'Heading 3',
                    'classes' => 'h3',
                    'selector' => 'h1,h2,h3,h4,h5,h6,p,li',
                    'wrapper' => false,
                ],
                [
                    'title' => 'Heading 4',
                    'classes' => 'h4',
                    'selector' => 'h1,h2,h3,h4,h5,h6,p,li',
                    'wrapper' => false,
                ],
                [
                    'title' => 'Heading 5',
                    'classes' => 'h5',
                    'selector' => 'h1,h2,h3,h4,h5,h6,p,li',
                    'wrapper' => false,
                ],
                [
                    'title' => 'Heading 6',
                    'classes' => 'h6',
                    'selector' => 'h1,h2,h3,h4,h5,h6,p,li',
                    'wrapper' => false,
                ],
            ]
        ];

        $text = [
            'title' => __('Text', 'ad-wp'),
            'items' => [
                [
                    'title' => 'Larger text',
                    'classes' => 'larger-text',
                    'selector' => 'p,li,span,strong',
                    'wrapper' => false,
                ]
            ]
        ];

        $style_formats = [$headings, $text];

        $init_array['style_formats'] = json_encode($style_formats);
        return $init_array;
    }
);

add_editor_style();


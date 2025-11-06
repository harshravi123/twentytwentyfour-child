<?php
function twentytwentyfour_child_render_custom_section( $attributes, $content ) {
    $align_class = isset( $attributes['align'] ) ? 'align' . $attributes['align'] : '';
    return sprintf(
        '<section class="custom-section %s"><div class="custom-section-inner">%s</div></section>',
        esc_attr( $align_class ),
        $content
    );
}

register_block_type( __DIR__, array(
    'render_callback' => 'twentytwentyfour_child_render_custom_section',
) );

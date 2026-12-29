<?php
defined( 'ABSPATH' ) || exit;

/**
 * Links a project to its main service pages. Service and location pages never link back.
 */
class LXPS_Links {

    const SHORTCODE = 'lifex_project_services';

    public function __construct() {
        add_shortcode( self::SHORTCODE, fn(): string => $this->html( (int) get_the_ID() ) );
        // After WordPress has added paragraphs and run shortcodes.
        add_filter( 'the_content', [ $this, 'append' ], 20 );
    }

    public function append( $content ) {
        $post = get_post();
        if (
            LXPS_Config::get( 'links_auto' ) !== '1'
            || ! $post
            || ! is_singular( LXPS_Config::POST_TYPE )
            || $post->ID !== get_queried_object_id()
            || doing_action( 'wp_head' )
            || doing_filter( 'get_the_excerpt' )
            || post_password_required( $post )
            || has_shortcode( $post->post_content, self::SHORTCODE )
        ) {
            return $content;
        }
        return $content . $this->html( $post->ID );
    }

    private function html( int $post_id ): string {
        if ( get_post_type( $post_id ) !== LXPS_Config::POST_TYPE ) {
            return '';
        }
        $links = array_map(
            fn( int $id ): string => sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $id ) ), esc_html( LXPS_Config::service_name( $id ) ) ),
            LXPS_Config::project_services( $post_id )
        );
        if ( ! $links ) {
            return '';
        }
        $label = LXPS_Config::get( 'links_label' );
        return '<p class="lxps-services">'
            . ( $label === '' ? '' : '<strong>' . esc_html( $label ) . '</strong> ' )
            . implode( ', ', $links ) . '</p>';
    }
}

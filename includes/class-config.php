<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reads the saved settings and answers "which service does this belong to?".
 */
class LXPS_Config {

    const OPTION    = 'lxps_settings';
    const POST_TYPE = 'project';

    const DEFAULTS = [
        'taxonomy'          => 'project_category',
        // Term ID => service page ID. 0 means "not a service"; a missing term has not been decided yet.
        'map'               => [],
        // Main service page IDs that no project category maps to.
        'other_services'    => [],
        // Service page ID => parent of its location pages. 0 means none; missing means the service page itself.
        'location_parents'  => [],
        'name_field'        => '',
        'description_field' => '',
        'area_field'        => 'location_state_abbreviation',
        'area_state_field'  => '',
        'city_field'        => 'project_city',
        'state_field'       => 'project_state',
        'zip_field'         => 'project_zip',
        'links_auto'        => '1',
        'links_label'       => 'Related services:',
        'hide_authors'      => '1',
    ];

    public static function all(): array {
        $saved = get_option( self::OPTION, [] );
        return array_merge( self::DEFAULTS, is_array( $saved ) ? $saved : [] );
    }

    public static function get( string $key ) {
        return self::all()[ $key ];
    }

    /** A saved field's text for a post, or '' when no field is chosen or it is empty. */
    public static function field( string $setting, int $post_id ): string {
        $key   = self::get( $setting );
        $value = $key === '' ? '' : get_post_meta( $post_id, $key, true );
        return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : '';
    }

    /** The place a location page serves, such as "Greer, SC", or '' when it has none. */
    public static function area( int $page_id ): string {
        $area  = self::field( 'area_field', $page_id );
        $state = self::field( 'area_state_field', $page_id );
        return $area === '' || $state === '' ? $area : "$area, $state";
    }

    /** Plain text from a title or other HTML. */
    public static function text( string $html ): string {
        return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    }

    public static function service_name( int $page_id ): string {
        return self::field( 'name_field', $page_id ) ?: self::text( get_the_title( $page_id ) );
    }

    /** Published main service page IDs, with and without a project category. */
    public static function services(): array {
        $ids = array_unique( array_filter( array_map( 'intval', array_merge( self::get( 'map' ), self::get( 'other_services' ) ) ) ) );
        return array_values( array_filter( $ids, fn( int $id ): bool => get_post_status( $id ) === 'publish' ) );
    }

    /** The page whose children are this service's location pages, or 0. */
    public static function location_parent( int $service_id ): int {
        return (int) ( self::get( 'location_parents' )[ $service_id ] ?? $service_id );
    }

    public static function is_location_page( WP_Post $page ): bool {
        if ( ! $page->post_parent || in_array( $page->ID, self::services(), true ) ) {
            return false;
        }
        return in_array( $page->post_parent, array_map( [ self::class, 'location_parent' ], self::services() ), true );
    }

    /** Main service page IDs for a project, from all of its categories. */
    public static function project_services( int $project_id ): array {
        $taxonomy = self::get( 'taxonomy' );
        if ( ! is_object_in_taxonomy( self::POST_TYPE, $taxonomy ) ) {
            return [];
        }
        $terms = get_the_terms( $project_id, $taxonomy );
        if ( ! is_array( $terms ) ) {
            return [];
        }
        $map = self::get( 'map' );
        $ids = array_map( fn( WP_Term $term ): int => (int) ( $map[ $term->term_id ] ?? 0 ), $terms );
        return array_values( array_intersect( self::services(), $ids ) );
    }

    /** City names and county names need different schema. */
    public static function is_county( string $place ): bool {
        return (bool) preg_match( '/\bcounty\b/i', $place );
    }

    /** Why a taxonomy can't be used, or '' if it can. */
    public static function taxonomy_error( string $taxonomy ): string {
        if ( ! post_type_exists( self::POST_TYPE ) ) {
            return 'The "project" post type was not found. Is LifeX Project Gallery active?';
        }
        if ( ! taxonomy_exists( $taxonomy ) ) {
            return sprintf( 'The taxonomy "%s" does not exist on this site.', $taxonomy );
        }
        if ( ! is_object_in_taxonomy( self::POST_TYPE, $taxonomy ) ) {
            return sprintf( 'The taxonomy "%s" is not attached to projects.', $taxonomy );
        }
        $used = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => true, 'fields' => 'ids', 'number' => 1 ] );
        if ( ! is_array( $used ) || ! $used ) {
            return sprintf( 'The taxonomy "%s" has no categories in use.', $taxonomy );
        }
        return '';
    }
}

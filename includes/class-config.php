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

    // As they appear at the end of a page address.
    const STATES = [
        'alabama' => 'AL', 'alaska' => 'AK', 'arizona' => 'AZ', 'arkansas' => 'AR', 'california' => 'CA',
        'colorado' => 'CO', 'connecticut' => 'CT', 'delaware' => 'DE', 'district-of-columbia' => 'DC', 'florida' => 'FL',
        'georgia' => 'GA', 'hawaii' => 'HI', 'idaho' => 'ID', 'illinois' => 'IL', 'indiana' => 'IN',
        'iowa' => 'IA', 'kansas' => 'KS', 'kentucky' => 'KY', 'louisiana' => 'LA', 'maine' => 'ME',
        'maryland' => 'MD', 'massachusetts' => 'MA', 'michigan' => 'MI', 'minnesota' => 'MN', 'mississippi' => 'MS',
        'missouri' => 'MO', 'montana' => 'MT', 'nebraska' => 'NE', 'nevada' => 'NV', 'new-hampshire' => 'NH',
        'new-jersey' => 'NJ', 'new-mexico' => 'NM', 'new-york' => 'NY', 'north-carolina' => 'NC', 'north-dakota' => 'ND',
        'ohio' => 'OH', 'oklahoma' => 'OK', 'oregon' => 'OR', 'pennsylvania' => 'PA', 'rhode-island' => 'RI',
        'south-carolina' => 'SC', 'south-dakota' => 'SD', 'tennessee' => 'TN', 'texas' => 'TX', 'utah' => 'UT',
        'vermont' => 'VT', 'virginia' => 'VA', 'washington' => 'WA', 'west-virginia' => 'WV', 'wisconsin' => 'WI',
        'wyoming' => 'WY',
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
        if ( $area === '' ) {
            return self::area_from_page( $page_id );
        }
        // Either field may already hold the whole "Carroll County, IN".
        $end = strrchr( $area, ',' );
        if ( $state === '' || ( $end && sanitize_title( $end ) === sanitize_title( $state ) ) ) {
            return $area;
        }
        return self::state_has_place( $area, $state ) ? $state : "$area, $state";
    }

    /** Whether the state field starts with the place and goes on. "New York" in both fields does not. */
    private static function state_has_place( string $area, string $state ): bool {
        return str_starts_with( sanitize_title( $state ), sanitize_title( $area ) . '-' );
    }

    /** Whether the state field holds something that is neither a state nor the place with its state. */
    public static function has_odd_state( int $page_id ): bool {
        $area  = self::field( 'area_field', $page_id );
        $state = self::field( 'area_state_field', $page_id );
        return $area !== '' && $state !== '' && self::state_code( $state ) === '' && ! self::state_has_place( $area, $state );
    }

    /** "IN" for "Indiana", "indiana" or "in", or '' when it is not a US state. */
    private static function state_code( string $state ): string {
        $slug = sanitize_title( $state );
        $code = strtoupper( $slug );
        return self::STATES[ $slug ] ?? ( in_array( $code, self::STATES, true ) ? $code : '' );
    }

    /**
     * The area of a location page without the field: the place that ends its title ("Decks – Greer" or
     * "Decks in Greer, SC"), with the state that ends its address ("/decks/greer-sc"). A title can also be
     * only the place and state ("Greer, SC"). '' unless the title and address name the same place.
     */
    public static function area_from_page( int $page_id ): string {
        $page = get_post( $page_id );
        if ( ! $page || ! self::is_location_page( $page ) ) {
            return '';
        }
        [ $address, $state ] = self::split_address( $page->post_name );
        if ( $state === '' ) {
            return '';
        }
        $title = (string) preg_replace( '/\s+/u', ' ', self::text( $page->post_title ) ); // Also non-breaking spaces.
        $parts = preg_split( '/\s+[–—-]\s+/u', $title ) ?: [ $title ];
        $end   = trim( end( $parts ) );

        if ( count( $parts ) > 1 ) {
            $place = self::matching_place( $end, $address, $state );
            if ( $place !== '' ) {
                return "$place, $state";
            }
        }
        // From the first "in" on, so "Decks in Lake in the Hills" is not cut down to "the Hills".
        $words = preg_split( '/\s+in\s+/iu', $end ) ?: [];
        while ( count( $words ) > 1 ) {
            array_shift( $words );
            $place = self::matching_place( implode( ' in ', $words ), $address, $state );
            if ( $place !== '' ) {
                return "$place, $state";
            }
        }
        // Nothing marks a place here, so the title must name the state and match the whole address.
        if ( count( $parts ) === 1 && str_contains( $title, ',' ) ) {
            $place = self::matching_place( $title, $address, $state );
            if ( $place !== '' && str_replace( '-', '', sanitize_title( $place ) ) === str_replace( '-', '', $address ) ) {
                return "$place, $state";
            }
        }
        return '';
    }

    /** The place in "Greer", "Greer, SC", "Greer, South Carolina" or "Greer SC", or '' when the address names another. */
    private static function matching_place( string $place, string $address, string $state ): string {
        if ( preg_match( '/^(.+?)(?:\s*,\s*([^,]+)|\s+([A-Z]{2}))$/u', $place, $match ) ) {
            if ( self::state_code( $match[3] ?? $match[2] ) !== $state ) {
                return '';
            }
            $place = $match[1];
        }
        $slug = sanitize_title( $place );
        return $slug !== '' && self::ends_with_place( $address, $slug ) ? $place : '';
    }

    /** Whether whole words at the end of the address spell the place. Spacing may differ: "LaPorte" and "la-porte". */
    private static function ends_with_place( string $address, string $place ): bool {
        $place = str_replace( '-', '', $place );
        $end   = '';
        foreach ( array_reverse( explode( '-', $address ) ) as $word ) {
            $end = $word . $end;
            if ( $end === $place ) {
                return true;
            }
        }
        return false;
    }

    /** Splits "charleston-west-virginia" into "charleston" and "WV". Both are '' when it does not end with a state. */
    private static function split_address( string $address ): array {
        $words = explode( '-', $address );
        // Longest first, so West Virginia is not taken for Virginia.
        for ( $length = min( 3, count( $words ) - 1 ); $length > 0; $length-- ) {
            $state = self::state_code( implode( '-', array_slice( $words, -$length ) ) );
            if ( $state !== '' ) {
                return [ implode( '-', array_slice( $words, 0, -$length ) ), $state ];
            }
        }
        return [ '', '' ];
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
        // Form confirmations and the like can sit under a service page too.
        if ( in_array( 'noindex', (array) get_post_meta( $page->ID, 'rank_math_robots', true ), true ) ) {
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

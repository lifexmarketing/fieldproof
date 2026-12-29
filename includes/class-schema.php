<?php
defined( 'ABSPATH' ) || exit;

/**
 * Adds Service and CreativeWork items to Rank Math's schema as the page is displayed.
 * Nothing saved in Rank Math is changed, so deactivating the plugin brings its own items back.
 */
class LXPS_Schema {

    public function __construct() {
        // Last, so items from Rank Math and any other plugin are already there to be replaced.
        add_filter( 'rank_math/json_ld', [ $this, 'filter_graph' ], PHP_INT_MAX );
        add_filter( 'rank_math/schema/add_global_entities', [ $this, 'keep_business' ], PHP_INT_MAX );
    }

    /** Rank Math leaves the business out of pages that have no schema of their own. */
    public function keep_business( $add ) {
        return $this->page_role() === '' ? $add : true;
    }

    public function filter_graph( $data ) {
        // The preview in Rank Math's schema editor must keep showing the template being edited.
        if ( ! is_array( $data ) || doing_action( 'rank_math/json_ld/preview' ) ) {
            return $data;
        }

        $role = $this->page_role();
        if ( $role === '' ) {
            return $data;
        }

        $post     = get_queried_object();
        $type     = $role === 'project' ? 'CreativeWork' : 'Service';
        $provider = $this->business_ref( $data );
        $existing = [];

        foreach ( $data as $key => $item ) {
            if ( ! is_array( $item ) || (array) ( $item['@type'] ?? '' ) !== [ $type ] ) {
                continue;
            }
            // Rank Math's own items have keys like "schema-123".
            if ( ! $existing && str_starts_with( (string) $key, 'schema-' ) ) {
                $existing = $item;
            }
            unset( $data[ $key ] );
        }

        if ( $role === 'project' ) {
            $services            = LXPS_Config::project_services( $post->ID );
            $data['lxpsProject'] = $this->project( $post, $services, $provider );
            foreach ( $services as $id ) {
                $data[ 'lxpsService' . $id ] = $this->service_summary( $id, $provider );
            }
            return $data;
        }

        // Keep anything extra that was typed into Rank Math for this page, such as serviceType.
        $data['lxpsService'] = array_merge( $existing, $this->service( $post, $role, $provider ) );
        return $data;
    }

    /** What the current page is to this plugin: 'project', 'service', 'location' or ''. */
    private function page_role(): string {
        $post = is_singular() ? get_queried_object() : null;
        if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
            return '';
        }
        if ( $post->post_type === LXPS_Config::POST_TYPE ) {
            return 'project';
        }
        if ( in_array( $post->ID, LXPS_Config::services(), true ) ) {
            return 'service';
        }
        return LXPS_Config::is_location_page( $post ) ? 'location' : '';
    }

    /** Reference to the business Rank Math printed, or [] if it printed none. */
    private function business_ref( array $data ): array {
        $business = $data['publisher'] ?? [];
        if ( empty( $business['@id'] ) || in_array( 'Person', (array) ( $business['@type'] ?? [] ), true ) ) {
            return [];
        }
        return [ '@id' => $business['@id'] ];
    }

    private function service( WP_Post $post, string $role, array $provider ): array {
        $image = get_the_post_thumbnail_url( $post, 'full' );
        $item  = $this->service_summary( $post->ID, $provider ) + [
            'description'      => $this->service_description( $post->ID ),
            'image'            => $image ? [ '@type' => 'ImageObject', 'url' => $image ] : '',
            'mainEntityOfPage' => [ '@id' => get_permalink( $post ) . '#webpage' ],
        ];

        $area = $role === 'location' ? LXPS_Config::field( 'area_field', $post->ID ) : '';
        if ( $area !== '' ) {
            $item['areaServed'] = [
                '@type' => LXPS_Config::is_county( $area ) ? 'AdministrativeArea' : 'City',
                'name'  => $area,
            ];
        }
        return array_filter( $item );
    }

    /** The part of a service that is repeated on its projects, so their links resolve on the same page. */
    private function service_summary( int $post_id, array $provider ): array {
        $url = get_permalink( $post_id );
        return array_filter( [
            '@type'    => 'Service',
            '@id'      => $url . '#service',
            'name'     => LXPS_Config::service_name( $post_id ),
            'url'      => $url,
            'provider' => $provider,
        ] );
    }

    private function service_description( int $post_id ): string {
        $text = LXPS_Config::field( 'description_field', $post_id );
        if ( $text === '' && class_exists( '\RankMath\Paper\Paper' ) ) {
            $text = (string) \RankMath\Paper\Paper::get()->get_description();
        }
        return LXPS_Config::text( $text );
    }

    private function project( WP_Post $post, array $services, array $provider ): array {
        $url   = get_permalink( $post );
        $terms = get_the_terms( $post, LXPS_Config::get( 'taxonomy' ) );

        return array_filter( [
            '@type'            => 'CreativeWork',
            '@id'              => $url . '#project',
            'name'             => LXPS_Config::text( get_the_title( $post ) ),
            'description'      => LXPS_Config::text( (string) \RankMath\Helper::replace_vars( '%excerpt%', $post ) ),
            'url'              => $url,
            'image'            => $this->project_image( $post ),
            'datePublished'    => get_the_date( 'Y-m-d', $post ),
            'genre'            => is_array( $terms ) && $terms ? LXPS_Config::text( $terms[0]->name ) : '',
            'locationCreated'  => $this->project_location( $post->ID ),
            'about'            => array_map( fn( int $id ): array => [ '@id' => get_permalink( $id ) . '#service' ], $services ),
            'provider'         => $provider,
            'mainEntityOfPage' => [ '@id' => $url . '#webpage' ],
        ] );
    }

    /** The featured image, or the first gallery image when there is none. */
    private function project_image( WP_Post $post ): string {
        $gallery = get_post_meta( $post->ID, 'additional_images', true );
        $id      = (int) get_post_thumbnail_id( $post ) ?: ( is_array( $gallery ) ? (int) reset( $gallery ) : 0 );
        return $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
    }

    /** City (or county), state and ZIP only. A street address or coordinates must never be added: these are people's homes. */
    private function project_location( int $post_id ): array {
        $city  = LXPS_Config::field( 'city_field', $post_id );
        $state = LXPS_Config::field( 'state_field', $post_id );
        if ( $city === '' ) {
            return [];
        }
        // A postal address has no place for a county, so a county is only the name of the area.
        $county = LXPS_Config::is_county( $city );
        return [
            '@type'   => $county ? 'AdministrativeArea' : 'Place',
            'name'    => $state === '' ? $city : "$city, $state",
            'address' => array_filter( [
                '@type'           => 'PostalAddress',
                'addressLocality' => $county ? '' : $city,
                'addressRegion'   => $state,
                'postalCode'      => LXPS_Config::field( 'zip_field', $post_id ),
            ] ),
        ];
    }
}

<?php
defined( 'ABSPATH' ) || exit;

/**
 * Takes WordPress users out of Rank Math's schema on every page, and names the business as the author instead.
 * Display only, like the rest of the plugin: nothing saved in Rank Math or on a user changes.
 */
class LXPS_Authors {

    public function __construct() {
        // Last, so people added by Rank Math and any other plugin are already there.
        add_filter( 'rank_math/json_ld', [ $this, 'filter_graph' ], PHP_INT_MAX );
    }

    public function filter_graph( $data ) {
        if (
            ! is_array( $data )
            || LXPS_Config::get( 'hide_authors' ) !== '1'
            || doing_action( 'rank_math/json_ld/preview' )
            // On a site set up as a person, that person is the business.
            || \RankMath\Helper::get_settings( 'titles.knowledgegraph_type' ) !== 'company'
        ) {
            return $data;
        }

        $removed = [];
        foreach ( $data as $key => $item ) {
            if ( $this->has_type( $item, 'Person' ) ) {
                $removed[] = $item['@id'] ?? '';
                unset( $data[ $key ] );
            }
        }
        return $this->replace_people( $data, array_filter( $removed ), $this->business( $data ) );
    }

    private function replace_people( array $item, array $removed, array $business ): array {
        foreach ( $item as $key => $value ) {
            if ( ! is_array( $value ) ) {
                continue;
            }
            $points_to_removed = in_array( $value['@id'] ?? '', $removed, true );
            // Someone named as a review's author is a customer. The business must never appear to review itself.
            $customer = $key === 'author' && $this->has_type( $item, 'Review' ) && ! $points_to_removed;
            if ( $customer ) {
                continue;
            }
            $item[ $key ] = $points_to_removed || $this->has_type( $value, 'Person' )
                ? $business
                : $this->replace_people( $value, $removed, $business );
        }
        return $item;
    }

    private function has_type( $item, string $type ): bool {
        return is_array( $item ) && in_array( $type, (array) ( $item['@type'] ?? [] ), true );
    }

    /** Points to the business on the page, or describes it briefly where Rank Math left it out. */
    private function business( array $data ): array {
        $publisher = $data['publisher'] ?? [];
        if ( ! empty( $publisher['@id'] ) ) {
            return array_filter( [ '@id' => $publisher['@id'], 'name' => $publisher['name'] ?? '' ] );
        }
        return [
            '@type' => 'Organization',
            '@id'   => home_url( '/#organization' ),
            'name'  => \RankMath\Helper::get_settings( 'titles.knowledgegraph_name' ) ?: get_bloginfo( 'name' ),
        ];
    }
}

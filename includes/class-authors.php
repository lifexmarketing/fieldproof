<?php
defined( 'ABSPATH' ) || exit;

/**
 * Takes WordPress users out of the schema on every page, and names the business as the author instead.
 * Covers Rank Math, and the author data that PowerPack, Beaver Builder and its theme print inside the page.
 * Display only, like the rest of the plugin: nothing saved in Rank Math or on a user changes.
 */
class LXPS_Authors {

    /** Whether Rank Math described this entry itself, and not only the page around it. */
    private bool $entry_described = false;

    public function __construct() {
        // Last, so people added by Rank Math and any other plugin are already there.
        add_filter( 'rank_math/json_ld', [ $this, 'filter_graph' ], PHP_INT_MAX );
        // The cards in PowerPack's Content Grid and Beaver Builder's Posts module.
        add_filter( 'pp_post_schema_meta_author', [ $this, 'card_author' ], PHP_INT_MAX );
        add_filter( 'fl_schema_meta_author', [ $this, 'card_author' ], PHP_INT_MAX );
        add_filter( 'fl_theme_disable_schema', [ $this, 'disable_theme_schema' ], PHP_INT_MAX );
    }

    private function enabled(): bool {
        return LXPS_Config::get( 'hide_authors' ) === '1'
            && class_exists( '\RankMath\Helper' )
            // On a site set up as a person, that person is the business.
            && \RankMath\Helper::get_settings( 'titles.knowledgegraph_type' ) === 'company';
    }

    public function card_author( $html ) {
        if ( ! $this->enabled() ) {
            return $html;
        }
        return sprintf(
            '<div itemscope itemprop="author" itemtype="https://schema.org/Organization" itemid="%s"><meta itemprop="url" content="%s" /><meta itemprop="name" content="%s" /></div>',
            esc_url( $this->business_id() ),
            esc_url( home_url( '/' ) ),
            esc_attr( LXPS_Config::text( $this->business_name() ) )
        );
    }

    /**
     * The theme can't change only the author, but on a blog post it repeats what Rank Math already says.
     * It does the same on other post types, such as permit guides. Rank Math can be turned off for those,
     * so there the theme's schema goes only when Rank Math's, printed earlier in the head, covers the entry.
     */
    public function disable_theme_schema( $disabled ) {
        if ( $disabled || ! is_singular() || is_page() || ! $this->enabled() || ! \RankMath\Helper::is_module_active( 'rich-snippet' ) ) {
            return $disabled;
        }
        return is_singular( 'post' ) || $this->entry_described;
    }

    public function filter_graph( $data ) {
        if ( ! is_array( $data ) || doing_action( 'rank_math/json_ld/preview' ) || ! $this->enabled() ) {
            return $data;
        }

        $removed = [];
        foreach ( $data as $key => $item ) {
            if ( is_array( $item ) && ! empty( $item['mainEntityOfPage'] ) ) {
                $this->entry_described = true;
            }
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
            '@id'   => $this->business_id(),
            'name'  => $this->business_name(),
        ];
    }

    /** The ID Rank Math gives the business. */
    private function business_id(): string {
        return home_url( '/#organization' );
    }

    private function business_name(): string {
        return \RankMath\Helper::get_settings( 'titles.knowledgegraph_name' ) ?: get_bloginfo( 'name' );
    }
}

<?php
defined( 'ABSPATH' ) || exit;

class LXPS_Settings_Page {

    const SLUG   = 'lifex-project-schema';
    const FIELDS = [
        'name_field'        => [ 'Service name', 'Leave blank to use the page title.' ],
        'description_field' => [ 'Service description', 'Leave blank to use the Rank Math meta description.' ],
        'area_field'        => [ 'Area served (location pages)', 'The city, county or state, for example "Greer, SC" or "Carroll County". Where a page has none, the area comes from its title and address, such as "Decks – Greer" at /decks/greer-sc, "Decks in Greer, SC" at /decks/greer, or "Decks in Ohio" at /decks/ohio.' ],
        'area_state_field'  => [ 'Area served: state', 'Only if the state is in a field of its own. It is added after the city or county. Otherwise leave blank.' ],
        'city_field'        => [ 'Project city', 'A county, such as "Miami County", also works.' ],
        'state_field'       => [ 'Project state', '' ],
        'zip_field'         => [ 'Project ZIP code', 'Included where a project has one. Leave blank to leave ZIP codes out.' ],
    ];

    public function __construct() {
        add_action( 'admin_menu', function (): void {
            add_options_page( 'LifeX Project Schema', 'LifeX Project Schema', 'manage_options', self::SLUG, [ $this, 'render' ] );
        } );
        add_action( 'admin_init', function (): void {
            register_setting( self::SLUG, LXPS_Config::OPTION, [ 'type' => 'array', 'sanitize_callback' => [ $this, 'sanitize' ] ] );
        } );
        add_filter( 'plugin_action_links_' . plugin_basename( LXPS_FILE ), function ( array $links ): array {
            $url = admin_url( 'options-general.php?page=' . self::SLUG );
            return array_merge( [ '<a href="' . esc_url( $url ) . '">Settings</a>' ], $links );
        } );
    }

    // ── Saving ────────────────────────────────────────────────────────────────

    public function sanitize( $input ): array {
        $old   = LXPS_Config::all();
        $input = is_array( $input ) ? $input : [];
        $new   = [ 'taxonomy' => sanitize_key( $input['taxonomy'] ?? $old['taxonomy'] ) ];

        foreach ( array_keys( self::FIELDS ) as $key ) {
            // Not sanitize_key(): ACF field names can contain capitals.
            $new[ $key ] = sanitize_text_field( $input[ $key ] ?? $old[ $key ] );
        }

        $new['links_auto']  = empty( $input['links_auto'] ) ? '' : '1';
        $new['hide_authors'] = empty( $input['hide_authors'] ) ? '' : '1';
        $new['links_label'] = sanitize_text_field( $input['links_label'] ?? $old['links_label'] );

        $new['location_parents'] = [];
        foreach ( (array) ( $input['location_parents'] ?? [] ) as $service_id => $parent_id ) {
            if ( $parent_id !== '' ) {
                $new['location_parents'][ (int) $service_id ] = absint( $parent_id );
            }
        }

        $starts = $input['location_starts'] ?? $old['location_starts'];
        $new['location_starts'] = $this->clean_starts( is_array( $starts ) ? $starts : explode( "\n", (string) $starts ) );

        $new['other_services'] = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $input['other_services'] ?? $old['other_services'] ) ) ) ) );

        // With an unusable taxonomy there is no map to check against, so keep the old one for when it works again.
        if ( LXPS_Config::taxonomy_error( $new['taxonomy'] ) !== '' ) {
            $new['map'] = $old['map'];
            return $this->drop_bad_pages( $new, false );
        }

        // The form has no map rows when it was shown with an unusable taxonomy. Keep what was saved then too.
        $new['map'] = [];
        foreach ( (array) ( $input['map'] ?? $old['map'] ) as $term_id => $page_id ) {
            if ( $page_id !== '' && term_exists( (int) $term_id, $new['taxonomy'] ) ) {
                $new['map'][ (int) $term_id ] = absint( $page_id );
            }
        }
        return $this->drop_bad_pages( $new, true );
    }

    /** Accepts "deck-repair-", "/deck-repair-" or a whole web address, one per line. */
    private function clean_starts( array $lines ): array {
        $starts = [];
        foreach ( $lines as $line ) {
            $line  = strtolower( trim( (string) $line ) );
            $start = trim( (string) preg_replace( '#^https?://[^/]*#', '', $line ), '/* ' );
            if ( $start === '' ) {
                continue;
            }
            if ( preg_match( '/[^a-z0-9%_-]/', $start ) ) {
                add_settings_error( LXPS_Config::OPTION, 'start-' . md5( $start ), sprintf( '"%s" was not added to the top-level location pages. Enter the start of one page address, such as deck-repair-.', esc_html( $line ) ) );
                continue;
            }
            $starts[] = $start;
        }
        return array_values( array_unique( $starts ) );
    }

    /** Takes out chosen pages that can't be main service pages, and says why. */
    private function drop_bad_pages( array $new, bool $check_map ): array {
        $parents = array_map(
            fn( int $id ): int => $new['location_parents'][ $id ] ?? $id,
            array_merge( array_filter( $new['map'] ), $new['other_services'] )
        );
        $problem = function ( int $page_id ) use ( $parents ): string {
            $page = get_post( $page_id );
            if ( ! $page || $page->post_type !== 'page' || $page->post_status !== 'publish' ) {
                return 'the page chosen is not published';
            }
            // A location page can't stand in for a main service page.
            return $page->post_parent && in_array( $page->post_parent, $parents, true ) ? sprintf( '"%s" is a location page', $page->post_title ) : '';
        };

        foreach ( $check_map ? array_filter( $new['map'] ) : [] as $term_id => $page_id ) {
            $reason = $problem( $page_id );
            if ( $reason !== '' ) {
                unset( $new['map'][ $term_id ] );
                $name = get_term( $term_id )->name;
                add_settings_error( LXPS_Config::OPTION, "map-$term_id", sprintf( '%s was not mapped: %s.', $name, $reason ) );
            }
        }
        foreach ( $new['other_services'] as $i => $page_id ) {
            $reason = $problem( $page_id );
            if ( $reason !== '' ) {
                unset( $new['other_services'][ $i ] );
                add_settings_error( LXPS_Config::OPTION, "other-$page_id", sprintf( 'A service without projects was not added: %s.', $reason ) );
            }
        }
        $new['other_services'] = array_values( $new['other_services'] );
        return $new;
    }

    // ── Page ──────────────────────────────────────────────────────────────────

    public function render(): void {
        $settings = LXPS_Config::all();
        $error    = LXPS_Config::taxonomy_error( $settings['taxonomy'] );
        $pages    = $this->pages();
        ?>
        <div class="wrap">
            <h1>LifeX Project Schema</h1>
            <?php $this->render_status( $error ); ?>
            <form method="post" action="options.php">
                <?php settings_fields( self::SLUG ); ?>

                <h2>Project categories</h2>
                <table class="form-table" role="presentation"><tr>
                    <th scope="row"><label for="lxps-taxonomy">Taxonomy</label></th>
                    <td>
                        <?php $this->select( 'taxonomy', 'lxps-taxonomy', $this->taxonomies( $settings['taxonomy'] ), $settings['taxonomy'] ); ?>
                        <p class="description">The taxonomy that groups projects by service. If you change it, save, then fill in the service map again.</p>
                    </td>
                </tr></table>

                <?php if ( $error === '' ) : ?>
                    <h2>Service map</h2>
                    <p>Match each category to its main service page, not a location page.</p>
                    <table class="widefat striped" style="max-width:900px">
                        <thead><tr><th>Category</th><th>Projects</th><th>Main service page</th></tr></thead>
                        <tbody>
                        <?php foreach ( get_terms( [ 'taxonomy' => $settings['taxonomy'], 'hide_empty' => false ] ) as $term ) : ?>
                            <?php $id = 'lxps-map-' . $term->term_id; ?>
                            <tr>
                                <td><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $term->name ); ?></label></td>
                                <td><?php echo (int) $term->count; ?></td>
                                <td><?php $this->select( "map][{$term->term_id}", $id, [ '' => '— Choose —', 0 => 'Not a service' ] + $pages, $settings['map'][ $term->term_id ] ?? '' ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <h2>Services without a project category</h2>
                <p>Add main service pages that are not in the service map, so they and their location pages get schema too. For more rows, save.</p>
                <table class="widefat striped" style="max-width:900px">
                    <thead><tr><th>Main service page</th></tr></thead>
                    <tbody>
                    <?php foreach ( array_merge( $settings['other_services'], array_fill( 0, 4, '' ) ) as $i => $page_id ) : ?>
                        <tr><td>
                            <label class="screen-reader-text" for="lxps-other-<?php echo (int) $i; ?>">Main service page <?php echo (int) $i + 1; ?></label>
                            <?php $this->select( "other_services][$i", "lxps-other-$i", [ '' => '— None —' ] + $pages, $page_id ); ?>
                        </td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <h2>Location pages</h2>
                <?php if ( LXPS_Config::services() ) : ?>
                    <p>Choose the parent page whose child pages are each service's location pages.</p>
                    <table class="widefat striped" style="max-width:900px">
                        <thead><tr><th>Service Page</th><th>Parent for Location Pages</th></tr></thead>
                        <tbody>
                        <?php foreach ( LXPS_Config::services() as $service_id ) : ?>
                            <?php $id = 'lxps-parent-' . $service_id; ?>
                            <tr>
                                <td><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( get_the_title( $service_id ) ); ?></label></td>
                                <td><?php $this->select( "location_parents][$service_id", $id, [ '' => 'The service page itself', 0 => 'No location pages' ] + $pages, $settings['location_parents'][ $service_id ] ?? '' ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <table class="form-table" role="presentation"><tr>
                    <th scope="row"><label for="lxps-location_starts">Top-level location pages</label></th>
                    <td>
                        <textarea class="regular-text code" rows="3" id="lxps-location_starts" name="<?php echo esc_attr( LXPS_Config::OPTION . '[location_starts]' ); ?>"><?php echo esc_textarea( implode( "\n", $settings['location_starts'] ) ); ?></textarea>
                        <p class="description">Only for location pages that have no parent page. Enter how their addresses start, one per line, such as <code>deck-repair-</code> for /deck-repair-in-greer-sc. A page only counts when it also has an area served. Otherwise leave blank.</p>
                    </td>
                </tr></table>

                <h2>Links on project pages</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Placement</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr( LXPS_Config::OPTION . '[links_auto]' ); ?>" value="1" <?php checked( $settings['links_auto'], '1' ); ?>> Link from each project to its main service pages, after the project text</label>
                            <p class="description">To place the links somewhere else, turn this off and use <code>[<?php echo esc_html( LXPS_Links::SHORTCODE ); ?>]</code>.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="lxps-links_label">Text before the links</label></th>
                        <td><input type="text" class="regular-text" id="lxps-links_label" name="<?php echo esc_attr( LXPS_Config::OPTION . '[links_label]' ); ?>" value="<?php echo esc_attr( $settings['links_label'] ); ?>"></td>
                    </tr>
                </table>

                <h2>Authors</h2>
                <table class="form-table" role="presentation"><tr>
                    <th scope="row">Author schema</th>
                    <td>
                        <label><input type="checkbox" name="<?php echo esc_attr( LXPS_Config::OPTION . '[hide_authors]' ); ?>" value="1" <?php checked( $settings['hide_authors'], '1' ); ?>> Leave WordPress users out of the schema, and name the business as the author</label>
                        <p class="description">Applies to every page and blog post, including project sliders and blog lists made with Beaver Builder or PowerPack. Turn this off if posts are written by the client's own staff. Names shown on the page itself do not change.</p>
                    </td>
                </tr></table>

                <h2>Fields</h2>
                <p>Enter the ACF or project field name that holds each value.</p>
                <table class="form-table" role="presentation">
                <?php foreach ( self::FIELDS as $key => [ $label, $help ] ) : ?>
                    <tr>
                        <th scope="row"><label for="lxps-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
                        <td>
                            <input type="text" class="regular-text code" id="lxps-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( LXPS_Config::OPTION . "[$key]" ); ?>" value="<?php echo esc_attr( $settings[ $key ] ); ?>">
                            <?php if ( $help !== '' ) : ?><p class="description"><?php echo esc_html( $help ); ?></p><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </table>
                <?php submit_button(); ?>
            </form>
            <?php LXPS_Overview::render(); ?>
            <?php LXPS_Updates::render(); ?>
        </div>
        <?php
    }

    private function select( string $name, string $id, array $options, $current ): void {
        printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( LXPS_Config::OPTION . "[$name]" ) );
        foreach ( $options as $value => $label ) {
            printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( (string) $current, (string) $value, false ), esc_html( $label ) );
        }
        echo '</select>';
    }

    private function taxonomies( string $current ): array {
        $options = [];
        foreach ( get_taxonomies( [ 'show_ui' => true ], 'objects' ) as $taxonomy ) {
            $options[ $taxonomy->name ] = sprintf( '%s (%s)', $taxonomy->label, $taxonomy->name );
        }
        return $options + [ $current => "$current (not found)" ];
    }

    /** Published pages that could be main service pages: anything without an area served. */
    private function pages(): array {
        $options = [];
        foreach ( get_pages( [ 'sort_column' => 'post_title' ] ) as $page ) {
            if ( LXPS_Config::area( $page->ID ) === '' ) {
                $options[ $page->ID ] = sprintf( '%s (/%s)', $page->post_title ?: '(no title)', get_page_uri( $page ) );
            }
        }
        return $options;
    }

    // ── Status ────────────────────────────────────────────────────────────────

    private function render_status( string $taxonomy_error ): void {
        echo '<h2>Status</h2>';
        $this->notice( ...$this->business_status() );

        if ( $taxonomy_error !== '' ) {
            $this->notice( 'error', $taxonomy_error . ' Projects are not linked to services until this is fixed.' );
        } else {
            $this->render_project_status();
        }

        $missing = $odd = $from_page = $top = $left_out = [];
        $parents = array_filter( array_map( [ 'LXPS_Config', 'location_parent' ], LXPS_Config::services() ) );
        $starts  = LXPS_Config::get( 'location_starts' );
        if ( $starts ) {
            $parents[] = 0; // Top-level pages.
        }
        foreach ( $parents ? get_posts( [ 'post_type' => 'page', 'post_parent__in' => array_unique( $parents ), 'numberposts' => -1 ] ) : [] as $page ) {
            if ( ! LXPS_Config::may_be_location_page( $page ) ) {
                continue;
            }
            $area = LXPS_Config::area( $page->ID );
            if ( $area !== '' && ! $page->post_parent ) {
                $top[] = $page;
            }
            if ( $area === '' ) {
                $page->post_parent ? $missing[] = $page : $left_out[] = $page;
            } elseif ( LXPS_Config::has_odd_state( $page->ID ) ) {
                $odd[] = $page;
            } elseif ( LXPS_Config::field( 'area_field', $page->ID ) === '' ) {
                $from_page[] = LXPS_Config::area_type( $page->ID, $area ) === 'State' ? "$area (whole state)" : $area;
            }
        }
        if ( $starts ) {
            $this->notice( $top ? 'info' : 'warning', sprintf( 'Top-level location pages found: %d.', count( $top ) ) );
        }
        if ( $left_out ) {
            $this->notice( 'info', 'Top-level pages that match by address but have no area served, so they are not treated as location pages. Check that none of these should be:', $left_out );
        }
        if ( $from_page ) {
            $this->notice( 'info', sprintf(
                'Location pages that get their area from the page title and address: %d. Areas found: %s.',
                count( $from_page ),
                implode( '; ', array_unique( $from_page ) )
            ) );
        }
        if ( $odd ) {
            $this->notice( 'warning', 'Location pages where the state field does not hold a state. Check their area:', $odd );
        }
        if ( $missing ) {
            $this->notice( 'warning', 'Location pages with no area served. Fill in the field, or end the title and the address with the same place, with the state in at least one of them ("Decks – Greer" at greer-sc, or "Decks in Greer, SC" at greer). For a whole state, the address must be only its name ("Decks in Ohio" at ohio):', $missing );
        }

        if ( ( (array) get_option( 'lxpg_settings', [] ) )['schema_enabled'] ?? '' ) {
            $this->notice( 'error', 'LifeX Project Gallery is also printing project schema, so projects have two copies. Turn off schema in its settings.' );
        }
        if ( function_exists( 'cdp_service_map' ) ) {
            $this->notice( 'warning', 'The older "CDP Service Graph" plugin is still active. Deactivate it; this plugin replaces it.' );
        }
    }

    private function business_status(): array {
        if ( ! class_exists( '\RankMath\Helper' ) || ! \RankMath\Helper::is_module_active( 'rich-snippet' ) ) {
            return [ 'error', 'Rank Math and its Schema module must be active. No schema is added without them.' ];
        }
        if ( \RankMath\Helper::get_settings( 'titles.knowledgegraph_type' ) !== 'company' || ! \RankMath\Helper::is_module_active( 'local-seo' ) ) {
            return [ 'error', 'No local business found. In Rank Math, turn on the Local SEO module and set the site to represent an organization.' ];
        }
        return [ 'success', sprintf(
            'Local business found in Rank Math: %s (%s).',
            \RankMath\Helper::get_settings( 'titles.knowledgegraph_name' ) ?: get_bloginfo( 'name' ),
            \RankMath\Helper::get_settings( 'titles.local_business_type' ) ?: 'Organization'
        ) ];
    }

    private function render_project_status(): void {
        $map       = LXPS_Config::get( 'map' );
        $undecided = [];
        foreach ( get_terms( [ 'taxonomy' => LXPS_Config::get( 'taxonomy' ), 'hide_empty' => true ] ) as $term ) {
            if ( ! isset( $map[ $term->term_id ] ) ) {
                $undecided[] = $term->name;
            }
        }
        if ( $undecided ) {
            $this->notice( 'warning', 'Categories with projects but no choice in the service map: ' . implode( ', ', $undecided ) . '.' );
        }

        $projects = get_posts( [ 'post_type' => LXPS_Config::POST_TYPE, 'numberposts' => -1 ] );
        $unlinked = array_filter( $projects, fn( WP_Post $post ): bool => ! LXPS_Config::project_services( $post->ID ) );
        if ( $unlinked ) {
            $this->notice( 'warning', sprintf( '%d of %d projects are not linked to a service:', count( $unlinked ), count( $projects ) ), $unlinked );
        } else {
            $this->notice( 'success', sprintf( 'All %d projects are linked to at least one service.', count( $projects ) ) );
        }
    }

    private function notice( string $type, string $message, array $posts = [] ): void {
        printf( '<div class="notice notice-%s inline"><p>%s</p>', esc_attr( $type ), esc_html( $message ) );
        if ( $posts ) {
            echo '<ul class="ul-disc">';
            foreach ( $posts as $post ) {
                printf( '<li><a href="%s">%s</a></li>', esc_url( get_edit_post_link( $post->ID ) ), esc_html( get_the_title( $post ) ) );
            }
            echo '</ul>';
        }
        echo '</div>';
    }
}

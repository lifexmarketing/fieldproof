<?php
defined( 'ABSPATH' ) || exit;

/**
 * The "How it fits together" dropdown at the bottom of the settings page. Display only.
 * To remove it, delete this file, its require_once line and the LXPS_Overview::render() call.
 */
class LXPS_Overview {

    public static function render(): void {
        ?>
        <style>
            .lxps-overview { box-sizing: border-box; max-width: 900px; margin-top: 20px; background: #fff; border: 1px solid #c3c4c7; }
            .lxps-overview summary { padding: 12px 16px; font-size: 14px; font-weight: 600; cursor: pointer; }
            .lxps-overview-body { padding: 0 16px 8px; }
            .lxps-diagram { padding: 12px 0; overflow-x: auto; }
            .lxps-diagram svg { display: block; width: 100%; min-width: 640px; height: auto; }
            .lxps-diagram text { font-size: 13px; fill: #50575e; }
            .lxps-diagram .title { font-size: 15px; font-weight: 600; fill: #1d2327; }
            .lxps-diagram .box { fill: #f6f7f7; stroke: #8c8f94; }
            .lxps-diagram .link { stroke: #2271b1; stroke-width: 2.5; }
            .lxps-diagram .schema { stroke: #50575e; stroke-width: 1.5; stroke-dasharray: 5 4; }
            .lxps-diagram .link-label { fill: #2271b1; font-weight: 600; }
        </style>
        <details class="lxps-overview">
            <summary>How it fits together</summary>
            <div class="lxps-overview-body">
                <p>The plugin makes two kinds of connection from the same service map: links that visitors can click, and schema in the page code that search engines read.</p>
                <?php self::diagram(); ?>
                <?php self::table(); ?>
                <?php self::example(); ?>
            </div>
        </details>
        <?php
    }

    private static function diagram(): void {
        ?>
        <div class="lxps-diagram">
            <svg viewBox="0 0 900 350" role="img" aria-labelledby="lxps-diagram-title">
                <title id="lxps-diagram-title">A project links to its main service pages, both visibly and in schema. Projects, main service pages and location pages each name the local business as provider in schema.</title>
                <defs>
                    <marker id="lxps-arrow-link" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="11" markerHeight="11" markerUnits="userSpaceOnUse" orient="auto"><path d="M0 0L10 5L0 10z" fill="#2271b1"/></marker>
                    <marker id="lxps-arrow-schema" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="10" markerHeight="10" markerUnits="userSpaceOnUse" orient="auto"><path d="M0 0L10 5L0 10z" fill="#50575e"/></marker>
                </defs>

                <rect class="box" x="1" y="1" width="228" height="108" rx="4"/>
                <text class="title" x="17" y="30">Project</text>
                <text x="17" y="54">Schema type: CreativeWork</text>
                <text x="17" y="75">City or county, state, ZIP,</text>
                <text x="17" y="94">never a street address</text>

                <rect class="box" x="401" y="1" width="228" height="108" rx="4"/>
                <text class="title" x="417" y="30">Main service page</text>
                <text x="417" y="54">Schema type: Service</text>

                <rect class="box" x="671" y="1" width="228" height="108" rx="4"/>
                <text class="title" x="687" y="30">Location page</text>
                <text x="687" y="54">Schema type: Service</text>
                <text x="687" y="75">Area served: its city or county</text>

                <line class="link" x1="229" y1="38" x2="399" y2="38" marker-end="url(#lxps-arrow-link)"/>
                <text class="link-label" x="312" y="28" text-anchor="middle">links to</text>
                <line class="schema" x1="229" y1="84" x2="399" y2="84" marker-end="url(#lxps-arrow-schema)"/>
                <text x="312" y="74" text-anchor="middle">about</text>

                <?php foreach ( [ 115, 515, 785 ] as $x ) : ?>
                    <line class="schema" x1="<?php echo (int) $x; ?>" y1="109" x2="<?php echo (int) $x; ?>" y2="198" marker-end="url(#lxps-arrow-schema)"/>
                    <text x="<?php echo (int) $x + 10; ?>" y="158">provider</text>
                <?php endforeach; ?>

                <rect class="box" x="1" y="200" width="898" height="74" rx="4"/>
                <text class="title" x="450" y="231" text-anchor="middle">Local business</text>
                <text x="450" y="254" text-anchor="middle">Comes from Rank Math and is included once on every page above</text>

                <line class="link" x1="1" y1="325" x2="45" y2="325" marker-end="url(#lxps-arrow-link)"/>
                <text x="55" y="330">Link visitors can click</text>
                <line class="schema" x1="231" y1="325" x2="275" y2="325" marker-end="url(#lxps-arrow-schema)"/>
                <text x="285" y="330">Schema connection, only in the page code</text>
            </svg>
        </div>
        <?php
    }

    private static function table(): void {
        $label = LXPS_Config::get( 'links_label' );
        $links = LXPS_Config::get( 'links_auto' ) === '1'
            ? ( $label === '' ? 'Links to its main service pages, after the project text' : sprintf( '“%s” and links to its main service pages, after the project text', $label ) )
            : sprintf( 'Links to its main service pages, only where [%s] is placed', LXPS_Links::SHORTCODE );
        $rows  = [
            [ 'Project', 'One CreativeWork, about each main service its categories map to', $links ],
            [ 'Main service page', 'One Service', 'Nothing' ],
            [ 'Location page', 'One Service with its own area served', 'Nothing' ],
        ];
        ?>
        <h3>What the plugin adds to each page</h3>
        <table class="widefat striped">
            <thead><tr><th>Page</th><th>In the schema</th><th>Visible on the page</th></tr></thead>
            <tbody>
            <?php foreach ( $rows as $row ) : ?>
                <tr><?php foreach ( $row as $cell ) : ?><td><?php echo esc_html( $cell ); ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p>Links only go one way. The plugin never adds links from service or location pages to projects, or between main service pages and location pages.</p>
        <?php
    }

    /** The newest project that has a service, so the diagram can be checked against a real page. */
    private static function example(): void {
        foreach ( get_posts( [ 'post_type' => LXPS_Config::POST_TYPE, 'numberposts' => 20, 'has_password' => false ] ) as $project ) {
            $services = LXPS_Config::project_services( $project->ID );
            if ( ! $services ) {
                continue;
            }
            $link = fn( int $id, string $text ): string => sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $id ) ), esc_html( $text ) );
            printf(
                '<p><strong>Example from this site:</strong> %s connects to %s.</p>',
                $link( $project->ID, LXPS_Config::text( get_the_title( $project ) ) ),
                wp_sprintf( '%l', array_map( fn( int $id ): string => $link( $id, LXPS_Config::service_name( $id ) ), $services ) )
            );
            return;
        }
    }
}

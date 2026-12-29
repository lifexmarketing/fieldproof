<?php
defined( 'ABSPATH' ) || exit;

/**
 * Offers new versions from this plugin's GitHub releases on WordPress's own Plugins and Updates screens.
 * Installing always needs a click.
 */
class LXPS_Updates {

    const REPO = 'https://github.com/lifexmarketing/fieldproof'; // Must match the Update URI in the plugin header.
    const SLUG = 'lifex-project-schema';
    const FILE = self::SLUG . '/' . self::SLUG . '.php';

    public function __construct() {
        // WordPress asks this about twice a day, for every plugin whose Update URI is on github.com.
        add_filter( 'update_plugins_github.com', [ $this, 'offer' ], 10, 3 );
        add_filter( 'plugins_api', [ $this, 'details' ], 10, 3 );
        // Even where WordPress updates all other plugins by itself.
        add_filter( 'auto_update_plugin', fn( $update, $item ) => ( $item->plugin ?? '' ) === self::FILE ? false : $update, PHP_INT_MAX, 2 );
        add_filter( 'plugin_auto_update_setting_html', fn( $html, $file ) => $file === self::FILE ? 'Updates need a click' : $html, PHP_INT_MAX, 2 );
    }

    /** An update replaces the plugin's folder, so it is only offered to a copy in the right one. */
    public static function supported(): bool {
        return plugin_basename( LXPS_FILE ) === self::FILE;
    }

    public function offer( $update, $plugin_data, $plugin_file ) {
        $release = $plugin_file === self::FILE && self::supported() ? $this->release() : null;
        return ! is_array( $release ) ? $update : [
            'slug'         => self::SLUG,
            'version'      => $release['version'],
            'url'          => self::REPO,
            'package'      => $release['download_url'],
            'requires'     => $release['requires'],
            'requires_php' => $release['requires_php'],
            'tested'       => $release['tested'],
        ];
    }

    /** The "View details" window. */
    public function details( $result, $action, $args ) {
        if ( $action !== 'plugin_information' || ( $args->slug ?? '' ) !== self::SLUG ) {
            return $result;
        }
        $release = $this->release();
        if ( ! is_array( $release ) ) {
            return new WP_Error( 'lxps_no_release', $release );
        }
        return (object) [
            'name'          => 'LifeX Project Schema',
            'slug'          => self::SLUG,
            'version'       => $release['version'],
            'author'        => 'LifeX Marketing',
            'homepage'      => self::REPO,
            'requires'      => $release['requires'],
            'requires_php'  => $release['requires_php'],
            'tested'        => $release['tested'],
            'last_updated'  => $release['published'],
            'download_link' => $release['download_url'],
            'sections'      => [ 'changelog' => '<h4>' . esc_html( $release['version'] ) . '</h4>' . wpautop( esc_html( $release['notes'] ) ) ],
        ];
    }

    /**
     * The latest release, or a message saying why there is none.
     * Reads a file in the release, not the GitHub API, whose hourly limit is shared by every site on a server.
     *
     * @return array|string
     */
    private function release() {
        static $release = null;
        return $release ??= $this->fetch();
    }

    private function fetch() {
        $response = wp_safe_remote_get( self::REPO . '/releases/latest/download/update.json', [
            'timeout'             => 10,
            'limit_response_size' => 65536,
            'user-agent'          => 'LifeX-Project-Schema', // WordPress's own would include the site's address.
        ] );
        if ( is_wp_error( $response ) ) {
            return 'GitHub could not be reached: ' . $response->get_error_message();
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( $code !== 200 ) {
            return "No release could be read from GitHub (HTTP $code).";
        }

        $data    = json_decode( wp_remote_retrieve_body( $response ), true );
        $release = [];
        foreach ( [ 'version', 'requires', 'requires_php', 'tested', 'download_url', 'published', 'notes' ] as $key ) {
            $release[ $key ] = is_array( $data ) && is_string( $data[ $key ] ?? null ) ? $data[ $key ] : '';
        }

        $valid = preg_match( '/^\d{1,4}\.\d{1,4}\.\d{1,4}\z/', $release['version'] )
            && preg_match( '/^\d{1,3}\.\d{1,3}(\.\d{1,3})?\z/', $release['requires'] )
            && preg_match( '/^\d{1,3}\.\d{1,3}(\.\d{1,3})?\z/', $release['requires_php'] )
            && preg_match( '/^(\d{1,3}\.\d{1,3}(\.\d{1,3})?)?\z/', $release['tested'] ) // Only a label, so it may be missing.
            // Only this repo's own zip for that very version is ever installed.
            && $release['download_url'] === self::REPO . "/releases/download/v{$release['version']}/" . self::SLUG . '.zip';
        return $valid ? $release : 'The release file on GitHub is not valid, so it was ignored.';
    }

    /** The version line at the bottom of the settings page. */
    public static function render(): void {
        $version = get_file_data( LXPS_FILE, [ 'version' => 'Version' ] )['version'];
        echo '<p>Version ' . esc_html( $version ) . '. ';
        if ( ! self::supported() ) {
            printf( 'Updates are not offered, because the plugin is in the wrong folder: <code>%s</code> should be <code>%s</code>.', esc_html( plugin_basename( LXPS_FILE ) ), esc_html( self::FILE ) );
        } elseif ( current_user_can( 'update_plugins' ) ) {
            printf( '<a href="%s">Check for updates</a>', esc_url( self_admin_url( 'update-core.php?force-check=1' ) ) );
        }
        echo '</p>';
    }
}

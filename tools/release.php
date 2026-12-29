<?php
/**
 * Builds a release from the current commit: lifex-project-schema.zip, update.json and notes.md.
 *
 *   php tools/release.php v1.3.0 out
 *
 * Stops if the tag, the plugin header and CHANGELOG.md don't agree, or any PHP file has a syntax error.
 * Reads committed files only, so the zip can't pick up anything else from the working folder.
 */
chdir( dirname( __DIR__ ) );
const SLUG = 'lifex-project-schema';

function stop( string $why ) {
    fwrite( STDERR, "Release stopped: $why\n" );
    exit( 1 );
}

function run( string ...$command ): string {
    $process = proc_open( $command, [ 1 => [ 'pipe', 'w' ] ], $pipes );
    $out     = stream_get_contents( $pipes[1] );
    fclose( $pipes[1] );
    return proc_close( $process ) === 0 ? $out : stop( implode( ' ', $command ) . " failed. $out" );
}

function find( string $pattern, string $text, string $what ): string {
    return preg_match( $pattern, $text, $m ) ? trim( $m[1] ) : stop( "no $what found." );
}

[ , $tag, $out ] = $argv + [ '', '', '' ];
if ( ! preg_match( '/^v(\d+\.\d+\.\d+)\z/', $tag, $m ) || $out === '' ) {
    stop( 'usage: php tools/release.php v1.2.3 <output folder>' );
}
$version = $m[1];
$code    = run( 'git', 'show', 'HEAD:' . SLUG . '.php' );
$says    = find( '/^ \* Version:\s*(\S+)/m', $code, 'Version header' );
if ( $says !== $version ) {
    stop( "the tag says $version but the plugin header says $says." );
}
$changes = str_replace( "\r", '', run( 'git', 'show', 'HEAD:CHANGELOG.md' ) );
$notes   = find( '/^## ' . preg_quote( $version, '/' ) . '\n(.*?)(?=^## |\z)/ms', $changes, "section for $version in CHANGELOG.md" );
if ( $notes === '' ) {
    stop( "the CHANGELOG.md section for $version is empty." );
}

is_dir( $out ) || mkdir( $out, 0777, true );
foreach ( explode( "\n", trim( run( 'git', 'ls-tree', '-r', '--name-only', 'HEAD' ) ) ) as $file ) {
    if ( str_ends_with( $file, '.php' ) ) {
        file_put_contents( "$out/check.php", run( 'git', 'show', "HEAD:$file" ) );
        run( PHP_BINARY, '-l', "$out/check.php" );
        unlink( "$out/check.php" );
    }
}

$repo = find( '/^ \* Update URI:\s*(\S+)/m', $code, 'Update URI header' );
run( 'git', 'archive', '--format=zip', '--prefix=' . SLUG . '/', "--output=$out/" . SLUG . '.zip', 'HEAD' );
file_put_contents( "$out/notes.md", "$notes\n" );
file_put_contents( "$out/update.json", json_encode( [
    'version'      => $version,
    'requires'     => find( '/^ \* Requires at least:\s*(\S+)/m', $code, 'Requires at least header' ),
    'requires_php' => find( '/^ \* Requires PHP:\s*(\S+)/m', $code, 'Requires PHP header' ),
    'tested'       => find( '/^ \* Tested up to:\s*(\S+)/m', $code, 'Tested up to header' ),
    'download_url' => "$repo/releases/download/$tag/" . SLUG . '.zip',
    'published'    => gmdate( 'Y-m-d' ),
    'notes'        => $notes,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) . "\n" );
echo "Built $tag in $out\n";

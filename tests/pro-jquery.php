<?php
/**
 * Airworthy Pro "jQuery 4" scan checks.
 *
 * Logic checks, then a real scan of a throwaway plugin folder in the plugins directory (removed at
 * the end). Run: wp eval-file tests/pro-jquery.php
 *
 * @package AirworthyPro
 */

// phpcs:disable

use AirworthyPro\Jquery;

if ( ! class_exists( 'AirworthyPro\\Jquery' ) ) {
	WP_CLI::error( 'Airworthy Pro (with the jQuery 4 tab) is not active.' );
}
$failed = 0;
$check  = static function ( $label, $ok, $detail = '' ) use ( &$failed ) {
	if ( ! $ok ) {
		++$failed;
	}
	printf( "%s  %s%s\n", $ok ? 'PASS' : 'FAIL', $label, ( ! $ok && '' !== $detail ) ? " ($detail)" : '' );
};
// Code is checked as it would be in a real script, which mentions jQuery somewhere.
$rules_of = static function ( $code, $mention = true ) {
	return array_values( array_unique( array_column( Jquery::scan_code( ( $mention ? "jQuery( function ( \$ ) {} );\n" : '' ) . $code ), 'rule' ) ) );
};

// ── Every removed function in the official list is found, as jQuery. and as $. ──────────────────
$removed = array(
	'isArray'    => 'jQuery.isArray( x )',
	'isFunction' => '$.isFunction( cb )',
	'isNumeric'  => '$.isNumeric( v )',
	'isWindow'   => 'jQuery.isWindow( w )',
	'parseJSON'  => 'var o = $.parseJSON( s );',
	'trim'       => 'var t = jQuery.trim( s );',
	'type'       => 'if ( $.type( x ) === "string" ) {}',
	'now'        => 'var n = $.now();',
	'nodeName'   => 'jQuery.nodeName( el, "a" )',
	'unique'     => '$.unique( arr )',
	'camelCase'  => '$.camelCase( "a-b" )',
	'cssProps'   => '$.cssProps.foo = "bar";',
	'fxInterval' => '$.fx.interval = 50;',
);
foreach ( $removed as $rule => $code ) {
	$check( "Finds {$rule}", array( $rule ) === $rules_of( $code ), wp_json_encode( $rules_of( $code ) ) );
}
$check( 'Finds window.jQuery.isArray', array( 'isArray' ) === $rules_of( 'window.jQuery.isArray( a )' ) );
$check( 'Finds a function handed over without calling it', array( 'trim' ) === $rules_of( 'parts.map( $.trim )' ) );
$check( 'Finds toggleClass with true, false, undefined or nothing', 4 === count( array_filter( array( '$a.toggleClass( true )', '$a.toggleClass(false)', '$a.toggleClass( undefined )', '$a.toggleClass()' ), static function ( $c ) use ( $rules_of ) { return array( 'toggleClass' ) === $rules_of( $c ); } ) ) );
$check( 'Finds the opacity getter, as a check and not a removal', array( 'opacity' ) === $rules_of( 'var o = $el.css( "opacity" );' ) && 'check' === Jquery::rules()['opacity']['level'] );

// ── And leaves alone what is fine ───────────────────────────────────────────────────────────────
$fine = array(
	'The replacements'                        => 'Array.isArray( a ); JSON.parse( s ); s.trim(); Date.now(); $.uniqueSort( a );',
	'Other jQuery functions'                  => '$.each( a, f ); $.extend( {}, b ); $.ajax( {} ); $.when( a ); $.map( a, f );',
	'toggleClass with a class name'           => '$a.toggleClass( "open" ); $a.toggleClass( "open", true ); $a.toggleClass( cls, state );',
	'Setting opacity'                         => '$el.css( "opacity", 0.5 ); $el.css( { opacity: 1 } );',
	'Names that only start the same way'      => '$.typeahead(); $.nowrap(); $.trimAll( s ); $.isArrayLike( x ); $.fx.speeds.fast = 1;',
	'A polyfill definition'                   => 'jQuery.trim = function ( s ) { return s; }; $.isArray = Array.isArray;',
	'A longer name before the dot'            => 'myjQuery.trim( s ); foo$.type( x ); $$.isArray( x );',
	'Text in a block comment'                 => "/* use jQuery.trim( s ) here */\nvar a = 1;",
	'Text in a line comment'                  => "// jQuery.isArray( x )\nvar a = 1;",
	'A web address is not a comment'          => 'var u = "https://x.test/a"; var a = 1;',
);
foreach ( $fine as $label => $code ) {
	$check( "Leaves alone: {$label}", array() === $rules_of( $code ), wp_json_encode( $rules_of( $code ) ) );
}
$check( 'A bare $ in a script that never mentions jQuery is not jQuery (a minified bundle\'s own variable)', array() === $rules_of( 'var K = "menu" === $.type ? $.store : 0; $.trim( a );', false ) );
$check( 'jQuery. is flagged even where the script never mentions it again', array( 'trim' ) === $rules_of( 'jQuery.trim( a );', false ) );
$check( 'A mention of jQuery only in a comment does not count', array() === $rules_of( '/* needs jQuery */ var K = $.type( x );', false ) );
$check( 'A use after a web address on the same line is still found', array( 'trim' ) === $rules_of( 'var u = "https://x.test/a"; $.trim( u );' ) );

// ── Where it points ────────────────────────────────────────────────────────────────────────────
$hits = Jquery::scan_code( "/* a\nb */\nvar a = 1;\nvar b = jQuery.isArray( a );\n" );
$check( 'Line numbers survive a multi-line comment', 1 === count( $hits ) && 4 === $hits[0]['line'], wp_json_encode( $hits ) );
$check( 'The snippet is short and on one line', 1 === count( $hits ) && strlen( $hits[0]['snippet'] ) <= 100 && false === strpos( $hits[0]['snippet'], "\n" ) );
$many = Jquery::scan_code( "var j = jQuery;\n\$.trim( x );\n\$.isArray( y );\n" );
$check( 'Hits come back in line order', array( 2, 3 ) === array_column( $many, 'line' ), wp_json_encode( $many ) );

// ── Which files are jQuery itself ──────────────────────────────────────────────────────────────
foreach ( array( 'jquery.js', 'jquery.min.js', 'js/jquery-3.7.1.min.js', 'jquery-migrate.min.js', 'jquery-migrate-3.4.1.js', 'jquery.slim.min.js', 'jquery-1.12.4.js' ) as $f ) {
	$check( "Skips {$f}", Jquery::is_jquery_itself( $f ) );
}
foreach ( array( 'jquery-ui.js', 'jquery.validate.js', 'jquery.cookie.js', 'admin.js', 'jquerystuff.min.js' ) as $f ) {
	$check( "Reads {$f}", ! Jquery::is_jquery_itself( $f ) );
}
$check( 'Skips a copy of jQuery under another name, by its header', Jquery::is_jquery_itself( 'vendor/lib.js', "/*! jQuery JavaScript Library v3.7.1 | (c) OpenJS */" ) && Jquery::is_jquery_itself( 'x.js', "/*! jQuery Migrate v3.4.1 */" ) );
$check( 'A script that only mentions jQuery in its header is not skipped', ! Jquery::is_jquery_itself( 'x.js', "/* Plugin for jQuery */" ) );

// ── Counting ───────────────────────────────────────────────────────────────────────────────────
$check( 'Removal count ignores the checks', 3 === Jquery::removed_count( array( 'trim' => 2, 'opacity' => 5, 'isArray' => 1, 'bogus' => 9 ) ) );
$rm = new ReflectionMethod( Jquery::class, 'patterns' );
if ( PHP_VERSION_ID < 80100 ) {
	$rm->setAccessible( true );
}
$check( 'Every rule has a pattern and every pattern a rule', array_keys( Jquery::rules() ) === array_keys( $rm->invoke( null ) ) );
$all_rules_ok = true;
foreach ( Jquery::rules() as $r ) {
	$all_rules_ok = $all_rules_ok && '' !== $r['label'] && '' !== $r['fix'] && in_array( $r['level'], array( 'removed', 'check' ), true );
}
$check( 'Every rule has a label, a fix and a level', $all_rules_ok );

// ── A real scan of a throwaway plugin ──────────────────────────────────────────────────────────
$dir = WP_PLUGIN_DIR . '/aw-jq-fixture';
$tidy = static function ( $d ) use ( &$tidy ) {
	if ( ! is_dir( $d ) ) {
		return;
	}
	foreach ( array_diff( scandir( $d ), array( '.', '..' ) ) as $f ) {
		$p = $d . '/' . $f;
		( is_link( $p ) || is_file( $p ) ) ? unlink( $p ) : $tidy( $p );
	}
	rmdir( $d );
};
$tidy( $dir );
$outside = sys_get_temp_dir() . '/aw-jq-outside-' . wp_generate_password( 6, false );
mkdir( $outside );
file_put_contents( $outside . '/secret.js', '$.trim( "linked from outside" );' );
mkdir( $dir . '/js/sub', 0777, true );
mkdir( $dir . '/node_modules/x', 0777, true );
mkdir( $dir . '/.git', 0777, true );
file_put_contents( $dir . '/aw-jq-fixture.php', "<?php\n/* Plugin Name: AW jQuery fixture */\n" );
file_put_contents( $dir . '/js/admin.js', "jQuery( function ( \$ ) {\n\tvar t = \$.trim( \$( '#a' ).val() );\n\tif ( \$.isArray( t ) ) {}\n\t\$( '#b' ).toggleClass( true );\n\tvar o = \$( '#c' ).css( 'opacity' );\n} );\n" );
file_put_contents( $dir . '/js/sub/more.js', "(function(\$){ \$.parseJSON( s ); \$.parseJSON( t ); })(jQuery);\n" );
file_put_contents( $dir . '/js/clean.js', "jQuery( function ( \$ ) { \$( '#a' ).on( 'click', function () { \$( this ).toggleClass( 'open' ); } ); } );\n" );
file_put_contents( $dir . '/js/jquery.min.js', '$.trim = function(){}; jQuery.isArray = Array.isArray; $.trim( 1 );' );
file_put_contents( $dir . '/js/big.js', str_repeat( 'x', Jquery::MAX_BYTES + 10 ) );
file_put_contents( $dir . '/node_modules/x/dep.js', '$.trim( 1 );' );
file_put_contents( $dir . '/.git/hook.js', '$.trim( 1 );' );
file_put_contents( $dir . '/readme.txt', '$.trim( 1 );' );
@symlink( $outside . '/secret.js', $dir . '/js/linked.js' );
@symlink( $outside, $dir . '/js/linked-dir' );

$listed = Jquery::list_scripts( $dir );
$check( 'Lists .js files only, without node_modules, .git or any link', array( 'js/admin.js', 'js/big.js', 'js/clean.js', 'js/jquery.min.js', 'js/sub/more.js' ) === $listed, wp_json_encode( $listed ) );
$check( 'A single-file plugin or a missing folder lists nothing', array() === Jquery::list_scripts( $dir . '/aw-jq-fixture.php' ) && array() === Jquery::list_scripts( $dir . '/nope' ) );

$only_fixture = static function () {
	return array(
		array(
			'type'      => 'plugin',
			'slug'      => 'aw-jq-fixture',
			'name'      => 'AW jQuery fixture',
			'version'   => '1.0',
			'rel_path'  => 'aw-jq-fixture',
			'is_active' => true,
		),
		array(
			'type'      => 'plugin',
			'slug'      => 'aw-jq-inactive',
			'name'      => 'Inactive one',
			'version'   => '1.0',
			'rel_path'  => 'aw-jq-inactive',
			'is_active' => false,
		),
	);
};
add_filter( 'airworthy_scan_components', $only_fixture );
delete_option( Jquery::OPTION );
$id    = Jquery::start();
$check( 'The job ID is lowercase letters and digits only', 1 === preg_match( '/^[a-z0-9]{12}$/', $id ), $id );
$state = Jquery::advance( $id );
$guard = 0;
while ( $state && 'running' === $state['status'] && $guard++ < 20 ) {
	$state = Jquery::advance( $id );
}
$check( 'The scan finishes', $state && 'done' === $state['status'] );
$check( 'A finished job leaves no transient behind', false === get_transient( 'airworthy_pro_jq_' . $id ) );
$check( 'An unknown or finished job answers null', null === Jquery::advance( $id ) && null === Jquery::advance( 'zzzzzz' ) );
$last = Jquery::last();
$check( 'The result is saved', is_array( $last ) && isset( $last['found'] ) );
$check( 'Only the active plugin was read', 1 === $last['plugins'] );
$check( 'jQuery itself, the oversize file and node_modules are not counted as scripts', 3 === $last['scripts'], (string) $last['scripts'] );
$check( 'The oversize file is counted as skipped', 1 === $last['skipped'], (string) $last['skipped'] );
$row = $last['found'][0] ?? null;
$check( 'The plugin is listed with its name and version', $row && 'AW jQuery fixture' === $row['name'] && '1.0' === $row['version'] );
$check( 'Counts per rule', $row && 1 === $row['rules']['trim'] && 1 === $row['rules']['isArray'] && 2 === $row['rules']['parseJSON'] && 1 === $row['rules']['toggleClass'] && 1 === $row['rules']['opacity'], wp_json_encode( $row['rules'] ?? null ) );
$check( 'Nothing in the linked file was read', $row && ! in_array( 'js/linked.js', array_column( $row['samples'], 'file' ), true ) && 1 === $row['rules']['trim'] );
$check( 'Samples carry file, line and rule, capped', $row && count( $row['samples'] ) <= Jquery::SAMPLES && 'js/admin.js' === $row['samples'][0]['file'] && 2 === $row['samples'][0]['line'] );

// Tab output.
wp_set_current_user( 1 );
$_GET['tab'] = Jquery::TAB;
ob_start();
Jquery::render();
$html = ob_get_clean();
$check( 'The tab says a plugin uses removed features and names it', false !== strpos( $html, 'uses jQuery features that jQuery 4 removes' ) && false !== strpos( $html, 'AW jQuery fixture' ) );
$check( 'The tab shows file and line, and the fix', false !== strpos( $html, 'js/admin.js:2' ) && false !== strpos( $html, 'Array.isArray()' ) );
$check( 'The tab explains what a text scan cannot see', false !== strpos( $html, 'cannot see JavaScript written inside PHP files' ) );
$check( 'The tab has a Scan again button with a nonce', false !== strpos( $html, 'Scan again' ) && false !== strpos( $html, Jquery::START ) );
$check( 'The tab shows today\'s jQuery version', '' === Jquery::site_jquery() || false !== strpos( $html, 'loads jQuery ' . Jquery::site_jquery() ) );

// A clean site.
remove_filter( 'airworthy_scan_components', $only_fixture );
$clean_only = static function () {
	return array(
		array( 'type' => 'plugin', 'slug' => 'aw-jq-fixture', 'name' => 'AW jQuery fixture', 'version' => '1.0', 'rel_path' => 'aw-jq-fixture', 'is_active' => true ),
	);
};
add_filter( 'airworthy_scan_components', $clean_only );
unlink( $dir . '/js/admin.js' );
unlink( $dir . '/js/sub/more.js' );
$id2 = Jquery::start();
$st  = Jquery::advance( $id2 );
$guard = 0;
while ( $st && 'running' === $st['status'] && $guard++ < 20 ) {
	$st = Jquery::advance( $id2 );
}
$last2 = Jquery::last();
$check( 'A clean plugin gives an empty result', array() === $last2['found'] && 1 === $last2['clean_with'] );
ob_start();
Jquery::render();
$html2 = ob_get_clean();
$check( 'The tab says nothing was found', false !== strpos( $html2, 'No jQuery features removed in jQuery 4 were found' ) );

// The progress card while running.
remove_filter( 'airworthy_scan_components', $clean_only );
$id3   = Jquery::start();
$state = Jquery::advance( $id3 );
$check( 'percent() is between 0 and 100', Jquery::percent( $state ) >= 0 && Jquery::percent( $state ) <= 100 );
delete_transient( 'airworthy_pro_jq_' . $id3 );

// Clean up.
delete_option( Jquery::OPTION );
$tidy( $dir );
$tidy( $outside );
unset( $_GET['tab'] );

echo "\n" . ( 0 === $failed ? "All checks passed.\n" : "{$failed} check(s) FAILED.\n" );
exit( 0 === $failed ? 0 : 1 );

<?php
/**
 * The "jQuery 4" tab: find plugins and themes that use jQuery features version 4 removes.
 *
 * @package AirworthyPro
 */

namespace AirworthyPro;

use Airworthy\Capabilities;
use Airworthy\Scan\Budget;
use Airworthy\Scan\Components;

defined( 'ABSPATH' ) || exit;

/**
 * Version 4.0 of jQuery removed a list of old functions (jQuery.isArray, jQuery.trim, jQuery.parseJSON and so
 * on) and changed a few behaviours. WordPress still loads jQuery 3 today, but a plugin or theme that
 * relies on a removed function will break the day a site moves to 4. This reads the .js files of
 * every active plugin and theme as plain text, looks for those calls, and says which plugin and
 * which file. It never runs anything and nothing leaves the site. The list comes from the official
 * jQuery 4.0 upgrade guide, and only what that guide names is flagged.
 *
 * It is a text search, so it can be fooled both ways: a call inside a string, or a `$` that is not
 * jQuery, may be flagged; code that builds the call at run time, or JavaScript written inside a PHP
 * file, is not seen. The tab says so.
 */
final class Jquery {

	/** Tab slug on the Airworthy screen. */
	const TAB = 'jquery4';

	/** Admin-post action that starts a scan. */
	const START = 'airworthy_pro_jquery_start';

	/** Option holding the last finished scan. */
	const OPTION = 'airworthy_pro_jquery';

	/** Seconds a running scan is kept between steps. */
	const TTL = 3600;

	/** Bigger scripts are skipped (a few bundles are megabytes of minified code). */
	const MAX_BYTES = 3145728;

	/** Examples kept per plugin or theme. */
	const SAMPLES = 6;

	/** Folders never worth reading. */
	const SKIP_DIRS = array( '.git', '.svn', 'node_modules' );

	// ── What to look for ───────────────────────────────────────────────────────────────────────

	/**
	 * The features to look for.
	 *
	 * @return array<string,array{label:string,level:string,fix:string}> Keyed by rule. Level: removed (breaks) or check (behaves differently).
	 */
	public static function rules() {
		return array(
			'isArray'     => array(
				'label' => 'jQuery.isArray()',
				'level' => 'removed',
				'fix'   => __( 'Use Array.isArray().', 'airworthy-pro' ),
			),
			'isFunction'  => array(
				'label' => 'jQuery.isFunction()',
				'level' => 'removed',
				'fix'   => __( 'Use typeof value === "function".', 'airworthy-pro' ),
			),
			'isNumeric'   => array(
				'label' => 'jQuery.isNumeric()',
				'level' => 'removed',
				'fix'   => __( 'Use Number.isFinite() or your own check.', 'airworthy-pro' ),
			),
			'isWindow'    => array(
				'label' => 'jQuery.isWindow()',
				'level' => 'removed',
				'fix'   => __( 'Use obj != null && obj === obj.window.', 'airworthy-pro' ),
			),
			'parseJSON'   => array(
				'label' => 'jQuery.parseJSON()',
				'level' => 'removed',
				'fix'   => __( 'Use JSON.parse().', 'airworthy-pro' ),
			),
			'trim'        => array(
				'label' => 'jQuery.trim()',
				'level' => 'removed',
				'fix'   => __( 'Use the string\'s own .trim().', 'airworthy-pro' ),
			),
			'type'        => array(
				'label' => 'jQuery.type()',
				'level' => 'removed',
				'fix'   => __( 'Use typeof, Array.isArray() or instanceof.', 'airworthy-pro' ),
			),
			'now'         => array(
				'label' => 'jQuery.now()',
				'level' => 'removed',
				'fix'   => __( 'Use Date.now().', 'airworthy-pro' ),
			),
			'nodeName'    => array(
				'label' => 'jQuery.nodeName()',
				'level' => 'removed',
				'fix'   => __( 'Use element.nodeName.toLowerCase().', 'airworthy-pro' ),
			),
			'unique'      => array(
				'label' => 'jQuery.unique()',
				'level' => 'removed',
				'fix'   => __( 'Use jQuery.uniqueSort().', 'airworthy-pro' ),
			),
			'camelCase'   => array(
				'label' => 'jQuery.camelCase()',
				'level' => 'removed',
				'fix'   => __( 'It was never documented. Write the conversion yourself.', 'airworthy-pro' ),
			),
			'cssProps'    => array(
				'label' => 'jQuery.cssProps',
				'level' => 'removed',
				'fix'   => __( 'Vendor prefixes are no longer needed. Remove it.', 'airworthy-pro' ),
			),
			'fxInterval'  => array(
				'label' => 'jQuery.fx.interval',
				'level' => 'removed',
				'fix'   => __( 'jQuery no longer uses it. Remove it.', 'airworthy-pro' ),
			),
			'toggleClass' => array(
				'label' => '.toggleClass( true | false | nothing )',
				'level' => 'removed',
				'fix'   => __( 'Name the classes to toggle. Passing only true, false or nothing is no longer supported.', 'airworthy-pro' ),
			),
			'opacity'     => array(
				'label' => '.css( "opacity" )',
				'level' => 'check',
				'fix'   => __( 'Now returns an empty string for an element that is not in the page, where it used to return 1. Check the code copes with that.', 'airworthy-pro' ),
			),
		);
	}

	/**
	 * The patterns, one per rule.
	 *
	 * @return array<string,string> Rule => regular expression.
	 */
	private static function patterns() {
		$jq = '(?<![\w$])(?:jQuery|\$)\s*\.\s*';
		return array(
			// A definition such as `jQuery.trim = ...` is a polyfill, not a use.
			'isArray'     => '/' . $jq . 'isArray\b(?!\s*=[^=])/',
			'isFunction'  => '/' . $jq . 'isFunction\b(?!\s*=[^=])/',
			'isNumeric'   => '/' . $jq . 'isNumeric\b(?!\s*=[^=])/',
			'isWindow'    => '/' . $jq . 'isWindow\b(?!\s*=[^=])/',
			'parseJSON'   => '/' . $jq . 'parseJSON\b(?!\s*=[^=])/',
			'trim'        => '/' . $jq . 'trim\b(?!\s*=[^=])/',
			'type'        => '/' . $jq . 'type\b(?!\s*=[^=])/',
			'now'         => '/' . $jq . 'now\b(?!\s*=[^=])/',
			'nodeName'    => '/' . $jq . 'nodeName\b(?!\s*=[^=])/',
			'unique'      => '/' . $jq . 'unique\b(?!\s*=[^=])/',
			'camelCase'   => '/' . $jq . 'camelCase\b(?!\s*=[^=])/',
			'cssProps'    => '/' . $jq . 'cssProps\b/',
			'fxInterval'  => '/' . $jq . 'fx\s*\.\s*interval\b/',
			'toggleClass' => '/\.\s*toggleClass\s*\(\s*(?:true\b|false\b|undefined\b|\))/',
			'opacity'     => '/\.\s*css\s*\(\s*([\'"])opacity\1\s*\)/',
		);
	}

	/**
	 * Looks for the features in a script's text.
	 *
	 * @param string $code JavaScript.
	 * @return array[] Each: rule, line, snippet.
	 */
	public static function scan_code( $code ) {
		$code = self::without_comments( (string) $code );
		$hits = array();
		// A bare $ is jQuery only in a file that mentions jQuery: minified bundles use $ for their own variables.
		$has_jq = false !== stripos( $code, 'jquery' );
		foreach ( self::patterns() as $rule => $pattern ) {
			if ( ! preg_match_all( $pattern, $code, $m, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $m[0] as $found ) {
				if ( ! $has_jq && '$' === $found[0][0] ) {
					continue;
				}
				$offset = (int) $found[1];
				$start  = max( 0, $offset - 30 );
				$hits[] = array(
					'rule'    => $rule,
					'line'    => 1 + substr_count( $code, "\n", 0, $offset ),
					'snippet' => trim( preg_replace( '/\s+/', ' ', substr( $code, $start, 100 ) ) ),
				);
			}
		}
		usort(
			$hits,
			static function ( $a, $b ) {
				return $a['line'] <=> $b['line'];
			}
		);
		return $hits;
	}

	/**
	 * The script with its comments blanked, so a mention in a comment is not a use. Line breaks stay,
	 * so line numbers still match.
	 *
	 * @param string $code JavaScript.
	 * @return string
	 */
	private static function without_comments( $code ) {
		$out = preg_replace_callback(
			'#/\*[\s\S]*?\*/#',
			static function ( $m ) {
				return str_repeat( "\n", substr_count( $m[0], "\n" ) );
			},
			$code
		);
		if ( null === $out ) {
			return $code; // A pattern limit on a huge file: keep it as it was.
		}
		// A line comment: // that does not follow a colon (a web address) or a quote.
		$out2 = preg_replace( '#(?<![:\'"\\\\/])//[^\n]*#', '', $out );
		return null === $out2 ? $out : $out2;
	}

	/**
	 * Whether a script is a copy of jQuery itself (or of jQuery Migrate), which defines these
	 * functions rather than uses them.
	 *
	 * @param string $relative Path within the plugin or theme.
	 * @param string $head     The start of the file.
	 * @return bool
	 */
	public static function is_jquery_itself( $relative, $head = '' ) {
		$name = strtolower( basename( $relative ) );
		if ( preg_match( '/^jquery([-.]?(slim|migrate|\d[\w.]*))*(\.min)?\.js$/', $name ) ) {
			return true;
		}
		return (bool) preg_match( '/jQuery (?:JavaScript Library|Migrate)\b/i', substr( $head, 0, 600 ) );
	}

	// ── The scan, in steps ─────────────────────────────────────────────────────────────────────

	/**
	 * Starts a scan.
	 *
	 * @return string Job ID.
	 */
	public static function start() {
		$components = array();
		foreach ( Components::discover( false ) as $c ) {
			if ( empty( $c['is_active'] ) ) {
				continue; // Code that is not active never runs.
			}
			$components[] = array(
				'type'    => $c['type'],
				'slug'    => $c['slug'],
				'name'    => $c['name'],
				'version' => $c['version'],
				'root'    => Components::root( $c['type'], $c['rel_path'], $c['slug'] ),
			);
		}
		$id = strtolower( wp_generate_password( 12, false ) );
		self::save(
			array(
				'id'         => $id,
				'started'    => time(),
				'components' => $components,
				'ci'         => 0,
				'files'      => null,
				'fi'         => 0,
				'rows'       => array(),
				'scripts'    => 0,
				'skipped'    => 0,
				'status'     => 'running',
			)
		);
		return $id;
	}

	/**
	 * Takes the next step of a scan.
	 *
	 * @param string $id Job ID.
	 * @return array|null The job, or null when it has expired.
	 */
	public static function advance( $id ) {
		$state = self::load( $id );
		if ( ! $state ) {
			return null;
		}
		if ( 'running' !== $state['status'] ) {
			return $state;
		}
		$budget = Budget::for_batch();
		$n      = count( $state['components'] );

		while ( $state['ci'] < $n && $budget->has_time() ) {
			$c = $state['components'][ $state['ci'] ];
			if ( null === $state['files'] ) {
				$state['files'] = self::list_scripts( $c['root'] );
				$state['fi']    = 0;
			}
			$total = count( $state['files'] );
			while ( $state['fi'] < $total && $budget->has_time() ) {
				$relative = $state['files'][ $state['fi'] ];
				++$state['fi'];
				self::read_one( $state, $c, $relative );
			}
			if ( $state['fi'] >= $total ) {
				++$state['ci'];
				$state['files'] = null;
			}
		}

		if ( $state['ci'] >= $n ) {
			$state['status'] = 'done';
			self::finish( $state );
			delete_transient( self::key( $state['id'] ) );
			$state['percent'] = 100;
			return $state;
		}
		self::save( $state );
		return $state;
	}

	/**
	 * Share of the plugins and themes done, 0 to 99.
	 *
	 * @param array $state Job.
	 * @return int
	 */
	public static function percent( array $state ) {
		$n = count( $state['components'] );
		if ( 'done' === $state['status'] || 0 === $n ) {
			return 100;
		}
		return (int) min( 99, floor( 100 * $state['ci'] / $n ) );
	}

	/**
	 * Reads one script and adds what it finds to the job.
	 *
	 * @param array  $state    Job (changed).
	 * @param array  $c        The plugin or theme.
	 * @param string $relative Script path within it.
	 */
	private static function read_one( array &$state, array $c, $relative ) {
		$path = rtrim( $c['root'], '/\\' ) . '/' . $relative;
		$real = realpath( $path );
		$base = realpath( $c['root'] );
		if ( false === $real || false === $base || 0 !== strpos( wp_normalize_path( $real ), wp_normalize_path( $base ) . '/' ) ) {
			return; // A link pointing outside the folder.
		}
		if ( (int) filesize( $real ) > self::MAX_BYTES ) {
			++$state['skipped'];
			return;
		}
		$code = file_get_contents( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file inside the plugins or themes folder.
		if ( false === $code ) {
			++$state['skipped'];
			return;
		}
		if ( self::is_jquery_itself( $relative, $code ) ) {
			return;
		}
		++$state['scripts'];
		$key = $c['type'] . '|' . $c['slug'];
		if ( ! isset( $state['rows'][ $key ] ) ) {
			$state['rows'][ $key ] = array(
				'type'    => $c['type'],
				'name'    => $c['name'],
				'version' => $c['version'],
				'scripts' => 0,
				'rules'   => array(),
				'samples' => array(),
			);
		}
		++$state['rows'][ $key ]['scripts'];
		foreach ( self::scan_code( $code ) as $hit ) {
			$row                          = &$state['rows'][ $key ];
			$row['rules'][ $hit['rule'] ] = ( isset( $row['rules'][ $hit['rule'] ] ) ? $row['rules'][ $hit['rule'] ] : 0 ) + 1;
			if ( count( $row['samples'] ) < self::SAMPLES ) {
				$row['samples'][] = array(
					'file'    => $relative,
					'line'    => $hit['line'],
					'rule'    => $hit['rule'],
					'snippet' => $hit['snippet'],
				);
			}
			unset( $row );
		}
	}

	/**
	 * A plugin's or theme's script files.
	 *
	 * @param string $root Folder (or a single plugin file).
	 * @return string[] Paths relative to the folder.
	 */
	public static function list_scripts( $root ) {
		$root = rtrim( $root, '/\\' );
		if ( ! is_dir( $root ) || is_link( $root ) ) {
			return array();
		}
		$dirs   = new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::CURRENT_AS_FILEINFO );
		$filter = new \RecursiveCallbackFilterIterator(
			$dirs,
			static function ( \SplFileInfo $item ) {
				if ( $item->isLink() ) {
					return false;
				}
				return ! ( $item->isDir() && in_array( $item->getFilename(), self::SKIP_DIRS, true ) );
			}
		);
		$items  = new \RecursiveIteratorIterator( $filter, \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD );
		$out    = array();
		$prefix = strlen( $root ) + 1;
		foreach ( $items as $item ) {
			if ( 'js' === strtolower( $item->getExtension() ) && $item->isFile() ) {
				$out[] = str_replace( '\\', '/', substr( $item->getPathname(), $prefix ) );
			}
		}
		sort( $out, SORT_STRING );
		return $out;
	}

	/**
	 * Turns the finished job into the saved result.
	 *
	 * @param array $state Job.
	 */
	private static function finish( array $state ) {
		$found = array();
		foreach ( $state['rows'] as $row ) {
			if ( $row['rules'] ) {
				$found[] = $row;
			}
		}
		usort(
			$found,
			static function ( $a, $b ) {
				$ra = self::removed_count( $a['rules'] );
				$rb = self::removed_count( $b['rules'] );
				return $ra === $rb ? strcasecmp( $a['name'], $b['name'] ) : $rb <=> $ra;
			}
		);
		update_option(
			self::OPTION,
			array(
				'at'         => time(),
				'jquery'     => self::site_jquery(),
				'plugins'    => count( $state['components'] ),
				'scripts'    => $state['scripts'],
				'skipped'    => $state['skipped'],
				'found'      => $found,
				'clean_with' => count( $state['rows'] ) - count( $found ),
			),
			false
		);
	}

	/**
	 * How many of a row's hits are removals (not just changes to check).
	 *
	 * @param array $rules Rule => count.
	 * @return int
	 */
	public static function removed_count( array $rules ) {
		$all   = self::rules();
		$count = 0;
		foreach ( $rules as $rule => $n ) {
			if ( isset( $all[ $rule ] ) && 'removed' === $all[ $rule ]['level'] ) {
				$count += (int) $n;
			}
		}
		return $count;
	}

	/**
	 * The last finished scan.
	 *
	 * @return array|null
	 */
	public static function last() {
		$last = get_option( self::OPTION );
		return is_array( $last ) && isset( $last['at'] ) ? $last : null;
	}

	/**
	 * The jQuery version this site loads today.
	 *
	 * @return string '' when it cannot be told.
	 */
	public static function site_jquery() {
		$scripts = wp_scripts();
		if ( isset( $scripts->registered['jquery-core'] ) && is_string( $scripts->registered['jquery-core']->ver ) ) {
			return $scripts->registered['jquery-core']->ver;
		}
		return '';
	}

	/**
	 * Saves a running job.
	 *
	 * @param array $state Job.
	 */
	private static function save( array $state ) {
		set_transient( self::key( $state['id'] ), $state, self::TTL );
	}

	/**
	 * A running job, or null.
	 *
	 * @param string $id Job ID.
	 * @return array|null
	 */
	private static function load( $id ) {
		$state = get_transient( self::key( $id ) );
		return is_array( $state ) ? $state : null;
	}

	/**
	 * The transient's name. Lowercase, so a persistent object cache keys it the same every time.
	 *
	 * @param string $id Job ID.
	 * @return string
	 */
	private static function key( $id ) {
		return 'airworthy_pro_jq_' . strtolower( preg_replace( '/[^a-zA-Z0-9]/', '', $id ) );
	}

	// ── The tab ────────────────────────────────────────────────────────────────────────────────

	/**
	 * Hooks the tab and its form handler.
	 */
	public static function register() {
		add_filter( 'airworthy_admin_tabs', array( __CLASS__, 'add_tab' ), 9 );
		add_filter( 'airworthy_admin_tab_icons', array( __CLASS__, 'tab_icon' ) );
		add_action( 'airworthy_render_tab_' . self::TAB, array( __CLASS__, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_' . self::START, array( __CLASS__, 'handle_start' ) );
	}

	/**
	 * Adds the tab.
	 *
	 * @param array $tabs slug => label.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'jQuery 4', 'airworthy-pro' );
		return $tabs;
	}

	/**
	 * The tab's icon.
	 *
	 * @param array $icons slug => Dashicons class.
	 * @return array
	 */
	public static function tab_icon( $icons ) {
		$icons[ self::TAB ] = 'dashicons-media-code';
		return $icons;
	}

	/**
	 * The tab's address.
	 *
	 * @param array $args Extra query arguments.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'tab' => self::TAB ), $args ), \Airworthy\Admin\Page::url() );
	}

	/**
	 * Pro's styles on this tab.
	 */
	public static function enqueue() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which styles to load.
		if ( ! isset( $_GET['page'], $_GET['tab'] ) || \Airworthy\Admin\Page::SLUG !== $_GET['page'] || self::TAB !== $_GET['tab'] ) {
			return;
		}
		wp_enqueue_style( 'airworthy-pro-admin', AIRWORTHY_PRO_URL . 'assets/admin.css', array(), AIRWORTHY_PRO_VERSION . '.' . (int) filemtime( AIRWORTHY_PRO_DIR . 'assets/admin.css' ) );
	}

	/**
	 * Starts a scan and goes back to the tab.
	 */
	public static function handle_start() {
		if ( ! Capabilities::current_user_can_scan() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'airworthy-pro' ), 403 );
		}
		check_admin_referer( self::START );
		wp_safe_redirect( self::url( array( 'job' => self::start() ) ) );
		exit;
	}

	/**
	 * Draws the tab.
	 */
	public static function render() {
		if ( ! Capabilities::current_user_can_scan() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads a job ID.
		$job = isset( $_GET['job'] ) ? sanitize_key( wp_unslash( $_GET['job'] ) ) : '';
		$jq  = self::site_jquery();
		?>
		<div class="airworthy-card">
			<h2>🧩 <?php esc_html_e( 'Get ready for jQuery 4', 'airworthy-pro' ); ?></h2>
			<p class="airworthy-muted"><?php esc_html_e( 'jQuery 4 removed a list of old functions. Plugins and themes that still call them will stop working on a site that moves to jQuery 4. This reads the script files of your active plugins and themes and tells you which ones use them, so you can ask for an update before it matters. The list is the one in the official jQuery 4.0 upgrade guide.', 'airworthy-pro' ); ?></p>
			<?php if ( '' !== $jq ) : ?>
				<p class="airworthy-muted"><?php echo esc_html( sprintf( /* translators: %s: jQuery version number. */ __( 'This site loads jQuery %s today, so nothing here is broken yet. This is advance warning.', 'airworthy-pro' ), $jq ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		if ( '' !== $job ) {
			$state = self::advance( $job );
			if ( $state && 'running' === $state['status'] ) {
				self::running( $state );
				return;
			}
			if ( null === $state ) {
				$done = self::last();
				if ( ! $done ) {
					echo '<div class="airworthy-card"><p class="airworthy-note" role="status">' . esc_html__( 'That scan has expired. Start a new one.', 'airworthy-pro' ) . '</p></div>';
				}
			}
		}
		$last = self::last();
		if ( $last ) {
			self::result( $last );
		}
		self::form( (bool) $last );
	}

	/**
	 * The progress card, which reloads until the scan is done.
	 *
	 * @param array $state Job.
	 */
	private static function running( array $state ) {
		$percent = self::percent( $state );
		?>
		<div class="airworthy-card">
			<h2>⏳ <?php esc_html_e( 'Reading scripts…', 'airworthy-pro' ); ?></h2>
			<div class="airworthy-pro-watch-bar" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: percent. */ __( '%d percent done', 'airworthy-pro' ), $percent ) ); ?>"><span style="width:<?php echo (int) $percent; ?>%"></span></div>
			<p class="airworthy-muted"><?php esc_html_e( 'This page reloads by itself until the scan is done.', 'airworthy-pro' ); ?></p>
			<?php wp_print_inline_script_tag( 'setTimeout( function () { window.location.reload(); }, 1200 );' ); ?>
		</div>
		<?php
	}

	/**
	 * The result of the last scan.
	 *
	 * @param array $last Saved result.
	 */
	private static function result( array $last ) {
		$rules   = self::rules();
		$removed = 0;
		foreach ( $last['found'] as $row ) {
			$removed += self::removed_count( $row['rules'] ) > 0 ? 1 : 0;
		}
		$count = count( $last['found'] );
		if ( $removed > 0 ) {
			$icon = '🔴';
			/* translators: %d: number of plugins and themes. */
			$head = sprintf( _n( '%d plugin or theme uses jQuery features that jQuery 4 removes', '%d plugins and themes use jQuery features that jQuery 4 removes', $removed, 'airworthy-pro' ), $removed );
		} elseif ( $count > 0 ) {
			$icon = '🟡';
			$head = __( 'Nothing removed is used, but a few things behave differently in jQuery 4', 'airworthy-pro' );
		} else {
			$icon = '✅';
			$head = __( 'No jQuery features removed in jQuery 4 were found', 'airworthy-pro' );
		}
		?>
		<div class="airworthy-card">
			<h2><?php echo esc_html( $icon . ' ' . $head ); ?></h2>
			<ul class="airworthy-pro-facts">
				<li><span aria-hidden="true">📚</span> <?php echo esc_html( sprintf( /* translators: 1: number of scripts, 2: number of plugins and themes. */ __( 'Read %1$s script files from %2$s active plugins and themes', 'airworthy-pro' ), number_format_i18n( (int) $last['scripts'] ), number_format_i18n( (int) $last['plugins'] ) ) ); ?></li>
				<li><span aria-hidden="true">🕒</span> <?php echo esc_html( sprintf( /* translators: %s: date and time. */ __( 'Scanned %s', 'airworthy-pro' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['at'] ) ) ); ?></li>
				<?php if ( (int) $last['skipped'] > 0 ) : ?>
					<li><span aria-hidden="true">⚪</span> <?php echo esc_html( sprintf( /* translators: %d: number of files. */ _n( '%d script was too large to read and was skipped', '%d scripts were too large to read and were skipped', (int) $last['skipped'], 'airworthy-pro' ), (int) $last['skipped'] ) ); ?></li>
				<?php endif; ?>
			</ul>

			<?php foreach ( $last['found'] as $row ) : ?>
				<?php
				$bad  = self::removed_count( $row['rules'] );
				$mark = $bad > 0 ? '🔴' : '🟡';
				?>
				<details class="airworthy-pro-jq-row"<?php echo $bad > 0 && 1 === $count ? ' open' : ''; ?>>
					<summary>
						<?php echo esc_html( $mark . ' ' . $row['name'] . ' ' . $row['version'] ); ?>
						<span class="airworthy-muted">(<?php echo esc_html( 'theme' === $row['type'] ? __( 'theme', 'airworthy-pro' ) : __( 'plugin', 'airworthy-pro' ) ); ?>)</span>
					</summary>
					<ul class="airworthy-pro-watch-group">
						<?php foreach ( $row['rules'] as $rule => $n ) : ?>
							<?php
							if ( ! isset( $rules[ $rule ] ) ) {
								continue;
							}
							?>
							<li><code><?php echo esc_html( $rules[ $rule ]['label'] ); ?></code> × <?php echo (int) $n; ?>. <?php echo esc_html( $rules[ $rule ]['fix'] ); ?></li>
						<?php endforeach; ?>
					</ul>
					<p class="airworthy-muted"><?php esc_html_e( 'Where:', 'airworthy-pro' ); ?></p>
					<ul class="airworthy-pro-watch-group">
						<?php foreach ( $row['samples'] as $smp ) : ?>
							<li><code><?php echo esc_html( $smp['file'] . ':' . $smp['line'] ); ?></code> <?php echo esc_html( $smp['snippet'] ); ?></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $bad > 0 ) : ?>
						<p class="airworthy-muted"><?php esc_html_e( 'Check for a newer version of this one first. If it is current, ask its developer whether it works with jQuery 4, and send them the lines above.', 'airworthy-pro' ); ?></p>
					<?php endif; ?>
				</details>
			<?php endforeach; ?>

			<?php if ( (int) $last['clean_with'] > 0 ) : ?>
				<p class="airworthy-muted"><?php echo esc_html( sprintf( /* translators: %d: number of plugins and themes. */ _n( '%d other plugin or theme has scripts and none of these features.', '%d other plugins and themes have scripts and none of these features.', (int) $last['clean_with'], 'airworthy-pro' ), (int) $last['clean_with'] ) ); ?></p>
			<?php endif; ?>

			<h3><?php esc_html_e( 'What this can and cannot see', 'airworthy-pro' ); ?></h3>
			<p class="airworthy-muted"><?php esc_html_e( 'Airworthy searches the text of each .js file without running it, and skips WordPress itself and any copy of jQuery. It can flag a mention inside a quoted string, or a $ that is not jQuery. It cannot see JavaScript written inside PHP files, code that builds a function name while it runs, or the Ajax changes in jQuery 4 (JSON requests no longer turn into JSONP on their own, and scripts only run when the request says dataType "script"). Treat a clean result as good news, not a guarantee, and test on a staging copy.', 'airworthy-pro' ); ?></p>
		</div>
		<?php
	}

	/**
	 * The button that starts a scan.
	 *
	 * @param bool $again Whether there is a result already.
	 */
	private static function form( $again ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="airworthy-card">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::START ); ?>" />
			<?php wp_nonce_field( self::START ); ?>
			<p class="airworthy-pro-actions"><button type="submit" class="button button-primary">🔍 <?php echo esc_html( $again ? __( 'Scan again', 'airworthy-pro' ) : __( 'Scan scripts for jQuery 4', 'airworthy-pro' ) ); ?></button></p>
			<p class="airworthy-muted"><?php esc_html_e( 'Reads only. Nothing is changed and nothing leaves your site.', 'airworthy-pro' ); ?></p>
		</form>
		<?php
	}
}

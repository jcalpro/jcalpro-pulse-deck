<?php
/**
 * WordPress integration, permission checks, and read-only diagnostics.
 *
 * @package JcalPro\PulseDeck
 */

namespace JcalPro\PulseDeck;

use JcalPro\Admin\Navigation;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the admin screen, assets, and REST endpoint in a single namespace.
 */
final class Plugin {
	const VERSION    = '1.1.1';
	const SLUG       = 'jcalpro-pulse-deck';
	const CAPABILITY = 'manage_options';
	const REST_NS    = 'jcalpro-pulse-deck/v1';

	/** @var string Main plugin file, used to resolve asset and view paths. */
	private $plugin_file;


	/**
	 * Register integration hooks. Nothing runs on an interval or activation.
	 *
	 * @param string $plugin_file Absolute path to the main plugin file.
	 */
	public static function boot( $plugin_file ) {
		$plugin = new self( $plugin_file );

		add_action( 'init', array( $plugin, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $plugin, 'enqueue_assets' ) );
		add_action( 'rest_api_init', array( $plugin, 'register_routes' ) );
	}

	/** @param string $plugin_file Absolute path to the plugin bootstrap. */
	private function __construct( $plugin_file ) {
		$this->plugin_file = $plugin_file;
	}

	/** Register the administrator-only tool with the shared JCALPRO menu. */
	public function register_menu() {
		if ( ! is_admin() ) {
			return;
		}

		Navigation::add_tool(
			self::SLUG,
			__( 'Pulse Deck', 'jcalpro-pulse-deck' ),
			__( 'Measure authenticated WordPress REST response times and inspect the current hosting environment.', 'jcalpro-pulse-deck' ),
			array( $this, 'render_page' )
		);
	}

	/**
	 * Load unminified assets only on the Pulse Deck admin screen.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		$page_hook = Navigation::hook( self::SLUG );
		if ( ! $page_hook || $hook_suffix !== $page_hook || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$asset_url = plugin_dir_url( $this->plugin_file ) . 'assets/';

		wp_enqueue_style( self::SLUG, $asset_url . 'jcalpro-pulse-deck.css', array(), self::VERSION );
		wp_enqueue_script( self::SLUG, $asset_url . 'jcalpro-pulse-deck.js', array(), self::VERSION, true );

		// WordPress handles JSON encoding; the REST nonce stays inside the admin page.
		wp_localize_script(
			self::SLUG,
			'jcalproPulseDeck',
			array(
				'endpoint' => rest_url( self::REST_NS . '/pulse' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'strings'  => array(
					'ready'       => __( 'Ready to test.', 'jcalpro-pulse-deck' ),
					'running'     => __( 'Testing request %1$d of %2$d…', 'jcalpro-pulse-deck' ),
					'complete'    => __( 'Pulse complete. Five authenticated responses received.', 'jcalpro-pulse-deck' ),
					'failed'      => __( 'The pulse stopped. Check REST API access and your login, then retry.', 'jcalpro-pulse-deck' ),
					'timeout'     => __( 'A request timed out. Retry when the server is responsive.', 'jcalpro-pulse-deck' ),
					'origin'      => __( 'The REST endpoint is not on the same origin as this admin page. Check the site URL configuration.', 'jcalpro-pulse-deck' ),
					'invalid'     => __( 'The response could not be verified. Check REST caching and security rules.', 'jcalpro-pulse-deck' ),
					'run'         => __( 'Run 5-request pulse', 'jcalpro-pulse-deck' ),
					'rerun'       => __( 'Run another pulse', 'jcalpro-pulse-deck' ),
					'pending'     => __( 'Not measured', 'jcalpro-pulse-deck' ),
					'result'      => __( '%1$d ms', 'jcalpro-pulse-deck' ),
					'rating_excellent'         => __( 'Excellent', 'jcalpro-pulse-deck' ),
					'rating_good'              => __( 'Good', 'jcalpro-pulse-deck' ),
					'rating_poor'              => __( 'Poor', 'jcalpro-pulse-deck' ),
					'rating_needs_help'        => __( 'Needs help', 'jcalpro-pulse-deck' ),
					'rating_excellent_detail'  => __( 'Quick responses in this pulse.', 'jcalpro-pulse-deck' ),
					'rating_good_detail'       => __( 'Responsive in this pulse; compare results over time.', 'jcalpro-pulse-deck' ),
					'rating_poor_detail'       => __( 'Slower responses in this pulse. Compare PHP timing and network conditions.', 'jcalpro-pulse-deck' ),
					'rating_needs_help_detail' => __( 'Slow responses in this pulse. Repeat the test and investigate PHP, proxy, and network delays.', 'jcalpro-pulse-deck' ),
					'rating_idle'              => __( 'Not rated', 'jcalpro-pulse-deck' ),
					'rating_idle_detail'       => __( 'Complete five requests to receive an indicative rating.', 'jcalpro-pulse-deck' ),
					'rating_running'           => __( 'Measuring…', 'jcalpro-pulse-deck' ),
					'rating_running_detail'    => __( 'A rating appears after all five requests finish.', 'jcalpro-pulse-deck' ),
					'rating_error'             => __( 'Incomplete', 'jcalpro-pulse-deck' ),
					'rating_error_detail'      => __( 'No overall rating is assigned to an incomplete test.', 'jcalpro-pulse-deck' ),
					'php_unavailable'          => __( 'Unavailable', 'jcalpro-pulse-deck' ),
				),
			)
		);
	}

	/** Register a read-only, capability-protected REST route. */
	public function register_routes() {
		register_rest_route(
			self::REST_NS,
			'/pulse',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'pulse' ),
				'permission_callback' => array( $this, 'can_pulse' ),
				'args'                => array(
					'probe' => array(
						'required'          => true,
						'type'              => 'string',
						'validate_callback' => array( $this, 'validate_probe' ),
					),
				),
			)
		);
	}

	/**
	 * The nonce protects cookie-authenticated REST requests; a capability
	 * check independently authorizes access. A nonce is not authorization.
	 *
	 * @return bool
	 */
	public function can_pulse() {
		return current_user_can( self::CAPABILITY );
	}

	/**
	 * Accept a bounded, opaque request identifier, never a URL or SQL.
	 *
	 * @param mixed $value Incoming probe token.
	 * @return bool
	 */
	public function validate_probe( $value ) {
		return is_string( $value ) && 1 === preg_match( '/\A[a-z0-9-]{1,60}\z/', $value );
	}

	/**
	 * Return challenge-matched JSON with a local PHP timing, without secrets.
	 * No queries, custom connections, or persistent plugin writes occur here.
	 *
	 * @param \WP_REST_Request $request Validated REST request.
	 * @return \WP_REST_Response
	 */
	public function pulse( \WP_REST_Request $request ) {
		// PHP supplies its request-start timestamp; no database timer or connection is needed.
		// This captures PHP/WordPress processing up to the callback, not network or response delivery.
		$jcalpro_php_ms = null;
		if ( isset( $_SERVER['REQUEST_TIME_FLOAT'] ) && is_numeric( $_SERVER['REQUEST_TIME_FLOAT'] ) ) {
			$jcalpro_elapsed = ( microtime( true ) - (float) $_SERVER['REQUEST_TIME_FLOAT'] ) * 1000;
			if ( is_finite( $jcalpro_elapsed ) && $jcalpro_elapsed >= 0 ) {
				$jcalpro_php_ms = round( $jcalpro_elapsed, 1 );
			}
		}

		$response = new \WP_REST_Response(
			array(
				'ok'     => true,
				'probe'  => $request->get_param( 'probe' ),
				'php_ms' => $jcalpro_php_ms,
			),
			200
		);

		$response->header( 'Cache-Control', 'no-store, private, max-age=0' );

		return $response;
	}

	/**
	 * Read standard WordPress and PHP runtime values. WordPress manages its
	 * own database connection. I use the existing WordPress APIs and do not
	 * open, close, or bypass that connection.
	 *
	 * @return array
	 */
	private function get_snapshot() {
		$theme   = wp_get_theme();
		$plugins = get_option( 'active_plugins', array() );
		$memory  = ini_get( 'memory_limit' );

		return array(
			array(
				'label' => __( 'WordPress', 'jcalpro-pulse-deck' ),
				'value' => get_bloginfo( 'version' ),
				'note'  => __( 'Installed core version', 'jcalpro-pulse-deck' ),
			),
			array(
				'label' => __( 'PHP runtime', 'jcalpro-pulse-deck' ),
				'value' => PHP_VERSION,
				'note'  => __( 'Version serving this request', 'jcalpro-pulse-deck' ),
			),
			array(
				'label' => __( 'PHP memory limit', 'jcalpro-pulse-deck' ),
				'value' => false === $memory ? __( 'Unavailable', 'jcalpro-pulse-deck' ) : ( '-1' === $memory ? __( 'Unlimited', 'jcalpro-pulse-deck' ) : $memory ),
				'note'  => __( 'Effective runtime setting', 'jcalpro-pulse-deck' ),
			),
			array(
				'label' => __( 'External object cache', 'jcalpro-pulse-deck' ),
				'value' => wp_using_ext_object_cache() ? __( 'Enabled', 'jcalpro-pulse-deck' ) : __( 'Not enabled', 'jcalpro-pulse-deck' ),
				'note'  => __( 'WordPress object-cache status', 'jcalpro-pulse-deck' ),
			),
			array(
				'label' => __( 'Active theme', 'jcalpro-pulse-deck' ),
				'value' => $theme->get( 'Name' ),
				'note'  => __( 'Current site theme', 'jcalpro-pulse-deck' ),
			),
			array(
				'label' => __( 'Site-active plugins', 'jcalpro-pulse-deck' ),
				'value' => (string) count( is_array( $plugins ) ? $plugins : array() ),
				'note'  => __( 'Excludes network-active and must-use plugins', 'jcalpro-pulse-deck' ),
			),
		);
	}

	/** Render the escaped, read-only administrator view. */
	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'jcalpro-pulse-deck' ), '', array( 'response' => 403 ) );
		}

		$jcalpro_metrics = $this->get_snapshot();
		$jcalpro_version = self::VERSION;

		require plugin_dir_path( $this->plugin_file ) . 'views/admin-page.php';
	}
}

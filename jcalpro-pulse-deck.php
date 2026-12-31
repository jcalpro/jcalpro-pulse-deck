<?php
/**
 * Plugin Name: JCALPRO Pulse Deck
 * Description: An interactive, read-only WordPress hosting snapshot and authenticated REST latency tester.
 * Version: 1.1.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Joseph (Joe) Calcagno
 * Author URI: https://jcal.pro/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: jcalpro-pulse-deck
 *
 * @package JcalPro\PulseDeck
 */

namespace JcalPro\PulseDeck;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-jcalpro-navigation.php';
require_once __DIR__ . '/includes/class-jcalpro-pulse-deck.php';

Plugin::boot( __FILE__ );

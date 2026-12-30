<?php
/**
 * Pulse Deck dashboard. All dynamic output is escaped in the view.
 *
 * @package JcalPro\PulseDeck
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap jcalpro-deck" id="jcalpro-pulse-deck">
	<header class="jcalpro-header">
		<div class="jcalpro-identity">
			<div class="jcalpro-mark" aria-hidden="true"><span>J</span><i></i></div>
			<div>
				<p class="jcalpro-brand">JCALPRO</p>
				<h1><?php esc_html_e( 'Pulse Deck', 'jcalpro-pulse-deck' ); ?></h1>
				<p class="jcalpro-subtitle"><?php esc_html_e( 'A little window into your WordPress stack.', 'jcalpro-pulse-deck' ); ?></p>
			</div>
		</div>
		<div class="jcalpro-version"><?php echo esc_html( 'v' . $jcalpro_version ); ?></div>
	</header>

	<div class="jcalpro-layout">
		<section class="jcalpro-card jcalpro-pulse" aria-labelledby="jcalpro-pulse-title">
			<div class="jcalpro-card-heading">
				<div>
					<h2 id="jcalpro-pulse-title"><?php esc_html_e( 'Live pulse', 'jcalpro-pulse-deck' ); ?></h2>
					<p><?php esc_html_e( 'Measure how consistently your WordPress REST API responds to five small, authenticated browser requests.', 'jcalpro-pulse-deck' ); ?></p>
				</div>
				<span class="jcalpro-led" data-jcalpro-state="idle" aria-hidden="true"></span>
			</div>

			<div class="jcalpro-chart" role="group" aria-label="<?php esc_attr_e( 'Response times for five requests', 'jcalpro-pulse-deck' ); ?>">
				<?php for ( $jcalpro_i = 1; $jcalpro_i <= 5; $jcalpro_i++ ) : ?>
					<div class="jcalpro-sample" data-jcalpro-sample="<?php echo esc_attr( (string) $jcalpro_i ); ?>">
						<span class="jcalpro-sample-value" data-jcalpro-value>—</span>
						<div class="jcalpro-bar-track" aria-hidden="true"><div class="jcalpro-bar"></div></div>
						<span class="jcalpro-sample-label"><?php echo esc_html( str_pad( (string) $jcalpro_i, 2, '0', STR_PAD_LEFT ) ); ?></span>
						<span class="jcalpro-sample-rating" data-jcalpro-rating>—</span>
					</div>
				<?php endfor; ?>
			</div>

			<div class="jcalpro-summary">
				<div><span><?php esc_html_e( 'Fastest', 'jcalpro-pulse-deck' ); ?></span><strong id="jcalpro-fastest">—</strong></div>
				<div><span><?php esc_html_e( 'Median', 'jcalpro-pulse-deck' ); ?></span><strong id="jcalpro-median">—</strong></div>
				<div><span><?php esc_html_e( 'Slowest', 'jcalpro-pulse-deck' ); ?></span><strong id="jcalpro-slowest">—</strong></div>
			</div>

			<div class="jcalpro-verdict" id="jcalpro-verdict" data-jcalpro-rating-band="unrated" role="status">
				<div>
					<p class="jcalpro-verdict-label"><?php esc_html_e( 'Median pulse rating', 'jcalpro-pulse-deck' ); ?></p>
					<strong id="jcalpro-rating-title"><?php esc_html_e( 'Not rated', 'jcalpro-pulse-deck' ); ?></strong>
					<p id="jcalpro-rating-detail"><?php esc_html_e( 'Complete five requests to receive an indicative rating.', 'jcalpro-pulse-deck' ); ?></p>
				</div>
				<span class="jcalpro-rating-indicator" aria-hidden="true"></span>
			</div>

			<div class="jcalpro-server-timing">
				<div>
					<p><?php esc_html_e( 'Median PHP / WordPress time', 'jcalpro-pulse-deck' ); ?></p>
					<small><?php esc_html_e( 'PHP request start to REST callback; excludes response delivery.', 'jcalpro-pulse-deck' ); ?></small>
				</div>
				<strong id="jcalpro-php-median">—</strong>
			</div>

			<div class="jcalpro-rating-legend" aria-label="<?php esc_attr_e( 'Indicative response-time thresholds', 'jcalpro-pulse-deck' ); ?>">
				<span data-jcalpro-rating-band="excellent"><i aria-hidden="true"></i><?php esc_html_e( 'Excellent · < 200 ms', 'jcalpro-pulse-deck' ); ?></span>
				<span data-jcalpro-rating-band="good"><i aria-hidden="true"></i><?php esc_html_e( 'Good · 200–399 ms', 'jcalpro-pulse-deck' ); ?></span>
				<span data-jcalpro-rating-band="poor"><i aria-hidden="true"></i><?php esc_html_e( 'Poor · 400–799 ms', 'jcalpro-pulse-deck' ); ?></span>
				<span data-jcalpro-rating-band="needs_help"><i aria-hidden="true"></i><?php esc_html_e( 'Needs help · 800+ ms', 'jcalpro-pulse-deck' ); ?></span>
			</div>
			<p class="jcalpro-rating-note"><?php esc_html_e( 'Indicative Pulse Deck thresholds only; not a WordPress standard or a site-health grade.', 'jcalpro-pulse-deck' ); ?></p>

			<div class="jcalpro-controls">
				<button type="button" class="jcalpro-button" id="jcalpro-run" disabled><?php esc_html_e( 'Run 5-request pulse', 'jcalpro-pulse-deck' ); ?></button>
				<p class="jcalpro-status" id="jcalpro-status" role="status"><?php esc_html_e( 'Ready to test.', 'jcalpro-pulse-deck' ); ?></p>
			</div>
			<noscript><p class="jcalpro-footnote"><?php esc_html_e( 'Enable JavaScript to run the pulse test.', 'jcalpro-pulse-deck' ); ?></p></noscript>
			<p class="jcalpro-footnote"><?php esc_html_e( 'Each bar shows the elapsed time from your browser sending a request to receiving and processing its WordPress JSON response. Lower is faster; consistency is useful. Bars scale to the largest measured sample. This is not a full-page speed test or a server-only benchmark.', 'jcalpro-pulse-deck' ); ?></p>
		</section>

		<section class="jcalpro-card jcalpro-stack" aria-labelledby="jcalpro-stack-title">
			<div class="jcalpro-card-heading">
				<div>
					<h2 id="jcalpro-stack-title"><?php esc_html_e( 'Hosting snapshot', 'jcalpro-pulse-deck' ); ?></h2>
					<p><?php esc_html_e( 'Read-only details from the current admin request.', 'jcalpro-pulse-deck' ); ?></p>
				</div>
			</div>
			<dl class="jcalpro-metrics">
				<?php foreach ( $jcalpro_metrics as $jcalpro_metric ) : ?>
					<div class="jcalpro-metric">
						<dt><?php echo esc_html( $jcalpro_metric['label'] ); ?></dt>
						<dd><?php echo esc_html( $jcalpro_metric['value'] ); ?></dd>
						<dd class="jcalpro-metric-note"><?php echo esc_html( $jcalpro_metric['note'] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</section>
	</div>

	<footer class="jcalpro-footer">
		<span><?php esc_html_e( 'No telemetry. No scheduled tasks. No custom database writes.', 'jcalpro-pulse-deck' ); ?></span>
		<a href="https://jcal.pro/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Built by Joseph (Joe) Calcagno · JCALPRO', 'jcalpro-pulse-deck' ); ?></a>
	</footer>
</div>

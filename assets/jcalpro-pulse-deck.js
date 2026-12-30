/* global jcalproPulseDeck */
/**
 * JCALPRO Pulse Deck — sequential, user-initiated REST probes.
 * Plain JavaScript, no dependencies, no telemetry, and no browser storage.
 */
(function () {
	'use strict';

	const deck = document.getElementById('jcalpro-pulse-deck');
	const config = window.jcalproPulseDeck;
	if (!deck || !config) {
		return;
	}

	const button = deck.querySelector('#jcalpro-run');
	const status = deck.querySelector('#jcalpro-status');
	const led = deck.querySelector('.jcalpro-led');
	const verdict = deck.querySelector('#jcalpro-verdict');
	const ratingTitle = deck.querySelector('#jcalpro-rating-title');
	const ratingDetail = deck.querySelector('#jcalpro-rating-detail');
	const phpMedian = deck.querySelector('#jcalpro-php-median');
	const samples = Array.from(deck.querySelectorAll('[data-jcalpro-sample]'));
	const metrics = {
		fastest: deck.querySelector('#jcalpro-fastest'),
		median: deck.querySelector('#jcalpro-median'),
		slowest: deck.querySelector('#jcalpro-slowest')
	};

	const SAMPLE_COUNT = 5;
	const TIMEOUT_MS = 8000;
	const PAUSE_MS = 140;
	let running = false;

	// Localized format strings are controlled by the plugin, not the REST response.
	function format(template, ...values) {
		return values.reduce((text, value, index) => text.replace('%' + (index + 1) + '$d', String(value)), template);
	}

	function milliseconds(value) {
		return format(config.strings.result, Math.round(value));
	}

	function median(values) {
		const sorted = [...values].sort((a, b) => a - b);
		const middle = Math.floor(sorted.length / 2);
		return sorted.length % 2 ? sorted[middle] : (sorted[middle - 1] + sorted[middle]) / 2;
	}

	// An indicative rating of the displayed rounded round-trip time,
	// not a universal page-speed or site-health standard.
	function ratingBand(value) {
		const rounded = Math.round(value);
		if (rounded < 200) return 'excellent';
		if (rounded < 400) return 'good';
		if (rounded < 800) return 'poor';
		return 'needs_help';
	}

	// All response-derived output uses textContent rather than HTML insertion.
	function render(values, state) {
		const timings = values.map(sample => sample.roundTrip);
		const largest = Math.max(1, ...timings);
		const complete = state === 'complete' && values.length === SAMPLE_COUNT;

		samples.forEach((sample, index) => {
			const value = sample.querySelector('[data-jcalpro-value]');
			const grade = sample.querySelector('[data-jcalpro-rating]');
			const bar = sample.querySelector('.jcalpro-bar');
			const measured = index < timings.length;
			const band = measured ? ratingBand(timings[index]) : 'unrated';
			sample.dataset.jcalproMeasured = String(measured);
			sample.dataset.jcalproRatingBand = band;
			value.textContent = measured ? milliseconds(timings[index]) : '—';
			grade.textContent = measured ? config.strings['rating_' + band] : '—';
			value.setAttribute('aria-label', measured ? milliseconds(timings[index]) : config.strings.pending);
			bar.style.setProperty('--jcalpro-bar-height', measured ? Math.max(5, timings[index] / largest * 100) + '%' : '0%');
		});

		metrics.fastest.textContent = timings.length ? milliseconds(Math.min(...timings)) : '—';
		metrics.median.textContent = timings.length ? milliseconds(median(timings)) : '—';
		metrics.slowest.textContent = timings.length ? milliseconds(Math.max(...timings)) : '—';

		// An incomplete run never receives an overall score.
		const band = complete ? ratingBand(median(timings)) : 'unrated';
		const verdictKey = complete ? band : state;
		verdict.dataset.jcalproRatingBand = band;
		ratingTitle.textContent = config.strings['rating_' + verdictKey];
		ratingDetail.textContent = config.strings['rating_' + verdictKey + '_detail'];

		// PHP timing describes only the measured PHP request interval.
		// A missing timing does not invalidate the browser round-trip measurement.
		const phpTimes = values.map(sample => sample.phpMs).filter(value => value !== null);
		phpMedian.textContent = complete && phpTimes.length === SAMPLE_COUNT
			? milliseconds(median(phpTimes))
			: complete ? config.strings.php_unavailable : '—';
	}

	// Same-origin only: never send the REST nonce or credentials to another host.
	async function probe() {
		const endpoint = new URL(config.endpoint, window.location.href);
		if (endpoint.origin !== window.location.origin) {
			throw new Error('origin');
		}
		const token = Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
		endpoint.searchParams.set('probe', token);

		const controller = new AbortController();
		const timeout = window.setTimeout(() => controller.abort(), TIMEOUT_MS);
		const start = performance.now();

		try {
			const response = await fetch(endpoint.href, {
				method: 'GET',
				headers: { 'Accept': 'application/json', 'X-WP-Nonce': config.nonce },
				credentials: 'same-origin',
				cache: 'no-store',
				redirect: 'error',
				signal: controller.signal
			});
			if (!response.ok) {
				throw new Error('request');
			}
			const payload = await response.json();
			if (!payload || payload.ok !== true || payload.probe !== token) {
				throw new Error('invalid');
			}
			const roundTrip = Math.max(0, performance.now() - start);
			const phpMs = typeof payload.php_ms === 'number' && Number.isFinite(payload.php_ms) && payload.php_ms >= 0
				? payload.php_ms : null;
			return { roundTrip, phpMs };
		} finally {
			window.clearTimeout(timeout);
		}
	}

	function pause() {
		return new Promise(resolve => window.setTimeout(resolve, PAUSE_MS));
	}

	async function run() {
		if (running) {
			return;
		}

		running = true;
		button.disabled = true;
		led.dataset.jcalproState = 'running';
		const values = [];
		render(values, 'running');

		try {
			for (let index = 0; index < SAMPLE_COUNT; index++) {
				status.textContent = format(config.strings.running, index + 1, SAMPLE_COUNT);
				values.push(await probe());
				render(values, 'running');
				if (index < SAMPLE_COUNT - 1) {
					await pause();
				}
			}
			led.dataset.jcalproState = 'complete';
			render(values, 'complete');
			status.textContent = config.strings.complete;
		} catch (error) {
			led.dataset.jcalproState = 'error';
			render(values, 'error');
			const message = error && error.message;
			if (error && error.name === 'AbortError') {
				status.textContent = config.strings.timeout;
			} else if (message === 'origin' || message === 'invalid') {
				status.textContent = config.strings[message];
			} else {
				status.textContent = config.strings.failed;
			}
		} finally {
			running = false;
			button.disabled = false;
			button.textContent = config.strings.rerun;
		}
	}

	button.addEventListener('click', run);
	button.disabled = false;
}());

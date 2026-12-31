/**
 * Dependency-free behavioral tests for the browser controller.
 * Run: node --test tests/pulse-deck.test.cjs
 *
 * These use simulated DOM and REST responses; they do not replace a live
 * WordPress/PHP integration test or visual browser check.
 */
'use strict';

const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');

const source = readFileSync(join(__dirname, '../assets/jcalpro-pulse-deck.js'), 'utf8');

function element() {
	return {
		dataset: {},
		textContent: '',
		disabled: true,
		attributes: {},
		style: { setProperty(name, value) { this[name] = value; } },
		setAttribute(name, value) { this.attributes[name] = value; },
		addEventListener(name, callback) { this[name] = callback; }
	};
}

function fixture(respond, options = {}) {
	const controls = {
		'#jcalpro-run': element(),
		'#jcalpro-status': element(),
		'.jcalpro-led': element(),
		'#jcalpro-verdict': element(),
		'#jcalpro-rating-title': element(),
		'#jcalpro-rating-detail': element(),
		'#jcalpro-php-median': element(),
		'#jcalpro-fastest': element(),
		'#jcalpro-median': element(),
		'#jcalpro-slowest': element()
	};
	const samples = Array.from({ length: 5 }, () => {
		const sample = element();
		sample.value = element();
		sample.bar = element();
		sample.grade = element();
		sample.querySelector = selector => selector === '[data-jcalpro-value]' ? sample.value : selector === '[data-jcalpro-rating]' ? sample.grade : sample.bar;
		return sample;
	});
	const deck = {
		querySelector: selector => controls[selector],
		querySelectorAll: () => samples
	};
	const strings = {
		running: 'Testing %1$d of %2$d',
		complete: 'Complete',
		failed: 'Failed',
		timeout: 'Timed out',
		origin: 'Wrong origin',
		invalid: 'Invalid response',
		rerun: 'Run again',
		pending: 'Not measured',
		result: '%1$d ms',
		rating_excellent: 'Excellent',
		rating_good: 'Good',
		rating_poor: 'Poor',
		rating_needs_help: 'Needs help',
		rating_excellent_detail: 'Quick',
		rating_good_detail: 'Responsive',
		rating_poor_detail: 'Slower',
		rating_needs_help_detail: 'Slow',
		rating_idle: 'Not rated',
		rating_idle_detail: 'Awaiting pulse',
		rating_running: 'Measuring',
		rating_running_detail: 'Waiting for five samples',
		rating_error: 'Incomplete',
		rating_error_detail: 'No rating',
		php_unavailable: 'Unavailable'
	};
	const calls = [];
	let clock = 0;
	const latencies = options.latencies || [50, 90, 30, 70, 110];
	const config = { endpoint: options.endpoint || 'https://example.test/wp-json/jcalpro-pulse-deck/v1/pulse', nonce: 'mock-nonce', strings };
	const context = {
		document: { getElementById: () => deck },
		window: {
			location: { href: 'https://example.test/wp-admin/admin.php?page=jcalpro-pulse-deck', origin: 'https://example.test' },
			jcalproPulseDeck: config,
			setTimeout: (callback, ms) => ms === 140 ? setTimeout(callback, 0) : 0,
			clearTimeout
		},
		URL,
		AbortController,
		performance: { now: () => clock },
		fetch: async (url, request) => {
			const probe = new URL(url).searchParams.get('probe');
			calls.push({ probe, request });
			clock += latencies[(calls.length - 1) % latencies.length];
			return respond(probe, request);
		}
	};
	vm.runInNewContext(source, context);
	return { controls, samples, calls, config };
}

const success = probe => ({ ok: true, json: async () => ({ ok: true, probe, php_ms: 20 }) });

test('five unique probes, same-origin nonce, sorted statistics and retry', async () => {
	const f = fixture(success);
	const button = f.controls['#jcalpro-run'];
	assert.equal(button.disabled, false);
	const run = button.click();
	assert.equal(button.disabled, true);
	await button.click(); // Ignored while the initial pulse is running.
	await run;
	assert.equal(f.calls.length, 5);
	assert.equal(new Set(f.calls.map(call => call.probe)).size, 5);
	f.calls.forEach(({ request }) => {
		assert.equal(request.headers['X-WP-Nonce'], 'mock-nonce');
		assert.equal(request.credentials, 'same-origin');
		assert.equal(request.cache, 'no-store');
		assert.equal(request.redirect, 'error');
	});
	assert.equal(f.controls['#jcalpro-fastest'].textContent, '30 ms');
	assert.equal(f.controls['#jcalpro-median'].textContent, '70 ms');
	assert.equal(f.controls['#jcalpro-rating-title'].textContent, 'Excellent');
	assert.equal(f.controls['#jcalpro-verdict'].dataset.jcalproRatingBand, 'excellent');
	assert.equal(f.controls['#jcalpro-php-median'].textContent, '20 ms');
	assert.equal(f.controls['#jcalpro-slowest'].textContent, '110 ms');
	assert.equal(f.controls['.jcalpro-led'].dataset.jcalproState, 'complete');
	assert.equal(f.samples.filter(sample => sample.dataset.jcalproMeasured === 'true').length, 5);
	assert.equal(button.disabled, false);
	await button.click();
	assert.equal(f.calls.length, 10);
});

test('an HTTP error stops the pulse and re-enables the controls', async () => {
	const f = fixture(() => ({ ok: false }));
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.calls.length, 1);
	assert.equal(f.controls['#jcalpro-status'].textContent, 'Failed');
	assert.equal(f.controls['.jcalpro-led'].dataset.jcalproState, 'error');
	assert.equal(f.controls['#jcalpro-run'].disabled, false);
});

test('a mismatched challenge is rejected; no false result is displayed', async () => {
	const f = fixture(() => ({ ok: true, json: async () => ({ ok: true, probe: 'wrong' }) }));
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.controls['#jcalpro-status'].textContent, 'Invalid response');
	assert.equal(f.controls['#jcalpro-fastest'].textContent, '—');
	assert.equal(f.samples.filter(sample => sample.dataset.jcalproMeasured === 'true').length, 0);
});

test('cross-origin endpoint is blocked before sending a request or nonce', async () => {
	const f = fixture(success, { endpoint: 'https://unrelated.test/pulse' });
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.calls.length, 0);
	assert.equal(f.controls['#jcalpro-status'].textContent, 'Wrong origin');
});

test('aborted request displays timeout, then allows retry', async () => {
	const f = fixture(() => { const error = new Error('test abort'); error.name = 'AbortError'; throw error; });
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.controls['#jcalpro-status'].textContent, 'Timed out');
	assert.equal(f.controls['#jcalpro-run'].disabled, false);
});

test('partial pulse retains successful samples and computes partial median', async () => {
	let count = 0;
	const f = fixture(probe => ++count <= 2 ? success(probe) : { ok: false });
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.calls.length, 3);
	assert.equal(f.controls['#jcalpro-median'].textContent, '70 ms');
	assert.equal(f.samples.filter(sample => sample.dataset.jcalproMeasured === 'true').length, 2);
	assert.equal(f.controls['.jcalpro-led'].dataset.jcalproState, 'error');
});

test('median and sample rating boundaries agree with displayed rounded milliseconds', async () => {
	for (const [time, label, band] of [
		[199, 'Excellent', 'excellent'],
		[199.5, 'Good', 'good'],
		[200, 'Good', 'good'],
		[399, 'Good', 'good'],
		[400, 'Poor', 'poor'],
		[799, 'Poor', 'poor'],
		[800, 'Needs help', 'needs_help']
	]) {
		const f = fixture(success, { latencies: Array(5).fill(time) });
		await f.controls['#jcalpro-run'].click();
		assert.equal(f.controls['#jcalpro-rating-title'].textContent, label);
		assert.equal(f.controls['#jcalpro-verdict'].dataset.jcalproRatingBand, band);
		assert.equal(f.samples[0].grade.textContent, label);
		assert.equal(f.samples[0].dataset.jcalproRatingBand, band);
	}
});

test('mixed samples use median overall rating; PHP timing is measured separately', async () => {
	const php = [40, 35, 50, 30, 45];
	let index = 0;
	const f = fixture(probe => ({ ok: true, json: async () => ({ ok: true, probe, php_ms: php[index++] }) }), { latencies: [125, 424, 422, 815, 220] });
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.controls['#jcalpro-rating-title'].textContent, 'Poor');
	assert.equal(f.controls['#jcalpro-median'].textContent, '422 ms');
	assert.equal(f.controls['#jcalpro-php-median'].textContent, '40 ms');
	assert.equal(f.samples[0].grade.textContent, 'Excellent');
	assert.equal(f.samples[3].grade.textContent, 'Needs help');
});

test('missing, negative or nonnumeric PHP timing leaves valid round-trip rating', async () => {
	const invalid = [undefined, -1, '20', null, 15];
	let index = 0;
	const f = fixture(probe => ({ ok: true, json: async () => ({ ok: true, probe, php_ms: invalid[index++] }) }));
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.controls['#jcalpro-rating-title'].textContent, 'Excellent');
	assert.equal(f.controls['#jcalpro-php-median'].textContent, 'Unavailable');
});

test('partial results are visible but do not receive an overall rating or PHP median', async () => {
	let count = 0;
	const f = fixture(probe => ++count <= 2 ? success(probe) : { ok: false });
	await f.controls['#jcalpro-run'].click();
	assert.equal(f.controls['#jcalpro-rating-title'].textContent, 'Incomplete');
	assert.equal(f.controls['#jcalpro-verdict'].dataset.jcalproRatingBand, 'unrated');
	assert.equal(f.controls['#jcalpro-php-median'].textContent, '—');
	assert.equal(f.samples[0].grade.textContent, 'Excellent');
});

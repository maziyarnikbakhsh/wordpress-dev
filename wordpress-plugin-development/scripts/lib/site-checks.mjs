/** Checks in throwaway WordPress sites. Each site is one Playground process with its own database. */
import { cpSync, existsSync, mkdirSync, readdirSync, readFileSync, renameSync, rmSync, writeFileSync } from 'node:fs';
import { homedir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { run } from './qa.mjs';
import { releaseFiles } from './release-files.mjs';
import { readZip } from './zip.mjs';

const qaFiles = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'assets', 'qa');

export function siteChecks({ dir, plugin, home, files, work, env, min, woocommerce, multilingual, tests }) {
	const cli = join(home, 'node_modules/@wp-playground/cli/wp-playground.js');

	const has = (name) => tests.includes(`tests/${name}`);
	const general = tests.filter((f) => !/\/(multilingual|uninstall)\.php$/.test(f));

	// Playground keeps WordPress zips in the home folder: give it one inside the tools folder.
	const fakeHome = join(home, 'cache', 'home');
	const siteEnv = { ...env, HOME: fakeHome, USERPROFILE: fakeHome };
	const prepare = once(() => {
		const cache = join(fakeHome, '.wordpress-playground');
		mkdirSync(cache, { recursive: true });
		const existing = join(homedir(), '.wordpress-playground');
		if (!existsSync(existing)) return;
		for (const zip of readdirSync(existing)) if (/^[\d.]+\.zip$/.test(zip) && !existsSync(join(cache, zip))) cpSync(join(existing, zip), join(cache, zip));
	});

	/** Folder of an unpacked WordPress.org plugin; downloaded once per version, checked for a new one every day. */
	const downloads = new Map();
	const wporg = (slug, version = '') => {
		const key = `${slug}@${version}`;
		if (!downloads.has(key)) downloads.set(key, fetchPlugin(home, slug, version));
		return downloads.get(key);
	};

	const copy = once(() => {
		const target = join(work, 'plugin', plugin.slug);
		for (const file of files) cpSync(join(dir, file), join(target, file));
		return target;
	});
	/** Only what goes into the zip. */
	const releaseCopy = once(() => {
		const target = join(work, 'release', plugin.slug);
		for (const file of releaseFiles(dir, null)) cpSync(join(dir, file), join(target, file));
		return target;
	});

	async function site(name, { stages, dependencies = [], simulator = false, polylang = false, hpos = true, php = '8.3', wp = 'latest', tests: testFiles = [] }) {
		if (!existsSync(cli)) return { status: 'NOT RUN', detail: 'Playground missing: run setup_tools.mjs' };
		prepare();
		const source = stages.includes('plugin-check') ? releaseCopy() : copy();
		const room = join(work, name);
		mkdirSync(join(room, 'out'), { recursive: true });
		const mounts = [[source, `/wordpress/wp-content/plugins/${plugin.slug}`], [qaFiles, '/qa/tools'], [join(room, 'out'), '/qa/out']];
		const active = [];
		for (const { slug, version } of dependencies) {
			let folder;
			try {
				folder = await wporg(slug, version);
			} catch (e) {
				return { status: 'NOT RUN', detail: `${slug} could not be downloaded: ${e.message}` };
			}
			if (slug === 'plugin-check') removeLocks(folder);
			mounts.push([folder, `/wordpress/wp-content/plugins/${slug}`]);
			active.push(`${slug}/${slug === 'plugin-check' ? 'plugin' : slug}.php`);
		}

		if (simulator) mounts.push([join(qaFiles, 'wpml-simulator.php'), '/wordpress/wp-content/mu-plugins/wpml-simulator.php']);
		const options = { dependencies: active, wporg: files.includes('readme.txt'), hpos, tests: testFiles, polylang, simulator };
		const all = [...(active.length ? ['dependencies'] : []), ...stages];
		const blueprint = join(room, 'blueprint.json');
		writeFileSync(blueprint, JSON.stringify({
			steps: all.map((stage) => ({
				step: 'runPHP',
				code: `<?php $qa_stage = '${stage}'; $qa_slug = '${plugin.slug}'; $qa_main = '${plugin.file}'; $qa_options = json_decode( base64_decode( '${Buffer.from(JSON.stringify(options)).toString('base64')}' ), true ); require '/qa/tools/runner.php';`,
			})),
		}));
		const began = Date.now();
		const { code, out } = await run(process.execPath, [cli, 'run-blueprint', `--blueprint=${blueprint}`, `--php=${php}`, `--wp=${wp}`, '--verbosity=normal',
			'--define-bool', 'WP_DEBUG', 'true', '--define-bool', 'WP_DEBUG_DISPLAY', 'false',
			...mounts.flatMap(([from, to]) => ['--mount-dir', from, to])], { cwd: room, env: siteEnv, timeout: 300000 });

		const problems = [];
		const times = [];
		let info = {};
		let passed = 0;
		const notes = [];
		for (const stage of all) {
			const file = join(room, 'out', `${stage}.json`);
			if (!existsSync(file)) {
				if (stage === all[0]) return { status: 'NOT RUN', detail: `WordPress did not start: ${out.trim().slice(-600)}` };
				problems.push(`${stage}: stopped before it began. ${out.trim().slice(-300)}`);
				break;
			}
			const result = JSON.parse(readFileSync(file, 'utf8'));
			times.push(`${stage} ${result.seconds}`);
			if (result.info) info = { ...info, ...result.info };
			if (result.fatal) problems.push(`${stage}: ${result.fatal}`);
			else if (!result.finished) problems.push(`${stage}: ended early (exit or die in the plugin or a test)`);
			problems.push(...result.notices.map((n) => `${stage}: PHP notice: ${n}`), ...result.results.filter((r) => !r.ok).map((r) => `${stage}: ${r.name}`));
			notes.push(...(result.notes || []));
			passed += result.results.filter((r) => r.ok).length;
			if (result.fatal || !result.finished) break;
		}
		if (!problems.length && code !== 0) problems.push(`Playground ended with code ${code}: ${out.trim().slice(-300)}`);
		const versions = [`WordPress ${info.wp ?? '?'}`, `PHP ${info.php ?? '?'}`, info.wc && `WooCommerce ${info.wc} (${info.hpos ? 'HPOS' : 'posts'})`, info.polylang && `Polylang ${info.polylang}`].filter(Boolean).join(', ');
		if (process.env.QA_TIMES) notes.push(`seconds: ${times.join(', ')}, all ${Math.round((Date.now() - began) / 1000)}`);
		const lines = [versions, ...problems.slice(0, 15), ...notes];
		return problems.length ? { status: 'FAIL', detail: lines.join('\n') } : { status: 'PASS', detail: [`${passed} tests, ${versions}`, ...notes].join('\n') };
	}

	const woo = woocommerce ? [{ slug: 'woocommerce' }] : [];
	const life = ['snapshot', 'activate', 'tests', 'uninstall', ...(has('uninstall.php') ? ['clean-uninstall'] : [])];
	const list = [{ name: woocommerce ? 'hpos' : 'wordpress', site: true, run: () => site('main', { stages: life, dependencies: woo, tests: general }) }];
	if (woocommerce) {
		list.push({ name: 'posts-orders', site: true, run: () => site('posts', { stages: ['activate', 'tests'], dependencies: woo, hpos: false, tests: general }) });
		list.push({ name: 'without-woo', site: true, run: () => site('nowoo', { stages: ['load-without-dependencies'] }) });
	}
	if (multilingual) {
		const testFile = has('multilingual.php') ? ['tests/multilingual.php'] : null;
		const none = () => ({ status: 'NOT RUN', detail: 'no tests/multilingual.php in the plugin' });
		list.push({ name: 'wpml-hooks', site: true, run: () => (testFile ? site('wpml', { stages: ['activate', 'multilingual'], dependencies: woo, simulator: true, tests: testFile }) : none()) });
		list.push({ name: 'polylang', site: true, run: () => (testFile ? site('polylang', { stages: ['languages', 'activate', 'multilingual'], dependencies: [...woo, { slug: 'polylang' }], polylang: true, tests: testFile }) : none()) });
	}
	list.push({ name: 'plugin-check', site: true, run: () => site('pc', { stages: ['plugin-check'], dependencies: [{ slug: 'plugin-check' }] }) });
	if (min) {
		const lowest = { php: plugin.header('Requires PHP') || '7.4', wp: plugin.header('Requires at least') || '6.0' };
		const wc = plugin.header('WC requires at least');
		list.push({ name: 'lowest', site: true, run: () => site('lowest', { ...lowest, stages: ['activate', 'tests'], dependencies: woocommerce ? [{ slug: 'woocommerce', version: wc }] : [], tests: general }) });
	}
	return list;
}

function once(fn) {
	let done = false;
	let result;
	return () => {
		if (!done) result = fn();
		done = true;
		return result;
	};
}

async function fetchPlugin(home, slug, wanted) {
	const cache = join(home, 'cache', 'plugins');
	mkdirSync(cache, { recursive: true });
	const get = async (url) => {
		const response = await fetch(url, { signal: AbortSignal.timeout(180000) });
		if (!response.ok) throw new Error(`${response.status} for ${url}`);
		return response;
	};
	let version = wanted;
	if (!version) {
		try {
			version = (await (await get(`https://api.wordpress.org/plugins/info/1.0/${slug}.json`)).json()).version;
		} catch (e) {
			// Offline: the newest copy that is already here.
			version = readdirSync(cache).filter((d) => d.startsWith(`${slug}@`)).map((d) => d.split('@')[1]).sort((a, b) => a.localeCompare(b, 'en', { numeric: true })).pop();
			if (!version) throw e;
		}
	} else if (/^\d+\.\d+$/.test(version)) version += '.0';
	const folder = join(cache, `${slug}@${version}`);
	if (existsSync(folder)) return join(folder, slug);
	const entries = readZip(Buffer.from(await (await get(`https://downloads.wordpress.org/plugin/${slug}.${version}.zip`)).arrayBuffer()));
	const partial = `${folder}.${process.pid}`;
	for (const [name, data] of entries) {
		if (name.split('/').includes('..') || !name.startsWith(`${slug}/`)) throw new Error(`unexpected path in ${slug}: ${name}`);
		mkdirSync(dirname(join(partial, name)), { recursive: true });
		writeFileSync(join(partial, name), data);
	}
	if (existsSync(folder)) rmSync(partial, { recursive: true });
	else renameSync(partial, folder);
	return join(folder, slug);
}

/** Playground's file system has no file locks. One process needs none, so the cached test copy of PHPCS goes without. */
function removeLocks(folder) {
	const file = join(folder, 'vendor/squizlabs/php_codesniffer/src/Reporter.php');
	if (!existsSync(file)) return;
	const code = readFileSync(file, 'utf8');
	const changed = code.replace(/\(?FILE_APPEND \| LOCK_EX\)?/g, 'FILE_APPEND');
	if (changed !== code) writeFileSync(file, changed);
}

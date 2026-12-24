#!/usr/bin/env node
/**
 * Checks a plugin: code on this machine, behaviour in throwaway WordPress sites (Playground). Nothing in the plugin
 * folder is changed; the sites work on a copy.
 *
 *   node check_plugin.mjs <plugin-dir>             everything that applies to this plugin
 *   node check_plugin.mjs <plugin-dir> --static    only the code checks, a few seconds
 *   --min           also run on the lowest WordPress, PHP and WooCommerce versions in the headers
 *   --only a,b      only these checks (names as in the report, e.g. --only phpcs,hpos)
 *   --all           print every finding, not only the first ones of each check
 *   --json <file>   also write the full report there
 *
 * Every line is PASS, FAIL or NOT RUN. Exit code 0 only when nothing failed; NOT RUN lines are still open work.
 * Tools: setup_tools.mjs. The first run downloads WordPress and, when needed, WooCommerce, Polylang and Plugin Check.
 */
import { existsSync, readdirSync, readFileSync, rmSync, writeFileSync, mkdirSync } from 'node:fs';
import { cpus, freemem } from 'node:os';
import { join, resolve } from 'node:path';
import { siteChecks } from './lib/site-checks.mjs';
import { staticChecks } from './lib/static-checks.mjs';
import { qaEnv, qaHome, readPlugin, walk } from './lib/qa.mjs';

const args = process.argv.slice(2);
const value = (name) => (args.includes(name) ? args[args.indexOf(name) + 1] : null);
const dir = resolve(args[0] && !args[0].startsWith('--') ? args[0] : '.');
const plugin = existsSync(dir) ? readPlugin(dir) : null;
if (!plugin) {
	console.error(`No plugin header found in ${dir}`);
	process.exit(2);
}
const home = qaHome();
const files = walk(dir, new Set(['.git', 'node_modules', 'vendor', 'release', 'dist']));
const phpFiles = files.filter((f) => f.endsWith('.php'));
const own = phpFiles.filter((f) => !/^(lib|tests)\//.test(f));
const code = own.map((f) => [f, readFileSync(join(dir, f), 'utf8')]);
const work = join(home, 'tmp', `check-${process.pid}`);
mkdirSync(work, { recursive: true });

const context = {
	dir, plugin, home, files, phpFiles, code, work, env: qaEnv(home),
	min: args.includes('--min'),
	woocommerce: Boolean(plugin.header('WC tested up to')) || /woocommerce/i.test(plugin.header('Requires Plugins')),
	multilingual: files.includes('wpml-config.xml') || code.some(([, c]) => /['"]wpml_|\bpll_|\bicl_/.test(c)),
	tests: readdirSync(dir).includes('tests') ? files.filter((f) => /^tests\/[^/]+\.php$/.test(f)) : [],
};
const only = value('--only')?.split(',');
const checks = [...staticChecks(context), ...(args.includes('--static') ? [] : siteChecks(context))].filter((c) => !only || only.includes(c.name));
if (!checks.length) {
	console.error('No check with that name.');
	process.exit(2);
}

const results = new Array(checks.length);
const print = ({ name, status, detail }) => console.log(`${status.padEnd(8)} ${name.padEnd(13)} ${(detail || '').replace(/\n/g, `\n${' '.repeat(23)}`)}`);
const queue = checks.map((check, i) => ({ check, i }));
// Each site takes a core and a lot of memory. Too many at once make Windows grow its page file on the system drive.
let sites = Math.max(1, Math.min(3, Math.floor(cpus().length / 3), Math.floor(freemem() / 4e9)));
await new Promise((done) => {
	let open = queue.length;
	const next = () => {
		for (let q = 0; q < queue.length; q++) {
			const { check, i } = queue[q];
			if (check.site && !sites) continue;
			if (check.site) sites--;
			queue.splice(q--, 1);
			Promise.resolve().then(check.run).catch((e) => ({ status: 'NOT RUN', detail: `the check itself broke: ${e.message}` })).then((result) => {
				if (check.site) sites++;
				results[i] = { name: check.name, ...result };
				if (--open) next();
				else done();
			});
		}
	};
	next();
});
rmSync(work, { recursive: true, force: true, maxRetries: 5 });

console.log(`${plugin.header('Plugin Name')} ${plugin.version} (${plugin.slug})\n`);
if (args.includes('--static') && !only) results.push({ name: 'WordPress', status: 'NOT RUN', detail: 'code checks only' });
if (!only) {
	results.push({ name: 'by hand', status: 'NOT RUN', detail: 'security review (references/security.md); screens in Persian and English, light and dark, phone' });
	if (context.woocommerce) results.push({ name: 'checkout', status: 'NOT RUN', detail: 'block and shortcode checkout with a real order: by hand' });
	if (context.multilingual) results.push({ name: 'WPML', status: 'NOT RUN', detail: 'WPML is a paid plugin; "wpml-hooks" only shows that its documented hooks are called correctly' });
	if (!context.min) results.push({ name: 'lowest', status: 'NOT RUN', detail: `WordPress ${plugin.header('Requires at least') || '?'}, PHP ${plugin.header('Requires PHP') || '?'}: use --min` });
}
results.forEach(print);
const count = (status) => results.filter((r) => r.status === status).length;
console.log(`\n${count('PASS')} passed, ${count('FAIL')} failed, ${count('NOT RUN')} not run. ${count('FAIL') ? 'Not ready.' : only ? 'Only the checks that were asked for.' : count('NOT RUN') ? 'Ready only after the open checks.' : 'Ready.'}`);
if (value('--json')) writeFileSync(resolve(value('--json')), JSON.stringify({ plugin: plugin.slug, version: plugin.version, results }, null, 2));
process.exit(count('FAIL') ? 1 : 0);

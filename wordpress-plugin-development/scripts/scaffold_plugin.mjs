#!/usr/bin/env node
/**
 * Creates a new plugin from assets/plugin-template.
 *
 *   node scaffold_plugin.mjs <parent-dir> --name "Smart Nik Orders" [options]
 *
 *   --author, --author-uri               the developer's name and website: ask the user, there is no default (references/intake.md)
 *   --brand smart-nik|azarpixel|client   name, slug, prefix and namespace start (assets/brands.json; default smart-nik, the brand of Nik Marketing)
 *   --slug, --prefix, --namespace        derived from the name when left out; prefix is lower_snake, 4+ letters
 *   --description
 *   --with woocommerce,rest,table,privacy,wporg   privacy needs table
 *   --capability manage_options          manage_woocommerce by default with woocommerce
 *   --wp 6.5 --php 8.1 --wc 9.0          lowest supported versions
 *   --smartwp <update-client dir> --update-server <url> --update-key <base64 public key>   signed updates
 *   --wporg-user <name>                  WordPress.org user for readme.txt
 */
import { cpSync, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { walk } from './lib/qa.mjs';

const assets = join(dirname(fileURLToPath(import.meta.url)), '..', 'assets');
const argv = process.argv.slice(2);
const parent = argv[0] && !argv[0].startsWith('--') ? argv.shift() : null;
const opt = {};
for (let i = 0; i < argv.length; i += 2) {
	if (!argv[i].startsWith('--') || argv[i + 1] === undefined || argv[i + 1].startsWith('--')) fail(`Option without a value: ${argv[i]}`);
	opt[argv[i].slice(2)] = argv[i + 1];
}
function fail(message) {
	console.error(message);
	process.exit(2);
}
if (!parent || !opt.name) fail('Usage: node scaffold_plugin.mjs <parent-dir> --name "Plugin Name" [options]. See the top of this file.');

const brands = JSON.parse(readFileSync(join(assets, 'brands.json'), 'utf8'));
const brand = brands[opt.brand || 'smart-nik'] || fail(`Unknown brand. Known: ${Object.keys(brands).join(', ')}`);
// "Orders", "Smart Orders" and "Smart Nik Orders" all become "Smart Nik Orders".
const ownName = brand.nameStart ? opt.name.trim().replace(/^smart(?:[\s-]*nik)?[\s-]+/i, '') : opt.name;
if (brand.nameStart) opt.name = brand.nameStart + ownName;
const words = ownName.replace(/[^A-Za-z0-9]+/g, ' ').trim().split(' ').filter(Boolean);
if (!words.length && !opt.slug) fail('The name has no Latin letters: pass --slug, --prefix and --namespace.');
const startWith = (start, value) => (value.startsWith(start) ? value : start + value);
const slug = opt.slug || startWith(brand.slugStart, words.join('-').toLowerCase());
const prefix = opt.prefix || startWith(brand.prefixStart, words.join('_').toLowerCase());
const namespace = opt.namespace || brand.namespaceStart + words.map((w) => w[0].toUpperCase() + w.slice(1)).join('');
if (!/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/.test(slug)) fail(`Bad slug: ${slug}`);
if (!/^[a-z][a-z0-9_]{3,}$/.test(prefix) || /^(wp|wordpress|woocommerce)_/.test(prefix)) fail(`Bad prefix: ${prefix} (lower case, 4+ characters, not wp_)`);
if (!/^[A-Z]\w*(\\[A-Z]\w*)*$/.test(namespace)) fail(`Bad namespace: ${namespace}`);
for (const key of ['name', 'description', 'author']) if (/[\r\n]|\*\/|'/.test(opt[key] || '')) fail(`--${key} may not contain line breaks, "*/" or an apostrophe.`);

const features = new Set((opt.with || '').split(',').map((f) => f.trim()).filter(Boolean));
for (const f of features) if (!['woocommerce', 'rest', 'table', 'privacy', 'wporg'].includes(f)) fail(`Unknown feature: ${f}`);
if (features.has('privacy') && !features.has('table')) fail('privacy exports and erases the table: use --with table,privacy.');
if (opt.smartwp) {
	if (features.has('wporg')) fail('WordPress.org does not allow another update server: drop --smartwp or wporg.');
	if (!opt['update-server'] || !opt['update-key']) fail('--smartwp needs --update-server and --update-key.');
	if (!existsSync(join(opt.smartwp, 'loader.php'))) fail(`No loader.php in ${opt.smartwp}`);
	features.add('smartwp');
}
if (opt['author-uri']) {
	const uri = /^https?:\/\//i.test(opt['author-uri']) ? opt['author-uri'] : `https://${opt['author-uri']}`;
	if (!URL.canParse(uri) || !/^[^\s'"<>*]+\.[^\s'"<>*]+$/.test(uri)) fail(`Bad --author-uri: ${opt['author-uri']}. Pass a website address such as https://example.com.`);
	opt['author-uri'] = uri;
	features.add('author_uri');
}

const current = async (url, pick, fallback) => {
	try {
		return pick(await (await fetch(url, { signal: AbortSignal.timeout(5000) })).json()).split('.').slice(0, 2).join('.');
	} catch {
		return fallback;
	}
};
const [wpNow, wcNow] = await Promise.all([
	features.has('wporg') ? current('https://api.wordpress.org/core/version-check/1.7/', (r) => r.offers[0].version, '7.2') : '',
	features.has('woocommerce') ? current('https://api.wordpress.org/plugins/info/1.0/woocommerce.json', (r) => r.version, '11.4') : '',
]);
const values = {
	__SLUG__: slug, __PREFIX__: prefix, __NS__: namespace, __NAME__: opt.name,
	__DESCRIPTION__: opt.description || `${opt.name}.`,
	__AUTHOR__: opt.author || 'AUTHOR NEEDED', __AUTHOR_URI__: opt['author-uri'] || '',
	__WP__: opt.wp || '6.5', __PHP__: opt.php || '8.1', __WC__: opt.wc || '9.0', __WC_TESTED__: wcNow, __WP_TESTED__: wpNow,
	__CAPABILITY__: opt.capability || (features.has('woocommerce') ? 'manage_woocommerce' : 'manage_options'),
	__UPDATE_SERVER__: (opt['update-server'] || '').replace(/\/+$/, ''), __UPDATE_KEY__: opt['update-key'] || '',
	__WPORG_USER__: opt['wporg-user'] || 'CONTRIBUTOR-NEEDED',
};

function render(text) {
	const stack = [];
	const kept = [];
	for (const line of text.split(/\r?\n/)) {
		const start = line.match(/^\/\/#if (!?)(\w+)$/);
		if (start) stack.push(features.has(start[2]) !== (start[1] === '!'));
		else if (line === '//#endif') stack.pop();
		else if (stack.every(Boolean)) kept.push(line);
	}
	return kept.join('\n').replace(/__[A-Z]+(?:_[A-Z]+)*__/g, (token) => values[token] ?? token);
}

const target = resolve(parent, slug);
if (existsSync(target)) fail(`${target} already exists. Nothing was changed.`);
for (const part of ['base', 'rest', 'table', 'privacy', 'wporg']) {
	if (part !== 'base' && !features.has(part)) continue;
	const from = join(assets, 'plugin-template', part);
	for (const file of walk(from)) {
		const to = join(target, file.replaceAll('__SLUG__', slug));
		mkdirSync(dirname(to), { recursive: true });
		writeFileSync(to, render(readFileSync(join(from, file), 'utf8')));
	}
}
if (opt.smartwp) cpSync(opt.smartwp, join(target, 'lib', 'update-client'), { recursive: true });

console.log(JSON.stringify({ target, name: opt.name, slug, prefix: `${prefix}_`, namespace, features: [...features] }, null, 2));
if (!opt.author) console.log('No developer name: ask the user, then replace AUTHOR NEEDED in the main file.');
if (!opt['author-uri']) console.log('No developer website: ask the user, then add an Author URI line to the main file.');
console.log('Next: replace the example setting, route and table with the real ones, then run translate.mjs and check_plugin.mjs.');
if (brand.uiKit) console.log('Admin design: scripts/install_ui_kit.mjs and references/ui-kit.md.');
if (brand.smartwp && !opt.smartwp && !features.has('wporg')) console.log('No update client: pass --smartwp, --update-server and --update-key, or add it later (references/release.md).');

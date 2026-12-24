#!/usr/bin/env node
/**
 * Lists the names that sites, themes, other plugins and stored data depend on. Reads only.
 *
 *   node inventory_plugin.mjs <plugin-dir> [--out before.json]
 *   node inventory_plugin.mjs <plugin-dir> --compare before.json   exit code 1 when a name is gone
 *
 * It finds names written as plain text, also through a class constant or define(). Others appear under "dynamic" with
 * their place: read them by hand. Not covered: options that WooCommerce saves from settings fields ('id' => …).
 */
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { readPlugin, walk } from './lib/qa.mjs';

const args = process.argv.slice(2);
const value = (name) => (args.includes(name) ? args[args.indexOf(name) + 1] : null);
const dir = resolve(args[0] && !args[0].startsWith('--') ? args[0] : '.');
const plugin = existsSync(dir) ? readPlugin(dir) : null;
if (!plugin) {
	console.error(`No plugin header found in ${dir}`);
	process.exit(2);
}

/** Kind => functions, and which argument holds the name (from 0). */
const CALLS = {
	options: [['get_option', 0], ['update_option', 0], ['add_option', 0], ['delete_option', 0], ['get_site_option', 0], ['update_site_option', 0], ['register_setting', 1]],
	'post meta': [['get_post_meta', 1], ['update_post_meta', 1], ['add_post_meta', 1], ['delete_post_meta', 1]],
	'user meta': [['get_user_meta', 1], ['update_user_meta', 1], ['add_user_meta', 1], ['delete_user_meta', 1]],
	'object meta': [['->get_meta', 0], ['->update_meta_data', 0], ['->add_meta_data', 0], ['->delete_meta_data', 0]],
	transients: [['get_transient', 0], ['set_transient', 0]],
	shortcodes: [['add_shortcode', 0]],
	blocks: [['register_block_type', 0]],
	'post types': [['register_post_type', 0]],
	taxonomies: [['register_taxonomy', 0]],
	'order statuses': [['register_post_status', 0]],
	'offered actions': [['do_action', 0], ['do_action_ref_array', 0]],
	'offered filters': [['apply_filters', 0], ['apply_filters_ref_array', 0]],
	'cron events': [['wp_schedule_event', 2], ['wp_schedule_single_event', 1], ['as_schedule_single_action', 1], ['as_enqueue_async_action', 0], ['as_schedule_recurring_action', 2]],
	'admin pages': [['add_menu_page', 3], ['add_submenu_page', 4], ['add_options_page', 3], ['add_management_page', 3]],
	endpoints: [['add_rewrite_endpoint', 0]],
	capabilities: [['->add_cap', 0], ['add_role', 0]],
};

const files = walk(dir, new Set(['.git', 'node_modules', 'vendor', 'release', 'dist', 'tests'])).filter((f) => f.endsWith('.php') && !f.startsWith('lib/'));
const constants = new Map();
/** Comments blanked out with the line numbers kept; strings stay. */
const clean = (code) => code.replace(/'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"|\/\*[\s\S]*?\*\/|\/\/[^\n]*|#(?!\[)[^\n]*/g, (m) => (/^['"]/.test(m) ? m : m.replace(/[^\n]/g, ' ')));
const sources = files.map((file) => [file, clean(readFileSync(join(dir, file), 'utf8').replace(/\r\n/g, '\n'))]);
for (const [, code] of sources) {
	const own = code.match(/\bclass\s+(\w+)/)?.[1];
	for (const m of code.matchAll(/\bconst\s+(?:\w+\s+)?(\w+)\s*=\s*'([^']*)'/g)) constants.set(own ? `${own}::${m[1]}` : m[1], m[2]);
	for (const m of code.matchAll(/\bdefine\(\s*'(\w+)'\s*,\s*'([^']*)'/g)) constants.set(m[1], m[2]);
}

/** Arguments of the call whose "(" is at position at. */
function readArguments(code, at) {
	const list = [];
	let depth = 0;
	let start = at + 1;
	for (let i = at; i < code.length; i++) {
		const c = code[i];
		if (c === "'" || c === '"') {
			for (i++; i < code.length && code[i] !== c; i++) if (code[i] === '\\') i++;
		} else if ('([{'.includes(c)) depth++;
		else if (')]}'.includes(c)) {
			if (--depth === 0) return [...list, code.slice(start, i).trim()];
		} else if (c === ',' && depth === 1) {
			list.push(code.slice(start, i).trim());
			start = i + 1;
		}
	}
	return list;
}

/** The text of an expression, or null when it is only known at run time. */
function resolveName(expression, own) {
	const parts = expression.split(/\s*\.\s*(?=['"\w\\])/).map((part) => {
		const text = part.match(/^'((?:\\.|[^'\\])*)'$/) || part.match(/^"([^"$\\]*)"$/);
		if (text) return text[1];
		const constant = part.match(/^(?:\\?(?:\w+\\)*(\w+)::)?(\w+)$/);
		if (!constant) return null;
		return constants.get(constant[1] ? `${/^(self|static)$/.test(constant[1]) ? own : constant[1]}::${constant[2]}` : constant[2]) ?? null;
	});
	return parts.includes(null) ? null : parts.join('');
}

const found = {};
const dynamic = [];
const add = (kind, name) => (found[kind] ??= new Set()).add(name);
for (const [file, code] of sources) {
	const own = code.match(/\bclass\s+(\w+)/)?.[1];
	const place = (at) => `${file}:${code.slice(0, at).split('\n').length}`;
	for (const [kind, functions] of Object.entries(CALLS)) {
		for (const [name, position] of functions) {
			const method = name.startsWith('->');
			const pattern = new RegExp(`${method ? '->' : '(?<![\\w>:$])(?<!function )'}${name.replace('->', '')}\\s*\\(`, 'g');
			for (const m of code.matchAll(pattern)) {
				const argument = readArguments(code, m.index + m[0].length - 1)[position];
				if (!argument) continue;
				const text = resolveName(argument, own);
				if (text !== null) add(kind, text);
				else dynamic.push(`${kind}: ${argument.replace(/\s+/g, ' ').slice(0, 70)} (${place(m.index)})`);
			}
		}
	}
	for (const m of code.matchAll(/(?<![\w>:$])register_rest_route\s*\(/g)) {
		const [space, route] = readArguments(code, m.index + m[0].length - 1);
		const names = [space, route].map((a) => resolveName(a || '', own));
		if (names.includes(null)) dynamic.push(`REST routes: ${space} ${route?.replace(/\s+/g, ' ').slice(0, 60)} (${place(m.index)})`);
		else add('REST routes', `${names[0].replace(/^\/|\/$/g, '')}/${names[1].replace(/^\//, '')}`);
	}
	for (const m of code.matchAll(/(?<![\w>:$])add_action\s*\(/g)) {
		const argument = readArguments(code, m.index + m[0].length - 1)[0] || '';
		const hook = resolveName(argument, own);
		const kind = [['AJAX actions', 'wp_ajax_'], ['form actions', 'admin_post_'], ['WooCommerce callbacks', 'woocommerce_api_']].find(([, start]) => (hook ?? argument.replace(/^['"]/, '')).startsWith(start));
		if (kind && hook !== null) add(kind[0], hook);
		else if (kind) dynamic.push(`${kind[0]}: ${argument} (${place(m.index)})`);
	}
	for (const m of code.matchAll(/(?:->|\})(?:base_)?prefix\s*\}?\s*(?:\.\s*['"])?(\w+)/g)) add('tables', m[1]);
}

const inventory = { plugin: plugin.slug, version: plugin.version, 'main file': plugin.file, 'text domain': plugin.header('Text Domain') || plugin.slug, names: {} };
for (const kind of Object.keys(found).sort()) inventory.names[kind] = [...found[kind]].sort();
inventory.dynamic = [...new Set(dynamic)].sort();

if (value('--compare')) {
	const before = JSON.parse(readFileSync(value('--compare'), 'utf8'));
	const gone = ['plugin', 'main file', 'text domain'].filter((k) => before[k] !== inventory[k]).map((k) => `${k}: ${before[k]} is now ${inventory[k]}`);
	const fresh = [];
	for (const kind of new Set([...Object.keys(before.names), ...Object.keys(inventory.names)])) {
		const [old, now] = [before.names[kind] || [], inventory.names[kind] || []];
		gone.push(...old.filter((n) => !now.includes(n)).map((n) => `${kind}: ${n}`));
		fresh.push(...now.filter((n) => !old.includes(n)).map((n) => `${kind}: ${n}`));
	}
	console.log(`${before.version} -> ${inventory.version}\n\nMISSING (${gone.length})\n${gone.map((n) => `  ${n}`).join('\n')}\n\nNEW (${fresh.length})\n${fresh.map((n) => `  ${n}`).join('\n')}`);
	if (before.dynamic.length || inventory.dynamic.length) console.log(`\nCompare by hand: ${before.dynamic.length} names built at run time before, ${inventory.dynamic.length} now.`);
	process.exit(gone.length ? 1 : 0);
}
if (value('--out')) {
	writeFileSync(resolve(value('--out')), JSON.stringify(inventory, null, 2));
	console.log(`Saved ${resolve(value('--out'))}`);
}
console.log(`${plugin.header('Plugin Name')} ${plugin.version}, ${plugin.file}, ${files.length} PHP files\n`);
for (const [kind, names] of Object.entries(inventory.names)) console.log(`${kind} (${names.length})\n  ${names.join('\n  ')}`);
if (inventory.dynamic.length) console.log(`\ndynamic, read by hand (${inventory.dynamic.length})\n  ${inventory.dynamic.join('\n  ')}`);

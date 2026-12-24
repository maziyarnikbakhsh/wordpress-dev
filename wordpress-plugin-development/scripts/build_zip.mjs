#!/usr/bin/env node
/**
 * Builds the installable release zip (WordPress upload and SmartWP) and compares it with the source.
 *
 *   node build_zip.mjs <plugin-dir> [--out <dir>]        writes <out>/<slug>-<version>.zip (default <plugin-dir>/release)
 *   node build_zip.mjs <plugin-dir> --verify <file.zip>  only compares an existing zip with the source
 *   --allow-dirty   for a trial: also with uncommitted changes
 *
 * Left out: export-ignore lines of .gitattributes, lines of .distignore, dot files, node_modules.
 * Stops when versions disagree, a file must never ship (keys, dumps, logs) or, in a repository, work is not committed.
 */
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { readPlugin } from './lib/qa.mjs';
import { FORBIDDEN, gitState, releaseFiles } from './lib/release-files.mjs';
import { versionProblems } from './lib/versions.mjs';
import { readZip, writeZip } from './lib/zip.mjs';

const args = process.argv.slice(2);
const value = (name) => (args.includes(name) ? args[args.indexOf(name) + 1] || fail(`${name} needs a value.`) : null);
function fail(message) {
	console.error(message);
	process.exit(2);
}
if (!args[0] || args[0].startsWith('--')) fail('Usage: node build_zip.mjs <plugin-dir> [--out <dir>] [--verify <zip>] [--allow-dirty]');
const dir = resolve(args[0]);
const plugin = (existsSync(dir) && readPlugin(dir)) || fail(`No plugin header found in ${dir}`);
const state = gitState(dir);
const files = releaseFiles(dir, state);
const source = new Map(files.map((f) => [`${plugin.slug}/${f}`, readFileSync(join(dir, f))]));

const problems = versionProblems(dir, plugin);
const notes = [];
for (const f of files) if (FORBIDDEN.some((p) => p.test(f))) problems.push(`must not ship: ${f}`);
if (existsSync(join(dir, 'uninstall.php')) && !files.includes('uninstall.php')) problems.push('uninstall.php is left out');
if (!state) notes.push('not a Git repository of its own: nothing proves which version of the code this is');
else {
	if (state.changed.length) (args.includes('--allow-dirty') ? notes : problems).push(`uncommitted changes: ${state.changed.slice(0, 5).map((l) => l.slice(3)).join(', ')}`);
	if (!state.tags.includes(`v${plugin.version}`)) notes.push(`this commit has no tag v${plugin.version} yet`);
}
if (plugin.header('Update URI')) {
	if (!/^\d+\.\d+\.\d+$/.test(plugin.version)) problems.push(`SmartWP needs a MAJOR.MINOR.PATCH version, not ${plugin.version}`);
	if (!files.some((f) => f.endsWith('update-client/loader.php'))) notes.push('Update URI is set, but there is no update-client/loader.php in the zip');
	if (files.length > 5000 || [...source.values()].reduce((n, d) => n + d.length, 0) > 100 * 1024 * 1024) problems.push('over the SmartWP limit of 5,000 files or 100 MB');
}

let zip = value('--verify');
if (!zip && !problems.length) {
	const out = resolve(value('--out') || join(dir, 'release'));
	mkdirSync(out, { recursive: true });
	zip = join(out, `${plugin.slug}-${plugin.version}.zip`);
	writeFileSync(zip, writeZip([...source].map(([name, data]) => ({ name, data }))));
}
if (zip) {
	const entries = readZip(readFileSync(zip));
	for (const [name, data] of source) {
		if (!entries.has(name)) problems.push(`missing in zip: ${name}`);
		else if (!entries.get(name).equals(data)) problems.push(`different content: ${name}`);
	}
	for (const name of entries.keys()) if (!source.has(name)) problems.push(`not expected in zip: ${name}`);
}
for (const note of notes) console.log(`NOTE  ${note}`);
if (problems.length) {
	console.error(`FAIL\n${problems.join('\n')}`);
	process.exit(1);
}
const bytes = readFileSync(zip);
console.log(`OK    ${resolve(zip)}\n${files.length} files, ${bytes.length} bytes, version ${plugin.version}\nsha256 ${createHash('sha256').update(bytes).digest('hex')}`);

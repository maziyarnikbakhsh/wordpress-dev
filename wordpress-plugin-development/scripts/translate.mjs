#!/usr/bin/env node
/**
 * Updates languages/: the .pot from the code, every .po from the .pot, then .mo and the .json files for JavaScript.
 *
 *   node translate.mjs <plugin-dir>
 *
 * Lists the texts that still need a translation. Needs the tools of setup_tools.mjs.
 */
import { existsSync, mkdirSync, readdirSync, readFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { headerTexts, openTexts } from './lib/po.mjs';
import { PHP, qaEnv, qaHome, readPlugin, run, walk } from './lib/qa.mjs';

const dir = resolve(process.argv[2] || '.');
const plugin = readPlugin(dir);
const home = qaHome();
const wp = join(home, 'vendor/wp-cli/wp-cli/php/boot-fs.php');
if (!plugin || !existsSync(wp)) {
	console.error(plugin ? 'The tools are missing: run setup_tools.mjs.' : `No plugin header found in ${dir}`);
	process.exit(2);
}
const languages = join(dir, 'languages');
const domain = plugin.header('Text Domain') || plugin.slug;
const pot = join(languages, `${domain}.pot`);
mkdirSync(languages, { recursive: true });
const steps = [
	['make-pot', dir, pot, `--slug=${plugin.slug}`, `--domain=${domain}`, '--exclude=tests,vendor,lib,release,node_modules'],
	['update-po', pot, languages],
	['make-mo', languages],
	...(walk(dir).some((f) => /^(?!lib|tests).*\.js$/.test(f)) ? [['make-json', languages]] : []),
];
for (const step of steps) {
	if (step[0] === 'update-po' && !readdirSync(languages).some((f) => f.endsWith('.po'))) break;
	const { code, out } = await run(PHP, ['-d', 'error_reporting=8191', '-d', 'display_errors=stderr', wp, 'i18n', ...step], { cwd: dir, env: qaEnv(home), timeout: 60000 });
	if (code !== 0) {
		console.error(`FAIL  ${step[0]}\n${out.trim()}`);
		process.exit(1);
	}
}
let open = 0;
for (const file of readdirSync(languages).filter((f) => f.endsWith('.po'))) {
	const texts = openTexts(readFileSync(join(languages, file), 'utf8')).filter((id) => !headerTexts(plugin).has(id));
	open += texts.length;
	console.log(`${file}: ${texts.length ? `${texts.length} to translate\n  ${texts.join('\n  ')}` : 'complete'}`);
}
process.exit(open ? 1 : 0);

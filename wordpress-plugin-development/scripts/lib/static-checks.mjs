/** Checks that only read the code. Each returns { status, detail }. */
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { headerTexts, openTexts, parsePo } from './po.mjs';
import { PHP, run } from './qa.mjs';
import { FORBIDDEN, releaseFiles } from './release-files.mjs';
import { versionProblems } from './versions.mjs';

const pass = (detail = '') => ({ status: 'PASS', detail });
const fail = (detail) => ({ status: 'FAIL', detail });
const notRun = (detail) => ({ status: 'NOT RUN', detail });
const first = (list, n = process.argv.includes('--all') ? Infinity : 12) => list.slice(0, n).join('\n') + (list.length > n ? `\n… and ${list.length - n} more` : '');
const posix = (path) => path.split('\\').join('/');

export function staticChecks({ dir, plugin, home, files, phpFiles, code, work, env, woocommerce }) {
	const tool = (path) => join(home, 'vendor', path);
	const php = (args, timeout = 120000) => run(PHP, ['-d', 'memory_limit=2G', '-d', 'display_errors=stderr', ...args], { cwd: dir, env, timeout });
	/** The tool's JSON answer, which may follow notices of the tool itself. */
	const json = (out) => {
		const at = out.indexOf('{"');
		return at < 0 ? null : JSON.parse(out.slice(at, out.lastIndexOf('}') + 1));
	};
	const missing = (path) => !existsSync(tool(path)) && notRun('tool missing: run setup_tools.mjs');

	return [
		{
			name: 'syntax',
			run: async () => {
				const bad = [];
				const queue = [...phpFiles];
				await Promise.all(Array.from({ length: 6 }, async () => {
					for (let file = queue.pop(); file; file = queue.pop()) {
						const { code: exit, out } = await php(['-l', file], 20000);
						if (exit === null) throw new Error(`PHP did not run: ${out.trim()}`);
						if (exit) bad.push(out.trim().split('\n').find((l) => /error/i.test(l)) || file);
					}
				}));
				return bad.length ? fail(first(bad)) : pass(`${phpFiles.length} files`);
			},
		},
		{
			name: 'phpcs',
			run: async () => {
				const bin = 'squizlabs/php_codesniffer/bin/phpcs';
				const gone = missing(bin);
				if (gone) return gone;
				const ruleset = ['phpcs.xml', '.phpcs.xml', 'phpcs.xml.dist', '.phpcs.xml.dist'].find((f) => existsSync(join(dir, f)));
				const own = ruleset ? [`--standard=${join(dir, ruleset)}`] : ['--standard=WordPress,PHPCompatibilityWP', '--extensions=php', '--ignore=*/vendor/*,*/node_modules/*,*/release/*,*/dist/*,*/lib/*',
					'--runtime-set', 'testVersion', `${plugin.header('Requires PHP') || '7.4'}-`, '--runtime-set', 'minimum_wp_version', plugin.header('Requires at least') || '6.0'];
				const { out } = await php([tool(bin), ...own, '--report=json', '-q', '--no-cache', dir]);
				const report = json(out);
				if (!report) return notRun(`no answer from PHPCS: ${out.trim().slice(0, 300)}`);
				// An old plugin measured against the full standard: thousands of style lines would hide the few that matter.
				const groups = { security: /^WordPress\.Security|Squiz\.PHP\.Eval|\.BacktickOperator/, database: /^WordPress\.DB/, compatibility: /^PHPCompatibility/, WordPress: /^(WordPress\.(WP|PHP\.(NoSilenced|DontExtract|Development|Discouraged))|Internal)/ };
				const group = (m) => Object.keys(groups).find((g) => groups[g].test(m.source)) || 'style';
				if (!ruleset) {
					const messages = Object.entries(report.files).flatMap(([file, r]) => r.messages.map((m) => ({ ...m, file: posix(file).split(`${plugin.slug}/`).pop(), group: group(m) })));
					const count = [...Object.keys(groups), 'style'].map((g) => `${g} ${messages.filter((m) => m.group === g).length}`).join(', ');
					const matter = [...new Set(Object.keys(groups).flatMap((g) => messages.filter((m) => m.group === g).map((m) => `[${g}] ${m.file}:${m.line} ${m.message} (${m.source})`)))];
					return matter.length ? fail(`${count}; no ruleset of the plugin. Read each place, many are false alarms\n${first(matter)}`) : pass(`${count}; no ruleset of the plugin`);
				}
				const errors = Object.entries(report.files).flatMap(([file, r]) => r.messages.filter((m) => m.type === 'ERROR')
					.map((m) => `${posix(file).split(`${plugin.slug}/`).pop()}:${m.line} ${m.message} (${m.source})`));
				const summary = `${report.totals.errors} errors, ${report.totals.warnings} warnings`;
				return errors.length ? fail(`${summary}\n${first(errors)}`) : pass(summary);
			},
		},
		{
			name: 'phpstan',
			run: async () => {
				const bin = 'phpstan/phpstan/phpstan.phar';
				const gone = missing(bin);
				if (gone) return gone;
				const own = ['phpstan.neon', 'phpstan.neon.dist'].find((f) => existsSync(join(dir, f)));
				const list = (key, items) => (items.length ? `\t${key}:\n${items.map((i) => `\t\t- '${posix(i)}'`).join('\n')}\n` : '');
				const stubs = woocommerce ? ['woocommerce-stubs.php', 'woocommerce-packages-stubs.php'].map((f) => tool(`php-stubs/woocommerce-stubs/${f}`)).filter(existsSync) : [];
				const config = join(work, 'phpstan.neon');
				writeFileSync(config, `${own ? `includes:\n\t- '${posix(join(dir, own))}'\n` : ''}parameters:\n\ttmpDir: '${posix(join(home, 'cache', 'phpstan'))}'\n${
					own ? '' : `\tlevel: 5\n${list('paths', [dir])}\texcludePaths:\n${['vendor', 'node_modules', 'release', 'dist', 'lib', 'tests'].map((d) => `\t\t- '${posix(join(dir, d))}' (?)`).join('\n')}\n`
				}${list('scanFiles', stubs)}`);
				const { out } = await php([tool(bin), 'analyse', `--configuration=${config}`, `--autoload-file=${tool('autoload.php')}`, '--error-format=json', '--no-progress', '--memory-limit=2G'], 240000);
				const report = json(out);
				if (!report) return notRun(`no answer from PHPStan: ${out.trim().slice(0, 500)}`);
				const errors = [...report.errors, ...Object.entries(report.files).flatMap(([file, r]) => r.messages.map((m) => `${posix(file).split(`${plugin.slug}/`).pop()}:${m.line} ${m.message}`))];
				const level = own ? readFileSync(join(dir, own), 'utf8').match(/level:\s*(\w+)/)?.[1] ?? '?' : '5, without a config of the plugin';
				return errors.length ? fail(`level ${level}\n${first(errors)}`) : pass(`level ${level}`);
			},
		},
		{
			name: 'files',
			run: async () => {
				const problems = versionProblems(dir, plugin);
				for (const name of ['Requires at least', 'Requires PHP', 'Text Domain', 'License']) if (!plugin.header(name)) problems.push(`header missing: ${name}`);
				if (/NEEDED/.test(plugin.header('Author')) || (files.includes('readme.txt') && /CONTRIBUTOR-NEEDED/.test(readFileSync(join(dir, 'readme.txt'), 'utf8')))) problems.push('author or contributor still to be filled in');
				if (!files.includes('uninstall.php') && !code.some(([, c]) => c.includes('register_uninstall_hook'))) problems.push('no uninstall.php: what happens to the stored data?');
				for (const [file, content] of code) {
					if (content.charCodeAt(0) === 0xfeff) problems.push(`${file} starts with a BOM`);
					if (!/ABSPATH|WP_UNINSTALL_PLUGIN/.test(content) && !/Silence is golden/i.test(content)) problems.push(`${file} can be opened directly: no ABSPATH check`);
				}
				for (const file of releaseFiles(dir, null)) if (FORBIDDEN.some((p) => p.test(file))) problems.push(`would ship in the zip: ${file}`);
				return problems.length ? fail(first(problems)) : pass(`version ${plugin.version} everywhere`);
			},
		},
		{
			name: 'translation',
			run: async () => {
				const bin = 'wp-cli/wp-cli/php/boot-fs.php';
				const gone = missing(bin);
				if (gone) return gone;
				const domain = plugin.header('Text Domain') || plugin.slug;
				const pot = join(work, 'texts.pot');
				const { code: exit, out } = await php(['-d', 'error_reporting=8191', tool(bin), 'i18n', 'make-pot', dir, pot, `--domain=${domain}`, '--exclude=tests,vendor,lib,release,node_modules', '--skip-audit']);
				if (exit !== 0 || !existsSync(pot)) return notRun(`make-pot failed: ${out.trim().slice(0, 300)}`);
				const header = headerTexts(plugin);
				const wanted = parsePo(readFileSync(pot, 'utf8')).map((e) => e.id).filter((id) => !header.has(id));
				const languages = files.filter((f) => f.startsWith('languages/') && f.endsWith('.po'));
				if (!wanted.length) return pass('no texts');
				if (!languages.length) return fail(`${wanted.length} texts, no .po file in languages/`);
				const problems = [];
				for (const file of languages) {
					const content = readFileSync(join(dir, file), 'utf8');
					const known = new Set(parsePo(content).map((e) => e.id));
					const open = new Set([...wanted.filter((id) => !known.has(id)), ...openTexts(content).filter((id) => !header.has(id))]);
					if (open.size) problems.push(`${file}: ${open.size} not translated: ${[...open].slice(0, 4).join(' | ')}`);
					if (!files.includes(file.replace(/\.po$/, '.mo')) && !files.includes(file.replace(/\.po$/, '.l10n.php'))) problems.push(`${file} has no .mo: run translate.mjs`);
				}
				return problems.length ? fail(first(problems)) : pass(`${wanted.length} texts, ${languages.length} language(s)`);
			},
		},
		...(woocommerce ? [{
			name: 'order-code',
			run: async () => {
				const risky = /\b(?:get_post_meta|update_post_meta|add_post_meta|delete_post_meta)\s*\(\s*\$(?:this->)?order|['"]shop_order['"]|save_post_shop_order|manage_shop_order_posts|edit-shop_order/;
				const paired = /OrderUtil|wc_get_page_screen_id|woocommerce_page_wc-orders/;
				const hits = code.flatMap(([file, content]) => (paired.test(content) ? [] : content.split('\n').flatMap((line, i) => (risky.test(line) ? [`${file}:${i + 1} ${line.trim().slice(0, 110)}`] : []))));
				if (hits.length) return fail(`orders handled as posts (references/woocommerce.md):\n${first(hits)}`);
				const declared = code.some(([, c]) => /custom_order_tables/.test(c));
				return declared ? pass('no post functions on orders found') : fail('custom_order_tables compatibility is not declared');
			},
		}] : []),
	];
}

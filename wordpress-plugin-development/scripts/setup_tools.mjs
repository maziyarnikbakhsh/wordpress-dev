#!/usr/bin/env node
/**
 * Installs the shared plugin QA tools once per machine: PHPCS + WPCS, PHPCompatibilityWP, PHPStan, PHPUnit,
 * WP-CLI i18n (Composer) and WordPress Playground (npm). Nothing is added to the plugin itself.
 *
 *   node setup_tools.mjs                install or update into ~/.wp-qa
 *   node setup_tools.mjs --home <dir>   use another folder (remembered in ~/.wp-qa-home), e.g. on a drive with space
 *   node setup_tools.mjs --status       only report what is there
 *
 * Takes several hundred MB and a few minutes: check the free space first and run it in the background.
 * Needs PHP and Composer. A composer.phar that is not on PATH: set COMPOSER_PHAR to its path.
 */
import { existsSync, mkdirSync, writeFileSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { homedir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { PHP, qaEnv, qaHome, run } from './lib/qa.mjs';

const tools = {
	phpcs: 'vendor/squizlabs/php_codesniffer/bin/phpcs',
	phpstan: 'vendor/phpstan/phpstan/phpstan.phar',
	phpunit: 'vendor/phpunit/phpunit/phpunit',
	'wp i18n': 'vendor/wp-cli/wp-cli/php/boot-fs.php',
	autoloader: 'vendor/composer/autoload_real.php',
	playground: 'node_modules/@wp-playground/cli/wp-playground.js',
};

const homeArg = process.argv.indexOf('--home');
if (homeArg > 0) {
	if (!process.argv[homeArg + 1]) {
		console.error('--home needs a folder.');
		process.exit(2);
	}
	writeFileSync(join(homedir(), '.wp-qa-home'), resolve(process.argv[homeArg + 1]));
}
const home = qaHome();
const status = () => Object.entries(tools).map(([name, file]) => `${existsSync(join(home, file)) ? 'ok     ' : 'MISSING'}  ${name}`).join('\n');

if (process.argv.includes('--status')) {
	console.log(`${home}\n${status()}`);
	process.exit(status().includes('MISSING') ? 1 : 0);
}

function findComposer() {
	const windows = process.platform === 'win32';
	const php = spawnSync(windows ? 'where' : 'which', [PHP], { encoding: 'utf8' }).stdout || '';
	const dirs = [...(process.env.PATH || '').split(windows ? ';' : ':'), ...php.split(/\r?\n/).filter(Boolean).map(dirname)];
	return [process.env.COMPOSER_PHAR, ...dirs.filter(Boolean).flatMap((dir) => [join(dir, 'composer.phar'), join(dir, 'composer')])]
		.find((file) => file && existsSync(file));
}

const composer = findComposer();
if (!composer) {
	console.error('Composer was not found. Install it from https://getcomposer.org/download/ or set COMPOSER_PHAR.');
	process.exit(2);
}
mkdirSync(home, { recursive: true });
if (!existsSync(join(home, 'composer.json'))) {
	writeFileSync(join(home, 'composer.json'), JSON.stringify({
		name: 'local/wp-qa',
		description: 'Shared WordPress plugin QA tools',
		config: { 'allow-plugins': { 'dealerdirect/phpcodesniffer-composer-installer': true, 'phpstan/extension-installer': true }, 'sort-packages': true },
	}, null, 2));
}
if (!existsSync(join(home, 'package.json'))) writeFileSync(join(home, 'package.json'), '{"name":"wp-qa","private":true}\n');

const options = { cwd: home, env: qaEnv(home) };
const npm = join(dirname(process.execPath), 'node_modules', 'npm', 'bin', 'npm-cli.js');
const npmArgs = ['install', '--no-audit', '--no-fund', '@wp-playground/cli@latest'];
const results = await Promise.all([
	run(PHP, [composer, 'require', '--no-interaction', '--no-progress', '--no-ansi', '--with-all-dependencies',
		'wp-coding-standards/wpcs', 'phpcompatibility/phpcompatibility-wp:^2.1', 'dealerdirect/phpcodesniffer-composer-installer',
		'phpstan/phpstan', 'phpstan/extension-installer', 'szepeviktor/phpstan-wordpress', 'php-stubs/woocommerce-stubs',
		'phpunit/phpunit', 'wp-cli/wp-cli', 'wp-cli/i18n-command'], options),
	existsSync(npm) ? run(process.execPath, [npm, ...npmArgs], options) : run('npm', npmArgs, options),
]);
for (const { code, out } of results) if (code !== 0) console.error(out.slice(-1500));
console.log(`${home}\n${status()}`);
process.exit(results.some((r) => r.code !== 0) || status().includes('MISSING') ? 1 : 0);

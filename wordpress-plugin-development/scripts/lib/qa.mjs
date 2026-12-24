/** Shared by the QA scripts: where the tools live, how to run them, and small file helpers. */
import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, readdirSync } from 'node:fs';
import { homedir } from 'node:os';
import { basename, join, relative } from 'node:path';

export function qaHome() {
	if (process.env.WP_QA_HOME) return process.env.WP_QA_HOME;
	const pointer = join(homedir(), '.wp-qa-home');
	return existsSync(pointer) ? readFileSync(pointer, 'utf8').trim() : join(homedir(), '.wp-qa');
}

/** An environment that keeps temporary files and every cache inside the tools folder. */
export function qaEnv(home) {
	const tmp = join(home, 'tmp');
	mkdirSync(tmp, { recursive: true });
	return { ...process.env, TEMP: tmp, TMP: tmp, TMPDIR: tmp, npm_config_cache: join(home, 'cache', 'npm'), COMPOSER_CACHE_DIR: join(home, 'cache', 'composer') };
}

export const PHP = process.env.PHP_BIN || 'php';

/** Runs a program without a shell. Resolves to { code, out }; code is null when it could not start or timed out. */
export function run(cmd, args, { cwd, env, timeout = 0 } = {}) {
	return new Promise((done) => {
		const child = spawn(cmd, args, { cwd, env: env || process.env, stdio: ['ignore', 'pipe', 'pipe'] });
		let out = '';
		let timedOut = false;
		const timer = timeout ? setTimeout(() => { timedOut = true; child.kill(); }, timeout) : null;
		child.stdout.on('data', (d) => (out += d));
		child.stderr.on('data', (d) => (out += d));
		child.on('error', (e) => { clearTimeout(timer); done({ code: null, out: String(e) }); });
		child.on('close', (code) => { clearTimeout(timer); done({ code: timedOut ? null : code, out: timedOut ? `${out}\nTimed out after ${timeout / 1000} s.` : out }); });
	});
}

const SKIP = new Set(['.git', 'node_modules', 'vendor']);

/** Every file under dir, as paths relative to it with forward slashes. */
export function walk(dir, skip = SKIP, base = dir) {
	const files = [];
	for (const entry of readdirSync(dir, { withFileTypes: true })) {
		if (skip.has(entry.name)) continue;
		const full = join(dir, entry.name);
		if (entry.isDirectory()) files.push(...walk(full, skip, base));
		else if (entry.isFile()) files.push(relative(base, full).split('\\').join('/'));
	}
	return files;
}

/** Main plugin file and its headers, or null when the folder is not a plugin. */
export function readPlugin(dir) {
	const candidates = readdirSync(dir).filter((f) => f.endsWith('.php'));
	const preferred = `${basename(dir)}.php`;
	candidates.sort((a, b) => (b === preferred) - (a === preferred));
	for (const file of candidates) {
		const code = readFileSync(join(dir, file), 'utf8');
		const head = code.slice(0, 8192);
		if (!/^[ \t/*#@]*Plugin Name:/im.test(head)) continue;
		const header = (name) => (head.match(new RegExp(`^[ \\t/*#@]*${name}:(.*)$`, 'im'))?.[1] || '').replace(/\s*(?:\*\/|\?>).*/, '').trim();
		return { file, code, header, slug: basename(dir), version: header('Version') };
	}
	return null;
}

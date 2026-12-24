/** Which files of a plugin belong in the release zip. */
import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync, realpathSync } from 'node:fs';
import { join, relative } from 'node:path';
import { walk } from './qa.mjs';

const ALWAYS_OUT = ['.*', 'node_modules', '*.zip', 'Thumbs.db'];
const DEFAULT_OUT = ['/vendor', '/tests', '/docs', '/tools', '/dist', '/release', '/composer.json', '/composer.lock', '/package.json', '/package-lock.json',
	'/phpcs.xml*', '/phpstan.neon*', '/README.md', '/CHANGELOG.md', '/CLAUDE.md'];
/** Never in a release, whatever the ignore lists say. */
export const FORBIDDEN = [/\.(pem|key|p12|pfx|ppk|sql|sqlite|log|bak|tar|gz)$/i, /(^|\/)id_(rsa|ed25519)/i, /(^|\/)(credentials|secrets?)\.(json|txt|ya?ml)$/i];

function toPattern(line) {
	const body = line.replace(/^\/|\/$/g, '').replace(/[.+^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '[^/]*').replace(/\?/g, '[^/]');
	return new RegExp(`${line.replace(/\/$/, '').includes('/') ? '^' : '(^|/)'}${body}(/|$)`);
}

const git = (dir, ...args) => spawnSync('git', args, { cwd: dir, encoding: 'utf8', maxBuffer: 1 << 26 });

/** Git state when the plugin folder is the root of a repository, else null. */
export function gitState(dir) {
	const top = git(dir, 'rev-parse', '--show-toplevel');
	if (top.error || top.status !== 0 || relative(realpathSync.native(top.stdout.trim()), realpathSync.native(dir)) !== '') return null;
	return {
		tracked: git(dir, 'ls-files', '-z').stdout.split('\0').filter(Boolean),
		changed: git(dir, 'status', '--porcelain').stdout.split('\n').filter(Boolean),
		tags: git(dir, 'tag', '--points-at', 'HEAD').stdout.split('\n').filter(Boolean),
	};
}

/**
 * Files for the zip: export-ignore lines of .gitattributes, or .distignore, or a default list. In a repository only
 * tracked files count.
 */
export function releaseFiles(dir, state = gitState(dir)) {
	const lines = (file) => (existsSync(join(dir, file)) ? readFileSync(join(dir, file), 'utf8').split(/\r?\n/).map((l) => l.trim()).filter((l) => l && !l.startsWith('#')) : []);
	const listed = [...lines('.gitattributes').filter((l) => /\sexport-ignore\b/.test(l)).map((l) => l.split(/\s+/)[0]), ...lines('.distignore')];
	const patterns = [...ALWAYS_OUT, ...(listed.length ? listed : DEFAULT_OUT)].map(toPattern);
	const all = state ? state.tracked.filter((f) => existsSync(join(dir, f))) : walk(dir, new Set(['.git', 'node_modules']));
	return all.filter((f) => !patterns.some((p) => p.test(f))).sort();
}

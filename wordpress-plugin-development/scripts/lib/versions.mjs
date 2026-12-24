import { existsSync, readFileSync } from 'node:fs';
import { join } from 'node:path';

/** Places where the version is written and does not match the plugin header. */
export function versionProblems(dir, plugin) {
	const problems = [];
	if (!/^\d+\.\d+(\.\d+)?([-+.][\w.]+)?$/.test(plugin.version)) problems.push(`Version header missing or not a version: "${plugin.version}"`);
	const constant = plugin.code.match(/(?:const\s+(?:\w*_)?VERSION\s*=\s*|define\(\s*['"]\w*VERSION['"]\s*,\s*)['"]([^'"]+)['"]/);
	if (constant && constant[1] !== plugin.version) problems.push(`version constant is ${constant[1]}, header is ${plugin.version}`);
	const read = (file) => (existsSync(join(dir, file)) ? readFileSync(join(dir, file), 'utf8') : null);
	const stable = read('readme.txt')?.match(/^Stable tag:\s*(\S+)/im)?.[1];
	if (stable && stable !== plugin.version) problems.push(`readme.txt stable tag is ${stable}, header is ${plugin.version}`);
	const changelog = read('CHANGELOG.md');
	if (changelog && !changelog.includes(plugin.version)) problems.push(`CHANGELOG.md has no entry for ${plugin.version}`);
	return problems;
}

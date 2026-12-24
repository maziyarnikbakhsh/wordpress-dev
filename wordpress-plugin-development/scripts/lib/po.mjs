/** Entries of a .po or .pot file: { id, plural, text[], fuzzy }. */
export function parsePo(content) {
	return content.replace(/\r/g, '').split(/\n{2,}/).map((block) => {
		const entry = { context: '', id: '', plural: '', text: [], fuzzy: /^#,.*\bfuzzy\b/m.test(block) };
		let add = null;
		for (const line of block.split('\n')) {
			const start = line.match(/^(msgctxt|msgid_plural|msgid|msgstr(?:\[(\d)\])?)\s+(".*")$/);
			const part = start?.[3] ?? (line.startsWith('"') ? line : null);
			if (part === null) continue;
			if (start) {
				const n = Number(start[2] || 0);
				add = { msgctxt: (t) => (entry.context += t), msgid: (t) => (entry.id += t), msgid_plural: (t) => (entry.plural += t) }[start[1]]
					|| ((t) => (entry.text[n] = (entry.text[n] || '') + t));
			}
			add?.(JSON.parse(part.replace(/\t/g, '\\t')));
		}
		return entry;
	}).filter((e) => e.id !== '');
}

/** Source texts without a finished translation. */
export const openTexts = (content) => parsePo(content).filter((e) => e.fuzzy || !e.text.length || e.text.some((t) => t === '')).map((e) => e.id);

/** make-pot also lists the plugin's name, author and so on; those need no translation. */
export const headerTexts = (plugin) => new Set(['Plugin Name', 'Description', 'Author', 'Author URI', 'Plugin URI'].map(plugin.header));

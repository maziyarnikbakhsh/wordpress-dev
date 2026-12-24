/** A small zip reader and writer, so that no extra package or program is needed. */
import { crc32, deflateRawSync, inflateRawSync } from 'node:zlib';

/** Files of a zip as a Map: name => Buffer. Reads the central directory. */
export function readZip(buffer) {
	const end = buffer.lastIndexOf(Buffer.from([0x50, 0x4b, 5, 6]));
	if (end < 0) throw new Error('not a zip file');
	const entries = new Map();
	let at = buffer.readUInt32LE(end + 16);
	for (let n = buffer.readUInt16LE(end + 10); n > 0; n--) {
		const method = buffer.readUInt16LE(at + 10);
		const size = buffer.readUInt32LE(at + 20);
		const nameLength = buffer.readUInt16LE(at + 28);
		const local = buffer.readUInt32LE(at + 42);
		const name = buffer.toString('utf8', at + 46, at + 46 + nameLength);
		const start = local + 30 + buffer.readUInt16LE(local + 26) + buffer.readUInt16LE(local + 28);
		const raw = buffer.subarray(start, start + size);
		if (!name.endsWith('/')) {
			const data = method === 8 ? inflateRawSync(raw) : raw;
			if (crc32(data) !== buffer.readUInt32LE(at + 16)) throw new Error(`damaged file in zip: ${name}`);
			entries.set(name, data);
		}
		at += 46 + nameLength + buffer.readUInt16LE(at + 30) + buffer.readUInt16LE(at + 32);
	}
	return entries;
}

/** Zip bytes for a list of { name, data }. */
export function writeZip(list) {
	const parts = [];
	const central = [];
	let offset = 0;
	for (const { name, data } of list) {
		const nameBytes = Buffer.from(name);
		const packed = deflateRawSync(data, { level: 9 });
		const common = Buffer.alloc(26);
		common.writeUInt16LE(20, 0);
		common.writeUInt16LE(0x0800, 2);
		common.writeUInt16LE(8, 4);
		common.writeUInt16LE(0, 6);
		common.writeUInt16LE(0x5c21, 8); // Fixed date (2026-01-01), so the same source gives the same zip.
		common.writeUInt32LE(crc32(data), 10);
		common.writeUInt32LE(packed.length, 14);
		common.writeUInt32LE(data.length, 18);
		common.writeUInt16LE(nameBytes.length, 22);
		parts.push(Buffer.from([0x50, 0x4b, 3, 4]), common, nameBytes, packed);
		const tail = Buffer.alloc(14);
		tail.writeUInt32LE((0o100644 << 16) >>> 0, 6);
		tail.writeUInt32LE(offset, 10);
		central.push(Buffer.from([0x50, 0x4b, 1, 2, 20, 3]), common, tail, nameBytes);
		offset += 30 + nameBytes.length + packed.length;
	}
	const directory = Buffer.concat(central);
	const end = Buffer.alloc(22);
	end.writeUInt32LE(0x06054b50, 0);
	end.writeUInt16LE(list.length, 8);
	end.writeUInt16LE(list.length, 10);
	end.writeUInt32LE(directory.length, 12);
	end.writeUInt32LE(offset, 16);
	return Buffer.concat([...parts, directory, end]);
}

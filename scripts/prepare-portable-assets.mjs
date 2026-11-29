// Portable, unbundled browser assets for offline academic handover.
// This is NOT a Vite production build. npm run build replaces it normally.
import { readFileSync, writeFileSync, mkdirSync, rmSync } from 'node:fs';
import { resolve, dirname, posix } from 'node:path';
import { createHash } from 'node:crypto';
const root = resolve(import.meta.dirname, '..');
const files = new Map();
function add(name) {
    if (files.has(name)) return;
    const source = readFileSync(resolve(root, name), 'utf8');
    files.set(name, source);
    const imports = name.endsWith('.js')
        ? [...source.matchAll(/(?:^|\n)\s*import\s+(?:[^'"\n]+?\s+from\s+)?['"]([^'"]+)['"]/g)].map(m => m[1])
        : [...source.matchAll(/@import\s+['"]([^'"]+)['"]/g)].map(m => m[1]);
    for (const dependency of imports) {
        if (!dependency.startsWith('.')) throw new Error(`Portable build cannot resolve ${dependency}`);
        add(posix.normalize(posix.join(posix.dirname(name), dependency)));
    }
}
for (const entry of ['resources/css/app.css', 'resources/js/app.js']) add(entry);
const hash = createHash('sha256');
for (const [name, source] of [...files].sort(([a],[b]) => a.localeCompare(b))) hash.update(name).update(source);
const prefix = `portable-${hash.digest('hex').slice(0, 12)}`;
const build = resolve(root, 'public/build');
rmSync(build, {recursive:true, force:true});
mkdirSync(build, {recursive:true});
for (const [name,source] of files) {
    const path = resolve(build, prefix, name.replace(/^resources\//,''));
    mkdirSync(dirname(path), {recursive:true});
    writeFileSync(path, source);
}
const manifest = Object.fromEntries(['resources/css/app.css','resources/js/app.js'].map(entry => [entry,{file:`${prefix}/${entry.replace(/^resources\//,'')}`,src:entry,isEntry:true}]));
writeFileSync(resolve(build,'manifest.json'),JSON.stringify(manifest,null,2)+'\n');
console.log(`Portable assets: ${files.size} files, ${prefix}. Run npm run build for the normal Vite production build.`);

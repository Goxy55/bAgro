// Pravi ZIP WordPress plugina iz wordpress-plugin/agro-portal.
// Verzija se uzima iz package.json (jedan izvor istine sa aplikacijom).
// Upotreba: node scripts/build-wp-plugin.mjs [izlazni-direktorijum]
import { execFileSync } from "node:child_process";
import { cp, mkdir, readFile, readdir, rm, writeFile } from "node:fs/promises";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "..");
const out = resolve(process.argv[2] || join(root, "dist-plugin"));
const { version } = JSON.parse(
  await readFile(join(root, "package.json"), "utf8"),
);
if (!/^\d+\.\d+\.\d+$/.test(version))
  throw new Error(`Verzija „${version}“ nije oblika X.Y.Z.`);

const target = join(out, "agro-portal");
await rm(out, { recursive: true, force: true });
await mkdir(out, { recursive: true });
await cp(join(root, "wordpress-plugin", "agro-portal"), target, {
  recursive: true,
});

async function replaceIn(file, pattern, replacement) {
  const path = join(target, file);
  const before = await readFile(path, "utf8");
  const after = before.replace(pattern, replacement);
  if (before === after && !pattern.test(before))
    throw new Error(`${file}: nije pronađeno polje verzije.`);
  await writeFile(path, after);
}
await replaceIn("agro-portal.php", /^( \* Version:\s+).*$/m, `$1${version}`);
await replaceIn(
  "agro-portal.php",
  /define\( 'AGRO_PORTAL_VERSION', '[^']*' \);/,
  `define( 'AGRO_PORTAL_VERSION', '${version}' );`,
);
await replaceIn("readme.txt", /^Stable tag:.*$/m, `Stable tag: ${version}`);

const files = (await readdir(target, { recursive: true })).sort();
const zip = join(out, `agro-portal-${version}.zip`);
try {
  execFileSync("zip", ["-rq", zip, "agro-portal"], { cwd: out });
} catch (e) {
  throw new Error(
    `Pravljenje ZIP-a nije uspelo (potrebna je komanda zip): ${e.message}`,
  );
}
console.log(`Plugin ${version}: ${zip}`);
console.log(files.map((f) => "  agro-portal/" + f).join("\n"));

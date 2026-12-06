import test from "node:test";
import assert from "node:assert/strict";
import { execFileSync, spawnSync } from "node:child_process";
import { mkdtemp, readFile, readdir } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";

const has = (cmd: string) => spawnSync("which", [cmd]).status === 0;
const pkg = JSON.parse(await readFile("package.json", "utf8"));

test(
  "WordPress plugin: ZIP se pravi iz repozitorijuma sa verzijom aplikacije",
  { skip: !has("zip") || !has("unzip") },
  async () => {
    const out = await mkdtemp(join(tmpdir(), "agro-wp-"));
    execFileSync("node", ["scripts/build-wp-plugin.mjs", out]);
    const zip = join(out, `agro-portal-${pkg.version}.zip`);
    const listed = execFileSync("unzip", ["-Z1", zip])
      .toString()
      .split("\n")
      .filter(Boolean);
    for (const f of [
      "agro-portal/agro-portal.php",
      "agro-portal/includes/helpers.php",
      "agro-portal/includes/settings.php",
      "agro-portal/includes/shortcode.php",
      "agro-portal/assets/embed.js",
      "agro-portal/assets/admin.js",
      "agro-portal/uninstall.php",
      "agro-portal/readme.txt",
    ])
      assert.ok(listed.includes(f), f);
    assert.ok(
      listed.every((f) => f.startsWith("agro-portal/")),
      "jedan korenski direktorijum",
    );
    assert.ok(!listed.some((f) => /tests?\//.test(f)), "testovi nisu u paketu");
    const main = execFileSync("unzip", [
      "-p",
      zip,
      "agro-portal/agro-portal.php",
    ]).toString();
    assert.match(
      main,
      new RegExp(`\\* Version:\\s+${pkg.version.replace(/\./g, "\\.")}\\b`),
    );
    assert.match(
      main,
      new RegExp(
        `'AGRO_PORTAL_VERSION', '${pkg.version.replace(/\./g, "\\.")}'`,
      ),
    );
    const readme = execFileSync("unzip", [
      "-p",
      zip,
      "agro-portal/readme.txt",
    ]).toString();
    assert.match(
      readme,
      new RegExp(`Stable tag: ${pkg.version.replace(/\./g, "\\.")}`),
    );
  },
);

test(
  "WordPress plugin: PHP sintaksa i provere pomoćnih funkcija",
  { skip: !has("php") },
  async () => {
    const dir = "wordpress-plugin/agro-portal";
    const files = (await readdir(dir, { recursive: true })).filter((f) =>
      f.endsWith(".php"),
    );
    assert.ok(files.length >= 5);
    for (const f of files) execFileSync("php", ["-l", join(dir, f)]);
    const out = execFileSync("php", [
      "wordpress-plugin/tests/helpers-test.php",
    ]).toString();
    assert.match(out, /Sve provere plugina su prošle/);
  },
);

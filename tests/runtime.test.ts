import test from "node:test";
import assert from "node:assert/strict";
import { runtimeConfig } from "../server/runtime.js";

test("Javna objava zahteva HTTPS, eksplicitnu adresu i stabilnu tajnu", () => {
  const env = {
    NODE_ENV: "production",
    APP_URL: "https://agro.example.test",
    BETTER_AUTH_SECRET: "synthetic-test-secret-with-at-least-32-characters",
    TRUST_PROXY_HOPS: "1",
  };
  assert.deepEqual(runtimeConfig(env), {
    baseURL: env.APP_URL,
    trustProxyHops: 1,
    embedOrigins: [],
    embedCrossSite: false,
  });
  assert.throws(() => runtimeConfig({ ...env, APP_URL: undefined }), /APP_URL/);
  assert.throws(
    () => runtimeConfig({ ...env, APP_URL: "http://agro.example.test" }),
    /HTTPS/,
  );
  assert.throws(
    () => runtimeConfig({ ...env, APP_URL: "https://agro.example.test/path" }),
    /APP_URL/,
  );
  assert.throws(
    () => runtimeConfig({ ...env, BETTER_AUTH_SECRET: "short" }),
    /BETTER_AUTH_SECRET/,
  );
  assert.throws(
    () => runtimeConfig({ ...env, TRUST_PROXY_HOPS: "true" }),
    /TRUST_PROXY_HOPS/,
  );
  assert.equal(
    runtimeConfig({ ...env, APP_URL: "http://127.0.0.1:3000" }).baseURL,
    "http://127.0.0.1:3000",
  );
});

test("Ugradnja u WordPress: izvori, kolačići između sajtova i zaglavlja", async () => {
  const { securityHeaders } = await import("../server/security-headers.js");
  const env = {
    NODE_ENV: "production",
    APP_URL: "https://portal.example.test",
    BETTER_AUTH_SECRET: "synthetic-test-secret-with-at-least-32-characters",
  };
  const withEmbed = runtimeConfig({
    ...env,
    EMBED_ORIGINS: "https://www.example.test, https://www.example.test",
  });
  assert.deepEqual(withEmbed.embedOrigins, ["https://www.example.test"]);
  for (const bad of [
    "http://www.example.test",
    "https://www.example.test/path",
    "https://u:p@www.example.test",
    "*",
    "nije-adresa",
  ])
    assert.throws(
      () => runtimeConfig({ ...env, EMBED_ORIGINS: bad }),
      /EMBED_ORIGINS/,
      bad,
    );
  assert.throws(
    () => runtimeConfig({ ...env, EMBED_CROSS_SITE: "true" }),
    /EMBED_ORIGINS/,
  );
  assert.throws(
    () =>
      runtimeConfig({
        ...env,
        APP_URL: "http://127.0.0.1:3000",
        EMBED_ORIGINS: "http://localhost:8080",
        EMBED_CROSS_SITE: "true",
      }),
    /HTTPS/,
  );
  assert.equal(
    runtimeConfig({
      ...env,
      EMBED_ORIGINS: "https://www.example.test",
      EMBED_CROSS_SITE: "true",
    }).embedCrossSite,
    true,
  );
  // Lokalni razvoj dozvoljava http://localhost samo van produkcije.
  assert.deepEqual(
    runtimeConfig({
      APP_URL: "http://localhost:3000",
      EMBED_ORIGINS: "http://localhost:8080",
    }).embedOrigins,
    ["http://localhost:8080"],
  );
  const closed = securityHeaders({
    production: true,
    httpsBase: true,
    embedOrigins: [],
  });
  assert.equal(closed["X-Frame-Options"], "DENY");
  assert.match(closed["Content-Security-Policy"], /frame-ancestors 'none'/);
  const open = securityHeaders({
    production: true,
    httpsBase: true,
    embedOrigins: ["https://www.example.test"],
  });
  assert.equal(open["X-Frame-Options"], undefined);
  assert.match(
    open["Content-Security-Policy"],
    /frame-ancestors 'self' https:\/\/www\.example\.test$/,
  );
  assert.ok(open["Strict-Transport-Security"]);
  assert.equal(
    securityHeaders({ production: false, httpsBase: false, embedOrigins: [] })[
      "Content-Security-Policy"
    ],
    undefined,
  );
});

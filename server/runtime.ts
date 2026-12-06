/** EMBED_ORIGINS: zarezom odvojeni izvori (https://sajt.rs) sa kojih se portal sme ugraditi. */
export function parseEmbedOrigins(
  raw: string | undefined,
  production: boolean,
) {
  const list = (raw || "")
    .split(",")
    .map((x) => x.trim())
    .filter(Boolean);
  return [
    ...new Set(
      list.map((o) => {
        let u: URL;
        try {
          u = new URL(o);
        } catch {
          throw Error(`EMBED_ORIGINS: neispravan izvor „${o}“.`);
        }
        const local = ["localhost", "127.0.0.1"].includes(u.hostname);
        if (
          u.origin !== o ||
          u.username ||
          u.password ||
          (u.protocol !== "https:" && !(local && !production))
        )
          throw Error(
            `EMBED_ORIGINS: „${o}“ mora biti pun HTTPS izvor bez putanje (npr. https://www.vas-sajt.rs).`,
          );
        return o;
      }),
    ),
  ];
}
export function runtimeConfig(env: NodeJS.ProcessEnv = process.env) {
  const production = env.NODE_ENV === "production";
  if (production && !env.APP_URL)
    throw Error("APP_URL je obavezan u produkciji.");
  const baseURL = env.APP_URL || "http://localhost:3000";
  const url = new URL(baseURL);
  if (
    !["http:", "https:"].includes(url.protocol) ||
    url.origin !== baseURL ||
    url.username ||
    url.password
  )
    throw Error(
      "APP_URL mora biti puna adresa bez putanje i završne kose crte.",
    );
  if (
    production &&
    url.protocol !== "https:" &&
    !["localhost", "127.0.0.1", "[::1]"].includes(url.hostname)
  )
    throw Error("Javno produkciono okruženje zahteva HTTPS APP_URL.");
  if (production && (env.BETTER_AUTH_SECRET?.length || 0) < 32)
    throw Error("BETTER_AUTH_SECRET mora imati najmanje 32 nasumična znaka.");
  const hops = env.TRUST_PROXY_HOPS || "0";
  if (!/^[0-5]$/.test(hops))
    throw Error("TRUST_PROXY_HOPS mora biti broj od 0 do 5.");
  const embedOrigins = parseEmbedOrigins(env.EMBED_ORIGINS, production);
  const embedCrossSite = env.EMBED_CROSS_SITE === "true";
  if (embedCrossSite && url.protocol !== "https:")
    throw Error("EMBED_CROSS_SITE zahteva HTTPS APP_URL.");
  if (embedCrossSite && !embedOrigins.length)
    throw Error("EMBED_CROSS_SITE zahteva i EMBED_ORIGINS.");
  return {
    baseURL,
    trustProxyHops: Number(hops),
    embedOrigins,
    embedCrossSite,
  };
}

export const runtime = runtimeConfig();

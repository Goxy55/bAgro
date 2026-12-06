/**
 * Kada je portal ugrađen u drugi sajt (WordPress plugin), javlja roditeljskoj
 * stranici visinu sadržaja da iframe ne dobija unutrašnji skrol. Poruka ide
 * samo izvoru koji je ugradio stranicu; bez poznatog izvora se ništa ne šalje.
 */
export function parentOrigin(
  ancestors: ArrayLike<string> | undefined,
  referrer: string,
): string | null {
  const candidate = ancestors?.[0] || referrer;
  if (!candidate) return null;
  try {
    const o = new URL(candidate).origin;
    return o === "null" ? null : o;
  } catch {
    return null;
  }
}
export function startEmbedBridge() {
  if (typeof window === "undefined" || window.parent === window) return;
  const target = parentOrigin(
    (location as Location & { ancestorOrigins?: DOMStringList })
      .ancestorOrigins,
    document.referrer,
  );
  if (!target) return;
  document.documentElement.classList.add("embedded");
  let last = 0;
  const send = () => {
    const height = Math.ceil(document.documentElement.scrollHeight);
    if (height === last) return;
    last = height;
    window.parent.postMessage({ type: "agro-portal:height", height }, target);
  };
  new ResizeObserver(send).observe(document.documentElement);
  window.addEventListener("load", send);
  send();
}

/** Bezbednosna zaglavlja; ugradnja u drugi sajt (WordPress) je dozvoljena samo sa EMBED_ORIGINS. */
export function securityHeaders(options: {
  production: boolean;
  httpsBase: boolean;
  embedOrigins: string[];
}) {
  const h: Record<string, string> = {
    "X-Content-Type-Options": "nosniff",
    "Referrer-Policy": "same-origin",
  };
  const embedded = options.embedOrigins.length > 0;
  // X-Frame-Options ne može da nabroji izvore, pa se uz ugradnju izostavlja.
  if (!embedded) h["X-Frame-Options"] = "DENY";
  if (options.production) {
    if (options.httpsBase)
      h["Strict-Transport-Security"] = "max-age=31536000; includeSubDomains";
    const ancestors = embedded
      ? `'self' ${options.embedOrigins.join(" ")}`
      : "'none'";
    h["Content-Security-Policy"] =
      "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors " +
      ancestors;
  }
  return h;
}

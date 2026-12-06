import type { NextConfig } from "next";

// Adres serwera Symfony (API). Można nadpisać zmienną środowiskową BACKEND_URL.
const backendUrl = process.env.BACKEND_URL ?? "http://127.0.0.1:8000";

const nextConfig: NextConfig = {
  /* config options here */
  experimental: {
    agentFeedback: true,
  },
  cacheComponents: true,
  partialPrefetching: true,
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
  // Przeglądarka pyta tylko localhost:3000; Next.js przekazuje /api/* do Symfony.
  // Dzięki temu cała aplikacja działa pod jednym adresem i nie trzeba konfigurować CORS.
  async rewrites() {
    return [{ source: "/api/:path*", destination: `${backendUrl}/api/:path*` }];
  },
};

export default nextConfig;

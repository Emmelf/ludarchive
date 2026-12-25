import { cleanup } from "@testing-library/react";
import { afterEach, vi } from "vitest";

// jsdom ne sait pas faire défiler la page (utilisé par ScrollRestoration)
window.scrollTo = vi.fn() as unknown as typeof window.scrollTo;

// Vide le DOM après chaque test (automatique seulement quand Vitest tourne avec `globals`)
afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
  vi.restoreAllMocks();
});

import { cleanup } from "@testing-library/react";
import { afterEach } from "vitest";

// Vide le DOM après chaque test (automatique seulement quand Vitest tourne avec `globals`)
afterEach(() => {
  cleanup();
});

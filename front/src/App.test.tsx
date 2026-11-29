import { render, screen } from "@testing-library/react";
import { expect, test } from "vitest";
import App from "./App";

test("affiche le nom du site", () => {
  render(<App />);

  expect(screen.getByRole("heading", { name: "Ludarchive" })).toBeDefined();
});

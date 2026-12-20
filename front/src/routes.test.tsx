import { render, screen } from "@testing-library/react";
import { createMemoryRouter, RouterProvider } from "react-router";
import { expect, test } from "vitest";
import { routes } from "./routes";

function renderAt(path: string) {
  const router = createMemoryRouter(routes, { initialEntries: [path] });
  render(<RouterProvider router={router} />);
}

test("l'accueil affiche le nom du site", () => {
  renderAt("/");

  expect(screen.getByRole("heading", { name: "Ludarchive" })).toBeDefined();
});

test("la fiche d'un jeu affiche le slug de l'adresse", () => {
  renderAt("/jeux/the-witcher-3-wild-hunt");

  expect(
    screen.getByRole("heading", { name: "the-witcher-3-wild-hunt" }),
  ).toBeDefined();
});

test("une adresse inconnue affiche la page 404", () => {
  renderAt("/adresse/inconnue");

  expect(
    screen.getByRole("heading", { name: "Page introuvable" }),
  ).toBeDefined();
  expect(
    screen
      .getByRole("link", { name: "Retour à l'accueil" })
      .getAttribute("href"),
  ).toBe("/");
});

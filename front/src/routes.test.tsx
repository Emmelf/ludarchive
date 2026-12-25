import { fireEvent, screen } from "@testing-library/react";
import { expect, test } from "vitest";
import { renderRoute } from "./test/renderRoute";

test("l'accueil affiche le nom du site dans la mise en page commune", () => {
  renderRoute("/");

  expect(screen.getByRole("heading", { name: "Ludarchive" })).toBeDefined();
  expect(screen.getByRole("banner")).toBeDefined();
  expect(screen.getByRole("contentinfo").textContent).toContain(
    "Données fournies par IGDB.com",
  );
});

test("une adresse inconnue affiche la page 404", () => {
  renderRoute("/adresse/inconnue");

  expect(
    screen.getByRole("heading", { name: "Page introuvable" }),
  ).toBeDefined();
  expect(
    screen
      .getByRole("link", { name: "Retour à l'accueil" })
      .getAttribute("href"),
  ).toBe("/");
});

test("le menu du compte propose l'inscription et la connexion au visiteur", async () => {
  renderRoute("/");

  fireEvent.click(screen.getByRole("button", { name: "Menu du compte" }));

  expect(
    (await screen.findByRole("menuitem", { name: "S’inscrire" })).getAttribute(
      "href",
    ),
  ).toBe("/register");
  expect(
    screen.getByRole("menuitem", { name: "Se connecter" }).getAttribute("href"),
  ).toBe("/login");
});

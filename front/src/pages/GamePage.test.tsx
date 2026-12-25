import { fireEvent, screen, within } from "@testing-library/react";
import { describe, expect, test, vi } from "vitest";
import { buildGame, mockApi, renderRoute } from "../test/renderRoute";

async function renderGame(body: unknown, status = 200) {
  const fetchMock = mockApi({ status, body });
  renderRoute("/games/the-witcher-3-wild-hunt");

  return fetchMock;
}

describe("fiche d'un jeu", () => {
  test("affiche un jeu complet", async () => {
    const fetchMock = await renderGame(buildGame());

    const title = await screen.findByRole("heading", {
      level: 1,
      name: "The Witcher 3: Wild Hunt",
    });
    expect(fetchMock.mock.calls[0][0]).toBe(
      "/api/games/the-witcher-3-wild-hunt",
    );
    expect(screen.getAllByRole("heading", { level: 1 })).toHaveLength(1);
    expect(title.className).toContain("lg:text-[52px]");
    expect(document.title).toBe("The Witcher 3: Wild Hunt — Ludarchive");

    expect(screen.getByText("Jeu principal")).toBeDefined();
    expect(screen.getByText("·").parentElement?.textContent).toBe(
      "19 mai 2015·CD Projekt RED",
    );
    expect(
      screen.getByRole("img", { name: "Jaquette de The Witcher 3: Wild Hunt" }),
    ).toBeDefined();
    expect(screen.getByText("RPG en monde ouvert.")).toBeDefined();

    const info = screen.getByRole("region", { name: "Informations" });
    expect(
      within(info).getByText("19 mai 2015", { exact: false }),
    ).toBeDefined();
    expect(
      within(info).getByText("Bandai Namco Entertainment, WB Games"),
    ).toBeDefined();
    expect(within(info).getByText("Éditeurs")).toBeDefined();
    expect(within(info).getByText("PlayStation 4")).toBeDefined();
    expect(within(info).getByText("Role-playing (RPG)")).toBeDefined();
  });

  test("n'affiche que des états vides pour les fonctionnalités sans back", async () => {
    await renderGame(buildGame());

    await screen.findByRole("heading", { level: 1 });
    expect(
      screen.getByText("Pas encore de note de la communauté"),
    ).toBeDefined();
    expect(
      screen.getByRole("heading", { level: 2, name: /^Commentaires\s*0$/ }),
    ).toBeDefined();
    expect(
      screen.getByText(
        "Aucun commentaire pour l'instant. Soyez le premier à donner votre avis.",
      ),
    ).toBeDefined();
    expect(screen.queryByText(/en collection/)).toBeNull();
  });

  test("le menu « ⋮ » propose de signaler le jeu", async () => {
    await renderGame(buildGame());

    fireEvent.click(
      await screen.findByRole("button", { name: "Plus d'actions" }),
    );

    expect(
      await screen.findByRole("menuitem", { name: "Signaler la fiche" }),
    ).toBeDefined();
  });

  test("affiche un jeu sans données comme la maquette vide", async () => {
    await renderGame(
      buildGame({
        releaseDate: null,
        summary: null,
        coverUrl: null,
        developers: [],
        publishers: [],
        platforms: [],
        genres: [],
      }),
    );

    await screen.findByRole("heading", { level: 1 });
    expect(screen.getByText("À venir, date à confirmer")).toBeDefined();
    expect(
      screen.getByRole("img", {
        name: "Pas de jaquette pour The Witcher 3: Wild Hunt",
      }),
    ).toBeDefined();
    expect(
      screen.getByText("Aucune description n'est disponible pour ce jeu."),
    ).toBeDefined();
    expect(screen.getByText("Aucune fiche liée pour ce jeu.")).toBeDefined();
    expect(screen.queryByRole("tablist")).toBeNull();

    const info = screen.getByRole("region", { name: "Informations" });
    expect(within(info).getByText("Sortie")).toBeDefined();
    expect(within(info).getByText("À venir")).toBeDefined();
    expect(within(info).queryByText("Développeur")).toBeNull();
    expect(within(info).queryByText("Éditeur")).toBeNull();
    expect(within(info).queryByText("Plateformes")).toBeNull();
    expect(within(info).queryByText("Genres")).toBeNull();
  });

  test("affiche « Jeu introuvable » si l'API répond 404", async () => {
    await renderGame({ error: "Jeu introuvable." }, 404);

    expect(
      await screen.findByRole("heading", { level: 1, name: "Jeu introuvable" }),
    ).toBeDefined();
    expect(
      screen
        .getByRole("link", { name: "Retour à l'accueil" })
        .getAttribute("href"),
    ).toBe("/");
  });

  test("propose de réessayer après une erreur de l'API", async () => {
    const fetchMock = mockApi(
      { status: 500, body: {} },
      { status: 200, body: buildGame() },
    );
    renderRoute("/games/the-witcher-3-wild-hunt");

    fireEvent.click(await screen.findByRole("button", { name: "Réessayer" }));

    expect(
      await screen.findByRole("heading", {
        level: 1,
        name: "The Witcher 3: Wild Hunt",
      }),
    ).toBeDefined();
    expect(fetchMock).toHaveBeenCalledTimes(2);
  });

  test("adapte la taille du titre à sa longueur", async () => {
    const title =
      "Un titre de jeu vraiment très long, plus de trente caractères";
    await renderGame(buildGame({ title }));

    const heading = await screen.findByRole("heading", { level: 1 });
    expect(heading.className).toContain("lg:text-[32px]");
  });

  test("n'affiche que 6 pastilles puis « + N » qui déplie la liste", async () => {
    const platforms = ["P1", "P2", "P3", "P4", "P5", "P6", "P7", "P8"];
    await renderGame(buildGame({ platforms }));

    await screen.findByRole("heading", { level: 1 });
    expect(screen.queryByText("P7")).toBeNull();

    fireEvent.click(screen.getByRole("button", { name: "+ 2" }));

    expect(screen.getByText("P7")).toBeDefined();
    expect(screen.getByText("P8")).toBeDefined();
    expect(screen.queryByRole("button", { name: "+ 2" })).toBeNull();
  });

  test("masque les onglets des fiches liées qui sont vides", async () => {
    await renderGame(
      buildGame({
        relatedGames: [
          {
            slug: "hearts-of-stone",
            title: "Hearts of Stone",
            type: "expansion",
            releaseDate: "2015-10-13",
            coverUrl: null,
            relation: "extension",
          },
          {
            slug: "blood-and-wine",
            title: "Blood and Wine",
            type: "expansion",
            releaseDate: null,
            coverUrl: null,
            relation: "extension",
          },
        ],
      }),
    );

    const tabs = await screen.findAllByRole("tab");
    expect(tabs.map((tab) => tab.textContent?.replace(/\s+/g, " "))).toEqual([
      "Tout 2",
      "Extensions 2",
    ]);
    expect(screen.queryByRole("tab", { name: /Jeu de base/ })).toBeNull();

    const link = screen.getByRole("link", { name: "Hearts of Stone" });
    expect(link.getAttribute("href")).toBe("/games/hearts-of-stone");
    expect(screen.getByText("Extension · 2015")).toBeDefined();
  });

  test("« Lire la suite » déplie une description trop longue", async () => {
    // jsdom ne calcule pas la mise en page : on simule un texte qui dépasse 4 lignes
    vi.spyOn(HTMLElement.prototype, "scrollHeight", "get").mockReturnValue(200);
    vi.spyOn(HTMLElement.prototype, "clientHeight", "get").mockReturnValue(100);
    await renderGame(buildGame({ summary: "Une très longue description." }));

    const button = await screen.findByRole("button", { name: "Lire la suite" });
    const text = screen.getByText("Une très longue description.");
    expect(text.className).toContain("line-clamp-4");
    expect(button.getAttribute("aria-expanded")).toBe("false");

    fireEvent.click(button);

    expect(text.className).not.toContain("line-clamp-4");
    expect(
      screen
        .getByRole("button", { name: "Réduire" })
        .getAttribute("aria-expanded"),
    ).toBe("true");
  });

  test("n'affiche pas « Lire la suite » pour une description courte", async () => {
    await renderGame(buildGame());

    await screen.findByRole("heading", { level: 1 });
    expect(screen.queryByRole("button", { name: "Lire la suite" })).toBeNull();
  });
});

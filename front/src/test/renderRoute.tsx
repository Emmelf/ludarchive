import { render } from "@testing-library/react";
import { createMemoryRouter, RouterProvider } from "react-router";
import { vi } from "vitest";
import type { GameDetails } from "../api/games";
import { routes } from "../routes";

/** Affiche l'application à l'adresse donnée, avec un routeur en mémoire */
export function renderRoute(path: string) {
  const router = createMemoryRouter(routes, { initialEntries: [path] });

  return render(<RouterProvider router={router} />);
}

/** Simule les réponses de l'API : chaque appel à fetch renvoie la réponse suivante */
export function mockApi(...responses: { status: number; body: unknown }[]) {
  const fetchMock = vi.fn();
  for (const response of responses) {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify(response.body), {
        status: response.status,
        headers: { "Content-Type": "application/json" },
      }),
    );
  }
  vi.stubGlobal("fetch", fetchMock);

  return fetchMock;
}

export function buildGame(overrides: Partial<GameDetails> = {}): GameDetails {
  return {
    slug: "the-witcher-3-wild-hunt",
    title: "The Witcher 3: Wild Hunt",
    type: "main_game",
    releaseDate: "2015-05-19",
    summary: "RPG en monde ouvert.",
    coverUrl:
      "https://images.igdb.com/igdb/image/upload/t_cover_big/coaarl.jpg",
    developers: ["CD Projekt RED"],
    publishers: ["Bandai Namco Entertainment", "WB Games"],
    platforms: ["PC (Microsoft Windows)", "PlayStation 4"],
    genres: ["Adventure", "Role-playing (RPG)"],
    relatedGames: [],
    ...overrides,
  };
}

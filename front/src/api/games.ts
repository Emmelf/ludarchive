// Format du JSON renvoyé par GET /api/games/{slug} (voir back/src/Dto/GameDetails.php)

export type GameType = "main_game" | "remake" | "remaster" | "expansion";

export type Relation = "jeu_de_base" | "extension";

export interface RelatedGame {
  slug: string;
  title: string;
  type: GameType;
  releaseDate: string | null;
  coverUrl: string | null;
  relation: Relation;
}

export interface GameDetails {
  slug: string;
  title: string;
  type: GameType;
  releaseDate: string | null;
  summary: string | null;
  coverUrl: string | null;
  developers: string[];
  publishers: string[];
  platforms: string[];
  genres: string[];
  relatedGames: RelatedGame[];
}

export class GameNotFoundError extends Error {}

export async function fetchGame(
  slug: string,
  signal?: AbortSignal,
): Promise<GameDetails> {
  const response = await fetch(`/api/games/${encodeURIComponent(slug)}`, {
    headers: { Accept: "application/json" },
    signal,
  });

  if (response.status === 404) {
    throw new GameNotFoundError(`Jeu introuvable : ${slug}`);
  }
  if (!response.ok) {
    throw new Error(`L'API a répondu avec le statut ${response.status}`);
  }

  return (await response.json()) as GameDetails;
}

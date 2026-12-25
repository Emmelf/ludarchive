import { data, type LoaderFunctionArgs } from "react-router";
import { fetchGame, GameNotFoundError, type GameDetails } from "../api/games";

// Chargé par React Router avant l'affichage de /games/:slug ; la requête est annulée si on quitte la page
export async function gameLoader({
  params,
  request,
}: LoaderFunctionArgs): Promise<GameDetails> {
  try {
    return await fetchGame(params.slug ?? "", request.signal);
  } catch (error) {
    if (error instanceof GameNotFoundError) {
      throw data("Jeu introuvable", { status: 404 });
    }
    throw error;
  }
}

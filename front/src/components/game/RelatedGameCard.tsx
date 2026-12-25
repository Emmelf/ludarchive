import { Link } from "react-router";
import type { GameType, RelatedGame } from "../../api/games";
import { RELATION_LABELS, releaseYear } from "../../game/format";
import GameCover from "./GameCover";

// Couleur du carré selon le type du jeu lié (Figma : extension violet, remaster vert, jeu jaune)
const TYPE_SQUARE_CLASSES: Record<GameType, string> = {
  main_game: "bg-note-etoile",
  remake: "bg-avatar-vert",
  remaster: "bg-avatar-vert",
  expansion: "bg-accent-clair",
};

function RelatedGameCard({ game }: { game: RelatedGame }) {
  const year = releaseYear(game.releaseDate);

  return (
    <li className="flex items-center gap-3.5 border-b border-bordure-defaut py-3">
      <GameCover title={game.title} coverUrl={game.coverUrl} size="small" />
      <div className="min-w-0">
        <Link
          to={`/games/${game.slug}`}
          className="line-clamp-2 text-[15px] leading-[20.3px] font-semibold text-accent-clair hover:underline"
        >
          {game.title}
        </Link>
        <p className="flex items-center gap-1.5 text-[13px] leading-[17.55px] text-texte-secondaire">
          <span
            aria-hidden="true"
            className={`size-2 shrink-0 rounded-[2px] ${TYPE_SQUARE_CLASSES[game.type]}`}
          />
          {RELATION_LABELS[game.relation]}
          {year !== null && <> · {year}</>}
        </p>
      </div>
    </li>
  );
}

export default RelatedGameCard;

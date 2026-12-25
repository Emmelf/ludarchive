import type { GameDetails } from "../../api/games";
import { formatHeroReleaseDate, titleSizeClass } from "../../game/format";
import CollectionActions from "./CollectionActions";
import GameActionsMenu from "./GameActionsMenu";
import GameCover from "./GameCover";
import TypeBadge from "./TypeBadge";

interface GameHeroProps {
  game: GameDetails;
  today?: Date;
}

// Bandeau (Figma : « Organismes/En-tête de fiche » et « Ludothèque et note »).
// Mobile : tout est empilé et centré. Desktop : jaquette, titre et collection alignés en bas.
function GameHero({ game, today }: GameHeroProps) {
  const developer = game.developers[0] ?? null;

  return (
    <div className="flex flex-col gap-7 lg:flex-row lg:items-end lg:gap-10">
      <div className="flex flex-col items-center gap-3 lg:contents">
        <GameCover title={game.title} coverUrl={game.coverUrl} size="large" />

        <div className="flex w-full flex-col items-center gap-3 text-center lg:min-w-0 lg:flex-1 lg:flex-row lg:flex-wrap lg:items-center lg:gap-x-2 lg:gap-y-3.5 lg:pb-1 lg:text-left">
          <TypeBadge type={game.type} className="order-1" />

          {/* Mobile : le titre reste centré et « ⋮ » se place en haut à droite */}
          <div className="relative order-2 w-full px-12 lg:order-3 lg:flex lg:items-center lg:gap-3 lg:px-0">
            <h1
              className={`font-heading font-bold text-balance break-words lg:flex-1 ${titleSizeClass(game.title)}`}
            >
              {game.title}
            </h1>
            <GameActionsMenu className="absolute -top-1.5 right-0 lg:static" />
          </div>

          <p className="order-3 flex flex-wrap justify-center gap-x-1 text-[13px] leading-[20.1px] text-texte-secondaire lg:order-2 lg:gap-x-2">
            <span>{formatHeroReleaseDate(game.releaseDate, today)}</span>
            {developer !== null && (
              <>
                <span aria-hidden="true">·</span>
                <span>{developer}</span>
              </>
            )}
          </p>

          <p className="order-4 w-full text-[15px] leading-[23.3px] text-texte-secondaire">
            Pas encore de note de la communauté
          </p>
        </div>
      </div>

      <CollectionActions />
    </div>
  );
}

export default GameHero;

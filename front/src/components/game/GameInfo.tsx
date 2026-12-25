import type { ReactNode } from "react";
import type { GameDetails } from "../../api/games";
import { formatInfoReleaseDate } from "../../game/format";
import PillList from "./PillList";

interface Entry {
  label: string;
  value: ReactNode;
}

function GameInfo({ game, today }: { game: GameDetails; today?: Date }) {
  const entries: Entry[] = [
    { label: "Sortie", value: formatInfoReleaseDate(game.releaseDate, today) },
  ];
  // Une entrée vide n'est pas affichée
  if (game.developers.length > 0) {
    entries.push({
      label: game.developers.length > 1 ? "Développeurs" : "Développeur",
      value: game.developers.join(", "),
    });
  }
  if (game.publishers.length > 0) {
    entries.push({
      label: game.publishers.length > 1 ? "Éditeurs" : "Éditeur",
      value: game.publishers.join(", "),
    });
  }
  if (game.platforms.length > 0) {
    entries.push({
      label: "Plateformes",
      value: <PillList items={game.platforms} variant="neutral" />,
    });
  }
  if (game.genres.length > 0) {
    entries.push({
      label: "Genres",
      value: <PillList items={game.genres} variant="accent" />,
    });
  }

  // Figma : « Organismes/Fiche technique » ; une fine ligne sépare les entrées
  return (
    <section aria-labelledby="information-title">
      <h2
        id="information-title"
        className="font-heading text-lg leading-[27.9px] font-bold lg:text-[17px] lg:leading-[26.35px]"
      >
        Informations
      </h2>
      <dl className="mt-3.5 flex flex-col gap-3.5">
        {entries.map((entry) => (
          <div
            key={entry.label}
            className="flex flex-col gap-1.5 border-bordure-defaut not-first:border-t not-first:pt-3.5"
          >
            <dt className="text-xs leading-[21.7px] text-texte-secondaire">
              {entry.label}
            </dt>
            <dd className="text-sm leading-[21.7px] text-texte-principal">
              {entry.value}
            </dd>
          </div>
        ))}
      </dl>
    </section>
  );
}

export default GameInfo;

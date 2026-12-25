import { Tab, TabGroup, TabList, TabPanel, TabPanels } from "@headlessui/react";
import type { Relation, RelatedGame } from "../../api/games";
import { RELATION_TAB_LABELS } from "../../game/format";
import { BODY_TEXT, SECTION_TITLE } from "../../game/styles";
import RelatedGameCard from "./RelatedGameCard";

interface TabData {
  label: string;
  games: RelatedGame[];
}

function buildTabs(games: RelatedGame[]): TabData[] {
  const relations = Object.keys(RELATION_TAB_LABELS) as Relation[];
  const byRelation = relations
    .map((relation) => ({
      label: RELATION_TAB_LABELS[relation],
      games: games.filter((game) => game.relation === relation),
    }))
    // Seuls les onglets qui ont au moins une fiche sont affichés
    .filter((tab) => tab.games.length > 0);

  return [{ label: "Tout", games }, ...byRelation];
}

// Figma : « Organismes/Fiches liées »
function RelatedGames({ games }: { games: RelatedGame[] }) {
  const tabs = buildTabs(games);

  return (
    <section aria-labelledby="related-games-title">
      <h2
        id="related-games-title"
        className={`flex items-center gap-2.5 ${SECTION_TITLE}`}
      >
        Fiches liées
        <span className="rounded-full bg-fond-eleve px-[9px] py-px font-body text-[13px] leading-[20.1px] font-semibold text-texte-secondaire">
          {games.length}
        </span>
      </h2>

      {games.length === 0 ? (
        <div className="mt-3.5 rounded-[14px] border border-bordure-defaut bg-fond-surface px-4 pt-1.5 pb-3.5 lg:px-6">
          <p
            className={`pt-3.5 pb-1 text-center text-texte-secondaire ${BODY_TEXT}`}
          >
            Aucune fiche liée pour ce jeu.
          </p>
        </div>
      ) : (
        <div className="mt-3.5 rounded-[14px] border border-bordure-defaut bg-fond-surface px-4 pt-1.5 pb-3.5 lg:px-6">
          <TabGroup>
            {/* Défilement horizontal des onglets en mobile */}
            <TabList className="flex gap-[22px] overflow-x-auto border-b border-bordure-defaut whitespace-nowrap">
              {tabs.map((tab) => (
                <Tab
                  key={tab.label}
                  className="-mb-px flex min-h-11 shrink-0 items-center border-b-2 border-transparent pt-3 pb-2.5 text-sm leading-[21.7px] font-semibold text-texte-secondaire hover:text-texte-principal focus:outline-none data-focus:outline-2 data-focus:outline-accent-clair data-selected:border-accent-clair data-selected:text-texte-principal"
                >
                  {tab.label}&nbsp;
                  <span className="font-medium text-texte-secondaire">
                    {tab.games.length}
                  </span>
                </Tab>
              ))}
            </TabList>
            <TabPanels>
              {tabs.map((tab) => (
                <TabPanel key={tab.label}>
                  <ul className="grid md:grid-cols-2 md:gap-x-8">
                    {tab.games.map((game) => (
                      <RelatedGameCard key={game.slug} game={game} />
                    ))}
                  </ul>
                </TabPanel>
              ))}
            </TabPanels>
          </TabGroup>
        </div>
      )}
    </section>
  );
}

export default RelatedGames;

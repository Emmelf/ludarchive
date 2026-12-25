import { useLoaderData, useNavigation } from "react-router";
import type { GameDetails } from "../api/games";
import CommentsSection from "../components/game/CommentsSection";
import GameDescription from "../components/game/GameDescription";
import GameHero from "../components/game/GameHero";
import GameInfo from "../components/game/GameInfo";
import GamePageSkeleton from "../components/game/GamePageSkeleton";
import RelatedGames from "../components/game/RelatedGames";
import { useDocumentTitle } from "../game/useDocumentTitle";

function GamePage() {
  const game = useLoaderData() as GameDetails;
  const navigation = useNavigation();
  useDocumentTitle(game.title);

  // Passage d'une fiche à une autre (lien d'une fiche liée)
  if (
    navigation.state === "loading" &&
    navigation.location.pathname.startsWith("/games/")
  ) {
    return <GamePageSkeleton />;
  }

  // Figma : bandeau de 220 px (mobile) ou 340 px (desktop) ; le contenu le recouvre
  // de 120 px ou 220 px. Colonne principale et colonne de 320 px en desktop.
  return (
    <div>
      <div
        aria-hidden="true"
        className="hero-backdrop h-[220px] lg:h-[340px]"
      />
      <div className="relative mx-auto -mt-[120px] max-w-[1280px] px-4 pb-10 lg:-mt-[220px] lg:px-10 lg:pb-16">
        <GameHero game={game} />

        {/* Mobile : description, fiches liées, informations, commentaires.
            Desktop : informations dans la colonne de droite. */}
        <div className="mt-7 flex flex-col gap-7 lg:mt-12 lg:flex-row lg:items-start lg:gap-10">
          <div className="contents lg:flex lg:min-w-0 lg:flex-1 lg:flex-col lg:gap-10">
            <div className="order-1">
              <GameDescription summary={game.summary} />
            </div>
            <div className="order-2">
              <RelatedGames games={game.relatedGames} />
            </div>
            <div className="order-4">
              <CommentsSection />
            </div>
          </div>
          <div className="order-3 lg:w-80 lg:shrink-0">
            <GameInfo game={game} />
          </div>
        </div>
      </div>
    </div>
  );
}

export default GamePage;

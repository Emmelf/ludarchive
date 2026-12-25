import { useLayoutEffect, useRef, useState } from "react";
import { BODY_TEXT, SECTION_TITLE } from "../../game/styles";

// Description coupée à 4 lignes ; « Lire la suite » n'apparaît que si le texte dépasse
function GameDescription({ summary }: { summary: string | null }) {
  const textRef = useRef<HTMLParagraphElement>(null);
  const [expanded, setExpanded] = useState(false);
  const [overflowing, setOverflowing] = useState(false);

  useLayoutEffect(() => {
    const element = textRef.current;
    if (element === null || expanded) {
      return;
    }

    const measure = () =>
      setOverflowing(element.scrollHeight > element.clientHeight + 1);
    measure();

    // Nouvelle mesure quand la largeur change (rotation, redimensionnement)
    if (typeof ResizeObserver === "undefined") {
      return;
    }
    const observer = new ResizeObserver(measure);
    observer.observe(element);

    return () => observer.disconnect();
  }, [summary, expanded]);

  return (
    <section aria-labelledby="description-title">
      <h2 id="description-title" className={SECTION_TITLE}>
        Description
      </h2>
      {summary === null ? (
        <p className={`mt-2.5 text-texte-secondaire lg:mt-3 ${BODY_TEXT}`}>
          Aucune description n'est disponible pour ce jeu.
        </p>
      ) : (
        <>
          <p
            id="description-text"
            ref={textRef}
            className={`mt-2.5 max-w-[680px] whitespace-pre-line text-texte-corps lg:mt-3 ${BODY_TEXT} ${expanded ? "" : "line-clamp-4"}`}
          >
            {summary}
          </p>
          {(overflowing || expanded) && (
            <button
              type="button"
              aria-expanded={expanded}
              aria-controls="description-text"
              onClick={() => setExpanded(!expanded)}
              className="mt-2 text-sm leading-[21.7px] font-semibold text-accent-clair hover:underline"
            >
              {expanded ? "Réduire" : "Lire la suite"}
            </button>
          )}
        </>
      )}
    </section>
  );
}

export default GameDescription;

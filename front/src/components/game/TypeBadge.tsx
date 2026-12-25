import type { GameType } from "../../api/games";
import { GAME_TYPE_LABELS } from "../../game/format";

// Figma : « Atomes/Pastille » du type (fond violet à 20 %, texte violet clair)
function TypeBadge({
  type,
  className = "",
}: {
  type: GameType;
  className?: string;
}) {
  return (
    <span
      className={`inline-flex rounded-full bg-accent-defaut/20 px-2.5 py-[3px] text-xs font-semibold text-accent-clair lg:text-[13px] lg:leading-[20.1px] ${className}`}
    >
      {GAME_TYPE_LABELS[type]}
    </span>
  );
}

export default TypeBadge;

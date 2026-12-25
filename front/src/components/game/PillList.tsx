import { useState } from "react";

const VISIBLE_PILLS = 6;

// Figma : « Atomes/Pastille » Plateforme et Genre
const VARIANT_CLASSES = {
  neutral:
    "rounded-lg border border-bordure-defaut bg-fond-eleve py-1 font-medium text-texte-principal",
  accent: "rounded-full border border-accent-clair py-[3px] text-accent-clair",
};

interface PillListProps {
  items: string[];
  variant: keyof typeof VARIANT_CLASSES;
}

// 6 pastilles puis « + N », qui déplie le reste de la liste
function PillList({ items, variant }: PillListProps) {
  const [expanded, setExpanded] = useState(false);
  const hiddenCount = items.length - VISIBLE_PILLS;
  const visible = expanded ? items : items.slice(0, VISIBLE_PILLS);

  return (
    <ul className="flex flex-wrap gap-1.5">
      {visible.map((item) => (
        <li
          key={item}
          className={`px-2.5 text-[13px] leading-[normal] ${VARIANT_CLASSES[variant]}`}
        >
          {item}
        </li>
      ))}
      {!expanded && hiddenCount > 0 && (
        <li>
          <button
            type="button"
            onClick={() => setExpanded(true)}
            className={`px-2.5 text-[13px] leading-[normal] hover:bg-fond-survol ${VARIANT_CLASSES[variant]}`}
          >
            + {hiddenCount}
          </button>
        </li>
      )}
    </ul>
  );
}

export default PillList;

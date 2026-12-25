interface GameCoverProps {
  title: string;
  coverUrl: string | null;
  size: "large" | "small";
}

// Figma : jaquette 152 × 202 (mobile) et 242 × 322 (desktop) ; vignette 46 × 60
const SIZE_CLASSES = {
  large:
    "h-[202px] w-[152px] rounded-xl drop-shadow-[0_20px_20px_rgb(0_0_0/0.5)] lg:h-[322px] lg:w-[242px] lg:rounded-[14px] lg:drop-shadow-[0_24px_24px_rgb(0_0_0/0.5)]",
  small: "h-[60px] w-[46px] rounded-md",
};

function GameCover({ title, coverUrl, size }: GameCoverProps) {
  const frame = `${SIZE_CLASSES[size]} shrink-0 overflow-hidden border border-accent-doux-bordure bg-accent-doux-fond`;

  if (coverUrl !== null) {
    // Vignette décorative : le titre du jeu est écrit juste à côté
    return (
      <img
        src={coverUrl}
        alt={size === "large" ? `Jaquette de ${title}` : ""}
        className={`${frame} object-cover`}
        loading={size === "small" ? "lazy" : undefined}
      />
    );
  }

  if (size === "small") {
    return <div aria-hidden="true" className={frame} />;
  }

  return (
    <div
      role="img"
      aria-label={`Pas de jaquette pour ${title}`}
      className={`${frame} flex items-center justify-center text-xs leading-[18.6px] text-texte-jaquette lg:text-[13px] lg:leading-[20.1px]`}
    >
      Jaquette
    </div>
  );
}

export default GameCover;

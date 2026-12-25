import type { GameType, Relation } from "../api/games";

const longDateFormat = new Intl.DateTimeFormat("fr-FR", {
  day: "numeric",
  month: "long",
  year: "numeric",
});
const shortDateFormat = new Intl.DateTimeFormat("fr-FR", {
  day: "numeric",
  month: "short",
  year: "numeric",
});

export const GAME_TYPE_LABELS: Record<GameType, string> = {
  main_game: "Jeu principal",
  remake: "Remake",
  remaster: "Remaster",
  expansion: "Extension",
};

export const RELATION_LABELS: Record<Relation, string> = {
  jeu_de_base: "Jeu de base",
  extension: "Extension",
};

/** Libellés des onglets des fiches liées, dans leur ordre d'affichage */
export const RELATION_TAB_LABELS: Record<Relation, string> = {
  jeu_de_base: "Jeu de base",
  extension: "Extensions",
};

/** « 2015-05-19 » → date locale (sans décalage de fuseau horaire) */
export function parseDate(value: string): Date {
  const [year, month, day] = value.split("-").map(Number);

  return new Date(year, month - 1, day);
}

export function isFuture(value: string, today: Date = new Date()): boolean {
  const startOfToday = new Date(
    today.getFullYear(),
    today.getMonth(),
    today.getDate(),
  );

  return parseDate(value) > startOfToday;
}

/** « 26 janvier 2010 », avec « 1er » pour le premier jour du mois */
export function formatLongDate(value: string): string {
  const date = parseDate(value);
  const text = longDateFormat.format(date);

  return date.getDate() === 1 ? text.replace(/^1 /, "1er ") : text;
}

/** « 26 janv. 2010 » */
export function formatShortDate(value: string): string {
  return shortDateFormat.format(parseDate(value));
}

/** Date affichée dans le bandeau */
export function formatHeroReleaseDate(
  value: string | null,
  today: Date = new Date(),
): string {
  if (value === null) {
    return "À venir, date à confirmer";
  }

  return isFuture(value, today) ? "À venir" : formatLongDate(value);
}

/** Date affichée dans les informations */
export function formatInfoReleaseDate(
  value: string | null,
  today: Date = new Date(),
): string {
  if (value === null || isFuture(value, today)) {
    return "À venir";
  }

  return formatShortDate(value);
}

export function releaseYear(value: string | null): string | null {
  return value === null ? null : value.slice(0, 4);
}

/**
 * Taille du titre selon sa longueur. Desktop : 52, 40, 32 puis 28 px
 * (Figma « Titre/Jeu » : interligne 1,05, interlettrage −2 %).
 * Mobile : 32 px pour un titre court (Figma « Titre/Jeu mobile » : interligne 1,1), puis réduit.
 * Classes écrites en entier pour que Tailwind les détecte.
 */
export function titleSizeClass(title: string): string {
  const length = [...title].length;
  const common = "leading-[1.1] lg:leading-[1.05] lg:tracking-[-0.02em]";

  if (length <= 30) {
    return `${common} text-[32px] lg:text-[52px]`;
  }
  if (length <= 60) {
    return `${common} text-[28px] lg:text-[40px]`;
  }
  if (length <= 80) {
    return `${common} text-[26px] lg:text-[32px]`;
  }

  return `${common} text-[24px] lg:text-[28px]`;
}

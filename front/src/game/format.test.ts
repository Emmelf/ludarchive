import { describe, expect, test } from "vitest";
import {
  formatHeroReleaseDate,
  formatInfoReleaseDate,
  formatLongDate,
  titleSizeClass,
} from "./format";

const today = new Date(2026, 11, 20);

describe("dates", () => {
  test("date longue en français", () => {
    expect(formatLongDate("2010-01-26")).toBe("26 janvier 2010");
    expect(formatLongDate("2015-05-01")).toBe("1er mai 2015");
  });

  test("date du bandeau : passée, future ou inconnue", () => {
    expect(formatHeroReleaseDate("2010-01-26", today)).toBe("26 janvier 2010");
    expect(formatHeroReleaseDate("2027-03-12", today)).toBe("À venir");
    expect(formatHeroReleaseDate(null, today)).toBe(
      "À venir, date à confirmer",
    );
  });

  test("date des informations : courte, ou « À venir »", () => {
    expect(formatInfoReleaseDate("2010-01-26", today)).toBe("26 janv. 2010");
    expect(formatInfoReleaseDate("2027-03-12", today)).toBe("À venir");
    expect(formatInfoReleaseDate(null, today)).toBe("À venir");
  });
});

describe("taille du titre", () => {
  test.each([
    [30, "lg:text-[52px]"],
    [31, "lg:text-[40px]"],
    [60, "lg:text-[40px]"],
    [61, "lg:text-[32px]"],
    [80, "lg:text-[32px]"],
    [81, "lg:text-[28px]"],
  ])("%i caractères → %s", (length, expected) => {
    expect(titleSizeClass("a".repeat(length))).toContain(expected);
  });
});

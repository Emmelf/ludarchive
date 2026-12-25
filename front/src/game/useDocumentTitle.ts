import { useEffect } from "react";

/** Titre de l'onglet du navigateur : « {titre} — Ludarchive » */
export function useDocumentTitle(title: string) {
  useEffect(() => {
    const previous = document.title;
    document.title = `${title} — Ludarchive`;

    return () => {
      document.title = previous;
    };
  }, [title]);
}

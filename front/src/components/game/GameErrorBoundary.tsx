import {
  isRouteErrorResponse,
  Link,
  useRevalidator,
  useRouteError,
} from "react-router";
import { useDocumentTitle } from "../../game/useDocumentTitle";

function GameNotFound() {
  useDocumentTitle("Jeu introuvable");

  return (
    <div className="mx-auto max-w-300 px-4 py-20 text-center sm:px-6">
      <h1 className="font-heading text-3xl font-bold">Jeu introuvable</h1>
      <p className="mt-4 text-texte-secondaire">
        Aucun jeu ne correspond à cette adresse.
      </p>
      <Link
        to="/"
        className="mt-6 inline-block font-medium text-accent-clair hover:underline"
      >
        Retour à l'accueil
      </Link>
    </div>
  );
}

function GameError() {
  const revalidator = useRevalidator();
  useDocumentTitle("Erreur");

  return (
    <div className="mx-auto max-w-300 px-4 py-20 text-center sm:px-6">
      <h1 className="font-heading text-3xl font-bold">
        Impossible de charger ce jeu
      </h1>
      <p role="alert" className="mt-4 text-texte-secondaire">
        Une erreur est survenue pendant le chargement de la fiche.
      </p>
      <button
        type="button"
        onClick={() => revalidator.revalidate()}
        disabled={revalidator.state === "loading"}
        className="mt-6 rounded-lg bg-accent-defaut px-4.5 py-2 font-semibold text-texte-sur-accent hover:bg-accent-survol disabled:opacity-60"
      >
        Réessayer
      </button>
    </div>
  );
}

// Erreur levée par le loader : 404 de l'API ou autre erreur
function GameErrorBoundary() {
  const error = useRouteError();

  if (isRouteErrorResponse(error) && error.status === 404) {
    return <GameNotFound />;
  }

  return <GameError />;
}

export default GameErrorBoundary;

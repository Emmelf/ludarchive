import { Link } from "react-router";

function NotFoundPage() {
  return (
    <main className="p-8">
      <h1 className="text-3xl font-bold">Page introuvable</h1>
      <p className="mt-4 text-texte-secondaire">
        Cette adresse ne correspond à aucune page.
      </p>
      <Link
        to="/"
        className="mt-6 inline-block text-accent-clair hover:underline"
      >
        Retour à l'accueil
      </Link>
    </main>
  );
}

export default NotFoundPage;

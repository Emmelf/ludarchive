import { useParams } from "react-router";

// Fiche d'un jeu provisoire : affiche seulement le slug de l'adresse
function GamePage() {
  const { slug } = useParams();

  return (
    <main className="p-8">
      <h1 className="text-3xl font-bold">{slug}</h1>
    </main>
  );
}

export default GamePage;

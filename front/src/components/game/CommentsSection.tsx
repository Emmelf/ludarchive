import { Link } from "react-router";
import { BODY_TEXT, SECTION_TITLE } from "../../game/styles";

// Commentaires, version visiteur (Figma : « Organismes/Formulaire d'avis » visiteur et
// « Molécules/État vide commentaires ») : pas encore de back, seul l'état vide est affiché
function CommentsSection() {
  return (
    <section
      aria-labelledby="comments-title"
      className="flex flex-col gap-4 lg:gap-[18px]"
    >
      <h2
        id="comments-title"
        className={`flex items-baseline gap-2 lg:gap-2.5 ${SECTION_TITLE}`}
      >
        Commentaires
        <span className="font-body text-sm leading-[21.7px] font-normal text-texte-secondaire">
          0
        </span>
      </h2>

      <div className="flex flex-col gap-[11px] rounded-[14px] border border-bordure-defaut bg-fond-surface p-[19px]">
        <p className={`text-texte-corps ${BODY_TEXT}`}>
          Inscrivez-vous ou connectez-vous pour donner votre avis et répondre
          aux membres.
        </p>
        <div className="flex items-center gap-2">
          <Link
            to="/login"
            className="flex min-h-10 items-center rounded-[10px] px-3.5 text-[15px] font-semibold text-texte-principal hover:bg-fond-eleve"
          >
            Se connecter
          </Link>
          <Link
            to="/register"
            className="flex min-h-10 items-center rounded-[10px] bg-accent-defaut px-[18px] text-[15px] font-semibold text-texte-sur-accent hover:bg-accent-survol"
          >
            S'inscrire
          </Link>
        </div>
      </div>

      <p className={`py-5 text-center text-texte-secondaire ${BODY_TEXT}`}>
        Aucun commentaire pour l'instant. Soyez le premier à donner votre avis.
      </p>
    </section>
  );
}

export default CommentsSection;

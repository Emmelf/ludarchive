import { Link } from "react-router";
import heartIcon from "../../assets/icons/heart.svg";
import plusIcon from "../../assets/icons/plus.svg";

// Figma : « Organismes/Ludothèque et note », version visiteur.
// Boutons grisés (opacité 55 %) : il faut un compte pour s'en servir.
function CollectionActions() {
  return (
    <div className="flex w-full flex-col gap-2.5 lg:w-80 lg:shrink-0">
      <div className="flex gap-2">
        <button
          type="button"
          disabled
          className="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-[10px] border border-bordure-defaut bg-fond-eleve px-1.5 text-sm leading-[21.7px] font-semibold text-texte-principal opacity-55"
        >
          <img src={plusIcon} alt="" width={18} height={18} />
          Ajouter à ma collection
        </button>
        <button
          type="button"
          disabled
          aria-label="Ajouter à ma wishlist"
          className="flex min-h-10 w-10 items-center justify-center rounded-[10px] border border-bordure-defaut bg-fond-eleve opacity-55"
        >
          <img src={heartIcon} alt="" width={20} height={20} />
        </button>
      </div>
      <p className="text-center text-[13px] leading-[20.15px] text-texte-secondaire">
        <Link
          to="/register"
          className="font-semibold text-accent-clair underline"
        >
          Inscrivez-vous
        </Link>{" "}
        ou{" "}
        <Link to="/login" className="font-semibold text-accent-clair underline">
          connectez-vous
        </Link>{" "}
        pour ajouter ce jeu à votre ludothèque et le noter.
      </p>
    </div>
  );
}

export default CollectionActions;

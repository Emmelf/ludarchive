import { Link } from "react-router";
import searchMobileIcon from "../../assets/icons/search-mobile.svg";
import searchIcon from "../../assets/icons/search.svg";
import AccountMenu from "./AccountMenu";

// En-tête visiteur (Figma : « Organismes/En-tête desktop » et « En-tête mobile »).
// La recherche n'a pas encore de back : elle ne fait rien.
function Header() {
  return (
    <header className="border-b border-bordure-defaut bg-fond-page/92">
      <div className="relative flex h-[61px] items-center justify-between px-4 lg:h-[69px] lg:justify-start lg:gap-8 lg:px-10">
        <Link to="/" className="flex shrink-0 items-center gap-2 lg:gap-2.5">
          <span
            aria-hidden="true"
            className="size-[22px] rounded-md bg-accent-defaut lg:size-[26px] lg:rounded-[7px]"
          />
          <span className="font-heading text-lg leading-[27.9px] font-bold text-texte-principal lg:text-xl lg:leading-[31px]">
            Ludarchive
          </span>
        </Link>

        <form
          role="search"
          className="hidden max-w-[550px] min-w-0 flex-[520_0_0] lg:block"
          onSubmit={(event) => event.preventDefault()}
        >
          <label className="flex h-[42px] items-center gap-2.5 rounded-[10px] border border-bordure-defaut bg-fond-eleve px-3.5 focus-within:border-accent-clair">
            <img src={searchIcon} alt="" width={18} height={18} />
            <span className="sr-only">Rechercher un jeu ou un membre</span>
            <input
              type="search"
              placeholder="Rechercher un jeu ou un membre"
              className="min-w-0 flex-1 bg-transparent text-sm text-texte-principal placeholder:text-texte-placeholder focus:outline-none"
            />
          </label>
        </form>

        <div className="flex items-center gap-1 lg:flex-1 lg:justify-end">
          <button
            type="button"
            aria-label="Rechercher"
            className="flex size-11 items-center justify-center lg:hidden"
          >
            <img src={searchMobileIcon} alt="" width={20} height={20} />
          </button>
          <AccountMenu />
        </div>
      </div>
    </header>
  );
}

export default Header;

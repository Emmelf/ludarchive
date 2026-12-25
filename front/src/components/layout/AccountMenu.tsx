import { Menu, MenuButton, MenuItem, MenuItems } from "@headlessui/react";
import { Link } from "react-router";
import chevronDownIcon from "../../assets/icons/chevron-down.svg";
import userIcon from "../../assets/icons/user.svg";

// Menu du compte, version visiteur (Figma : « En-tête — Visiteur — menu ouvert »).
// Desktop : panneau de 314 px sous l'avatar. Mobile : panneau sur toute la largeur sous l'en-tête.
// Les pages d'inscription et de connexion n'existent pas encore : ces liens mènent à la 404.
function AccountMenu() {
  return (
    <Menu as="div" className="lg:relative">
      <MenuButton
        aria-label="Menu du compte"
        className="flex h-11 items-center gap-1 rounded-[10px] px-1 focus:outline-none data-focus:outline-2 data-focus:outline-accent-clair"
      >
        <span className="flex size-9 items-center justify-center rounded-[10px] border-2 border-bordure-defaut bg-fond-eleve">
          <img src={userIcon} alt="" width={18} height={18} />
        </span>
        <img src={chevronDownIcon} alt="" width={14} height={14} />
      </MenuButton>

      <MenuItems className="absolute inset-x-0 top-full z-20 flex flex-col gap-2.5 border-b border-bordure-defaut bg-fond-surface p-4 focus:outline-none lg:inset-x-auto lg:top-[52px] lg:right-0 lg:w-[314px] lg:rounded-xl lg:border lg:bg-fond-eleve lg:drop-shadow-[0_12px_16px_rgb(0_0_0/0.45)]">
        <p className="pb-0.5 text-sm leading-[21.7px] text-texte-secondaire">
          Inscrivez-vous pour suivre vos jeux, les noter et commenter.
        </p>
        <MenuItem>
          <Link
            to="/register"
            className="flex min-h-10 items-center justify-center rounded-[10px] bg-accent-defaut text-[15px] font-semibold text-texte-sur-accent data-focus:bg-accent-survol lg:text-sm lg:leading-[21.7px]"
          >
            S’inscrire
          </Link>
        </MenuItem>
        <MenuItem>
          <Link
            to="/login"
            className="flex min-h-10 items-center justify-center rounded-[10px] border border-bordure-defaut bg-fond-eleve text-[15px] font-semibold text-texte-principal data-focus:bg-fond-survol lg:min-h-[42px] lg:bg-fond-surface lg:text-sm lg:leading-[21.7px]"
          >
            Se connecter
          </Link>
        </MenuItem>
      </MenuItems>
    </Menu>
  );
}

export default AccountMenu;

import { Menu, MenuButton, MenuItem, MenuItems } from "@headlessui/react";
import flagIcon from "../../assets/icons/flag.svg";
import moreOptionsIcon from "../../assets/icons/more-options.svg";

// Menu « ⋮ » de la fiche (Figma : « En-tête de fiche — Menu ⋮ ouvert »).
// Signalement sans action tant que le back n'existe pas.
function GameActionsMenu({ className = "" }: { className?: string }) {
  return (
    <Menu>
      <MenuButton
        aria-label="Plus d'actions"
        className={`flex size-11 shrink-0 items-center justify-center rounded-full bg-fond-page/60 hover:bg-fond-eleve focus:outline-none data-open:bg-fond-eleve data-focus:outline-2 data-focus:outline-accent-clair ${className}`}
      >
        <img src={moreOptionsIcon} alt="" width={20} height={20} />
      </MenuButton>
      <MenuItems
        anchor="bottom end"
        className="z-10 mt-3.5 min-w-[194px] rounded-xl border border-bordure-defaut bg-fond-eleve p-1.5 drop-shadow-[0_12px_16px_rgb(0_0_0/0.45)] focus:outline-none"
      >
        <MenuItem>
          <button
            type="button"
            className="flex h-10 w-full items-center gap-2.5 rounded-lg px-3 text-left text-sm leading-[21.7px] text-texte-principal data-focus:bg-fond-survol"
          >
            <img src={flagIcon} alt="" width={16} height={16} />
            Signaler la fiche
          </button>
        </MenuItem>
      </MenuItems>
    </Menu>
  );
}

export default GameActionsMenu;

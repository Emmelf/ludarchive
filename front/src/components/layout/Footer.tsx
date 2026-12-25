import { Link } from "react-router";

// Les pages légales n'existent pas encore : ces liens mènent à la page 404
const LEGAL_LINKS = [
  { to: "/legal-notice", label: "Mentions légales" },
  { to: "/privacy", label: "Confidentialité" },
  { to: "/community-guidelines", label: "Charte de publication" },
];

// Pied de page (Figma : « Organismes/Pied de page », mobile et desktop)
function Footer() {
  const year = new Date().getFullYear();

  return (
    <footer className="border-t border-bordure-defaut">
      <div className="flex flex-col items-center gap-1.5 px-4 py-5 text-xs leading-[18.6px] text-texte-secondaire lg:flex-row lg:justify-between lg:px-10 lg:py-6 lg:text-[13px] lg:leading-[20.1px]">
        <div className="contents lg:flex lg:items-center lg:gap-5">
          <p className="order-3 lg:order-none">© {year} Ludarchive</p>
          <nav
            aria-label="Informations légales"
            className="order-1 pb-1 lg:order-none lg:pb-0"
          >
            <ul className="flex flex-wrap justify-center gap-4 leading-[20.1px] lg:gap-5">
              {LEGAL_LINKS.map((link) => (
                <li key={link.to}>
                  <Link to={link.to} className="hover:text-texte-principal">
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
        </div>
        <p className="order-2 lg:order-none">
          Données fournies par{" "}
          <a
            href="https://www.igdb.com"
            className="text-texte-principal hover:underline"
          >
            IGDB.com
          </a>
        </p>
      </div>
    </footer>
  );
}

export default Footer;

import { Outlet, ScrollRestoration } from "react-router";
import Footer from "./Footer";
import Header from "./Header";

// Mise en page commune à toutes les pages
function Layout() {
  return (
    <div className="flex min-h-dvh flex-col">
      <Header />
      <main className="flex-1">
        <Outlet />
      </main>
      <Footer />
      {/* Remonte en haut de la page à chaque changement d'adresse */}
      <ScrollRestoration />
    </div>
  );
}

export default Layout;

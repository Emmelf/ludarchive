import type { RouteObject } from "react-router";
import GamePage from "./pages/GamePage";
import HomePage from "./pages/HomePage";
import NotFoundPage from "./pages/NotFoundPage";

// Routes partagées entre l'application (main.tsx) et les tests (routeur en mémoire)
export const routes: RouteObject[] = [
  { path: "/", element: <HomePage /> },
  { path: "/jeux/:slug", element: <GamePage /> },
  { path: "*", element: <NotFoundPage /> },
];

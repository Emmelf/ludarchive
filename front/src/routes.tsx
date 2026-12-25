import type { RouteObject } from "react-router";
import GameErrorBoundary from "./components/game/GameErrorBoundary";
import GamePageSkeleton from "./components/game/GamePageSkeleton";
import Layout from "./components/layout/Layout";
import GamePage from "./pages/GamePage";
import { gameLoader } from "./pages/gameLoader";
import HomePage from "./pages/HomePage";
import NotFoundPage from "./pages/NotFoundPage";

// Routes partagées entre l'application (main.tsx) et les tests (routeur en mémoire)
export const routes: RouteObject[] = [
  {
    element: <Layout />,
    children: [
      { path: "/", element: <HomePage /> },
      {
        path: "/games/:slug",
        element: <GamePage />,
        loader: gameLoader,
        errorElement: <GameErrorBoundary />,
        // Affiché au premier chargement de l'application sur une fiche
        HydrateFallback: GamePageSkeleton,
      },
      { path: "*", element: <NotFoundPage /> },
    ],
  },
];

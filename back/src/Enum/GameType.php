<?php

namespace App\Enum;

enum GameType: string
{
    case MainGame = 'main_game';
    case Remake = 'remake';
    case Remaster = 'remaster';
    case Expansion = 'expansion';
}

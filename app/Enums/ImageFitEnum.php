<?php

namespace App\Enums;

enum ImageFitEnum: string
{
    case Cover = 'cover';
    case Contain = 'contain';
    case Fill = 'fill';
    case FitWidth = 'fitWidth';
    case FitHeight = 'fitHeight';
    case None = 'none';
}

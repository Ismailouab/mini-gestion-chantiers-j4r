<?php

namespace App\Enum;

enum StatutChantier: string
{
    case EN_ATTENTE = 'En attente';
    case EN_COURS = 'En cours';
    case TERMINE = 'Terminé';
}

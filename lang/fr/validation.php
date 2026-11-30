<?php

/*
| Messages de validation en français (les règles utilisées par MotoTaxi).
| Activé par APP_LOCALE=fr dans le fichier .env.
*/

return [
    'required'      => 'Le champ :attribute est obligatoire.',
    'required_if'   => 'Le champ :attribute est obligatoire pour ce rôle.',
    'required_with' => 'Le champ :attribute est obligatoire.',
    'string'        => 'Le champ :attribute doit être un texte.',
    'email'         => 'Le champ :attribute doit être une adresse e-mail valide.',
    'confirmed'     => 'La confirmation du champ :attribute ne correspond pas.',
    'regex'         => 'Le format du champ :attribute est invalide.',
    'in'            => 'La valeur choisie pour :attribute est invalide.',
    'integer'       => 'Le champ :attribute doit être un nombre entier.',
    'numeric'       => 'Le champ :attribute doit être un nombre.',
    'boolean'       => 'Le champ :attribute doit être vrai ou faux.',
    'array'         => 'Le champ :attribute est invalide.',
    'date'          => 'Le champ :attribute n\'est pas une date valide.',
    'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale à :date.',
    'between'       => [
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
        'string'  => 'Le champ :attribute doit contenir entre :min et :max caractères.',
    ],
    'min' => [
        'numeric' => 'Le champ :attribute doit être au moins :min.',
        'string'  => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'max' => [
        'numeric' => 'Le champ :attribute ne peut pas dépasser :max.',
        'string'  => 'Le champ :attribute ne peut pas dépasser :max caractères.',
    ],
    'password' => [
        'letters' => 'Le :attribute doit contenir au moins une lettre.',
        'numbers' => 'Le :attribute doit contenir au moins un chiffre.',
        'min'     => 'Le :attribute doit contenir au moins :min caractères.',
    ],
    'throttle' => 'Trop de tentatives. Réessayez dans quelques instants.',

    'attributes' => [
        'identifier'    => 'identifiant',
        'password'      => 'mot de passe',
        'first_name'    => 'prénom',
        'last_name'     => 'nom',
        'phone'         => 'téléphone',
        'name'          => 'nom',
        'city'          => 'ville',
        'polygon'       => 'polygone',
        'score'         => 'note',
        'comment'       => 'commentaire',
        'final_price'   => 'prix final',
        'current_password' => 'mot de passe actuel',
        'new_password'  => 'nouveau mot de passe',
    ],
];

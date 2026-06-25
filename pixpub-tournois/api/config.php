<?php
/**
 * config.php — Configuration centrale de la plateforme.
 *
 * SCORING : SOURCE UNIQUE du système de classement de poule.
 * Modèle Tournify : points configurables par résultat, puis tie-breakers ordonnés.
 * Le beer pong n'ayant pas de match nul, points victoire=3/défaite=0 revient à
 * classer par victoires. Pour basculer vers un autre barème ou un autre ordre de
 * départage, il suffit de modifier CETTE constante — aucun autre fichier à toucher.
 */

return [

    // --- Système de points (par match) ---
    'scoring' => [
        'points' => [
            'win'  => 3,
            'draw' => 1,   // inutilisé en beer pong, gardé pour généricité
            'loss' => 0,
        ],
        /**
         * Ordre des critères de départage, appliqués en cascade.
         * Critères disponibles (cf. calculerClassementPoule) :
         *   'points'        → total de points (décroissant)
         *   'victoires'     → nombre de victoires (décroissant)
         *   'head_to_head'  → confrontation directe entre équipes à égalité
         *   'cup_diff'      → différence de gobelets (pour - contre), décroissant
         *   'cups_for'      → gobelets marqués (décroissant)
         * Les équipes encore à égalité après tous les critères sont marquées
         * ex_aequo = true (départage manuel par le staff via rang_force).
         */
        'tiebreakers' => ['points', 'head_to_head', 'cup_diff', 'cups_for'],
    ],

    // --- Anti-spam inscription publique (Track C) ---
    'antispam' => [
        'rate_limit_par_minute' => 5,   // max d'inscriptions par IP / minute
        'delai_min_secondes'    => 2,   // remplissage du formulaire plus rapide => rejet
    ],

    // --- Live (Track D) ---
    'live' => [
        'poll_intervalle_ms' => 4000,   // fréquence de polling de l'écran TV
    ],
];

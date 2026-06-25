<?php
/**
 * engine/classement.php — Calcul du classement d'une poule.
 *
 * Recalcule INTÉGRALEMENT les statistiques depuis les matchs terminés (robuste
 * au rollback), applique la cascade de départage définie dans config.php
 * (clé scoring.tiebreakers), puis écrit rang / ex_aequo dans poule_equipes.
 *
 * Le forçage manuel (rang_force) n'est jamais écrasé : il prime au moment de
 * lire le classement (COALESCE(rang_force, rang)).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * Recalcule et persiste le classement d'une poule.
 *
 * @return array Classement ordonné : liste de
 *   ['equipe_id','rang','ex_aequo','victoires','defaites','nuls','points',
 *    'gobelets_pour','gobelets_contre','diff']
 */
function calculerClassementPoule(PDO $db, int $pouleId): array
{
    $scoring = config()['scoring'];
    $pts     = $scoring['points'];
    $crits   = $scoring['tiebreakers'];

    // --- Équipes de la poule ---
    $st = $db->prepare('SELECT equipe_id FROM poule_equipes WHERE poule_id = ?');
    $st->execute([$pouleId]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) return [];

    // --- Matchs terminés de la poule ---
    $st = $db->prepare(
        "SELECT equipe_a_id, equipe_b_id, score_a, score_b
         FROM matchs
         WHERE poule_id = ? AND phase = 'poule' AND statut = 'termine'"
    );
    $st->execute([$pouleId]);
    $matchs = $st->fetchAll();

    // --- Statistiques de base ---
    $stats = [];
    foreach ($ids as $id) {
        $stats[$id] = ['v' => 0, 'd' => 0, 'n' => 0, 'gp' => 0, 'gc' => 0, 'points' => 0];
    }
    foreach ($matchs as $m) {
        $a = (int) $m['equipe_a_id'];
        $b = (int) $m['equipe_b_id'];
        $sa = (int) $m['score_a'];
        $sb = (int) $m['score_b'];
        if (!isset($stats[$a]) || !isset($stats[$b])) continue;

        $stats[$a]['gp'] += $sa; $stats[$a]['gc'] += $sb;
        $stats[$b]['gp'] += $sb; $stats[$b]['gc'] += $sa;

        if ($sa > $sb)      { $stats[$a]['v']++; $stats[$b]['d']++; }
        elseif ($sb > $sa)  { $stats[$b]['v']++; $stats[$a]['d']++; }
        else                { $stats[$a]['n']++; $stats[$b]['n']++; }
    }
    foreach ($stats as $id => &$s) {
        $s['points'] = $s['v'] * $pts['win'] + $s['n'] * $pts['draw'] + $s['d'] * $pts['loss'];
    }
    unset($s);

    // --- Classement par cascade de critères ---
    $blocs = classerGroupe($ids, 0, $crits, $stats, $matchs);

    // --- Attribution des rangs (classement « compétition » : 1,2,2,4) ---
    $classement = [];
    $rang = 1;
    foreach ($blocs as $bloc) {
        $exAequo = count($bloc) > 1;
        foreach ($bloc as $id) {
            $s = $stats[$id];
            $classement[] = [
                'equipe_id'      => $id,
                'rang'           => $rang,
                'ex_aequo'       => $exAequo,
                'victoires'      => $s['v'],
                'defaites'       => $s['d'],
                'nuls'           => $s['n'],
                'points'         => $s['points'],
                'gobelets_pour'  => $s['gp'],
                'gobelets_contre' => $s['gc'],
                'diff'           => $s['gp'] - $s['gc'],
            ];
        }
        $rang += count($bloc);
    }

    // --- Persistance ---
    $upd = $db->prepare(
        'UPDATE poule_equipes
         SET victoires = ?, defaites = ?, nuls = ?, points = ?,
             gobelets_pour = ?, gobelets_contre = ?, rang = ?, ex_aequo = ?
         WHERE poule_id = ? AND equipe_id = ?'
    );
    foreach ($classement as $c) {
        $upd->execute([
            $c['victoires'], $c['defaites'], $c['nuls'], $c['points'],
            $c['gobelets_pour'], $c['gobelets_contre'], $c['rang'],
            $c['ex_aequo'] ? 1 : 0, $pouleId, $c['equipe_id'],
        ]);
    }

    return $classement;
}

/**
 * Classe récursivement un ensemble d'équipes selon la cascade de critères.
 * Renvoie une liste de « blocs » ordonnés ; un bloc de taille > 1 = ex æquo
 * irréductible (tous les critères épuisés).
 */
function classerGroupe(array $ids, int $ci, array $crits, array $stats, array $matchs): array
{
    if (count($ids) <= 1)   return [$ids];
    if ($ci >= count($crits)) return [$ids];   // critères épuisés => ex æquo

    $crit = $crits[$ci];

    // Valeur du critère pour chaque équipe (head_to_head dépend du sous-groupe).
    $groupes = [];
    foreach ($ids as $id) {
        $v = valeurCritere($crit, $id, $ids, $stats, $matchs);
        $groupes[(string) $v][] = $id;
    }

    // Tri des valeurs distinctes, décroissant.
    $valeurs = array_keys($groupes);
    rsort($valeurs, SORT_NUMERIC);

    $result = [];
    foreach ($valeurs as $v) {
        $sous = $groupes[(string) $v];
        if (count($sous) === 1) {
            $result[] = $sous;
        } else {
            // Encore à égalité : critère suivant sur ce sous-groupe.
            foreach (classerGroupe($sous, $ci + 1, $crits, $stats, $matchs) as $blk) {
                $result[] = $blk;
            }
        }
    }
    return $result;
}

/**
 * Valeur d'un critère de départage pour une équipe.
 * Pour 'head_to_head', seuls les matchs CONTRE les autres membres du
 * sous-groupe à égalité comptent (mini-championnat).
 */
function valeurCritere(string $crit, int $id, array $sousGroupe, array $stats, array $matchs)
{
    $s = $stats[$id];
    switch ($crit) {
        case 'points':    return $s['points'];
        case 'victoires': return $s['v'];
        case 'cup_diff':  return $s['gp'] - $s['gc'];
        case 'cups_for':  return $s['gp'];

        case 'head_to_head':
            $scoring = config()['scoring']['points'];
            $dans = array_flip($sousGroupe);
            $h = 0;
            foreach ($matchs as $m) {
                $a = (int) $m['equipe_a_id'];
                $b = (int) $m['equipe_b_id'];
                // match interne au sous-groupe impliquant l'équipe
                if (!isset($dans[$a], $dans[$b])) continue;
                if ($a !== $id && $b !== $id) continue;
                $sa = (int) $m['score_a'];
                $sb = (int) $m['score_b'];
                $monScore = ($a === $id) ? $sa : $sb;
                $advScore = ($a === $id) ? $sb : $sa;
                if ($monScore > $advScore)      $h += $scoring['win'];
                elseif ($monScore < $advScore)  $h += $scoring['loss'];
                else                            $h += $scoring['draw'];
            }
            return $h;

        default:
            return 0;
    }
}

/**
 * Renvoie le classement d'une poule pour AFFICHAGE, ordonné par rang effectif
 * (rang_force prioritaire). Inclut les noms d'équipe.
 */
function lireClassementPoule(PDO $db, int $pouleId): array
{
    $st = $db->prepare(
        "SELECT pe.equipe_id, e.nom_equipe,
                pe.victoires, pe.defaites, pe.nuls, pe.points,
                pe.gobelets_pour, pe.gobelets_contre,
                (pe.gobelets_pour - pe.gobelets_contre) AS diff,
                pe.rang, pe.rang_force, pe.ex_aequo,
                COALESCE(pe.rang_force, pe.rang) AS rang_effectif
         FROM poule_equipes pe
         JOIN equipes e ON e.id = pe.equipe_id
         WHERE pe.poule_id = ?
         ORDER BY rang_effectif ASC, pe.points DESC, diff DESC"
    );
    $st->execute([$pouleId]);
    return $st->fetchAll();
}

/**
 * Forçage manuel du rang d'une équipe dans une poule (départage staff ex æquo).
 */
function forcerRang(PDO $db, int $pouleId, int $equipeId, ?int $rang): void
{
    $st = $db->prepare(
        'UPDATE poule_equipes SET rang_force = ? WHERE poule_id = ? AND equipe_id = ?'
    );
    $st->execute([$rang, $pouleId, $equipeId]);
}

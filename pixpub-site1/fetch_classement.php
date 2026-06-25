<?php
/* ============================================================
   fetch_classement.php  —  worker CRON  (pixpub.obynox.fr)
   Récupère les données Tournify (Firestore), calcule le
   classement, et écrit classement.json À CÔTÉ de ce fichier.

   >>> IMPORTANT : place ce fichier DANS LE MÊME DOSSIER que
       index.html (la racine du sous-domaine pixpub.obynox.fr),
       car la page lit "./classement.json".

   Pour récupérer la commande CRON exacte : ouvre simplement
   https://pixpub.obynox.fr/fetch_classement.php dans ton navigateur,
   elle s'affiche en bas de page (avec le bon chemin).
   ============================================================ */

/* ---------------- Garde d'accès ----------------
   Ce script écrit un fichier et fait des appels réseau sortants :
   il ne doit PAS être déclenchable librement par n'importe quel visiteur.
   - En CLI (CRON) : toujours autorisé.
   - En HTTP : autorisé seulement si ?key=<RUN_TOKEN> correspond.
   Change RUN_TOKEN ci-dessous par une valeur secrète à toi. */
const RUN_TOKEN = 'nRdm9yHmQZMXx3IOSy--mPugYWx9yqsI';

$IS_CLI = (PHP_SAPI === 'cli');
if (!$IS_CLI) {
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    $given = $_GET['key'] ?? '';
    if (!is_string($given) || !hash_equals(RUN_TOKEN, $given)) {
        http_response_code(403);
        echo "Acces refuse.\n";
        exit;
    }
}

// ---------------- CONFIG ----------------
const LIVE_LINK    = "nancy1";        // slug tournifyapp.com/live/<slug>
const DIVISION     = "";              // "" = toutes ; sinon ex. "Ligue"
const TOP_N        = 6;               // taille du classement général
const OVERALL_SORT = "points";        // "points" (brut) ou "ppg" (points/match)
const DEFAULT_WIN_PTS = 2;
// ----------------------------------------

const OUT_FILE = __DIR__ . "/classement.json";   // <-- même dossier que ce script
const PROJECT  = "tournamentsoftware-a1b3d";
const KEY      = "AIzaSyDpqIP2yOZBWjAcknp1szptkyh0fk6zGQI"; // clé web publique
const BASE     = "https://firestore.googleapis.com/v1/projects/" . PROJECT . "/databases/(default)/documents";

function http_get($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>30,
        CURLOPT_HTTPHEADER=>["Accept: application/json"]]);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($r === false) throw new Exception("cURL: " . curl_error($ch));
    curl_close($ch);
    if ($code !== 200) throw new Exception("GET HTTP $code");
    return json_decode($r, true);
}
function http_post($url, $body) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>30,
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>json_encode($body),
        CURLOPT_HTTPHEADER=>["Content-Type: application/json"]]);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($r === false) throw new Exception("cURL: " . curl_error($ch));
    curl_close($ch);
    if ($code !== 200) throw new Exception("POST HTTP $code");
    return json_decode($r, true);
}

function dv($v) {
    if ($v === null) return null;
    $t = array_key_first($v);
    switch ($t) {
        case "nullValue": return null;
        case "integerValue": return intval($v[$t]);
        case "doubleValue": return floatval($v[$t]);
        case "booleanValue": return $v[$t];
        case "stringValue":
        case "timestampValue": return $v[$t];
        case "arrayValue": return array_map("dv", $v[$t]["values"] ?? []);
        case "mapValue": return decode_fields($v[$t]["fields"] ?? []);
        default: return $v[$t];
    }
}
function decode_fields($f) { $o = []; foreach ($f as $k=>$v) $o[$k] = dv($v); return $o; }

function read_collection($docPath, $sub) {
    $docs = []; $token = "";
    do {
        $url = BASE . "/$docPath/$sub?key=" . KEY . "&pageSize=300" . ($token ? "&pageToken=$token" : "");
        $j = http_get($url);
        foreach (($j["documents"] ?? []) as $d) {
            $o = decode_fields($d["fields"] ?? []);
            $o["_id"] = basename($d["name"]);
            $docs[] = $o;
        }
        $token = $j["nextPageToken"] ?? "";
    } while ($token);
    return $docs;
}

function find_tournament($slug) {
    $body = ["structuredQuery" => [
        "from" => [["collectionId" => "tournaments"]],
        "where" => ["fieldFilter" => [
            "field" => ["fieldPath" => "liveLink"], "op" => "EQUAL",
            "value" => ["stringValue" => strtolower($slug)]]],
        "limit" => 1]];
    $j = http_post(BASE . ":runQuery?key=" . KEY, $body);
    foreach ($j as $x) if (isset($x["document"])) {
        return ["id" => basename($x["document"]["name"]),
                "data" => decode_fields($x["document"]["fields"] ?? [])];
    }
    throw new Exception("Aucun tournoi pour liveLink \"$slug\".");
}

function compute_poule($pteams, $matches, $winPts) {
    $W = $winPts ?: DEFAULT_WIN_PTS; $D = 1; $L = 0; $row = [];
    foreach ($pteams as $t)
        $row[$t["numInPoule0"]] = ["name"=>$t["name"], "logo"=>$t["logo"]??null,
            "P"=>0,"W"=>0,"N"=>0,"L"=>0,"GF"=>0,"GA"=>0,"PTS"=>0];
    foreach ($matches as $m) {
        if (!isset($m["score1"], $m["score2"]) || $m["score1"]===null || $m["score2"]===null) continue;
        $i1 = $m["team1"] ?? null; $i2 = $m["team2"] ?? null;
        if (!isset($row[$i1], $row[$i2])) continue;
        $s1 = (int)$m["score1"]; $s2 = (int)$m["score2"];
        $row[$i1]["P"]++; $row[$i2]["P"]++;
        $row[$i1]["GF"]+=$s1; $row[$i1]["GA"]+=$s2; $row[$i2]["GF"]+=$s2; $row[$i2]["GA"]+=$s1;
        if ($s1>$s2)      { $row[$i1]["W"]++; $row[$i2]["L"]++; $row[$i1]["PTS"]+=$W; $row[$i2]["PTS"]+=$L; }
        elseif ($s1<$s2)  { $row[$i2]["W"]++; $row[$i1]["L"]++; $row[$i2]["PTS"]+=$W; $row[$i1]["PTS"]+=$L; }
        else              { $row[$i1]["N"]++; $row[$i2]["N"]++; $row[$i1]["PTS"]+=$D; $row[$i2]["PTS"]+=$D; }
    }
    $rows = array_values($row);
    usort($rows, fn($a,$b) => ($b["PTS"]-$a["PTS"])
        ?: (($b["GF"]-$b["GA"])-($a["GF"]-$a["GA"]))
        ?: ($b["GF"]-$a["GF"]) ?: strcmp($a["name"],$b["name"]));
    return $rows;
}

try {
    $t = find_tournament(LIVE_LINK);
    $path = "tournaments/" . $t["id"];
    $teams     = read_collection($path, "teams");
    $matches   = read_collection($path, "matches");
    $divisions = read_collection($path, "divisions");
    $winPts = (int)($t["data"]["pointsWin"] ?? DEFAULT_WIN_PTS);

    $divs = $divisions;
    if (DIVISION !== "") {
        $divs = array_values(array_filter($divisions,
            fn($d) => strtolower($d["name"] ?? "") === strtolower(DIVISION)));
        if (!$divs) throw new Exception("Division \"" . DIVISION . "\" introuvable.");
    }

    $outDivisions = []; $all = [];
    foreach ($divs as $div) {
        $dteams = array_values(array_filter($teams,
            fn($tm) => (string)($tm["division"] ?? "") === (string)($div["id"] ?? "")));
        $poules = [];
        foreach ($dteams as $tm) $poules[$tm["poule0"]][] = $tm;
        $pouleIds = array_keys($poules); $outPoules = [];
        foreach ($pouleIds as $idx => $pid) {
            $name = count($pouleIds) > 1 ? "Poule " . chr(65 + $idx) : ($div["name"] ?? "");
            $pmatches = array_values(array_filter($matches, fn($m) => ($m["poule"] ?? null) === $pid));
            $rows = compute_poule($poules[$pid], $pmatches, $winPts);
            foreach ($rows as $r) {
                $r["poule"] = $name;
                $r["PPG"]   = $r["P"] > 0 ? round($r["PTS"] / $r["P"], 2) : 0.0;
                $all[] = $r;
            }
            $outPoules[] = ["name"=>$name, "rows"=>$rows];
        }
        $outDivisions[] = ["name"=>$div["name"] ?? "", "poules"=>$outPoules];
    }

    usort($all, function($a, $b) {
        if (OVERALL_SORT === "ppg") {
            $ad = $a["P"] > 0 ? ($a["GF"]-$a["GA"]) / $a["P"] : 0;
            $bd = $b["P"] > 0 ? ($b["GF"]-$b["GA"]) / $b["P"] : 0;
            return ($b["PPG"] <=> $a["PPG"]) ?: ($bd <=> $ad)
                ?: ($b["PTS"] <=> $a["PTS"]) ?: strcmp($a["name"], $b["name"]);
        }
        return ($b["PTS"] - $a["PTS"])
            ?: (($b["GF"]-$b["GA"]) - ($a["GF"]-$a["GA"]))
            ?: ($b["GF"] - $a["GF"]) ?: strcmp($a["name"], $b["name"]);
    });

    $out = [
        "tournament" => $t["data"]["name"] ?? "",
        "place"      => $t["data"]["place"] ?? "",
        "winPts"     => $winPts,
        "updated"    => date("c"),
        "topN"       => TOP_N,
        "overall"    => $all,
        "divisions"  => $outDivisions,
    ];

    // Écriture atomique (le visiteur ne lit jamais un fichier à moitié écrit).
    $tmp = OUT_FILE . ".tmp";
    if (file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) === false)
        throw new Exception("Écriture impossible dans " . __DIR__ . " (vérifie les droits du dossier).");
    rename($tmp, OUT_FILE);

    echo "OK " . date("c") . " — " . count($outDivisions) . " division(s), "
        . count($all) . " équipes — fichier : classement.json\n";
} catch (Exception $e) {
    // En cas d'échec on NE touche PAS au cache : le site garde le dernier bon classement.
    http_response_code(500);
    echo "ERREUR : " . $e->getMessage() . "\n";
}

// ---- Aide : chemin du script + commande CRON prête à coller ----
// Affiché UNIQUEMENT en CLI : on n'expose jamais les chemins serveur en HTTP.
if ($IS_CLI) {
    $bin = PHP_BINARY;
    echo "\n----------------------------------------\n";
    echo "Dossier de ce script : " . __DIR__ . "\n";
    echo "Commande CRON (toutes les 5 min) :\n";
    echo "*/5 * * * * $bin " . __FILE__ . "\n";
    echo "(si Hostinger refuse ce chemin de php, essaie simplement 'php " . __FILE__ . "')\n";
}

<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Alleen via CLI.\n");
require dirname(__DIR__) . '/app/bootstrap.php';
$pdo->beginTransaction();
try {
    $pdo->exec('DELETE FROM participant_scores');
    $predictions = $pdo->query('SELECT id,user_id,race_id FROM predictions')->fetchAll();
    $getActual = $pdo->prepare("SELECT driver_id,finish_position FROM result_entries WHERE race_id=? AND session_type=? AND finish_status='classified' AND finish_position BETWEEN 1 AND 3 ORDER BY finish_position");
    $getChoices = $pdo->prepare('SELECT driver_id,position FROM prediction_driver_choices WHERE prediction_id=? AND session_type=?');
    $getActualTeams = $pdo->prepare('SELECT team_id,position FROM team_results WHERE race_id=? AND session_type=? AND position BETWEEN 1 AND 3');
    $getTeamChoices = $pdo->prepare('SELECT team_id,position FROM prediction_team_choices WHERE prediction_id=? AND session_type=?');
    $insert = $pdo->prepare('INSERT INTO participant_scores (user_id,race_id,session_type,points) VALUES (?,?,?,?)');
    foreach ($predictions as $p) {
        foreach (['sprint_qualifying','sprint_race','qualifying','race'] as $session) {
            $getActual->execute([$p['race_id'],$session]); $actual=$getActual->fetchAll();
            if (count($actual)!==3) continue;
            $actualPos=[]; foreach($actual as $a) $actualPos[(int)$a['driver_id']] = (int)$a['finish_position'];
            $getChoices->execute([$p['id'],$session]); $points=0;
            foreach ($getChoices as $c) { $driver=(int)$c['driver_id']; if(isset($actualPos[$driver])) { $points++; if($actualPos[$driver]===(int)$c['position']) $points++; } }
            $insert->execute([$p['user_id'],$p['race_id'],$session,$points]);
        }
        foreach (['sprint_race','race'] as $session) {
            $getActualTeams->execute([$p['race_id'],$session]); $actual=$getActualTeams->fetchAll();
            if (count($actual)!==3) continue;
            $actualPos=[]; foreach($actual as $a) $actualPos[(int)$a['team_id']] = (int)$a['position'];
            $getTeamChoices->execute([$p['id'],$session]); $points=0;
            foreach ($getTeamChoices as $c) { $team=(int)$c['team_id']; if(isset($actualPos[$team]) && $actualPos[$team]===(int)$c['position']) $points++; }
            $insert->execute([$p['user_id'],$p['race_id'],$session.'_teams',$points]);
        }
    }
    $pdo->commit(); echo "Punten opnieuw berekend.\n";
} catch (Throwable $e) { $pdo->rollBack(); fwrite(STDERR,$e->getMessage()."\n"); exit(1); }

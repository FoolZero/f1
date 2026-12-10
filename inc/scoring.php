<?php
declare(strict_types=1);
function recalculateRaceSession(PDO $pdo,int $raceId,string $session): void {
    $actual=$pdo->prepare("SELECT driver_id,position FROM driver_results WHERE race_id=? AND session_type=? AND status='classified' AND position BETWEEN 1 AND 3 ORDER BY position");
    $actual->execute([$raceId,$session]); $a=$actual->fetchAll(); if(count($a)!==3){$pdo->prepare('DELETE FROM scores WHERE race_id=? AND session_type=?')->execute([$raceId,$session]);return;}
    $byPos=[];$top=[];foreach($a as $r){$byPos[(int)$r['position']]=(int)$r['driver_id'];$top[]=(int)$r['driver_id'];}
    $teamByPos=[]; if(in_array($session,['race','sprint_race'],true)){$ts=$pdo->prepare('SELECT team_id,position FROM team_results WHERE race_id=? AND session_type=? AND position BETWEEN 1 AND 3 ORDER BY position');$ts->execute([$raceId,$session]);$tr=$ts->fetchAll();if(count($tr)===3)foreach($tr as $r)$teamByPos[(int)$r['position']]=(int)$r['team_id'];}
    $users=$pdo->query("SELECT id FROM users WHERE is_active=1")->fetchAll(PDO::FETCH_COLUMN); $up=$pdo->prepare('INSERT INTO scores(user_id,race_id,session_type,driver_points,team_points,total_points) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE driver_points=VALUES(driver_points),team_points=VALUES(team_points),total_points=VALUES(total_points),calculated_at=CURRENT_TIMESTAMP');
    $pd=$pdo->prepare('SELECT c.position,c.driver_id FROM prediction_driver_choices c JOIN predictions p ON p.id=c.prediction_id WHERE p.user_id=? AND p.race_id=? AND c.session_type=?');
    $pt=$pdo->prepare('SELECT c.position,c.team_id FROM prediction_team_choices c JOIN predictions p ON p.id=c.prediction_id WHERE p.user_id=? AND p.race_id=? AND c.session_type=?');
    foreach($users as $uid){$dp=0;$tp=0;$pd->execute([$uid,$raceId,$session]);foreach($pd as $p){$d=(int)$p['driver_id'];$pos=(int)$p['position'];if(in_array($d,$top,true))$dp++;if(($byPos[$pos]??0)===$d)$dp++;}if($teamByPos){$pt->execute([$uid,$raceId,$session]);foreach($pt as $p)if(($teamByPos[(int)$p['position']]??0)===(int)$p['team_id'])$tp++;}$up->execute([$uid,$raceId,$session,$dp,$tp,$dp+$tp]);}
}
function recalculateAll(PDO $pdo): void { foreach($pdo->query('SELECT id FROM races') as $r) foreach(['sprint_qualifying','sprint_race','qualifying','race'] as $s) recalculateRaceSession($pdo,(int)$r['id'],$s); }

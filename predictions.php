<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login();
$races = $pdo->query('SELECT * FROM races WHERE season=2027 ORDER BY round_number')->fetchAll();
$raceId = (int)($_GET['race'] ?? $_POST['race_id'] ?? ($races[0]['id'] ?? 0));
$race = null;
foreach ($races as $r) if ((int)$r['id'] === $raceId) $race = $r;
if (!$race && $races) { $race = $races[0]; $raceId = (int)$race['id']; }
$locked = $race ? strtotime((string)$race['prediction_deadline']) <= time() : true;
$sessions = $race && $race['has_sprint'] ? ['sprint_qualifying','sprint_race','qualifying','race'] : ['qualifying','race'];
$teamSessions = $race && $race['has_sprint'] ? ['sprint_race','race'] : ['race'];
$labels = ['sprint_qualifying'=>'Sprintkwalificatie','sprint_race'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'];

if (is_post() && !$locked && $race) {
    verify_csrf();
    $choices = $_POST['drivers'] ?? [];
    $teamChoices = $_POST['teams'] ?? [];
    foreach ($sessions as $s) {
        $ids = array_values(array_filter(array_map('intval', $choices[$s] ?? [])));
        if (count($ids) !== 3 || count(array_unique($ids)) !== 3) { flash('danger','Kies per onderdeel drie verschillende coureurs.'); redirect('predictions.php?race='.$raceId); }
    }
    foreach ($teamSessions as $s) {
        $ids = array_values(array_filter(array_map('intval', $teamChoices[$s] ?? [])));
        if (count($ids) !== 3 || count(array_unique($ids)) !== 3) { flash('danger','Kies per teamonderdeel drie verschillende teams.'); redirect('predictions.php?race='.$raceId); }
    }
    $pdo->beginTransaction();
    try {
        $p = $pdo->prepare('INSERT INTO predictions (user_id,race_id,updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),updated_at=NOW()');
        $p->execute([$user['id'],$raceId]);
        $predictionId = (int)$pdo->lastInsertId();
        $pdo->prepare('DELETE FROM prediction_driver_choices WHERE prediction_id=?')->execute([$predictionId]);
        $pdo->prepare('DELETE FROM prediction_team_choices WHERE prediction_id=?')->execute([$predictionId]);
        $ins = $pdo->prepare('INSERT INTO prediction_driver_choices (prediction_id,session_type,position,driver_id) VALUES (?,?,?,?)');
        foreach ($sessions as $s) foreach ($choices[$s] as $i=>$driverId) $ins->execute([$predictionId,$s,$i+1,(int)$driverId]);
        $insTeam = $pdo->prepare('INSERT INTO prediction_team_choices (prediction_id,session_type,position,team_id) VALUES (?,?,?,?)');
        foreach ($teamSessions as $s) foreach ($teamChoices[$s] as $i=>$teamId) $insTeam->execute([$predictionId,$s,$i+1,(int)$teamId]);
        $pdo->commit(); audit('prediction_saved','race',$raceId); flash('success','Voorspelling opgeslagen.');
    } catch (Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); flash('danger','Voorspelling opslaan is mislukt.'); }
    redirect('predictions.php?race='.$raceId);
}

$drivers = $pdo->query('SELECT id,driver_number,first_name,last_name FROM drivers WHERE is_active=1 ORDER BY last_name,first_name')->fetchAll();
$teams = $pdo->query('SELECT id,name FROM teams WHERE is_active=1 ORDER BY name')->fetchAll();
$mine=[]; $myTeams=[]; $pId=0;
if ($raceId) {
    $q=$pdo->prepare('SELECT id FROM predictions WHERE user_id=? AND race_id=?'); $q->execute([$user['id'],$raceId]); $pId=(int)$q->fetchColumn();
    if ($pId) {
        $q=$pdo->prepare('SELECT session_type,position,driver_id FROM prediction_driver_choices WHERE prediction_id=?'); $q->execute([$pId]); foreach($q as $c)$mine[$c['session_type']][$c['position']]=$c['driver_id'];
        $q=$pdo->prepare('SELECT session_type,position,team_id FROM prediction_team_choices WHERE prediction_id=?'); $q->execute([$pId]); foreach($q as $c)$myTeams[$c['session_type']][$c['position']]=$c['team_id'];
    }
}
$others=[];
if($raceId){$q=$pdo->prepare('SELECT p.id,p.updated_at,u.username FROM predictions p JOIN users u ON u.id=p.user_id WHERE p.race_id=? AND u.is_enabled=1 ORDER BY u.username');$q->execute([$raceId]);$others=$q->fetchAll();}
render_header('Voorspellingen','predictions');
?>
<form method="get" class="toolbar"><select name="race" onchange="this.form.submit()"><?php foreach($races as $r):?><option value="<?=$r['id']?>" <?=$raceId===$r['id']?'selected':''?>>R<?=h((string)$r['round_number'])?> · <?=h($r['name'])?></option><?php endforeach;?></select></form>
<?php if(!$race):?><div class="empty">Er zijn nog geen races geladen.</div><?php else:?><div class="two-col"><section class="panel"><div class="section-head"><h2>Mijn voorspelling</h2><span class="badge <?=$locked?'admin':'active'?>"><?=$locked?'Gesloten':'Open tot '.h((new DateTime($race['prediction_deadline']))->format('d-m-Y H:i'))?></span></div><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="race_id" value="<?=$raceId?>">
<?php foreach($sessions as $s):?><fieldset data-unique-group <?=$locked?'disabled':''?>><legend><?=h($labels[$s])?> · coureurs</legend><?php for($pos=1;$pos<=3;$pos++):?><label>Positie <?=$pos?><select name="drivers[<?=h($s)?>][]" required><option value="">Kies coureur</option><?php foreach($drivers as $d):?><option value="<?=$d['id']?>" <?=($mine[$s][$pos]??0)==$d['id']?'selected':''?>>#<?=h((string)$d['driver_number'])?> <?=h($d['first_name'].' '.$d['last_name'])?></option><?php endforeach;?></select></label><?php endfor;?></fieldset><?php endforeach;?>
<?php foreach($teamSessions as $s):?><fieldset data-unique-group <?=$locked?'disabled':''?>><legend><?=h($labels[$s])?> · teams met meeste punten</legend><?php for($pos=1;$pos<=3;$pos++):?><label>Positie <?=$pos?><select name="teams[<?=h($s)?>][]" required><option value="">Kies team</option><?php foreach($teams as $t):?><option value="<?=$t['id']?>" <?=($myTeams[$s][$pos]??0)==$t['id']?'selected':''?>><?=h($t['name'])?></option><?php endforeach;?></select></label><?php endfor;?></fieldset><?php endforeach;?>
<?php if(!$locked):?><button class="btn" type="submit">Voorspelling opslaan</button><?php endif;?></form></section><section class="panel"><h2>Voorspellingen deelnemers</h2><?php if(!$others):?><p class="muted">Nog geen voorspellingen.</p><?php else:?><div class="table-wrap"><table><thead><tr><th>Deelnemer</th><th>Gewijzigd</th><th>Bekijk</th></tr></thead><tbody><?php foreach($others as $o):?><tr><td><?=h($o['username'])?></td><td><?=h((new DateTime($o['updated_at']))->format('d-m H:i'))?></td><td><a class="text-link" href="view-prediction.php?id=<?=$o['id']?>">Open</a></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section></div><?php endif;?>
<?php render_footer(); ?>

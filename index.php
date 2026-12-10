<?php
require __DIR__.'/bootstrap.php';
$pageTitle='Racekalender'; $races=$pdo->query('SELECT * FROM races WHERE season=2027 ORDER BY round')->fetchAll(); $user=currentUser();
require __DIR__.'/inc/header.php'; ?>
<section class="hero"><div><span class="eyebrow">SEIZOEN 2027</span><h1>24 races. Tien Sprints.<br>Jouw voorspelling.</h1><p>Voorspel de top drie, verdien punten en strijd met andere deelnemers.</p></div><div class="stat"><strong>24</strong> Grands Prix<br><strong>10</strong> Sprintweekenden</div></section>
<div class="toolbar"><input id="raceSearch" placeholder="Zoek race, land of circuit"><label><input type="checkbox" id="sprintOnly"> Alleen Sprint</label></div>
<div class="race-grid" id="raceGrid"><?php foreach($races as $r): $locked=new DateTimeImmutable('now')>=new DateTimeImmutable($r['prediction_deadline']); ?>
<article class="race-card" data-search="<?=e(strtolower($r['name'].' '.$r['country'].' '.$r['circuit']))?>" data-sprint="<?=$r['has_sprint']?>"><div class="round">RONDE <?=e((string)$r['round'])?> <?php if($r['has_sprint']):?><span>SPRINT</span><?php endif;?></div><h2><?=e($r['name'])?></h2><p><?=e($r['circuit'])?> · <?=e($r['country'])?></p><div class="date"><?=e(date('d M',strtotime($r['weekend_start'])))?> — <?=e(date('d M Y',strtotime($r['weekend_end'])))?></div><div class="times">Race <?=e(date('H:i',strtotime($r['race_time_local'])))?> lokaal</div>
<?php if($user):?><a class="button <?=$locked?'secondary':''?>" href="predictions.php?race=<?=$r['id']?>"><?=$locked?'Bekijk voorspelling':'Voorspel nu'?></a><?php else:?><a class="button" href="login.php">Log in om te voorspellen</a><?php endif;?></article><?php endforeach;?></div>
<?php require __DIR__.'/inc/footer.php'; ?>

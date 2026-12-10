<?php
declare(strict_types=1);
function apiJson(string $url): array { $ctx=stream_context_create(['http'=>['timeout'=>25,'header'=>"User-Agent: F1-2027-Pool/6.0\r\nAccept: application/json\r\n"]]); for($attempt=1;$attempt<=3;$attempt++){ $raw=@file_get_contents($url,false,$ctx); if($raw!==false){$d=json_decode($raw,true);if(is_array($d))return $d;} if($attempt<3)sleep($attempt); } throw new RuntimeException('Externe historische gegevens zijn tijdelijk niet bereikbaar of gaven een ongeldig antwoord.'); }
function loadHistorySeason(PDO $pdo,int $season,bool $force=false): void {
    if($season<1950||$season>2026) throw new InvalidArgumentException('Seizoen buiten bereik.');
    if(!$force){$s=$pdo->prepare('SELECT 1 FROM historical_seasons WHERE season=? AND imported_at IS NOT NULL');$s->execute([$season]);if($s->fetchColumn())return;}
    $base='https://api.jolpi.ca/ergast/f1/'.$season.'/';
    $dd=apiJson($base.'driverstandings.json?limit=100'); $cd=apiJson($base.'constructorstandings.json?limit=100');
    $drivers=$dd['MRData']['StandingsTable']['StandingsLists'][0]['DriverStandings']??[]; $constructors=$cd['MRData']['StandingsTable']['StandingsLists'][0]['ConstructorStandings']??[];
    if(!$drivers) throw new RuntimeException('Geen coureursstand gevonden voor '.$season.'.');
    $pdo->beginTransaction(); try{
      $pdo->prepare('DELETE FROM historical_driver_standings WHERE season=?')->execute([$season]);$pdo->prepare('DELETE FROM historical_constructor_standings WHERE season=?')->execute([$season]);
      $pdo->prepare('INSERT INTO historical_seasons(season,source_url,imported_at) VALUES(?,?,CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE source_url=VALUES(source_url),imported_at=CURRENT_TIMESTAMP')->execute([$season,$base]);
      $di=$pdo->prepare('INSERT INTO historical_driver_standings(season,position,driver_key,driver_name,driver_number,nationality,constructor_name,points,wins) VALUES(?,?,?,?,?,?,?,?,?)');
      foreach($drivers as $x){$d=$x['Driver'];$names=[];foreach($x['Constructors']??[] as $c)$names[]=$c['name'];$di->execute([$season,(int)$x['position'],$d['driverId'],trim(($d['givenName']??'').' '.($d['familyName']??'')),$d['permanentNumber']??null,$d['nationality']??null,implode(' / ',$names),(float)$x['points'],(int)$x['wins']]);}
      $ci=$pdo->prepare('INSERT INTO historical_constructor_standings(season,position,constructor_key,constructor_name,nationality,points,wins) VALUES(?,?,?,?,?,?,?)');foreach($constructors as $x){$c=$x['Constructor'];$ci->execute([$season,(int)$x['position'],$c['constructorId'],$c['name'],$c['nationality']??null,(float)$x['points'],(int)$x['wins']]);}
      $pdo->prepare("INSERT INTO external_syncs(source_key,status,records_count,message) VALUES(?, 'success', ?, ?) ON DUPLICATE KEY UPDATE synced_at=CURRENT_TIMESTAMP,status='success',records_count=VALUES(records_count),message=VALUES(message)")->execute(['history-'.$season,count($drivers)+count($constructors),'Jolpica import']);
      $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
}

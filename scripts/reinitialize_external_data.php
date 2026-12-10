<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit("Alleen via CLI.\n");}
require dirname(__DIR__).'/bootstrap.php';require dirname(__DIR__).'/inc/external_data.php';require dirname(__DIR__).'/inc/history_client.php';
$args=array_slice($argv,1);$all=in_array('--all',$args,true)||!$args;$current=$all||in_array('--current',$args,true);$history=$all||in_array('--history',$args,true);$season=null;foreach($args as $a)if(str_starts_with($a,'--season='))$season=(int)substr($a,9);
if($current){$c=reinitializeCurrentData($pdo);echo "2027 opnieuw geïnitialiseerd: {$c['races']} races, {$c['teams']} teams, {$c['drivers']} coureurs.\n";}
if($season){loadHistorySeason($pdo,$season,true);echo "Historie $season opnieuw geladen.\n";}
elseif($history){clearHistory($pdo);$ok=0;$fail=0;for($y=1950;$y<=2026;$y++){try{loadHistorySeason($pdo,$y,true);$ok++;echo "[$y] OK\n";usleep(250000);}catch(Throwable $e){$fail++;fwrite(STDERR,"[$y] {$e->getMessage()}\n");}}echo "Historie klaar: $ok seizoenen, $fail fouten.\n";if($fail)exit(2);}

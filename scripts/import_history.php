<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit("Alleen via CLI.\n");}
require dirname(__DIR__).'/bootstrap.php';require dirname(__DIR__).'/inc/history_client.php';$from=max(1950,(int)($argv[1]??1950));$to=min(2026,(int)($argv[2]??2026));for($y=$from;$y<=$to;$y++){try{loadHistorySeason($pdo,$y,true);echo "[$y] OK\n";}catch(Throwable $e){fwrite(STDERR,"[$y] {$e->getMessage()}\n");}}

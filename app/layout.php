<?php
declare(strict_types=1);

function render_header(string $title, string $active = ''): void {
    global $config;
    $user = current_user();
    $flashes = pull_flashes();
    ?><!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($title)?> · <?=h($config['app_name'])?></title><link rel="stylesheet" href="<?=h(app_url('assets/app.css'))?>"></head><body>
    <header class="site-header"><div class="topbar"><a class="brand" href="<?=h(app_url('index.php'))?>"><span class="brand-mark">F1</span><span>POOL <b>2027</b></span></a><button class="menu-toggle" type="button" aria-label="Menu openen">☰</button><nav class="main-nav">
    <a class="<?=$active==='calendar'?'active':''?>" href="<?=h(app_url('index.php'))?>">Kalender</a>
    <?php if($user): ?><a class="<?=$active==='predictions'?'active':''?>" href="<?=h(app_url('predictions.php'))?>">Voorspellingen</a><a class="<?=$active==='leaderboard'?'active':''?>" href="<?=h(app_url('leaderboard.php'))?>">Ranglijst</a><a class="<?=$active==='history'?'active':''?>" href="<?=h(app_url('history.php'))?>">Historie</a><a class="<?=$active==='scoring'?'active':''?>" href="<?=h(app_url('scoring.php'))?>">Puntentelling</a><?php if($user['role']==='admin'): ?><a class="<?=$active==='admin'?'active':''?>" href="<?=h(app_url('admin.php'))?>">Beheer</a><?php endif; ?><?php endif; ?>
    </nav><div class="account-nav"><?php if($user): ?><a href="<?=h(app_url('profile.php'))?>" class="user-chip"><?=h($user['username'])?><small><?=h($user['role']==='admin'?'administrator':'gebruiker')?></small></a><a class="btn ghost small" href="<?=h(app_url('logout.php'))?>">Uitloggen</a><?php else: ?><a class="btn small" href="<?=h(app_url('login.php'))?>">Inloggen</a><?php endif; ?></div></div></header>
    <main class="page-shell"><div class="page-heading"><p class="eyebrow">BAAN8 FORMULE 1 POOL</p><h1><?=h($title)?></h1></div>
    <?php foreach($flashes as $f): ?><div class="alert <?=h($f['type'])?>"><?=h($f['message'])?></div><?php endforeach; ?>
    <?php if($user && $user['force_password_change']): ?><div class="alert warning">Wijzig het standaardwachtwoord via je profiel.</div><?php endif; ?>
    <?php
}
function render_footer(): void { ?><footer class="site-footer"><span>F1 Pool 2027 · baan8.nl</span><span>Geen officiële Formule 1-website</span></footer></main><script src="<?=h(app_url('assets/app.js'))?>"></script></body></html><?php }

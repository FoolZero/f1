<?php $pageTitle=$pageTitle??'F1 2027'; $navUser=currentUser(); ?>
<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($pageTitle)?> · F1 2027</title><link rel="stylesheet" href="<?=e(url('assets/style.css'))?>"></head><body>
<header class="top"><a class="brand" href="<?=e(url('index.php'))?>"><span>F1</span> 2027 Pool</a><button class="menu" aria-label="Menu">☰</button><nav>
<a href="<?=e(url('index.php'))?>">Kalender</a><a href="<?=e(url('leaderboard.php'))?>">Ranglijst</a><a href="<?=e(url('history.php'))?>">Historie</a><a href="<?=e(url('rules.php'))?>">Punten</a>
<?php if($navUser): ?><a href="<?=e(url('participants.php'))?>">Deelnemers</a><a href="<?=e(url('profile.php'))?>">Profiel</a><?php if($navUser['role']==='admin'): ?><a href="<?=e(url('admin.php'))?>">Beheer</a><?php endif; ?><a href="<?=e(url('logout.php'))?>">Uitloggen</a><?php else: ?><a href="<?=e(url('login.php'))?>">Inloggen</a><a class="pill" href="<?=e(url('register.php'))?>">Registreren</a><?php endif; ?>
</nav></header><main class="container">
<?php foreach(takeFlashes() as $f): ?><div class="flash <?=e($f['type'])?>"><?=e($f['message'])?></div><?php endforeach; ?>
<?php if($navUser && $navUser['must_change_password']): ?><div class="flash warning">Wijzig direct het standaardwachtwoord via <a href="profile.php">Profiel</a>.</div><?php endif; ?>

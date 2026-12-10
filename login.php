<?php require __DIR__ . '/app/bootstrap.php';
if(current_user()) redirect('index.php');
$error='';
if(is_post()){
 verify_csrf(); $login=trim((string)($_POST['login']??'')); $password=(string)($_POST['password']??'');
 $stmt=$pdo->prepare('SELECT * FROM users WHERE username=? OR email=? LIMIT 1'); $stmt->execute([$login,normalize_email($login)]); $u=$stmt->fetch();
 if(!$u || !verify_and_upgrade_password($u,$password)){ usleep(250000); $error='Onjuiste gebruikersnaam/e-mail of wachtwoord.'; }
 elseif(!(bool)$u['is_enabled']) $error='Dit account is uitgeschakeld. Neem contact op met een administrator.';
 elseif(empty($u['password_hash'])) $error='Dit account is nog niet bevestigd. Gebruik de link uit de uitnodigingsmail.';
 else { login_user((int)$u['id']); $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$u['id']]); redirect('index.php'); }
}
render_header('Inloggen'); ?>
<div class="auth-card"><form method="post" class="stack"><?=csrf_field()?><?php if($error):?><div class="alert danger"><?=h($error)?></div><?php endif;?><label>Gebruikersnaam of e-mailadres<input name="login" autocomplete="username" required autofocus></label><label>Wachtwoord<input type="password" name="password" autocomplete="current-password" required></label><button class="btn" type="submit">Inloggen</button><a class="text-link" href="<?=h(app_url('forgot-password.php'))?>">Wachtwoord vergeten?</a></form><p class="auth-note">Nieuwe accounts worden door een administrator aangemaakt. Je ontvangt daarna een bevestigingsmail van <b>info@baan8.nl</b>.</p></div>
<?php render_footer(); ?>
<?php require __DIR__ . '/app/bootstrap.php';
$plain=(string)($_GET['token']??$_POST['token']??''); $token=find_account_token($plain); $done=false; $error='';
if(is_post() && $token){
 verify_csrf(); $password=(string)($_POST['password']??''); $confirm=(string)($_POST['password_confirm']??'');
 if(!password_is_valid($password)) $error='Gebruik minimaal 12 tekens, met een hoofdletter, kleine letter en cijfer.';
 elseif($password!==$confirm) $error='De wachtwoorden zijn niet gelijk.';
 else{
  $pdo->beginTransaction();
  try{
   $stmt=$pdo->prepare('UPDATE users SET password_hash=?, email_verified_at=COALESCE(email_verified_at,NOW()), activated_at=COALESCE(activated_at,NOW()), force_password_change=0, updated_at=NOW() WHERE id=? AND is_enabled=1');
   $stmt->execute([password_hash($password,PASSWORD_DEFAULT),$token['user_id']]);
   consume_account_token((int)$token['id']);
   $pdo->prepare("UPDATE account_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL AND id<>?")->execute([$token['user_id'],$token['id']]);
   $pdo->commit(); audit($token['token_type']==='invite'?'account_activated':'password_reset','user',(int)$token['user_id']); $done=true;
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error='Opslaan is mislukt. Probeer het opnieuw.';}
 }
}
render_header($token && $token['token_type']==='invite'?'Account bevestigen':'Nieuw wachtwoord'); ?>
<div class="auth-card"><?php if($done):?><div class="success-panel"><h2>Wachtwoord opgeslagen</h2><p>Je kunt nu inloggen met je nieuwe wachtwoord.</p><a class="btn" href="<?=h(app_url('login.php'))?>">Nu inloggen</a></div><?php elseif(!$token):?><div class="alert danger">Deze link is ongeldig, verlopen of al gebruikt.</div><a class="btn" href="<?=h(app_url('forgot-password.php'))?>">Nieuwe resetlink aanvragen</a><?php else:?><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="token" value="<?=h($plain)?>"><p>Account: <b><?=h($token['username'])?></b> (<?=h($token['email'])?>)</p><?php if($error):?><div class="alert danger"><?=h($error)?></div><?php endif;?><label>Nieuw wachtwoord<input type="password" name="password" minlength="12" autocomplete="new-password" required autofocus></label><label>Herhaal wachtwoord<input type="password" name="password_confirm" minlength="12" autocomplete="new-password" required></label><p class="hint">Minimaal 12 tekens, inclusief hoofdletter, kleine letter en cijfer.</p><button class="btn" type="submit">Wachtwoord opslaan</button></form><?php endif;?></div>
<?php render_footer(); ?>
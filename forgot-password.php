<?php require __DIR__ . '/app/bootstrap.php';
$submitted=false;
if(is_post()){
 verify_csrf(); $email=normalize_email((string)($_POST['email']??'')); $submitted=true;
 if(filter_var($email,FILTER_VALIDATE_EMAIL)){
  $stmt=$pdo->prepare('SELECT id,username,email FROM users WHERE email=? AND is_enabled=1 LIMIT 1'); $stmt->execute([$email]); $u=$stmt->fetch();
  if($u){
   $rate=$pdo->prepare("SELECT COUNT(*) FROM account_tokens WHERE user_id=? AND token_type='password_reset' AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)"); $rate->execute([$u['id']]);
   if((int)$rate->fetchColumn()===0) send_password_reset($u);
  }
 }
}
render_header('Wachtwoord vergeten'); ?>
<div class="auth-card"><?php if($submitted):?><div class="success-panel"><h2>Controleer je e-mail</h2><p>Als het adres bij een actief account hoort, ontvang je een link om je wachtwoord opnieuw in te stellen. De link is één uur geldig.</p><a class="btn" href="<?=h(app_url('login.php'))?>">Terug naar inloggen</a></div><?php else:?><form method="post" class="stack"><?=csrf_field()?><p>Vul het e-mailadres van je account in. Om misbruik te voorkomen tonen we altijd dezelfde bevestiging.</p><label>E-mailadres<input type="email" name="email" autocomplete="email" required autofocus></label><button class="btn" type="submit">Resetlink aanvragen</button></form><?php endif;?></div>
<?php render_footer(); ?>
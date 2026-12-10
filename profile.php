<?php require __DIR__ . '/app/bootstrap.php'; $user=require_login(); $error='';
if(is_post()){
 verify_csrf(); $action=(string)($_POST['action']??'profile');
 if($action==='profile'){
  $email=normalize_email((string)($_POST['email']??'')); $username=trim((string)($_POST['username']??''));
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$username==='') $error='Vul een geldige gebruikersnaam en e-mailadres in.';
  else { try{$stmt=$pdo->prepare('UPDATE users SET username=?,email=?,updated_at=NOW() WHERE id=?');$stmt->execute([$username,$email,$user['id']]);audit('profile_updated','user',(int)$user['id']);flash('success','Profiel bijgewerkt.');redirect('profile.php');}catch(PDOException $e){$error='Gebruikersnaam of e-mailadres is al in gebruik.';} }
 } elseif($action==='avatar'){
  try{$path=process_avatar($_FILES['avatar']??[],(int)$user['id']);$old=$user['avatar_path']??null;$pdo->prepare('UPDATE users SET avatar_path=?,updated_at=NOW() WHERE id=?')->execute([$path,$user['id']]);if($old&&str_starts_with($old,'uploads/avatars/'))@unlink(__DIR__.'/'.$old);audit('avatar_changed','user',(int)$user['id']);flash('success','Profielfoto bijgewerkt.');redirect('profile.php');}catch(Throwable $e){$error=$e->getMessage();}
 } elseif($action==='password'){
  $old=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
  $stmt=$pdo->prepare('SELECT * FROM users WHERE id=?');$stmt->execute([$user['id']]);$full=$stmt->fetch();
  if(!verify_and_upgrade_password($full,$old)) $error='Het huidige wachtwoord is onjuist.';
  elseif(!password_is_valid($new)) $error='Het nieuwe wachtwoord voldoet niet aan de eisen.';
  elseif($new!==$confirm) $error='De nieuwe wachtwoorden zijn niet gelijk.';
  else{$pdo->prepare('UPDATE users SET password_hash=?,force_password_change=0,updated_at=NOW() WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$user['id']]);audit('password_changed','user',(int)$user['id']);flash('success','Wachtwoord gewijzigd.');redirect('profile.php');}
 }
}
render_header('Mijn profiel'); ?>
<?php if($error):?><div class="alert danger"><?=h($error)?></div><?php endif;?><div class="two-col"><section class="panel"><h2>Accountgegevens</h2><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="action" value="profile"><label>Gebruikersnaam<input name="username" value="<?=h($user['username'])?>" required></label><label>E-mailadres<input type="email" name="email" value="<?=h($user['email'])?>" required></label><label>Rol<input value="<?=h($user['role'])?>" disabled></label><button class="btn" type="submit">Profiel opslaan</button></form><hr><h3>Profielfoto</h3><?php if($user['avatar_path']):?><img src="<?=h(app_url($user['avatar_path']))?>" alt="Profielfoto" width="96" height="96" style="border-radius:50%;object-fit:cover"><?php endif;?><form method="post" enctype="multipart/form-data" class="stack"><?=csrf_field()?><input type="hidden" name="action" value="avatar"><label>JPG, PNG of WebP (max. 5 MB)<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required></label><button class="btn secondary" type="submit">Uploaden en verkleinen</button></form></section><section class="panel"><h2>Wachtwoord wijzigen</h2><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="action" value="password"><label>Huidig wachtwoord<input type="password" name="current_password" required></label><label>Nieuw wachtwoord<input type="password" name="new_password" minlength="12" required></label><label>Herhaal nieuw wachtwoord<input type="password" name="confirm_password" minlength="12" required></label><button class="btn" type="submit">Wachtwoord wijzigen</button></form></section></div>
<?php render_footer(); ?>
<?php
declare(strict_types=1);
function processAvatar(array $file, ?string $old=null): string {
    if (($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return $old??'';
    if ($file['error']!==UPLOAD_ERR_OK || $file['size']>5*1024*1024) throw new RuntimeException('Upload mislukt of groter dan 5 MB.');
    $info=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($info,['image/jpeg','image/png','image/webp'],true)) throw new RuntimeException('Gebruik JPG, PNG of WebP.');
    $raw=file_get_contents($file['tmp_name']); $src=@imagecreatefromstring($raw?:'');
    if (!$src) throw new RuntimeException('Ongeldige afbeelding.');
    $w=imagesx($src); $h=imagesy($src); if ($w<32||$h<32||$w>10000||$h>10000) throw new RuntimeException('Ongeldige afbeeldingsafmetingen.');
    $side=min($w,$h); $x=(int)(($w-$side)/2); $y=(int)(($h-$side)/2);
    $dst=imagecreatetruecolor(256,256); imagecopyresampled($dst,$src,0,0,$x,$y,256,256,$side,$side);
    $dir=dirname(__DIR__).'/uploads/avatars'; if (!is_dir($dir)) mkdir($dir,0750,true);
    $name=bin2hex(random_bytes(16)).'.jpg'; if (!imagejpeg($dst,$dir.'/'.$name,88)) throw new RuntimeException('Opslaan van profielfoto mislukt.');
    imagedestroy($src); imagedestroy($dst);
    if ($old && preg_match('/^[a-f0-9]{32}\.jpg$/',$old) && is_file($dir.'/'.$old)) @unlink($dir.'/'.$old);
    return $name;
}

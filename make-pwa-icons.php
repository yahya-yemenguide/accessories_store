<?php
// Run from the Laravel project root. Uses the existing original logo.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (!extension_loaded('gd')) { fwrite(STDERR,"Enable PHP GD in php.ini, then run again.\n"); exit(1); }
$root=__DIR__.'/public'; $source=$root.'/assets/images/front/dar-alkurdi-mark.png';
if (!is_file($source) || !($logo=@imagecreatefrompng($source))) { fwrite(STDERR,"Original logo not found: $source\n"); exit(1); }
$dir=$root.'/pwa-icons'; if (!is_dir($dir) && !mkdir($dir,0755,true)) exit(1);
foreach ([[32,'royal-gold-v6-32.png',.84],[48,'royal-gold-v6-48.png',.84],[64,'royal-gold-v6-64.png',.84],[96,'royal-gold-v6-96.png',.84],[128,'royal-gold-v6-128.png',.84],[192,'royal-gold-v6-192.png',.84],[256,'royal-gold-v6-256.png',.84],[512,'royal-gold-v6-512.png',.84],[512,'royal-gold-v6-maskable.png',.65]] as [$size,$name,$ratio]) {
 $im=imagecreatetruecolor($size,$size);
 // Full bleed champagne, warm metallic gradient, safe for adaptive icon masks.
 for($y=0;$y<$size;$y++) for($x=0;$x<$size;$x++) {
  $u=$x/($size-1); $v=$y/($size-1); $t=min(1,max(0,.38*$u+.62*$v));
  $glow=exp(-((($u-.27)**2+($v-.16)**2)/.14));
  $shine=exp(-((($u+$v-.73)/.095)**2))*.12;
  $r=(int)min(255,249-39*$t+12*$glow+12*$shine);
  $g=(int)min(255,230-65*$t+19*$glow+22*$shine);
  $b=(int)min(255,188-78*$t+29*$glow+30*$shine);
  imagesetpixel($im,$x,$y,($r<<16)|($g<<8)|$b);
 }
 imagealphablending($im,true);
 $scale=min($size*$ratio/imagesx($logo),$size*$ratio/imagesy($logo));
 $w=(int)round(imagesx($logo)*$scale);$h=(int)round(imagesy($logo)*$scale);
 imagecopyresampled($im,$logo,(int)(($size-$w)/2),(int)(($size-$h)/2),0,0,$w,$h,imagesx($logo),imagesy($logo));
 if(!imagepng($im,$dir.'/'.$name)){fwrite(STDERR,"Cannot write $name\n");exit(1);} imagedestroy($im);
} imagedestroy($logo);
foreach (['192'=>'icon-192.png','512'=>'icon-512.png','maskable'=>'icon-maskable.png'] as $suffix=>$legacy) {
 if (!copy($dir.'/royal-gold-v6-'.$suffix.'.png',$dir.'/'.$legacy)) { fwrite(STDERR,"Cannot update $legacy\n"); exit(1); }
} echo "PWA gold icons created successfully.\n";

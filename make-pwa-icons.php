<?php
// Run once from Laravel project root: php make-pwa-icons.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (!extension_loaded('gd')) { fwrite(STDERR, "Enable PHP GD in php.ini, then run again.\n"); exit(1); }
$root=__DIR__.'/public'; $source=$root.'/assets/images/front/dar-alkurdi-mark.png';
if (!is_file($source) || !($logo=@imagecreatefrompng($source))) { fwrite(STDERR,"Original logo not found: $source\n"); exit(1); }
$dir=$root.'/pwa-icons'; if (!is_dir($dir) && !mkdir($dir,0755,true)) exit(1);
foreach ([[192,'icon-192.png',.78],[512,'icon-512.png',.78],[512,'icon-maskable.png',.66]] as [$size,$name,$ratio]) {
 $im=imagecreatetruecolor($size,$size); for($y=0;$y<$size;$y++){ $t=$y/max(1,$size-1);$color=imagecolorallocate($im,(int)(105-57*$t),(int)(61-37*$t),(int)(35-20*$t));imageline($im,0,$y,$size-1,$y,$color); }
 imagealphablending($im,true);$scale=min($size*$ratio/imagesx($logo),$size*$ratio/imagesy($logo));$w=(int)round(imagesx($logo)*$scale);$h=(int)round(imagesy($logo)*$scale);imagecopyresampled($im,$logo,(int)(($size-$w)/2),(int)(($size-$h)/2),0,0,$w,$h,imagesx($logo),imagesy($logo));if(!imagepng($im,$dir.'/'.$name))exit(1);imagedestroy($im);
} imagedestroy($logo); echo "PWA icons created successfully.\n";

<?php
// Run only in a terminal. Validates all source anchors before writing anything.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
function fail(string $message): never { fwrite(STDERR, "ERROR: $message\nNo installation completed.\n"); exit(1); }
$target = realpath($argv[1] ?? getcwd());
if (!$target || !is_file($target . DIRECTORY_SEPARATOR . 'artisan') || !is_dir($target . '/resources/js/front')) fail('Specify the Laravel project folder containing artisan.');
if (realpath(__DIR__) === $target) fail('Extract this package to a separate folder, not over your project.');
$patch = json_decode(file_get_contents(__DIR__.'/stage1-patches.json'), true, 512, JSON_THROW_ON_ERROR);
$plan=[];
foreach ($patch as $path=>$rules) {
    $file=$target.'/'.$path;
    if (!is_file($file)) fail("Missing original file: $path");
    $code=file_get_contents($file);
    foreach($rules as $i=>$rule) {
        if (str_contains($code,$rule['new'])) continue;
        $count=substr_count($code,$rule['old']);
        if($count!==$rule['count']) fail("Source differs from reviewed GitHub version: $path, rule ".($i+1)." (found $count). Keep your files and check the version.");
        $code=str_replace($rule['old'],$rule['new'],$code);
    }
    $plan[$path]=$code;
}
$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/resources', FilesystemIterator::SKIP_DOTS));
foreach($iterator as $file) {
    if(!$file->isFile()) continue;
    $path=str_replace('\\','/',substr($file->getPathname(),strlen(__DIR__)+1));
    if(isset($plan[$path])) fail("Duplicate package path: $path");
    $plan[$path]=file_get_contents($file->getPathname());
}
ksort($plan);
$changes=[];
foreach($plan as $path=>$content) if (!is_file($target.'/'.$path)||file_get_contents($target.'/'.$path)!==$content) $changes[$path]=$content;
if (!$changes) { echo "Already installed. No changes required.\n"; exit(0); }
if(in_array('--check',$argv,true)){echo "CHECK OK. Files to update: ".count($changes)."\n";foreach($changes as $p=>$v)echo "$p\n";exit(0);}
$backup=$target.'/storage/app/dk-stage1-backups/'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
if(!mkdir($backup,0700,true))fail('Unable to create backup.');
$original=[];
foreach($changes as $path=>$content){$dest=$target.'/'.$path;$original[$path]=is_file($dest);if($original[$path]){$b=$backup.'/'.$path;if(!is_dir(dirname($b))&&!mkdir(dirname($b),0700,true))fail("Backup directory unavailable: $path");if(!copy($dest,$b))fail("Backup failed: $path");}}
file_put_contents($backup.'/manifest.json',json_encode($original,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
$written=[];
try {
    foreach($changes as $path=>$content){$dest=$target.'/'.$path;if(!is_dir(dirname($dest))&&!mkdir(dirname($dest),0755,true))throw new RuntimeException("Directory unavailable: $path");$temp=tempnam(dirname($dest),'dk-stage1-');if($temp===false)throw new RuntimeException("Temporary file failed: $path");$bytes=file_put_contents($temp,$content,LOCK_EX);if($bytes!==strlen($content)){@unlink($temp);throw new RuntimeException("Write failed: $path");}$written[]=$path;if(!rename($temp,$dest)){@unlink($temp);throw new RuntimeException("Replace failed: $path");}if(PHP_OS_FAMILY!=='Windows')@chmod($dest,0644);echo "Updated: $path\n";}
} catch(Throwable $e){foreach(array_reverse($written) as $path){if($original[$path]){if(!copy($backup.'/'.$path,$target.'/'.$path))fwrite(STDERR,"Manual restore needed: $path\n");}else @unlink($target.'/'.$path);}fail($e->getMessage().' Backup: '.$backup);}
echo "\nStage 1 package installed: ".count($changes)." files.\nBackup: $backup\nRun: php artisan view:clear\n";

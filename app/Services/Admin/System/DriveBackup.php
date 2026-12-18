<?php

namespace App\Services\Admin\System;

use App\Services\Shared\System\PrivateSettings;
use Illuminate\Support\Facades\{Cache,Http,Storage};
use RuntimeException;

final class DriveBackup
{
    public function __construct(private BackupService $backups, private PrivateSettings $settings) {}

    public function configured(): bool
    {
        if (!config('dar_integrations.drive.enabled')) return false;
        foreach (['client_id','client_secret','refresh_token','folder_id'] as $k) {
            if (!is_string(config('dar_integrations.drive.'.$k)) || trim(config('dar_integrations.drive.'.$k))==='') return false;
        }
        return (bool) preg_match('/^[a-zA-Z0-9_-]+$/D', config('dar_integrations.drive.folder_id'));
    }

    private function key(object $b): string { return 'backup.drive.'.$b->checksum; }

    public function state(object $b): array
    {
        return (array) $this->settings->get($this->key($b), []);
    }

    public function sync(int $id): array
    {
        if (!$this->configured()) throw new RuntimeException('لم يتم تفعيل وربط Google Drive من إعدادات الخادم.');
        $b = $this->backups->archive($id);
        $lock = Cache::lock('dar:drive:'.$b->checksum, 180);
        if (!$lock->get()) throw new RuntimeException('تجري مزامنة هذه النسخة، أعيدي المحاولة لاحقًا.');
        try {
            $disk = Storage::disk('local');
            $archiveSize=$disk->size($b->file_path);
            if ($archiveSize>BackupLimits::archiveBytes()) throw new RuntimeException();
            BackupLimits::requireHeadroom($archiveSize,4);
            $bytes = $disk->get($b->file_path);
            if (!is_string($bytes) || !hash_equals((string)$b->checksum,hash('sha256',$bytes))) throw new RuntimeException();
            $md5=md5($bytes); $size=strlen($bytes);
            $token = Http::asForm()->withoutRedirecting()->connectTimeout(5)->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'client_id'=>config('dar_integrations.drive.client_id'), 'client_secret'=>config('dar_integrations.drive.client_secret'),
                'refresh_token'=>config('dar_integrations.drive.refresh_token'), 'grant_type'=>'refresh_token',
            ]);
            if (!$token->successful() || !is_string($token->json('access_token'))) throw new RuntimeException();
            $http = Http::withToken($token->json('access_token'))->withoutRedirecting()->connectTimeout(5)->timeout(40);
            $folder = config('dar_integrations.drive.folder_id');
            $hash = $b->checksum;
            $fields='id,md5Checksum,size,trashed';
            $match = $http->get('https://www.googleapis.com/drive/v3/files', [
                'q'=>"'".$folder."' in parents and trashed = false and appProperties has { key='darChecksum' and value='".$hash."' }",
                'fields'=>'files('.$fields.'),nextPageToken','pageSize'=>100,
            ]);
            if (!$match->successful()) throw new RuntimeException();
            $verified = static fn($f) => is_array($f) && is_string($f['id']??null) && !($f['trashed']??false) && ($f['md5Checksum']??null)===$md5 && (string)($f['size']??'')===(string)$size;
            $file = null;
            foreach ((array)$match->json('files') as $candidate) if ($verified($candidate)) { $file=$candidate; break; }
            if (!$file) {
                $start = $http->withHeaders(['X-Upload-Content-Type'=>'application/octet-stream','X-Upload-Content-Length'=>(string)$size])
                    ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields='.rawurlencode($fields), [
                        'name'=>'Dar-AlKurdi-'.$hash.'.darbackup','parents'=>[$folder],
                        'appProperties'=>['darChecksum'=>$hash],
                    ]);
                $location = $start->header('Location');
                $parts = parse_url($location);
                if (!$start->successful() || !is_array($parts) || ($parts['scheme']??'')!=='https' || ($parts['host']??'')!=='www.googleapis.com' || isset($parts['user']) || isset($parts['pass'])) throw new RuntimeException();
                $uploaded=$http->withBody($bytes,'application/octet-stream')->put($location);
                if (!$uploaded->successful() || !$verified($uploaded->json())) throw new RuntimeException();
                $file=$uploaded->json();
            }
            $state=['fileId'=>$file['id'],'syncedAt'=>now()->toISOString()];
            $this->settings->put($this->key($b),$state);
            return $state;
        } catch (\Throwable $e) {
            // No credentials or remote error payloads are exposed or written to the log.
            throw new RuntimeException('تعذرت مزامنة Google Drive أو التحقق من النسخة الخارجية. النسخة المحلية محفوظة.');
        } finally { $lock->release(); }
    }
}

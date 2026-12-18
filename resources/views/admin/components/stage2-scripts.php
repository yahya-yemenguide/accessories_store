<?php
/** Dar Al-Kurdi / Stage 2. Admin-only script assembly, read-only on disk.
 * Called from the two existing admin layouts. No installation command, writes,
 * routes, remote requests, or changes to storefront scripts are performed.
 */
return new class {
    private array $modules;
    private array $originals = [];
    private array $compiled = [];

    public function __construct() {
        $this->modules = json_decode(<<<'DK_STAGE2_MANIFEST'
{
  "js/admin/components/sidebar.js": {
    "sha": "54a1e956838329ae85b290281e5bfe612cb2033a",
    "replacements": [
      [
        "document.getElementById('daLogout')?.addEventListener('click',()=>{write('sessionStorage','dk-admin-drawer-open-v1',false);location.assign(body.dataset.storeUrl)});",
        "document.getElementById('daLogout')?.addEventListener('click',()=>{write('sessionStorage','dk-admin-drawer-open-v1',false);window.DKAdmin?.clearAll();location.assign(body.dataset.storeUrl)});"
      ]
    ],
    "hook": null,
    "end": "})();"
  }
}
DK_STAGE2_MANIFEST
        , true, 512, JSON_THROW_ON_ERROR);
    }
    private function original(string $path): ?string {
        if (!array_key_exists($path, $this->originals)) {
            $source = @file_get_contents(resource_path($path));
            $this->originals[$path] = is_string($source) ? $source : null;
        }
        return $this->originals[$path];
    }
    private function blob(string $source): string {
        return sha1('blob '.strlen($source)."\0".$source);
    }
    private function matches(string $source, string $sha): bool {
        $lf = str_replace("\r\n", "\n", $source);
        return in_array($sha, [$this->blob($source), $this->blob($lf), $this->blob(str_replace("\n", "\r\n", $lf))], true);
    }
    private function fallback(string $path, string $source, string $reason): string {
        // Never emit a partially modified script or replace an unknown version.
        error_log('Dar AlKurdi Stage 2: '.$path.' - '.$reason.'; original preserved.');
        return $source;
    }
    private function assemble(string $path, string $source): string {
        if (array_key_exists($path, $this->compiled)) return $this->compiled[$path];
        $module = $this->modules[$path] ?? null;
        if (!$module) return $source;
        // The previous optional installer may already have merged this file.
        if (str_contains($source, 'DK_ADMIN_STAGE2')) return $this->compiled[$path] = $source;
        if (!$this->matches($source, $module['sha'])) {
            return $this->compiled[$path] = $this->fallback($path, $source, 'different source version');
        }
        $merged = str_replace("\r\n", "\n", $source);
        foreach ($module['replacements'] as [$from, $to]) {
            if (substr_count($merged, $from) !== 1) {
                return $this->compiled[$path] = $this->fallback($path, $source, 'patch anchor mismatch');
            }
            $merged = str_replace($from, $to, $merged);
        }
        if ($module['hook'] !== null) {
            $end = strrpos($merged, $module['end']);
            if ($end === false) return $this->compiled[$path] = $this->fallback($path, $source, 'closure not found');
            $merged = substr($merged, 0, $end)."\n".$module['hook']."\n".substr($merged, $end);
        } else {
            $merged = "/* DK_ADMIN_STAGE2 */\n".$merged;
        }
        return $this->compiled[$path] = $merged;
    }
    public function source(string $path): string {
        if (!isset($this->modules[$path])) return '';
        $source = $this->original($path);
        if ($source === null) { error_log('Dar AlKurdi Stage 2: missing '.$path); return ''; }
        return $this->assemble($path, $source);
    }
    public function html(string $html): string {
        // Blade emits these existing JS files verbatim in plain <script> tags.
        // Replace only a whole, exact original script block, never text/markup.
        // Use a single non-recursive replacement pass for each fragment.
        $replace = [];
        foreach ($this->modules as $path => $module) {
            $source = $this->original($path);
            if ($source === null || $source === '') continue;
            $block = '<script>'.$source.'</script>';
            if (!str_contains($html, $block)) continue;
            $merged = $this->assemble($path, $source);
            if ($merged !== $source) $replace[$block] = '<script>'.$merged.'</script>';
        }
        return $replace ? strtr($html, $replace) : $html;
    }
};

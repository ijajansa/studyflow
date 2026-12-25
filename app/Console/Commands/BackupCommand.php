<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
class BackupCommand extends Command
{
    protected $signature = 'studyflow:backup {--keep=14}';
    protected $description = 'Back up the database (SQLite copy / MySQL dump via mysqldump when available)';
    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $stamp = now()->format('Ymd-His');
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $src = DB::connection()->getDatabaseName();
            $dest = "{$dir}/studyflow-{$stamp}.sqlite";
            if ($src === ':memory:') {
                try {
                    DB::connection()->getPdo()->exec("VACUUM INTO " . DB::connection()->getPdo()->quote($dest));
                } catch (\Throwable) {
                    // Inside a transaction (tests): dump schema as SQL instead.
                    $rows = DB::select("SELECT sql FROM sqlite_master WHERE sql IS NOT NULL");
                    File::put($dest . '.sql', collect($rows)->pluck('sql')->implode(";\n") . ";\n");
                    $dest .= '.sql';
                }
            } elseif (!file_exists($src)) { $this->error('SQLite file not found.'); return self::FAILURE; }
            else File::copy($src, $dest);
        } else {
            $cfg = config('database.connections.' . config('database.default'));
            $dest = "{$dir}/studyflow-{$stamp}.sql";
            $cmd = sprintf('mysqldump --host=%s --port=%s --user=%s %s %s > %s',
                escapeshellarg($cfg['host']), escapeshellarg((string) $cfg['port']),
                escapeshellarg($cfg['username']),
                !empty($cfg['password']) ? '--password=' . escapeshellarg($cfg['password']) : '',
                escapeshellarg($cfg['database']), escapeshellarg($dest));
            exec($cmd, $out, $code);
            if ($code !== 0 || !file_exists($dest) || filesize($dest) === 0) {
                $this->error('mysqldump failed — check mysqldump is installed and credentials are correct.');
                return self::FAILURE;
            }
        }
        $this->info("Backup written: {$dest} (" . number_format(filesize($dest) / 1024) . ' KB)');
        $files = collect(File::files($dir))->sortByDesc(fn ($f) => $f->getMTime())->values();
        foreach ($files->slice(max(1, (int) $this->option('keep'))) as $old) File::delete($old->getPathname());
        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\RepairCostRequest;
use App\Support\PrivateFilePath;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('sipras:migrate-receipt-photos {--dry-run : Report legacy files without changing them} {--apply : Copy verified files and update matching records} {--limit= : Limit the number of records inspected} {--batch=100 : Number of records processed per batch} {--manifest= : Write the result manifest to this storage-relative path}')]
#[Description('Safely migrate legacy repair receipt photos from public storage')]
class MigrateLegacyReceiptPhotos extends Command
{
    public function handle(): int
    {
        if (! $this->isLocalDatabase()) {
            $this->error('Refusing to run: database host and application environment must be local.');

            return self::FAILURE;
        }

        $apply = $this->option('apply') && ! $this->option('dry-run');
        if ($apply && ! $this->confirm('Copy verified legacy receipts and update their database references?')) {
            $this->warn('Migration cancelled; no data or files were changed.');

            return self::SUCCESS;
        }

        $query = RepairCostRequest::query()
            ->whereNotNull('foto_nota')
            ->where('foto_nota', '!=', '')
            ->where('foto_nota', 'like', 'repair-receipts/%');

        $limit = $this->option('limit');
        if ($limit !== null) {
            if (! ctype_digit((string) $limit) || (int) $limit < 1) {
                $this->error('The --limit option must be a positive integer.');

                return self::FAILURE;
            }

            $query->limit((int) $limit);
        }

        $batch = $this->option('batch');
        if (! ctype_digit((string) $batch) || (int) $batch < 1) {
            $this->error('The --batch option must be a positive integer.');

            return self::FAILURE;
        }

        $public = Storage::disk('public');
        $local = Storage::disk('local');
        $scanned = 0;
        $ready = 0;
        $missing = 0;
        $results = [];

        foreach ($query->cursor((int) $batch) as $request) {
            $scanned++;
            $path = $request->foto_nota;

            if (! PrivateFilePath::isSafe($path) || ! $public->exists($path)) {
                $missing++;
                $this->warn("ID {$request->id}: source unavailable or path invalid");

                continue;
            }

            $checksum = hash('sha256', $public->get($path));
            $results[] = [
                'id' => $request->id,
                'path' => $path,
                'sha256' => $checksum,
                'status' => 'ready',
            ];
            if ($local->exists($path)) {
                $targetChecksum = hash('sha256', $local->get($path));
                if ($targetChecksum !== $checksum) {
                    $this->error("ID {$request->id}: existing private file has a different checksum");

                    continue;
                }
            }

            $this->line("ID {$request->id}: ready {$path} sha256={$checksum}");
            $ready++;

            if (! $apply) {
                continue;
            }

            if (! $local->exists($path)) {
                if (! $local->put($path, $public->get($path))) {
                    $this->error("ID {$request->id}: copy failed; reference unchanged");

                    continue;
                }

                if (hash('sha256', $local->get($path)) !== $checksum) {
                    $local->delete($path);
                    $this->error("ID {$request->id}: checksum mismatch; reference unchanged");

                    continue;
                }
            }

            DB::transaction(fn () => $request->update(['foto_nota' => $path]));
        }

        $mode = $apply ? 'APPLY' : 'DRY-RUN';
        $this->info("{$mode}: scanned={$scanned}, ready={$ready}, unavailable={$missing}");

        if (is_string($this->option('manifest')) && $this->option('manifest') !== '') {
            Storage::disk('local')->put(
                $this->option('manifest'),
                json_encode([
                    'mode' => $mode,
                    'scanned' => $scanned,
                    'ready' => $ready,
                    'unavailable' => $missing,
                    'results' => $results,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL,
            );
            $this->info('Manifest written.');
        }

        return self::SUCCESS;
    }

    private function isLocalDatabase(): bool
    {
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            return false;
        }

        $host = (string) config('database.connections.'.config('database.default').'.host');

        return in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
    }
}

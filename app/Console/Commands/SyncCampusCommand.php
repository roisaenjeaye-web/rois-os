<?php

namespace App\Console\Commands;

use App\Services\GoogleClassroomService;
use App\Services\IcsSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncCampusCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'rois:campus-sync
                            {--ics : Sinkronkan kalender kampus (.ics) saja}
                            {--classroom : Sinkronkan tugas Google Classroom saja}';

    /**
     * @var string
     */
    protected $description = 'Tarik jadwal & tugas kampus (kalender ICS + Google Classroom) ke daftar tugas';

    public function handle(IcsSyncService $ics, GoogleClassroomService $classroom): int
    {
        $onlyIcs = (bool) $this->option('ics');
        $onlyClassroom = (bool) $this->option('classroom');
        $runAll = ! $onlyIcs && ! $onlyClassroom;

        $failed = false;

        if ($runAll || $onlyIcs) {
            $failed = $this->syncIcs($ics) || $failed;
        }

        if ($runAll || $onlyClassroom) {
            $failed = $this->syncClassroom($classroom) || $failed;
        }

        if ($failed) {
            $this->error('rois:campus-sync selesai dengan kegagalan.');

            return self::FAILURE;
        }

        $this->info('rois:campus-sync selesai.');

        return self::SUCCESS;
    }

    private function syncIcs(IcsSyncService $ics): bool
    {
        try {
            $result = $ics->sync();
        } catch (Throwable $exception) {
            $this->error('ICS sync gagal: '.$exception->getMessage());

            return true;
        }

        if (! ($result['configured'] ?? false)) {
            $this->warn('ICS sync dilewati (CAMPUS_ICS_URL belum diisi).');

            return false;
        }

        $this->info(sprintf(
            'ICS: %d event | baru %d | diperbarui %d | dilewati %d',
            $result['total_events'] ?? 0,
            $result['created'] ?? 0,
            $result['updated'] ?? 0,
            $result['skipped'] ?? 0,
        ));

        return false;
    }

    private function syncClassroom(GoogleClassroomService $classroom): bool
    {
        try {
            $result = $classroom->sync();
        } catch (Throwable $exception) {
            $this->error('Google Classroom sync gagal: '.$exception->getMessage());

            return true;
        }

        if (! ($result['configured'] ?? false)) {
            $this->warn('Google Classroom sync dilewati (GOOGLE_CLIENT_ID/SECRET/REFRESH_TOKEN belum diisi).');

            return false;
        }

        $this->info(sprintf(
            'Classroom: %d course | baru %d | diperbarui %d | dilewati %d',
            $result['courses'] ?? 0,
            $result['created'] ?? 0,
            $result['updated'] ?? 0,
            $result['skipped'] ?? 0,
        ));

        return false;
    }
}

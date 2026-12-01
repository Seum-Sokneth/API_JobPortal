<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('application')
            ->whereNull('file_path')
            ->orderBy('id')
            ->chunkById(100, function ($applications): void {
                foreach ($applications as $application) {
                    $resumePath = DB::table('resume')
                        ->where('id', $application->resume_id)
                        ->value('file_path');

                    if ($resumePath) {
                        DB::table('application')
                            ->where('id', $application->id)
                            ->update(['file_path' => $resumePath]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Keep the copied paths so rollback does not erase application data.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $preview = DB::table('website_previews')
            ->where('title', 'OMG Books')
            ->where('category', 'Website demo')
            ->first(['id', 'image_path']);

        if (! $preview) {
            return;
        }

        DB::table('website_previews')->where('id', $preview->id)->delete();

        if (DB::table('website_previews')->where('image_path', $preview->image_path)->exists()) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($preview->image_path) && ! $disk->delete($preview->image_path)) {
            throw new \RuntimeException("Website preview image could not be removed: {$preview->image_path}");
        }
    }

    public function down(): void
    {
    }
};

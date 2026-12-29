<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class SystemToolsController extends Controller
{
    public function clearImageCache(): RedirectResponse
    {
        $cacheRoot = public_path('cache/img');
        $removed = 0;

        if (is_dir($cacheRoot)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($cacheRoot, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($iterator as $file) {
                $name = $file->getFilename();
                if ($name === '.gitkeep' || $name === '.htaccess') {
                    continue;
                }
                if ($file->isFile()) {
                    if (@unlink($file->getPathname())) {
                        $removed++;
                    }
                } elseif ($file->isDir()) {
                    @rmdir($file->getPathname());
                }
            }
        }

        ActivityLogger::log('system.image_cache_cleared', "রিসাইজড ইমেজ ক্যাশ পরিষ্কার করা হয়েছে ({$removed}টি ফাইল)।");

        return back()->with('success', "ইমেজ ক্যাশ পরিষ্কার সম্পন্ন হয়েছে ({$removed}টি ফাইল মুছে ফেলা হয়েছে)।");
    }

    public function runScheduler(): RedirectResponse
    {
        Artisan::call('news:publish-scheduled');
        $output = trim(Artisan::output());

        ActivityLogger::log('system.scheduler_run', 'শিডিউলড পাবলিশার ম্যানুয়ালি চালানো হয়েছে।', null, ['output' => $output]);

        return back()->with('success', 'শিডিউলড পাবলিশার সম্পন্ন হয়েছে: '.$output);
    }
}

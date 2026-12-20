<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// First logins for the website back office (21 November 2026). Prints a one-time code (valid 3 days).
// The person opens /admin/join, types the code and chooses their OWN e-mail and password.
// Example: php artisan website:invite "Ferdinand" --role=owner
Artisan::command('website:invite {name} {--role=editor}', function () {
    $role = in_array($this->option('role'), App\Models\User::ROLES, true) ? $this->option('role') : 'editor';
    [$invite, $code] = App\Models\AdminInvite::make($this->argument('name'), $role);
    $this->line('');
    $this->line('  Code for '.$invite->name.' ('.$role.'), valid until '.$invite->expires_at->format('d M Y H:i').':');
    $this->line('');
    $this->info('      '.$code);
    $this->line('');
    $this->line('  Open '.rtrim(config('app.url'), '/').'/admin/join and type this code. It works once.');
})->purpose('Make a one-time code for a new back-office login');

// (20 December 2026) Clean the board photos copied from the ERP (reflections, colour cast) for the design drawing.
Artisan::command('boards:clean {--sheet : also write public/tmp-boards-clean.jpg, all clean photos side by side}', function () {
    $n = 0;
    foreach (glob(public_path('images/boards/*.*')) as $f) {
        if (\App\Support\BoardPhotoCleaner::clean($f)) {
            $n++;
        }
    }
    $this->info("clean: $n");
    if ($this->option('sheet') && class_exists(\Imagick::class)) {
        $m = new \Imagick;
        foreach (glob(public_path('images/boards/clean/*.jpg')) as $f) {
            $i = new \Imagick($f);
            $i->thumbnailImage(120, 120, true, true);
            $d = new \ImagickDraw;
            $d->setFontSize(11);
            $d->setFillColor('white');
            $i->annotateImage($d, 2, 116, 0, pathinfo($f, PATHINFO_FILENAME));
            $m->addImage($i);
        }
        $s = $m->montageImage(new \ImagickDraw, '9x', '124x124+2+2', \Imagick::MONTAGEMODE_CONCATENATE, '0');
        $s->setImageFormat('jpg');
        $s->writeImage(public_path('tmp-boards-clean.jpg'));
        $this->info('sheet written');
    }
})->purpose('Clean the board photos for the design drawing');

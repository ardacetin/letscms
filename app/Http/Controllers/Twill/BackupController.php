<?php

namespace App\Http\Controllers\Twill;

use App\Backup\Archive;
use App\Backup\AutoBackup;
use App\Backup\BackupFailed;
use App\Backup\Backups;
use App\Backup\Contents;
use App\Settings\Publisher;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Yedek alma, indirme, yükleme ve geri yükleme. Yalnızca kullanıcıları yönetebilen kişi açar. */
class BackupController
{
    public function __construct(private readonly Backups $backups, private readonly Publisher $publisher) {}

    public function index(AutoBackup $auto): View
    {
        return view('panel.backups', [
            'backups' => $this->backups->all(),
            'path' => $this->backups->path(...),
            'mediaSize' => Contents::mediaSize(),
            'uploadLimit' => (int) UploadedFile::getMaxFilesize(),
            'problem' => $auto->problem(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->attempt(fn () => $this->backups->create('elle', $request->boolean('medya')));
        $this->publisher->log('yedekleme', 'yedek-al');

        return $this->back(__('Yedek alındı. İndirip başka bir yerde de saklayın.'));
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate(['yedek' => ['required', 'file', 'extensions:zip']], attributes: ['yedek' => __('Yedek dosyası')]);
        $this->attempt(fn () => $this->backups->import($request->file('yedek')->getRealPath()));
        $this->publisher->log('yedekleme', 'yedek-yukle');

        return $this->back(__('Yedek listeye eklendi. Site değişmedi.'));
    }

    public function download(string $name): BinaryFileResponse
    {
        $path = $this->backups->path($name);
        $this->publisher->log('yedekleme', 'yedek-indir', [$name]);

        return response()->download($path, config('site.key').'-'.$name.'.zip', ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store, private']);
    }

    public function confirm(string $name): View
    {
        $archive = $this->attempt(fn () => Archive::open($this->backups->path($name)));

        return view('panel.backup-restore', ['name' => $name, 'archive' => $archive, 'fits' => $archive->fits()]);
    }

    public function restore(Request $request, string $name): RedirectResponse
    {
        $request->validate(['onay' => ['accepted']], ['onay.accepted' => __('Şimdiki içeriğin değişeceğini onaylayın.')]);
        $this->attempt(fn () => $this->backups->restore($name, $request->boolean('medya')));
        $this->backups->prune();
        $this->publisher->log('yedekleme', 'yedek-geri', [$name]);

        return $this->back(__('Yedek geri yüklendi. Önceki içerik de listede: vazgeçerseniz "Geri yüklemeden önce" yedeğini geri yükleyin.'));
    }

    public function destroy(string $name): RedirectResponse
    {
        $this->backups->delete($name);
        $this->publisher->log('yedekleme', 'yedek-sil', [$name]);

        return $this->back(__('Yedek silindi.'));
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('twill.yedekler.index')->with('durum', $message);
    }

    private function attempt(Closure $work): mixed
    {
        try {
            return $work();
        } catch (BackupFailed $problem) {
            throw ValidationException::withMessages(['yedek' => $problem->getMessage()])->redirectTo(route('twill.yedekler.index'));
        }
    }
}

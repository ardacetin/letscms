<?php

namespace Tests\Feature;

use App\Models\SettingLog;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\MakesContent;
use Tests\Support\ManagesSettings;
use Tests\TestCase;

/** Geçmiş ekranı: kim, ne zaman, ne yaptı; kullanıcı, tarih, işlem ve bölüm süzgeçleri. */
class HistoryTest extends TestCase
{
    use MakesContent;
    use ManagesSettings;

    public function test_history_names_the_user_and_filters_by_user_date_action_and_section(): void
    {
        $page = $this->page('Zeytinlik', 'zeytinlik');
        $admin = $this->admin();
        $admin->update(['name' => 'Ayşe Yönetici']);
        $editor = $this->editor();
        $editor->update(['name' => 'Deniz Editör']);

        SettingLog::query()->delete();
        Activity::query()->delete();

        // Sitenin saat diliminde 2 Mayıs 01:00, evrensel saatte 1 Mayıs 22:00.
        config(['site.timezone' => 'Europe/Istanbul']);
        Carbon::setTestNow('2026-05-01 22:00:00');
        $this->actingAs($admin, 'twill_users');
        $this->save('genel', ['phone' => '+90 212 000 00 00'])->assertOk();
        Carbon::setTestNow('2026-05-03 10:00:00');
        $this->actingAs($editor, 'twill_users');
        $this->putJson("/admin/pages/$page->id", ['title' => ['tr' => 'Zeytinlik'], 'slug' => ['tr' => 'zeytinlik'], 'template' => 'standard', 'published' => true, 'parent_id' => 0, 'ust_sayfa' => '', 'languages' => [['value' => 'tr', 'published' => true]], 'blocks' => []])->assertOk();
        SettingLog::query()->create(['section' => 'gizlilik', 'action' => 'kayit-sil', 'fields' => [], 'user_name' => 'Sistem']);
        Carbon::setTestNow('2026-05-04 10:00:00');
        $this->actingAs($admin, 'twill_users');

        $cell = fn (string $text) => "<strong>$text</strong>";
        $this->get('/admin/gecmis')->assertOk()->assertSee('3 kayıt')->assertSeeInOrder([$cell('Ayşe Yönetici'), $admin->email, 'Taslak kaydedildi'], false)
            ->assertSee($cell('Deniz Editör'), false)->assertSee($cell('Sistem'), false)->assertSee("/admin/pages/$page->id/edit", false);

        $cases = [
            "kullanici=$admin->id" => 'Ayşe Yönetici', "kullanici=$editor->id" => 'Deniz Editör', 'kullanici=sistem' => 'Sistem',
            'islem=ayar:taslak' => 'Ayşe Yönetici', 'islem=icerik:updated' => 'Deniz Editör',
            'bolum=ayar:gizlilik' => 'Sistem', 'bolum=icerik:pages' => 'Deniz Editör',
            'baslangic=2026-05-02&bitis=2026-05-02' => 'Ayşe Yönetici', "baslangic=2026-05-03&kullanici=$editor->id&islem=icerik:updated" => 'Deniz Editör',
        ];

        foreach ($cases as $query => $only) {
            $response = $this->get("/admin/gecmis?$query")->assertOk()->assertSee('1 kayıt');
            $this->assertSame([$only], array_values(array_filter(['Ayşe Yönetici', 'Deniz Editör', 'Sistem'], fn (string $name) => str_contains($response->getContent(), $cell($name)))), $query);
        }

        $this->get('/admin/gecmis?bitis=2026-05-01')->assertOk()->assertSee('Bu seçime uyan kayıt yok.');
        // Tanınmayan değerler süzmez ve hata vermez.
        $this->get('/admin/gecmis?kullanici=99999&islem=ayar:yok&bolum=x&baslangic=2026-99-99&bitis[]=1')->assertOk()->assertSee('3 kayıt');
        $this->actingAs($editor, 'twill_users')->get('/admin/gecmis?kullanici='.$admin->id)->assertForbidden();
    }
}

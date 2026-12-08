<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalePreferenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_language_choice_persists_in_session_and_preserves_filters(): void
    {
        $returnPath = '/search?type=projects&query=park';

        $this->get(route('language.switch', [
            'locale' => 'sq',
            'return' => $returnPath,
        ]))->assertRedirect($returnPath);

        $this->get(route('search.index', ['type' => 'projects', 'q' => 'park']))
            ->assertOk()
            ->assertSee('lang="sq"', false)
            ->assertSee('Kërko');
    }

    public function test_authenticated_language_choice_is_saved_and_overrides_session_locale(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('language.switch', [
            'locale' => 'sr',
            'return' => '/police-services',
        ]))->assertRedirect('/police-services');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'preferred_locale' => 'sr',
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('lang="sr"', false);
    }

    public function test_language_switch_rejects_external_redirect_targets(): void
    {
        $this->get('/language/sq?return=https%3A%2F%2Fexample.com')
            ->assertRedirect(route('home'));
    }

    public function test_bosnian_and_turkish_preferences_are_supported_on_the_public_site(): void
    {
        foreach (['bs', 'tr'] as $locale) {
            $this->get(route('language.switch', ['locale' => $locale, 'return' => '/']))
                ->assertRedirect('/');

            $this->get(route('home'))->assertOk()->assertSee('lang="'.$locale.'"', false);
        }
    }

    public function test_kosovo_romani_is_available_and_persists_for_an_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('language.switch', ['locale' => 'rom-x-kos', 'return' => '/']))
            ->assertRedirect('/');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'preferred_locale' => 'rom-x-kos',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('lang="rom-x-kos"', false)
            ->assertSee('Romani (Kosovo)');
    }

    public function test_homepage_written_content_is_complete_in_bosnian_and_turkish(): void
    {
        $translatedContent = [
            'bs' => [
                'Jedna platforma. Svaka zajednica. Sigurnija Kosovo.',
                'Kosova360 povezuje građane, Policiju Kosova i općine putem moderne digitalne platforme za prijavu problema, unapređenje zajednica, volontiranje i pristup javnim informacijama.',
                'Zajednička digitalna polazna tačka može ljudima olakšati pronalazak odgovarajuće usluge, lokalno učešće i pristup javnim informacijama.',
            ],
            'tr' => [
                'Tek platform. Her topluluk. Daha güvenli bir Kosova.',
                'Kosova360; sorunların bildirilmesi, toplulukların geliştirilmesi, gönüllülük ve kamu bilgilerine erişim için vatandaşları, Kosova Polisini ve belediyeleri modern bir dijital platformda buluşturur.',
                'Ortak bir dijital başlangıç noktası; doğru hizmeti bulmayı, yerel yaşama katılmayı ve kamu bilgilerine erişmeyi kolaylaştırabilir.',
            ],
        ];

        foreach ($translatedContent as $locale => $paragraphs) {
            $response = $this->withSession(['locale' => $locale])->get(route('home'))->assertOk()->assertSee('lang="'.$locale.'"', false);
            foreach ($paragraphs as $paragraph) {
                $response->assertSee($paragraph);
            }
            $response->assertDontSee('Kosova360 brings citizens, Kosovo Police');
        }
    }

    public function test_authentication_written_content_renders_in_bosnian_and_turkish(): void
    {
        $content = [
            'bs' => [
                'login' => 'Sigurno pristupite svojim prijavama, općinskim novostima, projektima zajednice i volonterskim doprinosima.',
                'register' => 'Povežite svoju općinu kako biste prijavili lokalne probleme, učestvovali u građanskim inicijativama i pratili novosti o svojim prijavama.',
                'recovery' => 'Unesite e-mail adresu povezanu s računom. Poslat ćemo sigurnu vezu za resetovanje ako račun ispunjava uslove.',
                'reset' => 'Kreirajte snažnu i jedinstvenu lozinku za zaštitu računa.',
            ],
            'tr' => [
                'login' => 'Vatandaş bildirimlerinize, belediye duyurularına, topluluk projelerine ve gönüllü katkılarınıza güvenle erişin.',
                'register' => 'Yerel sorunları bildirmek, toplumsal girişimlere katılmak ve başvurularınızla ilgili güncellemeleri takip etmek için belediyenizi hesabınıza bağlayın.',
                'recovery' => 'Hesabınızla ilişkili e-posta adresini girin. Hesap uygunsa güvenli bir sıfırlama bağlantısı göndereceğiz.',
                'reset' => 'Hesabınızı korumak için güçlü ve benzersiz bir şifre oluşturun.',
            ],
        ];

        foreach ($content as $locale => $paragraphs) {
            $this->withSession(['locale' => $locale])->get(route('login'))->assertOk()->assertSee($paragraphs['login'])->assertDontSee('One unified platform for public safety');
            $this->withSession(['locale' => $locale])->get(route('register'))->assertOk()->assertSee($paragraphs['register'])->assertDontSee('Join the active network');
            $this->withSession(['locale' => $locale])->get(route('password.request'))->assertOk()->assertSee($paragraphs['recovery'])->assertDontSee('Enter the email address associated');
            $this->withSession(['locale' => $locale])->get(route('password.reset', ['token' => 'fictional-token', 'email' => 'citizen@example.test']))
                ->assertOk()->assertSee($paragraphs['reset'])->assertDontSee('Create a strong, unique password');
        }
    }

    public function test_my_activity_written_content_renders_in_bosnian_and_turkish(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $content = [
            'bs' => [
                'Pratite prijave, prijedloge projekata i volonterske aktivnosti povezane s vašim računom.',
                'Privatne prijave i njihov napredak',
                'Još niste podnijeli prijavu za zajednicu.',
            ],
            'tr' => [
                'Hesabınıza bağlı bildirimleri, proje önerilerini ve gönüllü etkinliklerini takip edin.',
                'Özel bildirimler ve süreç bilgileri',
                'Henüz bir topluluk bildirimi göndermediniz.',
            ],
        ];

        foreach ($content as $locale => $paragraphs) {
            $response = $this->withSession(['locale' => $locale])->actingAs($citizen)->get(route('activity.index'))
                ->assertOk()->assertSee('lang="'.$locale.'"', false);
            foreach ($paragraphs as $paragraph) {
                $response->assertSee($paragraph);
            }
            $response->assertDontSee('Track reports, project suggestions');
        }
    }

    public function test_smart_kosovo_written_content_renders_in_bosnian_and_turkish(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $content = [
            'bs' => [
                'Pametno Kosovo – Istražite. Otkrijte. Budite informisani.',
                'Istražite svoje zajednice na interaktivnoj mapi.',
                'Istražite Kosovo prema općini i temi',
                'Odabrane informacije',
            ],
            'tr' => [
                'Akıllı Kosova – Keşfedin. Öğrenin. Bilgi sahibi olun.',
                'Topluluklarınızı tek bir etkileşimli haritada keşfedin.',
                'Kosova’yı belediyeye ve konuya göre keşfedin',
                'Seçilen bilgi',
            ],
        ];

        foreach ($content as $locale => $phrases) {
            $response = $this->withSession(['locale' => $locale])->actingAs($citizen)->get(route('smart.index'))
                ->assertOk()->assertSee('lang="'.$locale.'"', false);
            foreach ($phrases as $phrase) {
                $response->assertSee($phrase);
            }
            $response->assertDontSee('Explore your communities through one interactive map.');
        }
    }

    public function test_public_information_and_search_pages_render_in_bosnian_and_turkish(): void
    {
        $pageCopy = [
            'bs' => [
                'privacy' => ['Politika privatnosti', 'Informacije o privatnosti bit će objavljene nakon što se utvrde pravila platforme o obradi podataka.'],
                'terms' => ['Uslovi korištenja', 'Uslovi korištenja bit će objavljeni prije pokretanja odgovarajućih usluga.'],
                'accessibility' => ['Pristupačnost', 'Kosova360 nastoji pružiti jasne javne usluge kojima se može upravljati tastaturom.'],
                'contact' => ['Kontakt', 'Zvanični kontaktni podaci bit će dodani kada se potvrdi pouzdan kanal za kontakt.'],
            ],
            'tr' => [
                'privacy' => ['Gizlilik politikası', 'Platformun veri işleme uygulamaları kesinleştirildikten sonra gizlilik bilgileri yayımlanacaktır.'],
                'terms' => ['Kullanım koşulları', 'İlgili hizmetler başlatılmadan önce kullanım koşulları yayımlanacaktır.'],
                'accessibility' => ['Erişilebilirlik', 'Kosova360, anlaşılır ve klavyeyle kullanılabilen kamu hizmetleri sunmayı amaçlar.'],
                'contact' => ['İletişim', 'Doğrulanmış bir iletişim kanalı belirlendiğinde resmî iletişim bilgileri eklenecektir.'],
            ],
        ];

        foreach ($pageCopy as $locale => $pages) {
            foreach ($pages as $route => [$title, $description]) {
                $this->withSession(['locale' => $locale])->get(route($route))
                    ->assertOk()->assertSee('lang="'.$locale.'"', false)->assertSee($title)->assertSee($description);
            }

            $this->withSession(['locale' => $locale])->get(route('search.index'))
                ->assertOk()->assertSee('lang="'.$locale.'"', false)
                ->assertSee($locale === 'bs' ? 'Pronađite usluge i javne informacije' : 'Hizmetleri ve kamu bilgilerini bulun')
                ->assertSee($locale === 'bs' ? 'Pojmovi za pretragu' : 'Arama terimleri')
                ->assertDontSee('Search public information and content you are authorized to access.');
        }
    }

    public function test_police_service_pages_render_translated_explanations_in_bosnian_and_turkish(): void
    {
        $copy = [
            'bs' => [
                'landing' => [
                    'Policijske usluge i informacije',
                    'Pristupite digitalnim policijskim uslugama, odgovorno podnesite prijavu i pratite novosti putem jedne sigurne platforme.',
                ],
                'safety' => [
                    'Informacije o javnoj sigurnosti',
                    'Opće i praktične informacije za sigurnije digitalno okruženje i život u zajednici.',
                    'Koristite jedinstvene lozinke, uključite višefaktorsku autentifikaciju',
                    'Da li je ovo hitna služba?',
                ],
                'resources' => [
                    'Kontakt i zvanični izvori',
                    'Za pouzdane informacije i aktuelne kontaktne podatke koristite provjerene institucionalne kanale.',
                ],
            ],
            'tr' => [
                'landing' => [
                    'Polis hizmetleri ve bilgiler',
                    'Dijital polis hizmetlerine erişin, endişelerinizi sorumlu biçimde bildirin ve güncellemeleri tek bir güvenli platformdan takip edin.',
                ],
                'safety' => [
                    'Kamu güvenliği bilgileri',
                    'Daha güvenli dijital deneyimler ve topluluk yaşamı için genel, uygulamaya dönük bilgiler.',
                    'Her hesap için farklı bir parola kullanın, varsa çok faktörlü kimlik doğrulamayı etkinleştirin',
                    'Bu bir acil yardım hizmeti mi?',
                ],
                'resources' => [
                    'İletişim ve resmî kaynaklar',
                    'Güvenilir bilgi ve güncel iletişim ayrıntıları için doğrulanmış kurum kanallarını kullanın.',
                ],
            ],
        ];

        foreach ($copy as $locale => $pages) {
            foreach (['landing' => 'police.index', 'safety' => 'police.safety', 'resources' => 'police.resources'] as $page => $routeName) {
                $response = $this->withSession(['locale' => $locale])->get(route($routeName))
                    ->assertOk()->assertSee('lang="'.$locale.'"', false);

                foreach ($pages[$page] as $phrase) {
                    $response->assertSee($phrase);
                }

                $response->assertDontSee('Access digital police-related services, submit concerns responsibly');
            }
        }
    }

    public function test_intelligence_assistant_page_renders_in_bosnian_and_turkish(): void
    {
        $copy = [
            'bs' => [
                'Vaša zajednica. Vaša pitanja. Jedan pametni asistent.',
                'Građanski asistent za pronalaženje provjerenih informacija i pripremu nacrta prijava za zajednicu.',
                'Kako danas mogu pomoći vašoj zajednici?',
                'Asistent koristi umjetnu inteligenciju:',
            ],
            'tr' => [
                'Topluluğunuz. Sorularınız. Tek bir akıllı asistan.',
                'Doğrulanmış bilgileri bulmanıza ve topluluk bildirimi taslağı hazırlamanıza yardımcı olan bir yurttaş asistanı.',
                'Bugün topluluğunuza nasıl yardımcı olabilirim?',
                'Yapay zekâ destekli asistan:',
            ],
        ];

        foreach ($copy as $locale => $phrases) {
            $response = $this->withSession(['locale' => $locale])->get(route('intelligence.index'))
                ->assertOk()->assertSee('lang="'.$locale.'"', false);

            foreach ($phrases as $phrase) {
                $response->assertSee($phrase);
            }
            $response->assertDontSee('A civic assistant for finding verified information and preparing community report drafts.');
        }
    }

    public function test_together_public_pages_render_in_bosnian_and_turkish(): void
    {
        $copy = [
            'bs' => [
                'volunteering.index' => ['Zajedno za Kosovo', 'Pronađite sigurne načine da doprinesete, učite jedni od drugih i osnažite zajednice širom Kosova.'],
                'volunteering.activities' => ['Volonterske prilike', 'Pridružite se organizovanim aktivnostima pod nadzorom.'],
                'volunteering.campaigns' => ['Kampanje zajednice', 'Odobrene kampanje povezuju srodne aktivnosti zajednice oko zajedničkog cilja.'],
                'projects.index' => ['Prijedlozi projekata zajednice', 'Otkrijte lokalne ideje, podržite prijedloge i pratite javne novosti o odobrenim projektima.'],
            ],
            'tr' => [
                'volunteering.index' => ['Kosova Birlikte', 'Katkıda bulunmanın güvenli yollarını bulun, birbirinizden öğrenin ve Kosova genelindeki toplulukları güçlendirin.'],
                'volunteering.activities' => ['Gönüllülük fırsatları', 'Düzenli ve gözetimli etkinliklere katılın.'],
                'volunteering.campaigns' => ['Topluluk kampanyaları', 'Onaylı kampanyalar, ortak bir hedef çevresindeki ilişkili topluluk etkinliklerini bir araya getirir.'],
                'projects.index' => ['Topluluk proje önerileri', 'Yerel fikirleri keşfedin, önerileri destekleyin ve onaylanan projelerle ilgili kamuya açık güncellemeleri takip edin.'],
            ],
        ];

        foreach ($copy as $locale => $pages) {
            foreach ($pages as $routeName => $phrases) {
                $response = $this->withSession(['locale' => $locale])->get(route($routeName))
                    ->assertOk()->assertSee('lang="'.$locale.'"', false);

                foreach ($phrases as $phrase) {
                    $response->assertSee($phrase);
                }
            }
        }
    }

    public function test_validation_messages_follow_the_selected_language(): void
    {
        $this->withSession(['locale' => 'sq'])
            ->get('/search?type=not-a-valid-type')
            ->assertRedirect()
            ->assertSessionHasErrors([
                'type' => 'Vlera e zgjedhur për type nuk është e vlefshme.',
            ]);
    }
}

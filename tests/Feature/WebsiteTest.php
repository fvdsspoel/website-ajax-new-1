<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_every_page_opens_in_english_tagalog_and_bisaya(): void
    {
        foreach (['en' => 'We build', 'tl' => 'Gumagawa kami ng', 'ceb' => 'Naghimo mi og'] as $lang => $hero) {
            $this->get('/?lang='.$lang)->assertOk()->assertSee($hero)->assertSee('lang="'.$lang.'"', false);
            foreach (['/what-we-make', '/projects', '/our-colours', '/our-factory', '/about-us', '/showroom', '/design-your-space', '/contact'] as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_the_homepage_shows_real_projects_factory_boards_and_socials(): void
    {
        $this->get('/?lang=en')->assertOk()
            ->assertSee('Two-tone Kitchen Set for a Property Developer')
            ->assertDontSee('DDC')
            ->assertSee('images/projects/02/01-sm.webp', false)
            ->assertSee('Stone cutting machine')
            ->assertSee('Marine plywood, 11 layers')
            ->assertSee('Price on request')
            ->assertSee('facebook.com/plugins/page.php', false)
            ->assertSee('https://www.instagram.com/ajaxtradingcorporation_2024/', false)
            ->assertSee('https://m.me/61559238760421', false)
            ->assertDontSee('₱');                                          // no prices on the site
    }

    public function test_the_projects_page_shows_the_real_projects_from_facebook_with_the_mall_kiosks(): void
    {
        $this->get('/projects?lang=en')->assertOk()
            ->assertSee('Mall Kiosk with Arches and Mirrors')->assertSee('Mall Kiosk with a Rose Front')
            ->assertSee('images/projects/30/01-sm.webp', false)
            ->assertSee('Dark Blue Kitchen with Central Island');
        foreach (range(28, 37) as $n) {
            $this->assertFileExists(public_path('images/projects/'.$n.'/01.webp'));
            $this->assertFileExists(public_path('images/projects/'.$n.'/01-sm.webp'));
        }
    }

    private function designCrm(): void
    {
        config(['services.crm.webchat_url' => 'https://crm.test/api/webchat', 'services.crm.webchat_key' => 'chat-key']);
        Http::fake([
            'crm.test/api/inquiry' => Http::response(['ok' => true, 'id' => 77]),
            'crm.test/api/webchat/*' => Http::response(['ok' => true]),
        ]);
    }

    public function test_the_design_tool_sends_the_design_to_the_visitors_email_and_the_lead_to_the_crm(): void
    {
        $this->designCrm();

        $res = $this->post('/design-your-space', ['email' => 'Ana.Cruz@Example.com', 'room' => 'kitchen', 'style' => 'handleless', 'colour' => 'MP.Y2146'],
            ['Accept' => 'application/json'])->assertOk()->assertJson(['success' => true, 'emailed' => true]);

        $design = \App\Models\DesignRequest::sole();
        $this->assertSame('ana.cruz@example.com', $design->email);
        $this->assertSame(77, $design->crm_inquiry_id);
        $this->assertNotNull($design->emailed_at);
        $this->assertSame($design->url(), $res->json('url'));

        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://crm.test/api/inquiry'
            && str_contains($r['message'], 'Colour: Cedar — melamine, wood (MP.Y2146)')
            && str_contains($r['message'], 'No mobile number given')
            && $r['contact'] === 'ana.cruz@example.com'
            && $r['design_config']['source'] === 'website_design_selector'
            && $r['design_config']['email'] === 'ana.cruz@example.com');
        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://crm.test/api/webchat/design-email'
            && $r->hasHeader('X-Api-Key', 'chat-key')
            && $r['email'] === 'ana.cruz@example.com' && $r['inquiry_id'] === 77
            && $r['room'] === 'Kitchen' && $r['style'] === 'Modern handleless' && $r['colour'] === 'Cedar (MP.Y2146)'
            && str_starts_with($r['design_url'], 'http') && str_contains($r['design_url'], '/your-design/')
            && (str_contains($r['image_url'], 'design-preview?') || str_contains($r['image_url'], 'images/design/email/kitchen-handleless.jpg')));
    }

    public function test_opening_the_design_link_shows_the_design_and_verifies_the_email_once(): void
    {
        $this->designCrm();
        $this->post('/design-your-space', ['email' => 'ben@example.com', 'name' => 'Ben Reyes', 'room' => 'wardrobe', 'style' => 'wood', 'colour' => 'MP.Y2146'],
            ['Accept' => 'application/json'])->assertOk();
        $design = \App\Models\DesignRequest::sole();

        $this->get('/your-design/'.$design->token)->assertOk()
            ->assertSee('Here is the design you made')->assertSee('Wardrobe / closet')->assertSee('Warm wood')->assertSee('Cedar')
            ->assertSee('Our team is ready to help you')->assertSee('noindex', false);
        $this->get('/your-design/'.$design->token)->assertOk();
        $this->assertNotNull($design->fresh()->verified_at);
        // the CRM hears it once (inquiry, e-mail, verified)
        $this->assertCount(1, Http::recorded(fn (HttpRequest $r) => $r->url() === 'https://crm.test/api/webchat/design-verified'
            && $r['inquiry_id'] === 77 && $r['email'] === 'ben@example.com'));

        $this->get('/your-design/'.str_repeat('x', 40))->assertNotFound();
    }

    public function test_the_drawing_is_painted_in_the_chosen_colour_also_a_wood_decor(): void
    {
        // (20 December 2026, Sir Ferdinand: "Smoked Walnut but you show white gloss?")
        $res = $this->get('/design-preview?room=wardrobe&style=gloss&colour=HPL.7717')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $svg = $res->getContent();
        $this->assertStringContainsString('#5b4334', $svg);           // the walnut colours
        $this->assertStringContainsString('-col)', $svg);             // the doors use them
        $this->assertStringNotContainsString('url(#pv-wardrobe-gloss-gloss)', $svg); // not the white gloss doors
        $this->get('/design-preview?room=spaceship&style=x&colour=nope')->assertOk();  // unknown values: a kitchen, no colour

        // the design e-mail gets a plain colour, never a CSS gradient
        $this->designCrm();
        $this->post('/design-your-space', ['email' => 'w@example.com', 'room' => 'wardrobe', 'style' => 'gloss', 'colour' => 'HPL.7717'], ['Accept' => 'application/json'])->assertOk();
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/design-email') && $r['colour_hex'] === '#5b4334');
    }

    public function test_the_real_board_photo_lies_on_the_doors_and_on_the_design_page(): void
    {
        // (20 December 2026, Sir Ferdinand: the colour was not accurate) — the board photos come from the ERP.
        $dir = public_path('images/boards');
        @mkdir($dir, 0775, true);
        $made = ! is_file("$dir/HPL.C6040-2.png");
        $im = imagecreatetruecolor(40, 40);
        imagefill($im, 0, 0, imagecolorallocate($im, 70, 50, 40));
        imagepng($im, "$dir/HPL.C6040-2.png");
        try {
            $svg = $this->get('/design-preview?room=wardrobe&style=dark&colour=HPL.C6040-2')->assertOk()->getContent();
            $this->assertStringContainsString('data:image/jpeg;base64,', $svg);
            $this->assertStringContainsString('patternContentUnits="objectBoundingBox"', $svg);

            $design = \App\Models\DesignRequest::create(['token' => str_repeat('b', 40), 'email' => 'b@example.com', 'room' => 'wardrobe', 'style' => 'dark', 'colour' => 'HPL.C6040-2', 'locale' => 'en']);
            $this->get('/your-design/'.$design->token)->assertOk()->assertSee('The real board:', false)->assertSee('images/boards/HPL.C6040-2.png', false)
                ->assertDontSee('Example photo of this style');
            // a board with the supplier's own scan uses that one
            $this->assertStringContainsString('images/boards-supplier/HPL.7717.jpg', (string) \App\Support\BoardColours::photo('HPL.7717'));
        } finally {
            if ($made) {
                @unlink("$dir/HPL.C6040-2.png");
            }
        }
    }

    public function test_the_design_tool_needs_an_email_and_a_real_room_and_colour(): void
    {
        $this->designCrm();
        $this->post('/design-your-space', ['room' => 'kitchen'], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/design-your-space', ['email' => 'not-an-email', 'room' => 'kitchen'], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/design-your-space', ['email' => 'a@example.com', 'room' => 'spaceship'], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/design-your-space', ['email' => 'a@example.com', 'room' => 'kitchen', 'colour' => 'wooddark'], ['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_when_the_crm_is_down_the_design_is_kept_and_the_visitor_is_told_we_will_contact_him(): void
    {
        Storage::fake('local');
        config(['services.crm.webchat_url' => 'https://crm.test/api/webchat', 'services.crm.webchat_key' => 'chat-key']);
        Http::fake(['crm.test/*' => Http::response('down', 503)]);

        $this->post('/design-your-space', ['email' => 'carlo@example.com', 'room' => 'living'], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['success' => true, 'emailed' => false]);

        $this->assertCount(1, Storage::disk('local')->directories('failed-leads'));
        $this->assertNull(\App\Models\DesignRequest::sole()->emailed_at);
    }

    public function test_the_design_page_has_four_steps_and_asks_for_the_email(): void
    {
        $this->get('/design-your-space?lang=en')->assertOk()
            ->assertSee('Where shall we send your design?')->assertSee('Send me my design')->assertSee('Which colour do you like?')
            ->assertDontSee('name="files[]"', false)->assertDontSee('name="layout"', false)->assertDontSee('name="board"', false);
        $this->get('/design-your-space?lang=tl')->assertOk()->assertSee('Saan namin ipapadala ang design mo?');
        $this->get('/design-your-space?lang=ceb')->assertOk()->assertSee('Asa namo ipadala ang imong design?');
    }

    public function test_a_robot_filling_the_hidden_field_sends_nothing(): void
    {
        Http::fake();
        $this->post('/design-your-space', ['email' => 'bot@example.com', 'room' => 'kitchen', 'website' => 'spam.example'], ['Accept' => 'application/json'])->assertOk();
        Http::assertNothingSent();
        $this->assertSame(0, \App\Models\DesignRequest::count());
    }

    public function test_the_contact_form_goes_to_the_crm_in_english_whatever_the_language(): void
    {
        Http::fake(['crm.test/*' => Http::response(['ok' => true])]);

        $this->withSession(['locale' => 'ceb'])->post('/contact', [
            'name' => 'Carlo', 'contact' => '09190000000', 'interest' => 'boards', 'message' => 'Pila ang marine boards?',
        ])->assertRedirect()->assertSessionHas('success');

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->body(), 'Interest: Boards (marine plywood)') && str_contains($r->body(), 'Website language: ceb'));
    }

    public function test_the_google_ads_tag_is_on_every_page_and_counts_a_quote_only_after_it_is_sent(): void
    {
        config(['company.google_ads_id' => 'AW-18588478601', 'company.google_ads_lead_label' => 'Bst8CNyq8bwdEInZ1p9F']);

        $this->get('/')->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=AW-18588478601', false)
            ->assertSee('AW-18588478601\/Bst8CNyq8bwdEInZ1p9F', false);

        // The form page itself must not count a lead…
        $this->get('/contact')->assertOk()->assertDontSee('ajaxLead && ajaxLead()', false);
        // …only the page shown after a successful send.
        $this->withSession(['success' => true])->get('/contact')->assertOk()->assertSee('ajaxLead && ajaxLead()', false);

        // Switched off when the ID is empty.
        config(['company.google_ads_id' => '']);
        $this->get('/')->assertOk()->assertDontSee('AW-18588478601', false);
    }

    public function test_the_colours_page_shows_the_erp_colours_without_prices(): void
    {
        $this->get('/our-colours?lang=en')->assertOk()
            ->assertSee('Real White')->assertSee('MP.60.MATT.FSI')        // board colour, with the ERP code
            ->assertSee('Melamine colours')->assertSee('full waterproof marine board')->assertSee('PVC and aluminium boards are coming soon')->assertSee('Duco paint')
            ->assertDontSee('Plywood · two colours')                       // no separate plywood colours
            ->assertSee('Golden Teak')->assertSee('HPL.9066')             // HPL
            ->assertSee('Every HPL colour comes with its own matching edge band.')
            ->assertDontSee('₱')->assertDontSee('Cost');
        $this->assertCount(33, config('colours.board'));
        $this->assertNull(config('colours.plywood'));
        $this->assertCount(26, config('colours.hpl'));
    }

    public function test_google_gets_a_title_and_description_per_page_and_language_and_a_sitemap(): void
    {
        $this->get('/our-factory?lang=en')->assertSee('<title>Furniture Factory in San Pablo, Laguna — 17 Machines | Ajax</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/our-factory').'">', false);
        $this->get('/our-factory?lang=tl')->assertSee('<link rel="canonical" href="'.url('/our-factory').'?lang=tl">', false)
            ->assertSee('Furniture Factory sa San Pablo');
        $this->get('/?lang=en')->assertSee('"@type":"FAQPage"', false)->assertSee('How much does a modular kitchen cost?');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.url('/projects').'?lang=ceb</loc>', false);
        $titles = [];
        foreach (['/', '/what-we-make', '/projects', '/our-colours', '/our-factory', '/about-us', '/showroom', '/design-your-space', '/contact'] as $u) {
            preg_match('#<title>(.*?)</title>#', $this->get($u.'?lang=en')->getContent(), $m);
            $titles[] = $m[1];
        }
        $this->assertCount(9, array_unique($titles));
    }

    public function test_old_addresses_still_work(): void
    {
        $this->get('/portfolios')->assertRedirect('/projects');
        $this->get('/machines')->assertRedirect('/our-factory');
        $this->get('/contact-us')->assertRedirect('/contact');
        $this->get('/build-your-own')->assertRedirect('/design-your-space');
        $this->get('/show-rooms')->assertRedirect('/showroom');
        $this->get('/highlights/view/16/Ajax%20Trading%20Flutted%20Pannel')->assertRedirect('/projects');
        $this->get('/portfolios/view/3/Kitchen%20Set')->assertRedirect('/projects');
        $this->get('/products/list/2/abc')->assertRedirect('/what-we-make');
        $this->get('/assets/images/catalog/catalog.pdf')->assertRedirect('/what-we-make');
        $this->get('/login')->assertRedirect('/admin/login');
    }

    public function test_every_language_file_has_the_same_texts(): void
    {
        $flat = function (array $a, string $p = '') use (&$flat): array {
            $out = [];
            foreach ($a as $k => $v) {
                is_array($v) && ! array_is_list($v) ? $out += $flat($v, $p.$k.'.') : $out[$p.$k] = true;
            }
            return $out;
        };
        $en = array_keys($flat(require lang_path('en/site.php')));
        foreach (['tl', 'ceb'] as $l) {
            $this->assertSame([], array_values(array_diff($en, array_keys($flat(require lang_path($l.'/site.php'))))), "Missing in $l");
        }
    }

    public function test_the_language_buttons_work_even_when_the_page_had_lang_in_its_address(): void
    {
        $this->get('/projects?lang=en&type=kitchen');
        $this->from(url('/projects?lang=en&type=kitchen'))->get('/lang/tl')
            ->assertRedirect('/projects?type=kitchen');
        $this->get('/projects?type=kitchen')->assertSee('lang="tl"', false);
        $this->from('https://evil.example/x')->get('/lang/ceb')->assertRedirect(route('home'));
        $this->get('/')->assertSee('lang="ceb"', false);
    }

    /** (22 Nov 2026) all the numbers to reach Ajax, the two main ones first, without names. */
    public function test_the_site_shows_all_five_contact_numbers_with_the_main_ones_first(): void
    {
        $page = $this->get('/')->assertOk()->getContent();
        // (4 December 2026) The order is the footer's list; the Call buttons above it dial the number for calls.
        $html = substr($page, (int) strrpos($page, '<footer'));
        $order = ['0994 364 8582', '0992 149 6385', '0953 769 8630', '0962 477 0818', '0934 620 1976'];
        $pos = array_map(fn ($n) => strpos($html, $n), $order);
        foreach ($pos as $i => $p) {
            $this->assertNotFalse($p, $order[$i]);
        }
        $this->assertSame($pos, collect($pos)->sort()->values()->all());
        $this->assertStringNotContainsString('0945 603 5520', $html);
        $this->get('/contact')->assertSee('0934 620 1976');
        $this->get('/showroom')->assertSee('0962 477 0818');
    }

    public function test_one_fixed_address_per_page_for_google(): void
    {
        config(['app.url' => 'https://www.ajaxtradingcorp.com']);
        $this->get('/about-us')->assertOk()
            ->assertSee('<link rel="canonical" href="https://www.ajaxtradingcorp.com/about-us">', false)
            ->assertSee('hreflang="tl-PH" href="https://www.ajaxtradingcorp.com/about-us?lang=tl"', false);
        $this->get('http://ajaxtradingcorp.com/about-us')->assertSee('<link rel="canonical" href="https://www.ajaxtradingcorp.com/about-us">', false);
        $this->get('/?lang=tl')->assertSee('<link rel="canonical" href="https://www.ajaxtradingcorp.com/?lang=tl">', false);
        $this->get('/index.php')->assertRedirect('https://www.ajaxtradingcorp.com/')->assertStatus(301);
        $this->get('/index.php/about-us?lang=tl')->assertRedirect('https://www.ajaxtradingcorp.com/about-us?lang=tl');
        $this->get('/sitemap.xml')->assertSee('<loc>https://www.ajaxtradingcorp.com/</loc>', false)->assertSee('<loc>https://www.ajaxtradingcorp.com/about-us?lang=tl</loc>', false);
    }

    /** (4 December 2026, Sir Ferdinand: "the calls should go to 0992 149 6385") every Call button dials that number. */
    public function test_every_call_button_dials_the_number_for_calls(): void
    {
        foreach (['/', '/contact', '/showroom', '/design-your-space'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match_all('/href="tel:([^"]+)"[^>]*>(.*?)<\/a>/s', $html, $m);
            foreach ($m[1] as $i => $number) {
                $text = trim(strip_tags($m[2][$i]));
                if (! preg_match('/\d{4} \d{3} \d{4}$/', $text)) {   // a button (Call, Call us), not a number in the list
                    $this->assertSame('+639921496385', $number, $path.': '.$text);
                }
            }
            $this->assertStringContainsString('href="tel:+639921496385"', $html, $path);
        }
    }
}

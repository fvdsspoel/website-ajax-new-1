<?php

namespace App\Http\Controllers;

use App\Models\DesignRequest;
use App\Services\CrmInquiryService;
use App\Support\BoardColours;
use App\Support\DesignPictures;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * "Design your space" (design tool, 20 December 2026 — Sir Ferdinand: "show sample drawings, ask colour and look, and
 * send it to their e-mail"): the visitor picks what, a style and a colour, and gives his e-mail address. He gets his
 * design by e-mail (sent by the CRM, which has the mail server) with a link to his design page on this website; opening
 * that link shows the address is real. The design is also a new inquiry in the CRM. No price is ever shown.
 * (Before: 6 steps with layout, size, board, countertop, upload and name + mobile required — 1 of 24 visitors sent it.)
 */
class DesignController extends Controller
{
    public function __construct(private CrmInquiryService $crm) {}

    public function show()
    {
        return view('pages.design');
    }

    public function submit(Request $request): JsonResponse
    {
        // A field no person sees: a robot that fills it in gets a friendly answer and nothing is sent.
        if (filled($request->input('website'))) {
            return response()->json(['success' => true, 'emailed' => true]);
        }

        $keys = fn (string $path) => array_keys(trans('site.design.'.$path, [], 'en'));
        $v = $request->validate([
            'email' => 'required|email:rfc|max:150',
            'name' => 'nullable|string|max:150',
            'mobile' => 'nullable|string|max:40',
            'room' => ['required', Rule::in($keys('rooms'))],
            'style' => ['nullable', Rule::in($keys('styles'))],
            'colour' => ['nullable', Rule::in(array_merge(['advise'], array_keys(BoardColours::all())))],
        ], [], ['email' => __('site.design.email_label')]);

        $design = DesignRequest::create([
            'token' => Str::random(40),
            'room' => $v['room'],
            'style' => $v['style'] ?? null,
            'colour' => $v['colour'] ?? null,
            'name' => $v['name'] ?? null,
            'email' => strtolower(trim($v['email'])),
            'mobile' => $v['mobile'] ?? null,
            'locale' => app()->getLocale(),
        ]);
        $l = $this->labels($design, 'en');   // the CRM is read by the sales team in English

        $sent = $this->crm->submit([
            'name' => $design->name ?: Str::before($design->email, '@'),
            'contact' => $design->mobile ?: $design->email,
            'channel' => $design->mobile ? 'call' : 'email',
            'message' => implode("\n", array_filter([
                '[Website design tool — the design was e-mailed to the client]',
                'Wants: '.$l['room'],
                $l['style'] ? 'Style: '.$l['style'] : null,
                $l['colour'] ? 'Colour: '.$l['colour'] : null,
                'E-mail: '.$design->email,
                $design->mobile ? 'Mobile: '.$design->mobile : 'No mobile number given — reply by e-mail first',
                'Design page: '.$design->url(),
                'If the client says no e-mail came: ask him to check his Junk / Spam / Promotions folder.',
                'Website language: '.$design->locale,
            ])),
            'design_config' => array_filter([
                'source' => 'website_design_selector',
                'section' => $design->room,
                'type' => $design->room,
                'style' => $design->style,
                'colour' => $design->colour,
                'email' => $design->email,
                'mobile' => $design->mobile,
                'design_url' => $design->url(),
                'locale' => $design->locale,
            ], fn ($x) => $x !== null && $x !== ''),
        ]);
        $design->crm_inquiry_id = $sent ? $this->crm->lastId : null;

        $emailed = $this->crm->designMail('email', array_filter([
            'email' => $design->email,
            'name' => $design->name,
            'inquiry_id' => $design->crm_inquiry_id,
            'room' => $l['room'],
            'style' => $l['style'],
            'colour' => $l['colour_name'],
            'colour_hex' => $l['colour_hex'],
            'design_url' => $design->url(),
            'image_url' => $this->previewUrl($design, 'png') ?? DesignPictures::emailUrl($design->room, $design->style),
        ], fn ($x) => $x !== null && $x !== ''));
        $design->emailed_at = $emailed ? now() : null;
        $design->save();

        \App\Support\SiteStats::event($request, 'design_request', $design->room);

        return response()->json(['success' => true, 'emailed' => $emailed, 'url' => $design->url()]);
    }

    /**
     * (20 December 2026) The drawing of a room in a style, in the visitor's board colour — the design he is making
     * (the colour step shows it as he taps colours; the design page and the e-mail show it too). SVG, or PNG for e-mail.
     */
    public function preview(Request $request)
    {
        $rooms = array_keys(trans('site.design.rooms', [], 'en'));
        $room = in_array($request->query('room'), $rooms, true) ? $request->query('room') : 'kitchen';
        $style = in_array($request->query('style'), DesignPictures::STYLES, true) ? $request->query('style') : 'handleless';
        $colour = array_key_exists((string) $request->query('colour'), BoardColours::all()) ? (string) $request->query('colour') : null;
        $svg = view('pages.partials.style-sketch', ['set' => $room, 'style' => $style, 'colour' => $colour, 'prefix' => 'pv'])->render();
        $svg = str_replace('<svg viewBox', '<svg width="800" height="600" viewBox', $svg);

        if ($request->query('format') === 'png') {
            $png = DesignPictures::png($svg, substr(md5($svg), 0, 10)."-{$room}-{$style}-".($colour ? preg_replace('/[^A-Za-z0-9.-]/', '_', $colour) : 'none'));
            if ($png) {
                return response()->file($png, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800']);
            }
            abort(404);
        }

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** The visitor's design page — the link in his e-mail. The first visit tells the CRM that his address is real. */
    public function result(string $token)
    {
        $design = DesignRequest::where('token', $token)->firstOrFail();
        if (! $design->verified_at) {
            $design->update(['verified_at' => now()]);
            if ($design->crm_inquiry_id) {
                $this->crm->designMail('verified', ['inquiry_id' => $design->crm_inquiry_id, 'email' => $design->email]);
            }
        }

        return view('pages.design-result', [
            'design' => $design,
            'drawing' => $this->previewUrl($design, 'svg'),
            'l' => $this->labels($design, app()->getLocale()),
            'picture' => DesignPictures::url($design->room, $design->style ?? 'handleless'),
            'colourInfo' => $design->colour ? (BoardColours::all()[$design->colour] ?? null) : null,
            // (20 December 2026) the real photo of the chosen board (from the ERP) instead of a sample photo in another colour
            'boardPhoto' => ($bp = BoardColours::photo($design->colour)) ? asset($bp) : null,
        ]);
    }

    /** Address of the drawing of this design (null for PNG when the server cannot make pictures). */
    private function previewUrl(DesignRequest $d, string $format): ?string
    {
        if ($format === 'png' && ! DesignPictures::canPng()) {
            return null;
        }

        $colour = $d->colour !== 'advise' ? $d->colour : null;
        // (20 December 2026) a new address when the board photo changes: e-mail apps and browsers keep pictures
        $photo = BoardColours::photo($colour);
        $v = $photo ? substr(md5($photo.filemtime(public_path($photo))), 0, 8) : null;

        return route('design.preview', array_filter(['room' => $d->room, 'style' => $d->style ?? 'handleless',
            'colour' => $colour, 'format' => $format === 'png' ? 'png' : null, 'v' => $v]));
    }

    /** @return array{room:string, style:?string, colour:?string, colour_name:?string, colour_hex:?string} */
    private function labels(DesignRequest $d, string $locale): array
    {
        $style = $d->style ? trans('site.design.styles.'.$d->style, [], $locale) : null;
        $c = $d->colour && $d->colour !== 'advise' ? (BoardColours::all()[$d->colour] ?? null) : null;
        $advise = trans('site.design.colour_advise', [], $locale);

        return [
            'room' => (string) trans('site.design.rooms.'.$d->room, [], $locale),
            'style' => is_array($style) ? ($style['name'] ?? null) : $style,
            'colour' => $d->colour === 'advise' ? $advise : ($d->colour ? (BoardColours::describe($d->colour) ?? $d->colour) : null),
            'colour_name' => $d->colour === 'advise' ? $advise : ($c ? $c['name'].' ('.$c['code'].')' : null),
            'colour_hex' => BoardColours::swatch($d->colour)['main'] ?? null,   // a wood decor's 'hex' is a CSS gradient
        ];
    }
}

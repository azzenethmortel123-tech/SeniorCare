<?php

namespace App\Services;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * The SeniorCare Assistant's typed answers, from the system's own data and fixed guidance (no outside AI).
 * Every answer: ['answer' => text, 'link' => main link, 'links' => [...], 'guide' => optional guided flow
 * the chat window runs next (status | requirements | archived)].
 * Questions are matched by whole words (Tagalog and English), most specific first, so "Who can register?"
 * is not read as a question about the OSCA Head.
 */
class AssistantKnowledge
{
    /** Words that say nothing about the topic; left out when matching a service name. */
    private const FILLER = ['ng', 'sa', 'ang', 'mga', 'para', 'at', 'na', 'the', 'for', 'of', 'and', 'a', 'an', 'to', 'in',
        'assistance', 'tulong', 'service', 'services', 'serbisyo', 'program', 'programa', 'request', 'application', 'senior', 'citizen', 'citizens', 'osca'];

    /** $portal: asked by a signed-in senior, so links go to the portal pages. */
    public static function answer(string $question, bool $portal = false): array
    {
        $q = self::normalize($question);
        $words = $q === '' ? [] : explode(' ', $q);
        $servicesUrl = $portal && Route::has('senior.services') ? route('senior.services') : url('services');

        // Short hello / thanks.
        if (count($words) <= 4 && self::has($q, ['hello', 'hi', 'hey', 'helo', 'magandang (umaga|hapon|gabi|araw)', 'good (morning|afternoon|evening|day)', 'kumusta', 'musta'])) {
            return self::reply('Magandang araw po! Ako ang SeniorCare Assistant. Puwede kayong magtanong tungkol sa registration, mga serbisyo at requirements, status ng request, OSCA ID, o oras at lokasyon ng OSCA Office. Puwede rin kayong pumili sa menu.', null, [], null, true);
        }
        if (count($words) <= 5 && self::has($q, ['salamat', 'thank you', 'thanks', 'ty', 'maraming salamat'])) {
            return self::reply('Walang anuman po! Nandito lang ako kung may iba pa kayong tanong.', null, [], null, true);
        }

        // An account archived by mistake: the ticket.
        if (self::has($q, ['archive', 'archived', 'na archive', 'naarchive', 'deactivated', 'na deactivate', 'tinanggal ang account', 'nabura ang account'])) {
            return self::reply('Kung na-archive ang inyong account nang hindi tama (halimbawa, buhay pa kayo o hindi lumipat), mag-file ng ticket. Susuriin ito ng OSCA at sasagutin kayo sa email, at makikita rin ang sagot sa "I-track ang ticket".', null, [], 'archived');
        }

        // Password and signing in.
        if (self::has($q, ['password', 'nakalimutan', 'nakalimot', 'forgot', 'reset', 'hindi maka ?login', 'hindi makapasok', 'cant log ?in', 'cannot log ?in', 'can t log ?in', 'locked', 'naka lock', 'username'])) {
            return self::reply(
                'Kung nakalimutan ang password: sa Senior Login, pindutin ang "Nakalimutan ang password?" at ilagay ang inyong mobile number o email. Padadalhan kayo ng code para makagawa ng bagong password. Kung naka-lock ang account dahil sa maraming maling subok, maghintay nang ilang minuto o humingi ng unlock sa login page. Kung wala na kayong access sa number at email, pumunta sa OSCA Office dala ang valid ID.',
                self::routeOr('senior.password.request', url('login')),
                [['label' => 'Senior Login', 'url' => self::routeOr('senior.login.form', url('login'))]]
            );
        }

        // Status of the senior's own request or registration: shown only after signing in.
        if (self::has($q, ['status', 'nasaan na', 'ano na', 'approved na', 'pending', 'na approve', 'naaprubahan', 'update sa (request|application)', 'where is my'])
            && self::has($q, ['request', 'application', 'registration', 'aplikasyon', 'status', 'ko', 'my', 'akin', 'aking'])) {
            return self::reply(
                'Para maprotektahan ang iyong personal na impormasyon, mag-sign in sa Senior Portal para makita ang sariling registration o application status.',
                route('login.choice'), [], 'status'
            );
        }

        // Who the OSCA Head is (a "head" word is needed; "Who can register?" is not this).
        if (self::has($q, ['head', 'pinuno', 'namumuno', 'leader', 'director', 'hepe', 'in charge'])
            && !self::has($q, ['register', 'magparehistro', 'apply', 'puwede', 'pwede', 'can'])) {
            return self::oscaHead();
        }

        // A named service: its requirements.
        if ($service = self::findService($q)) {
            return self::serviceReply($service, $servicesUrl);
        }

        // The OSCA ID.
        if (self::has($q, ['osca id', 'senior id', 'senior citizen id', 'id ng senior', 'id card', 'nawala ang id', 'lost id', 'replacement'])) {
            $replacement = collect(ServiceCatalog::all())->first(fn ($s) => !empty($s['visible']) && str_contains(self::normalize($s['title']), 'replacement'));

            return self::reply(
                'Ang OSCA ID ay ibinibigay kapag approved na ang inyong registration. Ang OSCA Office ang gagawa ng ID, at aabisuhan kayo kapag handa na itong kunin sa inyong Barangay.'
                    . ($replacement ? ' Kung nawala o nasira ang ID, mag-apply ng "' . $replacement['title'] . '" sa Services.' : ' Kung nawala o nasira ang ID, magtanong sa OSCA Office para sa kapalit.'),
                $servicesUrl
            );
        }

        // Fees.
        if (self::has($q, ['bayad', 'libre', 'free', 'fee', 'fees', 'may bayad'])) {
            return self::reply('Walang bayad ang pagpaparehistro at ang pag-apply ng serbisyo sa SeniorCare. Mag-ingat sa sinumang humihingi ng bayad.', url('osca'));
        }

        // Who may register, and the age.
        if (self::has($q, ['sino (ang )?(puwede|pwede|maaari|puwedeng|pwedeng|maaaring)', 'who can', 'who may', 'eligible', 'eligibility', 'kwalipikado', 'qualified', 'ilang taon', 'edad', 'age', '59', '58', '50s', 'kulang sa edad', 'hindi pa 60'])) {
            return self::reply(
                'Puwedeng magparehistro ang mga 60 taong gulang pataas na nakatira sa Bansud. Kung kulang pa sa 60, hintayin munang mag-60 bago magparehistro. Puwedeng mag-register online o sa inyong Barangay, at puwedeng tumulong ang kapamilya.',
                route('senior.register')
            );
        }

        // Moving in from another town.
        if (self::has($q, ['transfer', 'lumipat', 'galing sa ibang (bayan|lugar)', 'from another town', 'bagong lipat'])) {
            return self::reply(
                'Kung lumipat kayo mula sa ibang bayan, piliin ang "Transfer" sa Register. Ilagay ang dating OSCA ID kung mayroon. Susuriin ito ng inyong Barangay at bibigyan kayo ng bagong OSCA ID ng Bansud kapag approved.',
                route('senior.register')
            );
        }

        // How to register.
        if (self::has($q, ['register', 'registration', 'magparehistro', 'magpa rehistro', 'mag register', 'magregister', 'sign up', 'signup', 'create account', 'gumawa ng account', 'mag apply bilang senior', 'paano maging member', 'mag member', 'face check', 'liveness', 'selfie'])) {
            return self::reply(
                'Para magparehistro online: (1) piliin kung bago, transfer, o may record na sa OSCA; (2) ilagay ang personal at address details; (3) kunan ang valid ID at gawin ang live face check. Kapag tugma ang identity, saka magpapatuloy sa account setup. Pagkatapos isumite, susuriin ito ng Barangay at maaaring may interview. Kailangang 60 taong gulang pataas.',
                route('senior.register')
            );
        }

        // Social pension and payouts (no amount or date is made up).
        if (self::has($q, ['pension', 'pensyon', 'payout', 'pay out', 'release', 'allowance', 'ayuda', 'magkano', 'how much', 'kailan ang (bigayan|payout|release)', 'bigayan'])) {
            return self::reply(
                'Ang petsa at halaga ng social pension o allowance ay ayon sa opisyal na schedule ng OSCA at ng pamahalaan. Inaanunsyo ito sa Announcements at ipinapaalam sa inyong Barangay; huwag maniwala sa hindi kumpirmadong petsa. Ang naka-sign in na senior ay makakakita ng sariling schedule sa Senior Portal.',
                $portal && Route::has('senior.announcements') ? route('senior.announcements') : url('osca')
            );
        }

        // Health.
        if (self::has($q, ['health', 'kalusugan', 'medical', 'sakit', 'gamot', 'checkup', 'check up'])) {
            return self::reply(
                'Ang naka-sign in na senior ay puwedeng mag-update ng Health Profile sa Senior Portal. Para sa tulong pang-medikal o gamot, tingnan ang mga serbisyo at requirements sa Services.',
                $portal && Route::has('senior.health_profile') ? route('senior.health_profile') : $servicesUrl
            );
        }

        // Requirements in general: pick the service.
        if (self::has($q, ['requirement', 'requirements', 'kailangan', 'kailangang dalhin', 'dokumento', 'document', 'documents', 'what to bring', 'dalhin', 'papeles'])) {
            $titles = self::serviceTitles();
            $answer = 'Nagkakaiba ang requirements depende sa serbisyo. Piliin ang serbisyo para makita ang requirements na nakalista sa system.';
            if ($titles !== []) {
                $answer .= ' Mga aktibong serbisyo: ' . implode(', ', array_slice($titles, 0, 8)) . '.';
            }

            return self::reply($answer, $servicesUrl, [], 'requirements');
        }

        // The list of services.
        if (self::has($q, ['service', 'services', 'serbisyo', 'benefit', 'benefits', 'benepisyo', 'program', 'programs', 'programa', 'ano ang (pwede|puwede|maaari) (kong )?(i ?apply|hingin|makuha)'])) {
            $titles = self::serviceTitles();
            if ($titles === []) {
                return self::reply('Wala pang aktibong serbisyo na nakalista ngayon. Kontakin ang OSCA Bansud para sa pinakabagong impormasyon.', url('osca'));
            }

            return self::reply('Mga aktibong serbisyo ng OSCA: ' . implode(', ', $titles) . '. I-type ang pangalan ng serbisyo para makita ang requirements.', $servicesUrl);
        }

        // Office hours.
        if (self::has($q, ['hours', 'office hours', 'oras', 'anong oras', 'bukas ba', 'sarado', 'open', 'what time', 'schedule ng (office|opisina)'])) {
            $hours = trim((string) SystemSettingsService::get('office_hours'));
            $address = trim((string) SystemSettingsService::get('office_address'));

            return self::reply(
                'Oras ng OSCA Office: ' . ($hours !== '' ? $hours . '.' : 'pakikumpirma sa opisina.') . ($address !== '' ? ' Lokasyon: ' . $address . '.' : ''),
                url('osca')
            );
        }

        // Contact and location.
        if (self::has($q, ['contact', 'phone', 'telepono', 'numero', 'number', 'email', 'address', 'location', 'lokasyon', 'saan', 'where', 'opisina', 'office', 'kontakin', 'tawagan', 'call'])) {
            $phone = trim((string) SystemSettingsService::get('office_phone'));
            $email = trim((string) SystemSettingsService::get('office_email'));
            $details = array_filter([
                trim((string) SystemSettingsService::get('office_address')),
                $phone !== '' ? 'Telepono: ' . $phone : null,
                $email !== '' ? 'Email: ' . $email : null,
            ]);

            return self::reply(
                'OSCA Bansud' . ($details ? ': ' . implode('. ', $details) : '') . '. Nasa OSCA page ang directory at iba pang detalye.',
                url('osca')
            );
        }

        // About OSCA.
        if (self::has($q, ['ano ang osca', 'what is osca', 'tungkol sa osca', 'about osca', 'osca', 'seniorcare', 'ano ito', 'what is this'])) {
            return self::reply(
                'Ang OSCA (Office for Senior Citizens Affairs) ng Bansud ang tanggapan para sa mga senior citizen: registration at OSCA ID, mga serbisyo at tulong, at mga anunsyo. Ang SeniorCare ang online system nito para makapag-register, makapag-apply ng serbisyo, at masubaybayan ang request.',
                url('osca')
            );
        }

        $example = self::serviceTitles()[0] ?? null;

        return self::reply(
            'Pasensya po, hindi ko pa alam ang sagot diyan. Subukang itanong sa ibang salita, halimbawa: "Paano magparehistro?", '
                . ($example ? '"Requirements ng ' . $example . '", ' : '') . 'o "Saan ang OSCA Office?". Puwede rin kayong pumili sa menu o pumunta sa OSCA Office.',
            url('osca'), [], null, true
        );
    }

    private static function oscaHead(): array
    {
        $members = OscaDirectory::officeMembers()->get('office_leader', collect());
        $head = $members->first(fn ($member) => filled($member->member_name ?? null)
            && (self::normalize((string) ($member->position ?? '')) === 'osca head'
                || ($member->position_key ?? null) === 'osca_head'));

        if (!$head) {
            return self::reply('Wala pang aktibong OSCA Head na nakalista sa OSCA directory. Bisitahin ang OSCA information page o magtanong direkta sa opisina.', url('osca'));
        }

        return self::reply('Ayon sa kasalukuyang OSCA Bansud directory, ang OSCA Head ay ' . $head->member_name . '.', url('osca'));
    }

    /**
     * The service the question names: its whole title, or its distinctive words ("burial" for Burial Assistance).
     * The best match wins; none when no distinctive word is there.
     */
    private static function findService(string $q): ?array
    {
        $best = null;
        $bestScore = 0;
        $padded = ' ' . $q . ' ';
        foreach (ServiceCatalog::all() as $service) {
            if (array_key_exists('visible', $service) && empty($service['visible'])) {
                continue;
            }
            $title = self::normalize((string) $service['title']);
            if ($title === '') {
                continue;
            }
            if (str_contains($padded, ' ' . $title . ' ')) {
                $score = 100 + strlen($title);
            } else {
                $key = array_values(array_filter(explode(' ', $title), fn ($w) => strlen($w) >= 3 && !in_array($w, self::FILLER, true)));
                if (!$key) {
                    continue;
                }
                $hits = count(array_filter($key, fn ($w) => str_contains($padded, ' ' . $w . ' ')
                    || (strlen($w) >= 5 && str_contains($padded, ' ' . substr($w, 0, -1)))));
                $score = $hits ? ($hits / count($key)) * 50 + $hits : 0;
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $service;
            }
        }

        return $bestScore >= 25 ? $best : null;
    }

    private static function serviceReply(array $service, string $servicesUrl): array
    {
        $details = [$service['title'] . '.'];
        if (filled($service['description'] ?? null)) {
            $details[] = trim((string) $service['description']);
        }
        if (!empty($service['requirements'])) {
            $details[] = 'Mga requirement na nakalista: ' . implode(', ', $service['requirements']) . '.';
        } else {
            $details[] = 'Walang requirement na nakalista sa system para sa serbisyong ito; kumpirmahin sa OSCA bago mag-apply.';
        }
        if (!empty($service['age_label']) && $service['age_label'] !== 'All ages') {
            $details[] = 'Edad na nakalista: ' . $service['age_label'] . '.';
        }
        if (filled($service['office'] ?? null)) {
            $details[] = 'Tanggapan: ' . $service['office'] . '.';
        }
        if (filled($service['location'] ?? null)) {
            $details[] = 'Lokasyon: ' . $service['location'] . '.';
        }

        return self::reply(implode(' ', $details), $servicesUrl);
    }

    private static function serviceTitles(): array
    {
        return array_values(array_map(fn ($service) => $service['title'],
            array_filter(ServiceCatalog::all(), fn ($s) => !array_key_exists('visible', $s) || !empty($s['visible']))));
    }

    /** Whole-word (or whole-phrase) match; a phrase may be a small regex. */
    private static function has(string $text, array $phrases): bool
    {
        $text = ' ' . $text . ' ';
        foreach ($phrases as $phrase) {
            if (preg_match('/ ' . $phrase . ' /', $text)) {
                return true;
            }
        }

        return false;
    }

    private static function routeOr(string $name, string $fallback): string
    {
        return Route::has($name) ? route($name) : $fallback;
    }

    private static function normalize(string $text): string
    {
        $text = Str::ascii(Str::lower(trim($text)));
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    /** $menu: the chat window offers its menu again (a greeting, thanks, or no answer). */
    private static function reply(string $answer, ?string $url, array $links = [], ?string $guide = null, bool $menu = false): array
    {
        return [
            'answer' => $answer,
            // No link for a greeting or thanks.
            'link' => $url ? ['label' => 'Tingnan ang detalye', 'url' => $url] : null,
            'links' => $links,
            'guide' => $guide,
            'menu' => $menu,
        ];
    }
}

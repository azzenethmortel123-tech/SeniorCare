<?php

namespace App\Services;

use Illuminate\Support\Str;

class AssistantKnowledge
{
    /** Answer public OSCA questions using only published system data and curated guidance. */
    public static function answer(string $question): array
    {
        $question = self::normalize($question);

        if (self::contains($question, ['status', 'pending', 'approved', 'rejected'])
            && self::contains($question, ['request', 'application', 'registration', 'status', 'aking', 'my', 'ko'])) {
            return self::reply(
                'Para maprotektahan ang iyong personal na impormasyon, mag-sign in sa Senior Portal para makita ang sariling registration o application status.',
                route('login.choice')
            );
        }

        if (self::isOsCaHeadQuestion($question)) {
            $members = OscaDirectory::officeMembers()->get('office_leader', collect());
            $head = $members->first(fn ($member) => filled($member->member_name ?? null)
                && (self::normalize((string) ($member->position ?? '')) === 'osca head'
                    || ($member->position_key ?? null) === 'osca_head'));

            if (!$head) {
                return self::reply(
                    'Wala pang aktibong OSCA Head na nakalista sa OSCA directory. Bisitahin ang OSCA information page o magtanong direkta sa opisina.',
                    url('osca')
                );
            }

            return self::reply(
                'Ayon sa kasalukuyang OSCA Bansud directory, ang OSCA Head ay ' . $head->member_name . '.',
                url('osca')
            );
        }

        if (self::contains($question, ['payout', 'release', 'pension schedule', 'next pension', 'sunod na pension'])) {
            return self::reply(
                'Nagbabago ang petsa ng payout ayon sa opisyal na schedule; huwag umasa sa hindi kumpirmadong petsa. Tingnan ang pinakabagong anunsyo o kontakin ang OSCA Bansud para makumpirma.',
                url('osca')
            );
        }

        foreach (ServiceCatalog::all() as $slug => $service) {
            $title = self::normalize((string) $service['title']);
            if ($title !== '' && str_contains($question, $title)) {
                return self::serviceReply($service);
            }
        }

        if (self::contains($question, ['register', 'registration', 'mag register', 'magparehistro', 'apply', 'application form', 'account creation', 'create account', 'eligibility', 'eligible', 'kwalipikado', '60 years', '60 anyos', 'face check', 'liveness', 'selfie', 'identity verification'])) {
            return self::reply(
                'Para magparehistro, kailangang 60 taong gulang pataas. Sa online registration, ilagay muna ang personal at address details, i-upload ang valid ID, at kumpletuhin ang live face check. Kapag tugma ang identity, saka magpapatuloy sa account setup. Pagkatapos isumite, susuriin ito ng Barangay/OSCA at maaaring kailanganin ang interview.',
                route('senior.register')
            );
        }

        if (self::contains($question, ['requirement', 'kailangan', 'dokumento', 'document', 'what to bring', 'dalhin'])) {
            $services = array_values(array_map(
                fn ($service) => $service['title'],
                ServiceCatalog::all()
            ));
            $answer = 'Nagkakaiba ang requirements depende sa serbisyo. Sabihin ang pangalan ng serbisyo para maibigay ko ang requirements na nakalista sa system.';
            if ($services !== []) {
                $answer .= ' Mga aktibong serbisyo: ' . implode(', ', array_slice($services, 0, 8)) . '.';
            }

            return self::reply($answer, url('services'));
        }

        if (self::contains($question, ['service', 'services', 'serbisyo', 'benefit', 'benepisyo', 'program'])) {
            $services = array_values(array_map(
                fn ($service) => $service['title'],
                ServiceCatalog::all()
            ));

            if ($services === []) {
                return self::reply('Wala pang aktibong serbisyo na nakalista ngayon. Kontakin ang OSCA Bansud para sa pinakabagong impormasyon.', url('osca'));
            }

            $shown = array_slice($services, 0, 8);
            $answer = 'Kabilang sa mga aktibong serbisyong nakalista ng OSCA ang: ' . implode(', ', $shown) . '.';
            if (count($services) > count($shown)) {
                $answer .= ' Tingnan ang Services page para sa iba pang serbisyo.';
            } else {
                $answer .= ' Buksan ang Services page para makita ang detalye at requirements.';
            }

            return self::reply($answer, url('services'));
        }

        if (self::contains($question, ['health profile', 'health', 'kalusugan', 'medical'])) {
            return self::reply(
                'Maaaring i-update ng naka-sign-in na senior ang Health Profile sa Senior Portal. Para sa medical assistance, tingnan ang aktibong serbisyo at requirements sa Services page.',
                route('login.choice')
            );
        }

        if (self::contains($question, ['hours', 'office hours', 'oras', 'anong oras', 'schedule ng office', 'bukas ba', 'open', 'what time'])) {
            $hours = trim((string) SystemSettingsService::get('office_hours'));
            $address = trim((string) SystemSettingsService::get('office_address'));

            return self::reply(
                'Oras ng OSCA: ' . ($hours !== '' ? $hours : 'mangyaring kumpirmahin sa opisina.')
                    . ($address !== '' ? ' Lokasyon: ' . $address . '.' : ''),
                url('osca')
            );
        }

        if (self::contains($question, ['contact', 'phone', 'telephone', 'email', 'address', 'location', 'where', 'saan', 'lokasyon', 'kontakin'])) {
            $details = array_filter([
                trim((string) SystemSettingsService::get('office_address')),
                trim((string) SystemSettingsService::get('office_phone')) !== '' ? 'Telepono: ' . trim((string) SystemSettingsService::get('office_phone')) : null,
                trim((string) SystemSettingsService::get('office_email')) !== '' ? 'Email: ' . trim((string) SystemSettingsService::get('office_email')) : null,
            ]);

            return self::reply(
                'OSCA Bansud: ' . implode('. ', $details) . '. Bisitahin ang OSCA information page para sa directory at iba pang detalye.',
                url('osca')
            );
        }

        if (self::contains($question, ['what is osca', 'what does osca do', 'ano ang osca', 'ano ginagawa ng osca', 'function ng osca', 'tungkol sa osca', 'osca bansud'])) {
            return self::reply(
                'Ang OSCA (Office for Senior Citizens Affairs) ng Bansud ang tanggapan na nagbibigay-gabay sa mga senior citizen tungkol sa registration, serbisyo, at mga programang nakalista ng opisina. Makikita sa OSCA page ang kasalukuyang directory at contact details.',
                url('osca')
            );
        }

        return self::reply(
            'Makakatulong ako sa tanong tungkol sa OSCA Head, registration, aktibong serbisyo at requirements, office hours, o contact details. Halimbawa: “Sino ang OSCA Head?” o “Ano ang requirements ng [pangalan ng serbisyo]?”',
            url('osca')
        );
    }

    private static function serviceReply(array $service): array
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

        return self::reply(implode(' ', $details), url('services'));
    }

    private static function isOsCaHeadQuestion(string $question): bool
    {
        return self::contains($question, ['osca'])
            && self::contains($question, ['sino', 'who', 'head', 'pinuno', 'namumuno', 'leader', 'lead', 'director']);
    }

    private static function contains(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private static function normalize(string $text): string
    {
        $text = Str::ascii(Str::lower(trim($text)));
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    private static function reply(string $answer, string $url): array
    {
        return [
            'answer' => $answer,
            'link' => ['label' => 'Tingnan ang detalye', 'url' => $url],
        ];
    }
}

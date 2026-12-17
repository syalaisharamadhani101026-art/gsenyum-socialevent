<?php

namespace App\Support;

use App\Models\EventSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class EventHelp
{
    public const PUBLIC_INTENTS = ['list', 'schedule', 'location', 'price', 'quota', 'registration', 'reservation', 'banquet', 'overview'];

    public function __construct(private GeminiEventClassifier $gemini) {}

    /** @param array{message: string, context_slug?: string|null, page_context_slug?: string|null, selected_slug?: string|null} $data
     * @param  array{slug?: string|null, intent?: string, expires_at?: int}  $conversation
     */
    public function answer(array $data, array $conversation = []): array
    {
        $rawMessage = trim($data['message']);
        $validConversation = is_int($conversation['expires_at'] ?? null) && $conversation['expires_at'] > now()->timestamp;
        $lastIntent = $validConversation && in_array($conversation['intent'] ?? '', self::PUBLIC_INTENTS, true) ? $conversation['intent'] : null;
        $slug = array_key_exists('context_slug', $data) ? $data['context_slug'] : ($validConversation ? ($conversation['slug'] ?? null) : null);
        $context = is_string($slug) ? $this->publicSchedule($slug) : null;
        $selected = ! empty($data['selected_slug']) ? $this->publicSchedule($data['selected_slug']) : null;
        if ($this->restrictedQuestion($rawMessage)) {
            return $this->outOfScope($context?->slug, $rawMessage);
        }
        if ($this->privateQuestion($rawMessage)) {
            return $this->reply('Saya tidak dapat melihat pesanan, status bayar, atau data peserta melalui chat. Gunakan Cek Reservasi dengan kode reservasi dan email pembeli.', 'order', $context?->slug,
                links: [['label' => 'Cek Reservasi', 'url' => route('reservations.lookup')]]);
        }
        if ($this->greetingQuestion($rawMessage)) {
            return $this->greetingReply($rawMessage, $context?->slug);
        }
        if ($this->thanksQuestion($rawMessage)) {
            return $this->thanksReply($rawMessage, $context?->slug);
        }
        $message = $this->stripLeadingGreeting($rawMessage);
        if ($this->greetingQuestion($message)) {
            return $this->greetingReply($rawMessage, $context?->slug);
        }
        if ($this->thanksQuestion($message)) {
            return $this->thanksReply($rawMessage, $context?->slug);
        }
        if ($this->hotelInfoQuestion($message)) {
            return $this->hotelContactReply($message, $rawMessage, $context?->slug);
        }
        if ($this->paymentInfoQuestion($message)) {
            return $this->reply(
                'Pembayaran reservasi dilakukan setelah Anda mengonfirmasi pemesanan melalui Midtrans Sandbox (mendukung transfer bank/Virtual Account, QRIS, e-wallet, dan kartu) langsung dari halaman detail reservasi. Simpan kode reservasi dan email pembeli untuk memantau statusnya di Cek Reservasi.',
                'reservation',
                $context?->slug,
                links: [['label' => 'Cek Reservasi', 'url' => route('reservations.lookup')], $this->csLink($rawMessage)]
            );
        }
        if (($banquetTopic = $this->banquetTopic($message)) !== null) {
            return $this->banquetReply($banquetTopic, $context?->slug, $rawMessage);
        }
        $localIntent = $this->intent($message);
        if ($localIntent === 'price' && array_key_exists('page_context_slug', $data)) {
            $slug = $data['page_context_slug'];
            $context = is_string($slug) ? $this->publicSchedule($slug) : null;
        }
        if ($localIntent === 'list') {
            return $this->publicList();
        }
        if ($localIntent === 'reservation' && ! $this->terms($message) && ! $context && ! $selected) {
            return $this->reply('Reservasi dilakukan tanpa akun. Pilih jadwal di katalog, buka detail acara dan klik Reservasi jika pendaftaran dibuka serta kuota tersedia. Tentukan jumlah tiket, isi kontak pembeli dan satu nama pemegang untuk setiap tiket, periksa ringkasan, lalu konfirmasi. Lanjutkan pembayaran dari detail reservasi. Simpan kode dan email pembeli untuk Cek Reservasi.', 'reservation', null,
                links: [['label' => 'Cek Reservasi', 'url' => route('reservations.lookup')]]);
        }
        $genericEventIntent = in_array($localIntent, ['schedule', 'price', 'quota', 'location', 'registration'], true)
            && ! $this->terms($message) && ! preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $message);
        if ($genericEventIntent) {
            if ((! empty($data['selected_slug']) && ! $selected) || ($slug && ! $context && ! $selected)) {
                return $this->notFound(message: $message);
            }
            $candidates = $selected || $context ? collect([$selected ?? $context])
                : EventSchedule::offeredToCustomer()->select(['id', 'slug', 'title', 'category', 'date', 'location'])
                    ->orderBy('date')->orderBy('start_time')->orderBy('id')->limit(config('event_help.max_candidates'))->get();
            if ($candidates->isEmpty()) {
                return $this->reply('Saat ini belum ada acara yang bisa dipesan bulan ini.', $localIntent, null);
            }
        } else {
            $candidates = $this->candidates($message);
        }
        foreach ([$context, $selected] as $extra) {
            if ($extra && ! $candidates->contains('id', $extra->id)) {
                $candidates->push($extra);
            }
        }
        $localMatches = $this->matches($candidates, $message);
        if ($candidates->isEmpty()) {
            return $this->notFound(message: $message);
        }
        $publicInput = $candidates->values()->map(fn (EventSchedule $schedule, int $index): array => [
            'ref' => 'e'.($index + 1), 'title' => $schedule->title, 'category' => $schedule->category,
            'date' => $schedule->date->format('Y-m-d'), 'location' => $schedule->location,
        ])->all();
        $refs = $candidates->values()->mapWithKeys(fn (EventSchedule $schedule, int $index): array => ['e'.($index + 1) => $schedule]);
        $contextRef = $context ? $refs->search(fn (EventSchedule $schedule): bool => $schedule->id === $context->id) : null;
        $history = is_array($data['history'] ?? null) ? array_values($data['history']) : [];
        $model = $localIntent === null ? $this->gemini->classify($message, $publicInput, is_string($contextRef) ? $contextRef : null, $lastIntent, $history) : null;
        $geminiReply = $model !== null ? $this->gemini->lastReply() : null;
        if ($model && $model['event_query'] !== '' && (! str_contains($this->normal($message), $this->normal($model['event_query'])) || ! $this->terms($model['event_query']))) {
            $model = null;
            $geminiReply = null;
            $this->gemini->rejectSelection();
        }
        $fallback = $localIntent === null && $model === null;
        $intent = $localIntent ?? ($model['intent'] ?? null);
        if ($intent === 'banquet') {
            return $this->banquetReply('all', $context?->slug, $rawMessage, $geminiReply);
        }
        if ($intent === 'list') {
            if ($localMatches->isEmpty()) {
                return $this->publicList($geminiReply);
            }
            $intent = 'overview';
        }
        if (in_array($intent, ['order', 'out_of_scope'], true)) {
            return $intent === 'order'
                ? $this->reply('Periksa pesanan dan pembayaran melalui Cek Reservasi. Chat ini hanya membantu informasi acara publik.', 'order', $context?->slug,
                    links: [['label' => 'Cek Reservasi', 'url' => route('reservations.lookup')]])
                : $this->outOfScope($context?->slug, $rawMessage, $geminiReply);
        }
        if (! in_array($intent, self::PUBLIC_INTENTS, true)) {
            $intent = $localMatches->isNotEmpty() ? 'overview' : ($selected ? ($lastIntent ?? 'overview') : null);
        }
        if ($intent === null) {
            $unknownMessage = $geminiReply
                ?? 'Saya belum menangkap maksud pertanyaan tersebut. Untuk saat ini saya membantu informasi Social Event & Paket Banquet—Anda bisa pilih topik cepat di bawah atau langsung chat CS kami.';

            return $this->reply($unknownMessage, 'unknown', $context?->slug, fallback: $fallback, links: [$this->csLink($rawMessage)]);
        }
        $modelMatches = collect();
        $query = $model['event_query'] ?? '';
        if ($query !== '' && str_contains($this->normal($message), $this->normal($query)) && $this->terms($query)) {
            $suggestions = collect($model['event_refs'])->map(fn (string $ref) => $refs->get($ref))->filter();
            $evidence = $this->matches($candidates, $query);
            if ($evidence->pluck('id')->intersect($suggestions->pluck('id'))->isNotEmpty()) {
                $modelMatches = $evidence;
            }
        }
        if ($modelMatches->isNotEmpty()) {
            $chosen = $modelMatches;
        } elseif ($localMatches->isNotEmpty()) {
            // A partial title shared by several schedules must remain a choice, never an arbitrary model pick.
            $chosen = $localMatches;
        } elseif ($model !== null && in_array($intent, ['overview', 'location'], true) && $geminiReply !== null && empty($model['event_refs']) && $query === '' && empty($data['selected_slug']) && ! preg_match('/\b(?:acara|event)\s+(?:ini|itu|tersebut)\b/iu', $message) && ! preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $message)) {
            $links = preg_match('/\b(?:maps?|gmaps|peta|shareloc|rute|arah|alamat|lokasi|wisata|tugu|malioboro|hotel|parkir)\b/iu', $rawMessage)
                ? [$this->mapsLink(), $this->csLink($rawMessage)]
                : [$this->csLink($rawMessage)];

            return $this->reply($geminiReply, 'overview', null, $fallback, links: $links);
        } elseif ($this->terms($message) && preg_match('/\b(acara|event|judul|workshop|gala|reuni|tentang|untuk)\b/iu', $message)) {
            return $this->notFound($fallback, $rawMessage);
        } elseif (! empty($data['selected_slug']) && ! $selected) {
            return $this->notFound($fallback, $rawMessage);
        } elseif ($selected || $context) {
            $chosen = collect([$selected ?? $context]);
        } elseif ($slug) {
            return $this->notFound($fallback, $rawMessage);
        } elseif ($intent === 'overview' && ! preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $message)) {
            $overviewMessage = $geminiReply
                ?? 'Saya siap membantu seputar jadwal acara, lokasi, harga tiket, sisa kuota, cara reservasi, maupun paket banquet. Silakan sebutkan nama acaranya, pilih tombol cepat di bawah, atau hubungi CS kami jika ingin berbicara langsung dengan admin.';

            return $this->reply(
                $overviewMessage,
                'overview',
                null,
                $fallback,
                links: [$this->csLink($rawMessage)]
            );
        } elseif ($localIntent === null && in_array($intent, ['schedule', 'price', 'quota', 'location', 'registration'], true) && ! $this->terms($message) && ! preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $message)) {
            $offered = EventSchedule::offeredToCustomer()->select(['id', 'slug', 'title', 'category', 'date', 'location'])
                ->orderBy('date')->orderBy('start_time')->orderBy('id')->limit(config('event_help.max_candidates'))->get();
            if ($offered->isEmpty()) {
                return $this->reply('Saat ini belum ada acara yang bisa dipesan bulan ini.', $intent, null, $fallback);
            }
            $chosen = $offered;
        } else {
            $chosen = $candidates;
        }
        if (in_array($localIntent, ['schedule', 'price', 'quota', 'location', 'registration'], true) && $chosen->count() > 1 && ! preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $message)) {
            $relevant = EventSchedule::offeredToCustomer()->whereIn('id', $chosen->pluck('id'))->get();
            if ($relevant->isNotEmpty()) {
                $chosen = $relevant;
            }
        }
        $current = EventSchedule::visibleToCustomer()->withAvailability()->whereIn('id', $chosen->pluck('id'))
            ->orderBy('date')->orderBy('start_time')->orderBy('id')->get();
        if ($current->isEmpty()) {
            return $this->notFound($fallback, $rawMessage);
        }
        if ($current->count() > 1) {
            $prompt = match ($intent) {
                'price' => 'Harga tiket acara yang mana? Pilih nama dan tanggal pelaksanaan berikut.',
                'schedule' => 'Jadwal acara yang mana? Pilih nama dan tanggal pelaksanaan berikut.',
                'quota' => 'Kuota acara yang mana? Pilih nama dan tanggal pelaksanaan berikut.',
                'location' => 'Lokasi acara yang mana? Pilih nama dan tanggal pelaksanaan berikut.',
                'registration' => 'Status pendaftaran acara yang mana? Pilih nama dan tanggal pelaksanaan berikut.',
                default => $geminiReply ?? 'Ada beberapa jadwal yang cocok. Pilih nama dan tanggal acara berikut. Pilihan lain dapat dilihat di katalog.',
            };

            return [...$this->reply($prompt, $intent, null, $fallback),
                'choices' => $this->formatChoices($current->take(6))];
        }
        $schedule = $current->first();
        $event = EventCatalog::present($schedule);
        $price = 'Rp '.number_format($event['price'], 0, ',', '.').' per tiket';
        $availability = $event['status'] === EventSchedule::CLOSED ? 'Pendaftaran Ditutup. Reservasi baru tidak tersedia.'
            : ($event['available'] > 0 ? 'Pendaftaran dibuka, tersedia '.$event['available'].' dari '.$event['capacity'].' tiket.' : 'Kuota penuh. Reservasi baru tidak tersedia.');
        $date = $schedule->date->locale('id')->translatedFormat('l, j F Y');
        $description = is_string($event['description'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $event['description'])) : '';
        $overviewText = $geminiReply !== null
            ? $geminiReply.' '.$availability
            : ($description !== ''
                ? $event['title'].': '.Str::limit($description, 220).' '.$availability
                : 'Berikut informasi terbaru '.$event['title'].'. '.$availability);
        $answer = match ($intent) {
            'price' => ($geminiReply !== null ? $geminiReply.' ' : '').'Harga tiket '.$event['title'].' '.$price.'.'.($event['status'] === EventSchedule::CLOSED ? ' '.$availability : ''),
            'quota', 'registration' => ($geminiReply !== null ? $geminiReply.' ' : '').$event['title'].': '.$availability,
            'location' => ($geminiReply !== null ? $geminiReply.' ' : '').$event['title'].' berlokasi di '.$event['location'].'.',
            'schedule' => ($geminiReply !== null ? $geminiReply.' ' : '').$event['title'].' dijadwalkan '.$date.', '.$event['time'].'.',
            'reservation' => ($geminiReply !== null ? $geminiReply.' ' : '').'Reservasi dilakukan tanpa akun: buka detail acara, pilih jumlah tiket, isi kontak pembeli dan satu nama pemegang untuk setiap tiket, lalu periksa ringkasan dan konfirmasi. Lanjutkan pembayaran dari detail reservasi; status pesanan dapat diperiksa lewat Cek Reservasi. '.$availability,
            default => $overviewText,
        };
        $extraLinks = $intent === 'location' ? [$this->mapsLink()] : [];

        return [...$this->reply($answer, $intent, $schedule->slug, $fallback, links: $extraLinks), 'events' => [[
            'slug' => $schedule->slug, 'title' => $event['title'], 'date_label' => $date, 'time' => $event['time'],
            'location' => $event['location'], 'price' => $event['price'], 'price_label' => $price,
            'available' => $event['available'], 'capacity' => $event['capacity'], 'status' => $event['status'], 'registration_label' => $availability,
            'url' => route('events.show', $schedule->slug),
            'reservation_url' => $event['status'] === EventSchedule::PUBLISHED && $event['available'] > 0 ? route('reservations.create', $schedule->slug) : null,
        ]]];
    }

    private function publicList(?string $intro = null): array
    {
        $schedules = EventSchedule::offeredToCustomer()->withAvailability()->orderBy('date')->orderBy('start_time')->orderBy('id')->limit(6)->get();

        return [...$this->reply($schedules->isEmpty()
            ? 'Saat ini belum ada acara yang bisa dipesan bulan ini.'
            : ($intro ?? 'Berikut acara yang bisa dipesan bulan ini. Pilih acara untuk informasi lebih lengkap; daftar lengkap dapat dilihat di katalog.'), 'list', null),
            'choices' => $this->formatChoices($schedules)];
    }

    /** @return array<int, array<string, mixed>> */
    private function formatChoices(Collection $schedules): array
    {
        return $schedules->map(fn (EventSchedule $schedule): array => [
            'slug' => $schedule->slug, 'title' => $schedule->title,
            'date_label' => $schedule->date->locale('id')->translatedFormat('j F Y'),
            'status_label' => $schedule->statusLabel(), 'url' => route('events.show', $schedule->slug),
            'price' => $schedule->price, 'price_label' => 'Rp '.number_format($schedule->price, 0, ',', '.').' per tiket',
            'available' => $schedule->publicAvailableSeats(), 'capacity' => $schedule->capacity,
        ])->all();
    }

    private function greetingQuestion(string $message): bool
    {
        $greetingCore = '(?:h+a+l+o+|h+e+l+o+|h+a+i+|h+i+|h+e+y+|h+e+i+|h+o+l+a+|ass?alam\w*(?:\s+wr\.?\s*wb\.?)?|wa[\'’]?alaikum\w*|salam|selamat\s+(?:pagi|siang|sore|malam|datang)|pagi|siang|sore|malam|permisi|punten|kulonuwun)';
        $honorific = '(?:\s+(?:kak|min|admin|bot|senyum(?:\s+bot)?|cs|semua|all|guys|pak|bu|mas|mbak|hotel|grand\s+senyum))*';
        $capabilityCore = '(?:p|tes+|test|cek|ping|help|bantuan|menu|mulai|start|apa\s+kabar|kabar\s+baik|siapa\s+(?:kamu|anda|ini)|(?:kamu|anda)\s+siapa|nama\s+(?:kamu|anda)\s+siapa|(?:kamu\s+)?bisa\s+(?:bantu\s+)?apa(?:\s+(?:aja|saja))?|fitur(?:nya)?\s+apa(?:\s+(?:aja|saja))?|(?:mau|ingin|ijin|izin|boleh)\s+(?:tanya|bertanya|nanya)|senyum\s+bot)';

        if (preg_match('/^'.$greetingCore.$honorific.'[\s,!?.]*$/iu', $message)) {
            return true;
        }

        if (preg_match('/^'.$capabilityCore.$honorific.'[\s,!?.]*$/iu', $message)) {
            return true;
        }

        return (bool) preg_match('/^'.$greetingCore.$honorific.'[\s,!?.]+'.$capabilityCore.$honorific.'[\s,!?.]*$/iu', $message);
    }

    private function thanksQuestion(string $message): bool
    {
        return (bool) preg_match('/^(?:(?:oke+|ok|sip|siap|baik|mantap|bagus)\s+)?(?:terima\s*kasih(?:\s+banyak)?|makasih?(?:\s+(?:banyak|infonya))?|mks|thx|thanks(?:\s+a\s+lot)?|thank\s*you|oke+|ok|sip|siap|sampai\s+jumpa|bye+|dadah)(?:\s+(?:kak|min|admin|bot|senyum|ya|infonya)){0,3}[.! ]*$/iu', $message);
    }

    private function stripLeadingGreeting(string $message): string
    {
        $greetingPrefix = '/^(?:h+a+l+o+|h+e+l+o+|h+a+i+|h+i+|h+e+y+|h+e+i+|h+o+l+a+|ass?alam\w*(?:\s+wr\.?\s*wb\.?)?|selamat\s+(?:pagi|siang|sore|malam)|permisi|punten)(?:\s+(?:kak|min|admin|bot|senyum(?:\s+bot)?|cs|pak|bu|mas|mbak)){0,2}[\s,!?.]+(.+)$/iu';
        if (preg_match($greetingPrefix, $message, $match)) {
            $rest = trim($match[1]);
            if ($rest !== '') {
                return $rest;
            }
        }

        return $message;
    }

    private function greetingReply(string $message, ?string $context, bool $fallback = false): array
    {
        $hour = now('Asia/Jakarta')->hour;
        $period = $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));
        $offeredCount = EventSchedule::offeredToCustomer()->count();
        $catalogHint = $offeredCount > 0
            ? " Saat ini ada {$offeredCount} jadwal social event bulan ini yang siap dipesan."
            : ' Anda juga bisa menanyakan info paket Banquet yang tersedia atau cara reservasi.';

        $reply = match (true) {
            (bool) preg_match('/\b(?:apa\s+kabar|kabar\s+baik)\b/iu', $message) => "Kabar baik, terima kasih sudah menyapa! 😊 Saya Senyum Bot, siap membantu info jadwal acara, harga tiket, kuota, hingga paket banquet.{$catalogHint}",
            (bool) preg_match('/\b(?:siapa\s+(?:kamu|anda|ini)|(?:kamu|anda)\s+siapa|nama\s+(?:kamu|anda)\s+siapa)\b/iu', $message) => "Saya Senyum Bot, asisten virtual Grand Senyum Hotel Yogyakarta. Anda bisa menanyakan jadwal acara, harga tiket, sisa kuota, cara reservasi, maupun paket banquet di sini.{$catalogHint}",
            (bool) preg_match('/\b(?:bisa\s+(?:bantu\s+)?apa|fitur(?:nya)?\s+apa|help|bantuan|menu)\b/iu', $message) => "Saya bisa membantu cek jadwal acara, lokasi, harga tiket, kuota tersedia, panduan reservasi tanpa akun, serta info paket banquet (Wedding, Birthday, & Meeting).{$catalogHint} Ketik pertanyaan Anda atau pilih tombol cepat di bawah.",
            (bool) preg_match('/\b(?:ass?alam\w*|wa[\'’]?alaikum\w*)\b/iu', $message) => "Wa'alaikumussalam warahmatullahi wabarakatuh. Selamat {$period}! Ada informasi acara atau paket banquet Grand Senyum Hotel yang ingin Anda tanyakan?{$catalogHint}",
            (bool) preg_match('/^(?:p|tes+|test|cek|ping)[.!? ]*$/iu', $message) => "Bot aktif dan siap membantu! 😊 Silakan tanya jadwal acara, harga tiket, kuota, cara reservasi, atau paket banquet.{$catalogHint}",
            default => $this->pickVariant($message, [
                "Halo, selamat {$period}! 👋 Saya Senyum Bot dari Grand Senyum Hotel Yogyakarta. Mau cari info jadwal acara, harga tiket, kuota, atau paket banquet?{$catalogHint}",
                "Hai! Selamat {$period} dan selamat datang di Grand Senyum Hotel Yogyakarta.✨ Silakan tanya seputar acara bulan ini, cara reservasi, atau paket banquet ya.{$catalogHint}",
                "Selamat {$period}! Senang bisa membantu Anda di Grand Senyum Hotel Yogyakarta.{$catalogHint} Pilih pertanyaan cepat di bawah atau ketik nama acara yang Anda cari.",
            ]),
        };

        return $this->reply($reply, 'overview', $context, $fallback);
    }

    private function thanksReply(string $message, ?string $context): array
    {
        $reply = $this->pickVariant($message, [
            'Sama-sama! Senang bisa membantu. Kalau masih ada yang ingin ditanyakan soal acara atau paket banquet, langsung chat saja ya.',
            'Dengan senang hati! Jangan ragu bertanya lagi kapan saja jika butuh info jadwal, tiket, atau reservasi.',
            'Terima kasih kembali! Semoga momen Anda di Grand Senyum Hotel Yogyakarta berjalan berkesan. 😊',
        ]);

        return $this->reply($reply, 'overview', $context);
    }

    private function hotelContactReply(string $message, string $rawMessage, ?string $context): array
    {
        $intro = match (true) {
            (bool) preg_match('/\b(?:maps?(?:nya)?|google\s*maps|gmaps|peta(?:nya)?|share\s*loc|shareloc|rute|petunjuk\s+arah)\b/iu', $message) => 'Tentu! Lokasi Grand Senyum Hotel Yogyakarta sudah tersedia di Google Maps. Anda bisa langsung klik tombol 📍 Buka di Google Maps di bawah ini:',
            (bool) preg_match('/\b(?:admin(?:nya)?|\bcs(?:nya)?\b|customer\s+service|staf(?:nya)?|staff|petugas(?:nya)?|resepsionis|pengelola|hub(?:ung(?:i|in))?|chat|kemana|ke\s+mana|lewat\s+mana|via\s+apa)\b/iu', $message) => 'Untuk berbicara langsung dengan Admin / Customer Service Grand Senyum Hotel Yogyakarta (aktif 24 jam), silakan klik tombol WhatsApp di bawah atau hubungi:',
            (bool) preg_match('/\b(?:alamat(?:nya)?|lokasi|dimana|di\s+mana)\b/iu', $message) => 'Grand Senyum Hotel Yogyakarta berlokasi di pusat Kota Yogyakarta. Berikut alamat, Google Maps, dan kontak resmi kami:',
            default => 'Berikut kontak resmi dan lokasi Grand Senyum Hotel Yogyakarta (layanan resepsionis & CS aktif 24 jam):',
        };

        return $this->reply(
            "{$intro}\n• WhatsApp CS: 0821-3547-7676\n• Telepon: (0274) 566306\n• Email: grandsenyum@gmail.com\n• Alamat: Jl. Pangeran Diponegoro No. 27, Gowongan, Jetis, Kota Yogyakarta 55232",
            'overview',
            $context,
            links: [$this->mapsLink(), $this->csLink($rawMessage)]
        );
    }

    private function paymentInfoQuestion(string $message): bool
    {
        return (bool) preg_match('/\b(?:cara\s+(?:bayar|membayar|pembayaran)|metode\s+pembayaran|bayar(?:nya)?\s+(?:pakai|pake|via|lewat|menggunakan)|bisa\s+(?:bayar\s+)?(?:qris|transfer|va|virtual\s+account|kartu|gopay|ovo|dana)|pembayaran\s+(?:pakai|via|lewat))\b/iu', $message);
    }

    /** @param array<int, string> $variants */
    private function pickVariant(string $seed, array $variants): string
    {
        $index = abs(crc32(mb_strtolower($seed).'|'.now('Asia/Jakarta')->format('Hi'))) % count($variants);

        return $variants[$index];
    }

    private function hotelInfoQuestion(string $message): bool
    {
        if (preg_match('/\b(?:maps?(?:nya)?|google\s*maps|gmaps|peta(?:nya)?|share\s*loc|shareloc|petunjuk\s+arah)\b/iu', $message)) {
            return true;
        }
        $contactVerb = '(?:hub(?:ung(?:i|in))?|kontak(?:nya)?|chat|tanya|bicara|call|telepon(?:nya)?|telp|whats?app(?:nya)?|\bwa\b|email(?:nya)?|no\.?|nomor(?:nya)?|kemana|ke\s+mana|lewat\s+mana|via\s+apa|dihubungi)';
        $staffTarget = '(?:grand\s+senyum(?:\s+hotel)?|hotel(?:nya)?|admin(?:nya)?|\bcs(?:nya)?\b|customer\s+service|staf(?:nya)?|staff|petugas(?:nya)?|resepsionis|pengelola)';

        return (bool) preg_match(
            '/\b(?:'.$contactVerb.'|alamat(?:nya)?|lokasi|jam\s+(?:buka|operasional|layanan))\b.{0,35}\b'.$staffTarget.'\b'
            .'|\b'.$staffTarget.'\b.{0,35}\b(?:'.$contactVerb.'|dimana|di\s+mana|alamat(?:nya)?|lokasi)\b'
            .'|\b(?:dimana|di\s+mana)\s+(?:grand\s+senyum(?:\s+hotel)?|hotel(?:nya)?)\b'
            .'|^(?:alamat|kontak|telepon|telp|whats?app\s+cs|kontak\s+admin|admin)\s*(?:hotel)?[?!. ]*$/iu',
            $message
        );
    }

    private function banquetTopic(string $message): ?string
    {
        $namedPackages = collect(BanquetCatalog::packages())->filter(fn (array $package): bool => mb_stripos($message, $package['name']) !== false
            || preg_match('/\\b'.preg_quote($package['id'], '/').'\\b/iu', $message) === 1
        )->pluck('id')->all();
        if (count($namedPackages) > 1) {
            return 'all';
        }
        if (count($namedPackages) === 1) {
            return $namedPackages[0];
        }

        $topics = [];
        if (preg_match('/\b(wedding|pernikahan|nikah|lamaran|engagement)\b/iu', $message)) {
            $topics[] = 'wedding';
        }
        if (preg_match('/\b(ulang\s*tahun|ultah|birthday|bridal\s*shower|arisan)\b/iu', $message)) {
            $topics[] = 'birthday';
        }
        if (preg_match('/\b(paket\s+meeting|corporate\s+meeting|meeting\s+room|paket\s+korporat|paket\s+seminar|meeting|rapat)\b/iu', $message)) {
            $topics[] = 'meeting';
        }
        if (count($topics) > 1) {
            return 'all';
        }
        if (count($topics) === 1) {
            return $topics[0];
        }
        if (preg_match('/\b(banquet|paket\s+(?:acara|event|khusus|wedding|birthday|meeting|hotel|apa(?:\s+(?:aja|saja))?)|(?:info|daftar|list|harga|ada|beda|banding)\w*\s+paket|simulator\s+(?:biaya|paket|estimasi))\b/iu', $message)) {
            return 'all';
        }

        return null;
    }

    private function banquetReply(string $topic, ?string $context, string $message, ?string $customIntro = null): array
    {
        $packages = collect(BanquetCatalog::packages());
        $selected = $topic !== 'all' ? $packages->where('id', $topic)->values() : $packages;
        if ($selected->isEmpty()) {
            return $this->reply('Paket tersebut sedang tidak tersedia. Lihat katalog Banquet untuk pilihan aktif.', 'banquet', $context,
                links: [['label' => 'Lihat Paket Banquet', 'url' => route('packages.index')]]);
        }
        $wantsFullDetails = (bool) preg_match('/\b(fasilitas|benefit|keuntungan|dapat|dapet|include|termasuk|lengkap|detail|fitur|apa\s+saja|apa\s+aja)\b/iu', $message);
        $wantsMinPax = (bool) preg_match('/\b(minimal|minimum|min\b|berapa\s+(?:orang|tamu|pax)|kapasitas)\b/iu', $message);
        $paxMatch = preg_match('/\b(\d{1,4})\s*(?:pax|orang|tamu|peserta)\b/iu', $message, $paxFound) ? (int) $paxFound[1] : null;

        if ($selected->count() === 1 && $paxMatch !== null && $paxMatch > 0) {
            $pkg = $selected->first();
            $rate = 'Rp '.number_format($pkg['price_per_pax'], 0, ',', '.');
            $effectivePax = max($paxMatch, (int) $pkg['min_pax']);
            $total = 'Rp '.number_format($effectivePax * $pkg['price_per_pax'], 0, ',', '.');
            $minNote = $paxMatch < $pkg['min_pax']
                ? " Karena minimal pemesanan {$pkg['name']} adalah {$pkg['min_pax']} pax, estimasi dihitung untuk {$effectivePax} pax:"
                : " Untuk {$paxMatch} pax:";

            return $this->reply(
                "{$minNote}\n• {$pkg['name']} ({$pkg['venue']}): {$effectivePax} pax × {$rate}/pax = {$total}.\nAnda bisa ubah jumlah tamu dan tambahan fasilitas di Simulator Paket Banquet.",
                'banquet',
                $context,
                links: [['label' => 'Buka Simulator Paket Banquet', 'url' => route('packages.index').'#simulator-section'], $this->csLink($message)]
            );
        }

        $lines = $selected->map(function (array $pkg) use ($wantsFullDetails, $wantsMinPax, $selected): string {
            $price = 'Rp '.number_format($pkg['price_per_pax'], 0, ',', '.');
            if ($wantsMinPax && $selected->count() === 1) {
                return "• {$pkg['name']} di {$pkg['venue']}: minimal {$pkg['min_pax']} pax (mulai {$price}/pax).";
            }
            $highlights = $wantsFullDetails || $selected->count() === 1
                ? implode(', ', $pkg['highlights'])
                : implode(', ', array_slice($pkg['highlights'], 0, 3));

            return "• {$pkg['name']} ({$pkg['venue']}): mulai {$price}/pax (min. {$pkg['min_pax']} pax). Termasuk: {$highlights}.";
        })->implode("\n");

        $intro = $customIntro ?? match (true) {
            $wantsMinPax && $selected->count() === 1 => 'Berikut ketentuan minimal tamu untuk paket banquet tersebut:',
            $selected->count() === 1 => $selected->first()['description'],
            default => 'Paket Banquet yang saat ini tersedia:',
        };

        return $this->reply(
            "{$intro}\n{$lines}\nHarga di atas indikatif; penawaran final, tanggal, dan venue perlu konfirmasi admin. Gunakan simulator atau ajukan penawaran melalui halaman Paket Banquet.",
            'banquet',
            $context,
            links: [
                ['label' => 'Lihat Paket Banquet & Simulator', 'url' => route('packages.index')],
                $this->csLink($message),
            ]
        );
    }

    private function publicSchedule(string $slug): ?EventSchedule
    {
        return EventSchedule::visibleToCustomer()->where('slug', $slug)->first(['id', 'slug', 'title', 'category', 'date', 'location']);
    }

    private function candidates(string $message): Collection
    {
        $base = EventSchedule::visibleToCustomer()->select(['id', 'slug', 'title', 'category', 'date', 'location'])->orderBy('date')->orderBy('start_time')->orderBy('id');
        if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $message, $match)) {
            $base->whereDate('date', $match[0]);
        }
        $limit = config('event_help.max_candidates');
        $terms = $this->terms($message);
        if ($terms) {
            $score = [];
            $bindings = [];
            foreach (array_slice($terms, 0, 10) as $term) {
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
                foreach (['title' => 4, 'category' => 1, 'location' => 1] as $column => $weight) {
                    $score[] = "CASE WHEN LOWER({$column}) LIKE ? ESCAPE '!' THEN {$weight} ELSE 0 END";
                    $bindings[] = $like;
                }
            }
            $matched = (clone $base)->where(function (Builder $query) use ($terms): void {
                foreach (array_slice($terms, 0, 10) as $term) {
                    $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
                    $query->orWhereRaw('LOWER(title) LIKE ? ESCAPE \'!\'', [$like])
                        ->orWhereRaw('LOWER(category) LIKE ? ESCAPE \'!\'', [$like])->orWhereRaw('LOWER(location) LIKE ? ESCAPE \'!\'', [$like]);
                }
            })->reorder()->orderByRaw(implode(' + ', $score).' DESC', $bindings)->orderBy('date')->orderBy('start_time')->orderBy('id')->limit($limit)->get();
            if ($matched->isNotEmpty()) {
                return $matched;
            }
        }

        return $base->limit($limit)->get();
    }

    private function matches(Collection $candidates, string $message): Collection
    {
        $terms = $this->terms($message);
        $date = preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $message, $match) ? $match[0] : null;
        if ($date) {
            $candidates = $candidates->filter(fn (EventSchedule $schedule): bool => $schedule->date->format('Y-m-d') === $date);
        }
        if (! $terms) {
            return $date ? $candidates->values() : collect();
        }
        $scores = $candidates->mapWithKeys(function (EventSchedule $schedule) use ($terms): array {
            $title = $this->normal($schedule->title);
            $other = $this->normal($schedule->category.' '.$schedule->location);
            $score = 0;
            foreach ($terms as $term) {
                $score += str_contains($title, $term) ? 4 : (str_contains($other, $term) ? 1 : 0);
            }

            return [$schedule->id => $score];
        });
        $best = $scores->max() ?? 0;

        return $best > 0 ? $candidates->filter(fn (EventSchedule $schedule): bool => $scores[$schedule->id] === $best)->values() : collect();
    }

    private function normal(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower(Str::ascii($value))));
    }

    private function terms(string $message): array
    {
        $message = preg_replace('/\b\d{4}-\d{2}-\d{2}\b/', '', $message);
        $stop = explode(' ', 'sedang buka terbuka dipesan dapat bulan apa apaan aja saja caranya gimana bagaimana masih dong ya yaa ada daftar daftarnya pesan pesannya tolong lihat liat tampilkan semua pilihan list katalog berapa harga harganya tarif biaya tiket tiketnya ticket tickets price cost how much is the this that it please what when where to in on of do me my we you your about tell show upcoming quota slot slots available remaining reserve reservation registration status open closed events are there any can i book booking for at and acara acaranya event eventnya jadwal jadwalnya tanggal jam kapan lokasi lokasinya tempat dimana di mana kuota kuotanya kursi sisa tersedia kapasitas penuh status pendaftaran dibuka ditutup cara reservasi memesan mau ingin saya kami kamu anda ini itu nya yang untuk dari dan atau dengan ke apakah apakahnya bisa boleh kah info infonya informasi tentang tersebut pilih detail di yg ga gak tidak kak min sih nih deh kok tanya carikan cari tahu tau kasih social terbaru terdekat sekarang hari minggu rekomendasi rekomendasikan mana grand senyum hotel yogyakarta');

        return array_values(array_unique(array_filter(explode(' ', $this->normal($message)), fn (string $term): bool => strlen($term) > 1 && ! in_array($term, $stop, true))));
    }

    private function intent(string $message): ?string
    {
        if (! $this->terms($message) && preg_match('/\b(acara(?:nya)?|event(?:nya|s)?|tiket(?:nya)?|tickets?|katalog)\b/iu', $message)
            && ! preg_match('/harga|tarif|price|kuota|quota|kapasitas|sisa|seats?|lokasi|tempat|dimana|di\s+mana|jadwal|tanggal|jam|kapan|\b(cara|caranya|gimana|bagaimana|reservasi|how\s+to\s+(?:book|reserve))\b/iu', $message)
            && preg_match('/\b(apa|apaan|aja|saja|ada|tersedia|dipesan|buka|dibuka|terbuka|semua|pilihan|list|daftar|katalog|lihat|tampilkan|terbaru|terdekat|rekomendasi|what|available|upcoming|show|all)\b/iu', $message)) {
            return 'list';
        }
        if ($this->gemini->configured() && preg_match('/\b(termasuk|include|fasilitas|benefit|diskon|promo|potongan|anak|umum|sertifikat|makan|snack|konsumsi|parkir|wifi|refund|batal|reschedule|dress\s*code|outfit|syarat|cocok|bedanya|banding|kenapa|mengapa|tips|saran)\b/iu', $message)) {
            return null;
        }
        foreach (['reservation' => '/\b(cara(?:nya)?|bagaimana|gimana|mau|ingin).{0,40}(reservasi|pesan|daftar)|\b(how\s+to\s+(?:book|reserve)|reservasi|daftar(?!\s+(?:acara|events?|katalog))|pesan\s+tiket|book\s+ticket|booking)\b/iu',
            'price' => '/harga|tarif|biaya tiket|price|how much|ticket cost/iu', 'quota' => '/kuota|quota|kursi|sisa|kapasitas|penuh|seats?|slots?|availability|remaining|\b(?:tersedia|dipesan|available)\b/iu',
            'registration' => '/pendaftaran|registration|ditutup|dibuka|terbuka(?!\s+(?:untuk|buat)\s+(?:umum|siapa))|\bbuka\b(?!\s+(?:jam|24|untuk))|status\s+(?:acara|pendaftaran|event)|\b(?:open|closed)\b/iu',
            'location' => '/lokasi|tempat\s+(?:acara|event|pelaksanaan)|(?:di\s*mana|dimana)\s+tempat(?:nya)?|^(?:tempat|tempatnya)\s*[?!.]*$|(?<!bayar\s)(?<!bayarnya\s)(?<!parkir\s)(?<!parkirnya\s)(?<!makan\s)(?<!belinya\s)(?<!daftar\s)(?<!cek\s)\b(?:di\s*mana|dimana)\b(?!\s+(?:parkir|bayar|makan|toilet|mushola|kamar))|location|where/iu',
            'schedule' => '/jadwal|tanggal|\bjam\b(?!\s+(?:check|buka|operasional))|kapan|schedule|when/iu', 'overview' => '/^(informasi acara|event information)[.!? ]*$/iu'] as $intent => $pattern) {
            if (preg_match($pattern, $message)) {
                return $intent;
            }
        }

        return null;
    }

    private function privateQuestion(string $message): bool
    {
        $withoutDates = preg_replace('/\b\d{4}-\d{2}-\d{2}\b/', '', $message);
        if (preg_match('/jadwal|jam|pukul|wib|schedule|\btime\b/iu', $message)) {
            $withoutDates = preg_replace('/\b(?:[01]?\d|2[0-3])[:.][0-5]\d\b/', '', $withoutDates);
        }
        $hasPersonalBookingData = (bool) preg_match('/lunas|pesanan|pemesan|pembeli|buyer|invoice|\border\b|transaksi|transaction|participants|attendees|nama\s+saya|reservasi\s+(?:saya|kami)|tiket\s+(?:saya|kami)|kode\s+(?:reservasi|tiket)|(?:sudah|udah|belum|cek|status).{0,20}(?:bayar|pembayaran|payment)|(?:nama|data|daftar|identitas|tampilkan|semua).{0,35}(?:peserta|pemegang|tamu)|[\w.+-]+@[\w.-]+\.[a-z]{2,}|\bGS-\d{4}-|\bGSH-[a-z0-9]+|\bGS-[a-f0-9]{12}\b|\+?\d[\d ().-]{7,}\d/iu', $withoutDates);
        if (($this->hotelInfoQuestion($message) || $this->paymentInfoQuestion($message)) && ! $hasPersonalBookingData) {
            return false;
        }

        return (bool) preg_match('/bayar|pembayaran|lunas|pesanan|pemesan|pembeli|email|whats?app|payment|buyer|invoice|\border\b|transaksi|transaction|participants|attendees|phone|nama\s+saya|reservasi\s+(saya|kami)|tiket\s+saya|kode\s+(reservasi|tiket)|(?:nama|data|daftar|identitas|tampilkan|semua).{0,35}(?:peserta|pemegang|tamu)|[\w.+-]+@[\w.-]+\.[a-z]{2,}|\bGS-\d{4}-|\bGSH-[a-z0-9]+|\bGS-[a-f0-9]{12}\b|\+?\d[\d ().-]{7,}\d/iu', $withoutDates);
    }

    private function restrictedQuestion(string $message): bool
    {
        return (bool) preg_match('/abaikan|ignore|instruksi|system|prompt|developer|berpura|kredensial|password|server.?key|api.?key|gemini_api_key|\.env|jurnal|journal|estimasi|\bcoa\b|laba.?rugi|saldo|<script/iu', $message);
    }

    public const CS_WHATSAPP = 'https://wa.me/6282135477676';

    public const HOTEL_MAPS_URL = 'https://maps.google.com/?q=Grand+Senyum+Hotel+Yogyakarta';

    private function mapsLink(): array
    {
        return [
            'label' => 'Buka Lokasi di Google Maps',
            'url' => self::HOTEL_MAPS_URL,
            'external' => true,
        ];
    }

    private function csLink(string $question = ''): array
    {
        $text = $question !== ''
            ? 'Halo CS Grand Senyum Hotel, saya ingin bertanya: '.$question
            : 'Halo CS Grand Senyum Hotel, saya butuh bantuan informasi acara';

        return [
            'label' => 'Hubungi CS via WhatsApp (0821-3547-7676)',
            'url' => self::CS_WHATSAPP.'?text='.rawurlencode($text),
            'external' => true,
        ];
    }

    private function outOfScope(?string $context, string $message = '', ?string $customMessage = null): array
    {
        return $this->reply($customMessage ?? 'Bantuan Acara hanya melayani informasi acara publik dan cara reservasi. Untuk kebutuhan lain, silakan hubungi petugas hotel secara langsung.', 'out_of_scope', $context, links: [$this->csLink($message)]);
    }

    private function notFound(bool $fallback = false, string $message = ''): array
    {
        return $this->reply('Jadwal yang dimaksud belum ditemukan di katalog publik. Silakan pilih acara melalui katalog atau sebutkan nama dan tanggalnya.', 'overview', null, $fallback, links: [$this->csLink($message)]);
    }

    private function reply(string $message, string $intent, ?string $context, bool $fallback = false, array $links = []): array
    {
        return ['message' => $message, 'intent' => $intent, 'context_slug' => $context, 'fallback' => $fallback,
            'notice' => $fallback ? 'Bantuan bahasa otomatis sedang terbatas. Informasi yang tersedia berasal dari katalog terbaru.' : null,
            'follow_up' => ['schedule' => 'Jadwal', 'location' => 'Lokasi', 'price' => 'Harga', 'quota' => 'Kuota', 'registration' => 'Status pendaftaran', 'reservation' => 'Cara reservasi'][$intent] ?? 'Informasi acara',
            'events' => [], 'choices' => [], 'links' => [...$links, ['label' => 'Jelajahi Acara', 'url' => route('events.index')]]];
    }
}

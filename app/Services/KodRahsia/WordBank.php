<?php

namespace App\Services\KodRahsia;

/**
 * Built-in Malaysian words. Each has a few one-word Malay tags that the bots
 * use to give and read clues. Format: 'Word|tag tag tag'.
 */
class WordBank
{
    private const RAW = [
        'Nasi lemak|makanan nasi sarapan pedas santan', 'Roti canai|makanan sarapan mamak tepung kari', 'Satay|makanan daging bakar kacang lidi',
        'Rendang|makanan daging pedas raya santan', 'Laksa|makanan mi pedas kuah', 'Cendol|manis sejuk santan hijau pencuci',
        'Teh tarik|minuman manis mamak susu buih', 'Durian|buah raja duri bau kuning', 'Rambutan|buah merah manis bulu',
        'Manggis|buah ungu manis permaisuri', 'Kelapa|buah santan pantai pokok', 'Sambal|pedas merah cili makanan tumbuk',
        'Ketupat|raya nasi anyam daun makanan', 'Lemang|raya buluh bakar santan pulut', 'Kuih|manis tepung makanan talam warna',
        'Keropok|ikan goreng rangup terengganu makanan', 'Milo|minuman coklat sejuk sarapan hijau', 'Kopi|minuman hitam pahit sarapan panas',
        'Belacan|udang bau pedas makanan', 'Kari|pedas kuah kuning makanan rempah', 'Pisang|buah kuning goreng monyet',
        'Petai|hijau bau ulam kampung', 'Cili|pedas merah hijau api',
        'Harimau|haiwan hutan belang garang', 'Gajah|haiwan hutan besar belalai', 'Kancil|haiwan hutan kecil cerdik kereta',
        'Orang utan|haiwan hutan borneo pokok', 'Enggang|burung hutan sarawak paruh', 'Penyu|haiwan laut pantai telur cangkerang',
        'Buaya|haiwan sungai gigi garang', 'Ular|haiwan bisa panjang hutan', 'Monyet|haiwan pokok nakal hutan',
        'Kucing|haiwan rumah comel bulu', 'Ayam|haiwan kampung telur goreng', 'Lembu|haiwan susu daging korban',
        'Kerbau|haiwan sawah lumpur besar', 'Helang|burung langkawi tinggi terbang', 'Nyamuk|serangga denggi malam gigit kecil',
        'Ketam|laut pantai sepit makanan', 'Semut|serangga kecil gula barisan', 'Rama-rama|serangga cantik bunga terbang',
        'Kelip-kelip|serangga malam cahaya sungai',
        'Langkawi|pulau pelancong kedah pantai', 'Melaka|negeri sejarah selat pahlawan', 'Sabah|negeri borneo gunung laut',
        'Sarawak|negeri borneo sungai kucing', 'Kinabalu|gunung tinggi sejuk daki', 'Genting|tinggi sejuk kasino kabus',
        'Cameron|tinggi sejuk teh strawberi', 'KLCC|bangunan tinggi menara kembar bandar', 'Putrajaya|bandar kerajaan tasik pejabat',
        'Johor|negeri selatan tambak zapin', 'Kelantan|negeri timur wau budu', 'Tioman|pulau laut selam pantai',
        'Pasar malam|makanan murah jalan gerai', 'Kampung|rumah sawah tenang ayam', 'Kopitiam|kedai sarapan roti marmar',
        'Mamak|kedai teh roti bola', 'Masjid|bangunan solat kubah azan', 'Sekolah|cikgu buku murid kelas',
        'Hospital|doktor sakit bangunan ubat', 'Tol|jalan duit kereta bayar', 'Jambatan|sungai laut jalan panjang',
        'Sawah|padi hijau kerbau lumpur', 'Hutan|pokok hijau haiwan tebal', 'Pantai|laut pasir ombak pelancong',
        'Gunung|tinggi daki sejuk batu', 'Sungai|air ikan bot jambatan', 'Gua|batu gelap kelawar tangga', 'Tasik|air tenang ikan bot',
        'Pulau|laut pantai feri pelancong', 'Menara|tinggi bangunan bandar kembar',
        'Batik|pakaian corak kain lilin', 'Songket|pakaian kain emas tenun pengantin', 'Baju kurung|pakaian raya perempuan kain',
        'Songkok|pakaian kepala hitam lelaki', 'Selipar|kaki getah jepun pantai', 'Wau|permainan angin terbang bulan',
        'Gasing|permainan pusing tali kayu', 'Congkak|permainan guli lubang kayu', 'Sepak takraw|sukan rotan jaring kaki',
        'Badminton|sukan raket jaring bulu', 'Bola|sukan padang bulat kaki', 'Keris|senjata pahlawan besi lama',
        'Parang|senjata tajam besi kebun', 'Kompang|muzik pengantin pukul kulit', 'Gamelan|muzik gong istana tarian',
        'Sape|muzik sarawak tali kayu', 'Joget|tarian muzik rancak', 'Zapin|tarian johor muzik',
        'Dikir barat|muzik kelantan nyanyi tepuk', 'Wayang kulit|cerita bayang malam dalang', 'Pantun|puisi rima lama sastera',
        'Raya|perayaan maaf duit balik', 'Merdeka|perayaan ogos bebas laung', 'Bunga raya|bunga merah kebangsaan cantik',
        'Bendera|kebangsaan jalur tiang kibar', 'Ringgit|duit bank bayar kertas', 'Sultan|raja istana negeri daulat',
        'Istana|raja bangunan besar megah', 'Hang Tuah|pahlawan melaka lama legenda', 'Pontianak|hantu malam seram putih perempuan',
        'Toyol|hantu duit kecil curi seram', 'Bomoh|sakit jampi hantu kampung', 'Cikgu|sekolah ajar kelas buku',
        'Polis|saman biru balai undang', 'Nelayan|laut ikan bot jaring', 'Petani|sawah padi kebun kampung',
        'Proton|kereta kebangsaan kilang jalan', 'Myvi|kereta laju raja jalan', 'Kapcai|motor jalan laju kecil',
        'LRT|tren bandar laju stesen', 'Bas|kenderaan sekolah stesen besar', 'Teksi|kenderaan meter bandar tambang',
        'Feri|laut pulau kenderaan bot', 'Getah|pokok tayar susu toreh', 'Kelapa sawit|minyak kebun pokok ladang',
        'Bijih timah|lombong perak lama besi', 'Minyak|masak kereta hitam laut', 'Banjir|hujan air pindah monsun',
        'Jerebu|asap udara topeng kabus', 'Hujan|air payung sejuk monsun', 'Payung|hujan panas pegang teduh',
        'Kipas|angin panas pusing siling', 'Lepak|santai kawan mamak malam', 'Rempit|motor laju malam haram',
        'Tapau|bungkus makanan plastik bawa', 'Gotong-royong|bersih kampung bersama kerja', 'Kenduri|makan pengantin kampung khemah',
        'Bazar|ramadan makanan petang murah', 'Duit raya|sampul hijau kanak hadiah', 'Mercun|bunyi api haram malam raya',
        'Pelita|api minyak malam cahaya raya', 'Angpau|merah duit cina sampul', 'Tanglung|cina merah cahaya malam',
        'Thaipusam|perayaan gua kavadi india', 'Gawai|sarawak perayaan tuak padi', 'Kaamatan|sabah perayaan padi mei',
        'Tarian singa|cina gendang merah akrobat', 'Padi|sawah beras hijau tuai', 'Bot|laut sungai nelayan enjin',
    ];

    /** @var array<int, array{w: string, tags: string[]}>|null */
    private static ?array $all = null;

    /** @var array<string, string[]>|null lowercase word => tags */
    private static ?array $byWord = null;

    /** @var array<string, true>|null every known tag */
    private static ?array $tags = null;

    /** @return array<int, array{w: string, tags: string[]}> */
    public static function all(): array
    {
        if (self::$all === null) {
            self::$all = array_map(function (string $line) {
                [$w, $tags] = explode('|', $line);

                return ['w' => $w, 'tags' => explode(' ', $tags)];
            }, self::RAW);
        }

        return self::$all;
    }

    /** @return string[] */
    public static function tagsFor(string $word): array
    {
        if (self::$byWord === null) {
            self::$byWord = [];
            foreach (self::all() as $x) {
                self::$byWord[mb_strtolower($x['w'])] = $x['tags'];
            }
        }

        return self::$byWord[mb_strtolower($word)] ?? [];
    }

    public static function isTag(string $tag): bool
    {
        if (self::$tags === null) {
            self::$tags = [];
            foreach (self::all() as $x) {
                foreach ($x['tags'] as $t) {
                    self::$tags[$t] = true;
                }
            }
        }

        return isset(self::$tags[mb_strtolower($tag)]);
    }

    /**
     * 25 words for a board: players' own words first (random, up to 25), then the bank fills the rest.
     *
     * @param  string[]  $custom
     * @return array<int, array{w: string, tags: string[]}>
     */
    public static function deal(array $custom = []): array
    {
        $out = [];
        $have = [];
        shuffle($custom);
        foreach ($custom as $w) {
            $key = mb_strtolower($w);
            if (isset($have[$key])) {
                continue;
            }
            $have[$key] = true;
            $out[] = ['w' => $w, 'tags' => self::tagsFor($w)];
            if (count($out) === 25) {
                break;
            }
        }

        $bank = array_values(array_filter(self::all(), fn ($x) => ! isset($have[mb_strtolower($x['w'])])));
        shuffle($bank);
        $out = array_merge($out, array_slice($bank, 0, 25 - count($out)));
        shuffle($out);

        return $out;
    }
}

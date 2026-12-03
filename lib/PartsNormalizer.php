<?php
/**
 * Mengubah rekaman mentah dari API (PC Part Dataset) menjadi baris tabel `komponen`
 * yang dimengerti mesin inferensi (socket, tipe RAM, form factor, watt, skor, dst).
 * Data yang tidak ada di API (socket CPU, TDP GPU, tipe RAM motherboard, kapasitas
 * pendingin) diturunkan dengan aturan heuristik di bawah; bila tidak dapat dipastikan,
 * baris tetap disimpan untuk katalog/database tetapi TIDAK dipakai mesin (utama = 0).
 */
class PartsNormalizer
{
    const MAKERS = ['ASUS', 'MSI', 'Gigabyte', 'ASRock', 'EVGA', 'Zotac', 'Sapphire', 'PowerColor', 'XFX', 'PNY', 'Palit',
        'Gainward', 'Inno3D', 'Colorful', 'Biostar', 'Corsair', 'Kingston', 'Crucial', 'G.Skill', 'TEAMGROUP', 'Team Group',
        'Patriot', 'Samsung', 'Western Digital', 'WD', 'Seagate', 'Sabrent', 'Toshiba', 'SK hynix', 'Lexar', 'ADATA', 'XPG',
        'Silicon Power', 'Micron', 'Intel', 'AMD', 'NZXT', 'Cooler Master', 'Thermaltake', 'be quiet!', 'Noctua', 'Deepcool',
        'DeepCool', 'Arctic', 'Thermalright', 'Lian Li', 'Fractal Design', 'Phanteks', 'Antec', 'Montech', 'SilverStone',
        'Seasonic', 'Zalman', 'ID-COOLING', 'Scythe', 'Jonsbo', 'Hyte', 'Cougar', 'Aerocool', 'Alphacool', 'EK', 'Enermax',
        'FSP', 'Super Flower', 'Rosewill', 'Apevia', 'Asetek', 'Sama', 'Gamdias', 'Tecware', 'Acer', 'Dell', 'HP', 'Lenovo',
        'Mushkin', 'OLOy', 'Klevv', 'Netac', 'Transcend', 'Solidigm', 'HIKSEMI', 'Orico', 'Raijintek', 'Cryorig', 'Vetroo'];

    /* Tabel referensi GPU: chipset (dinormalkan) => [performa relatif RTX 4090 = 100, TDP watt] */
    const GPU = [
        'rtx 5090' => [130, 575], 'rtx 5080' => [93, 360], 'rtx 5070 ti' => [84, 300], 'rtx 5070' => [68, 250],
        'rtx 5060 ti' => [54, 180], 'rtx 5060' => [46, 145], 'rtx 5050' => [34, 130],
        'rtx 4090' => [100, 450], 'rtx 4080 super' => [80, 320], 'rtx 4080' => [78, 320], 'rtx 4070 ti super' => [70, 285],
        'rtx 4070 ti' => [64, 285], 'rtx 4070 super' => [60, 220], 'rtx 4070' => [52, 200], 'rtx 4060 ti' => [41, 160],
        'rtx 4060' => [33, 115], 'rtx 3090 ti' => [72, 450], 'rtx 3090' => [66, 350], 'rtx 3080 ti' => [65, 350],
        'rtx 3080' => [60, 320], 'rtx 3070 ti' => [47, 290], 'rtx 3070' => [44, 220], 'rtx 3060 ti' => [38, 200],
        'rtx 3060' => [28, 170], 'rtx 3050' => [19, 130], 'rtx 3050 6gb' => [16, 70],
        'rtx 2080 ti' => [48, 250], 'rtx 2080 super' => [41, 250], 'rtx 2080' => [38, 215], 'rtx 2070 super' => [36, 215],
        'rtx 2070' => [31, 175], 'rtx 2060 super' => [29, 175], 'rtx 2060' => [25, 160],
        'gtx 1660 ti' => [20, 120], 'gtx 1660 super' => [19, 125], 'gtx 1660' => [17, 120], 'gtx 1650 super' => [15, 100],
        'gtx 1650' => [11, 75], 'gtx 1080 ti' => [34, 250], 'gtx 1080' => [27, 180], 'gtx 1070 ti' => [24, 180],
        'gtx 1070' => [21, 150], 'gtx 1060' => [12, 120], 'gtx 1050 ti' => [8, 75], 'gtx 1050' => [6.5, 75], 'gt 1030' => [3, 30],
        'rx 9070 xt' => [78, 304], 'rx 9070' => [68, 220], 'rx 9060 xt' => [46, 160],
        'rx 7900 xtx' => [80, 355], 'rx 7900 xt' => [70, 315], 'rx 7900 gre' => [58, 260], 'rx 7800 xt' => [53, 263],
        'rx 7700 xt' => [46, 245], 'rx 7600 xt' => [36, 190], 'rx 7600' => [31, 165],
        'rx 6950 xt' => [60, 335], 'rx 6900 xt' => [56, 300], 'rx 6800 xt' => [53, 300], 'rx 6800' => [47, 250],
        'rx 6750 xt' => [38, 250], 'rx 6700 xt' => [35, 230], 'rx 6700' => [31, 175], 'rx 6650 xt' => [28, 180],
        'rx 6600 xt' => [27, 160], 'rx 6600' => [24, 132], 'rx 6500 xt' => [12, 107], 'rx 6400' => [9, 53],
        'rx 5700 xt' => [28, 225], 'rx 5700' => [25, 180], 'rx 5600 xt' => [22, 150], 'rx 5500 xt' => [15, 130],
        'rx vega 64' => [24, 295], 'rx vega 56' => [21, 210], 'rx 590' => [15, 225], 'rx 580' => [14, 185],
        'rx 570' => [12, 150], 'rx 560' => [7.5, 80], 'rx 550' => [5, 50],
        'arc a770' => [31, 225], 'arc a750' => [28, 225], 'arc a580' => [24, 185], 'arc a380' => [10, 75],
        'arc b580' => [34, 190], 'arc b570' => [30, 150],
    ];

    const CHIPSET_MB = [
        'z890' => 92, 'z790' => 88, 'z690' => 82, 'z590' => 74, 'z490' => 70, 'z390' => 66, 'z370' => 62,
        'b860' => 72, 'h870' => 66, 'b760' => 66, 'b660' => 62, 'b560' => 56, 'b460' => 50, 'b365' => 46, 'b360' => 44,
        'h770' => 60, 'h670' => 56, 'h610' => 38, 'h510' => 36, 'h410' => 34, 'h310' => 30,
        'x870e' => 96, 'x870' => 92, 'x670e' => 94, 'x670' => 88, 'b850' => 76, 'b840' => 48, 'b650e' => 78, 'b650' => 72,
        'a620' => 46, 'x570' => 80, 'b550' => 64, 'a520' => 40, 'x470' => 66, 'b450' => 52, 'a320' => 30, 'x370' => 56, 'b350' => 42,
    ];

    /* ---------------- util ---------------- */
    public static function num($v)
    {
        if (is_array($v)) { $v = reset($v); }
        if ($v === null || $v === '' || $v === false) { return null; }
        if (is_numeric($v)) { return (float)$v; }
        if (preg_match('/-?\d+(?:[.,]\d+)?/', (string)$v, $m)) { return (float)str_replace(',', '.', $m[0]); }
        return null;
    }

    public static function str($v): string { return is_scalar($v) ? trim((string)$v) : ''; }

    public static function maker(string $name): string
    {
        foreach (self::MAKERS as $m) {
            if (stripos($name, $m . ' ') === 0 || strcasecmp($name, $m) === 0) {
                return $m === 'DeepCool' ? 'Deepcool' : ($m === 'Team Group' ? 'TEAMGROUP' : $m);
            }
        }
        $t = preg_split('/\s+/', $name);
        return mb_substr($t[0] ?? 'Lainnya', 0, 30);
    }

    private static function f1($n): string { return rtrim(rtrim(number_format((float)$n, 1, '.', ''), '0'), '.'); }

    /** Skala ke 0-100 relatif terhadap nilai maksimum (lantai $floor). */
    public static function scale(array $raw, float $floor = 12, float $top = 98, float $exp = 1.0): array
    {
        $max = $raw ? max($raw) : 0;
        $out = [];
        foreach ($raw as $k => $v) {
            $out[$k] = $max > 0 ? (int)round(max($floor, min($top, pow(max($v, 0) / $max, $exp) * $top))) : (int)$floor;
        }
        return $out;
    }

    public static function price($usd, array $cfg): int
    {
        $p = self::num($usd);
        if (!$p || $p <= 0) { return 0; }
        $r = (int)$cfg['round_to'];
        return max($r, (int)(round($p * $cfg['usd_idr'] * $cfg['price_factor'] / $r) * $r));
    }

    /* ---------------- per kategori ---------------- */
    public static function cpu(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        if ($name === '') { return null; }
        $cores = (int)self::num($r['core_count'] ?? null);
        $base = self::num($r['core_clock'] ?? null);
        $boost = self::num($r['boost_clock'] ?? null) ?: $base;
        $tdp = (int)self::num($r['tdp'] ?? null);
        $gfx = self::str($r['graphics'] ?? '');
        $smt = $r['smt'] ?? null;
        [$socket, $ipc, $gen] = self::cpuSocket($name, self::str($r['socket'] ?? ''));
        $hybrid = $gen >= 12 || stripos($name, 'Ultra') !== false; // P-core + E-core: jumlah thread tidak bisa dihitung dari core
        $threads = ($cores && !$hybrid) ? ($smt === false ? $cores : ($smt === true ? $cores * 2 : null)) : null;
        $spec = [];
        if ($cores) { $spec[] = $cores . ' core' . ($threads ? ' / ' . $threads . ' thread' : ''); }
        if ($boost) { $spec[] = ($base ? self::f1($base) . '–' : 'hingga ') . self::f1($boost) . ' GHz'; }
        if ($tdp) { $spec[] = 'TDP ' . $tdp . 'W'; }
        if ($socket) { $spec[] = 'Socket ' . $socket; }
        $spec[] = $gfx !== '' ? 'iGPU ' . $gfx : 'Tanpa iGPU';
        $x3d = (bool)preg_match('/x3d/i', $name);
        $gRaw = $ipc * ($boost ?: 3) * (1 + 0.035 * min($cores ?: 4, 8)) * ($x3d ? 1.22 : 1);
        $kRaw = $ipc * ($boost ?: 3) * pow(max($cores, 2), 0.78) * ($smt === false ? 0.85 : 1);
        $brand = stripos($name, 'intel') === 0 ? 'Intel' : (stripos($name, 'amd') === 0 ? 'AMD' : self::maker($name));
        return [
            'kategori' => 'CPU', 'brand' => $brand, 'produsen' => $brand, 'nama' => $name, 'grup' => $name,
            'spesifikasi' => implode(', ', $spec), 'socket' => $socket, 'tipe_ram' => null, 'watt_tdp' => $tdp ?: 65,
            'kapasitas' => 0, 'form_factor' => null, 'igpu' => $gfx !== '' ? 1 : 0, 'varian' => $socket,
            '_g' => $gRaw, '_k' => $kRaw,
            'ready' => (bool)$socket && $cores > 0 && $boost > 0,
            'spek' => [
                'cores' => $cores ? $cores . ($threads ? ' / ' . $threads : '') : '–',
                'clock' => $boost ? ($base ? self::f1($base) . ' – ' : '') . self::f1($boost) . ' GHz' : '–',
                'tdp' => $tdp ? $tdp . ' W' : '–', 'socket' => $socket ?: '–', 'igpu' => $gfx !== '' ? $gfx : 'Tidak ada',
            ],
        ];
    }

    private static function cpuSocket(string $name, string $given): array
    {
        $given = strtoupper(str_replace([' ', '-'], '', $given));
        $s = null; $ipc = 1.0; $gen = 0;
        if (preg_match('/Ultra\s*[3579]\s*(\d{3})/i', $name, $m)) {
            $s = 'LGA1851'; $ipc = 1.38;
        } elseif (preg_match('/i[3579]-(\d{4,5})/i', $name, $m)) {
            $gen = (int)floor((int)$m[1] / 1000);
            $map = [6 => ['LGA1151', .88], 7 => ['LGA1151', .9], 8 => ['LGA1151', .98], 9 => ['LGA1151', 1.0],
                    10 => ['LGA1200', 1.05], 11 => ['LGA1200', 1.12], 12 => ['LGA1700', 1.22], 13 => ['LGA1700', 1.32], 14 => ['LGA1700', 1.34]];
            if (isset($map[$gen]) && !preg_match('/\d(H|HX|HK|U|P|G7|T)\b/i', $name)) { [$s, $ipc] = $map[$gen]; }
        } elseif (preg_match('/(Pentium|Celeron).*\bG(\d)(\d{3})/i', $name, $m)) {
            $d = (int)$m[2] * 1000 + (int)$m[3];
            $s = $d >= 6900 ? 'LGA1700' : ($d >= 5900 || ($d >= 6000 && $d < 6900) ? 'LGA1200' : 'LGA1151'); $ipc = .85;
        } elseif (preg_match('/Ryzen\s*(?:[3579]|Threadripper)?\s*(?:PRO\s*)?(\d)(\d{3})(\w*)/i', $name, $m) && !preg_match('/Threadripper/i', $name)) {
            $series = (int)$m[1]; $suf = strtoupper($m[3]);
            if (!preg_match('/^(H|HS|HX|U|HX3D)$/', $suf)) {
                $zen = [1 => .75, 2 => .8, 3 => .95, 4 => .95, 5 => 1.15, 7 => 1.38, 8 => 1.38, 9 => 1.55];
                $ipc = $zen[$series] ?? 1.0;
                $s = $series >= 7 ? 'AM5' : 'AM4';
            }
        } elseif (preg_match('/Athlon\s*(?:PRO\s*)?(\d{3,4})/i', $name)) {
            $s = 'AM4'; $ipc = .8;
        }
        if (!$s && preg_match('/^(LGA\d{4}|AM[45])$/', $given)) { $s = $given; }
        return [$s, $ipc, $gen];
    }

    public static function gpuKey(string $chipset): string
    {
        $k = strtolower($chipset);
        $k = preg_replace('/\b(geforce|radeon|nvidia|amd|intel|graphics|series)\b/', ' ', $k);
        $k = str_replace(['radeon rx', 'rx vega'], ['rx', 'rx vega'], $k);
        $k = preg_replace('/\s+/', ' ', trim($k));
        return $k;
    }

    public static function gpu(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        $chip = self::str($r['chipset'] ?? '');
        if ($name === '') { return null; }
        if ($chip === '') { $chip = $name; }
        $vram = self::num($r['memory'] ?? null) ?: 0;
        $key = self::gpuKey($chip);
        $row = self::GPU[$key . ' ' . (int)$vram . 'gb'] ?? self::GPU[$key] ?? null;
        $vendor = preg_match('/geforce|gtx|rtx|\bgt\b|quadro|titan|nvidia/i', $chip) ? 'NVIDIA'
                : (preg_match('/radeon|\brx\b|vega|\bamd\b/i', $chip) ? 'AMD' : (preg_match('/arc|intel/i', $chip) ? 'Intel' : self::maker($chip)));
        $base = self::num($r['core_clock'] ?? null); $boost = self::num($r['boost_clock'] ?? null) ?: $base;
        $len = self::num($r['length'] ?? null);
        $perf = $row ? $row[0] : max(4.0, min(30.0, $vram * 2.2));
        $tdp = $row ? $row[1] : (int)min(300, 60 + $vram * 12);
        $kRaw = $perf * 0.85 + min($vram, 24) * 0.9 + ($vendor === 'NVIDIA' ? 7 : 0);
        $maker = self::maker($name);
        $spec = [$chip, ($vram ? self::f1($vram) . ' GB VRAM' : null), ($boost ? 'boost ' . (int)$boost . ' MHz' : null), ($len ? (int)$len . ' mm' : null), ($row ? 'TDP ±' . $tdp . 'W' : null)];
        return [
            'kategori' => 'GPU', 'brand' => $vendor, 'produsen' => $maker, 'nama' => $name, 'grup' => $chip . '|' . (int)$vram,
            'spesifikasi' => implode(', ', array_filter($spec)), 'socket' => null, 'tipe_ram' => null, 'watt_tdp' => $tdp,
            'kapasitas' => (int)round($vram), 'form_factor' => null, 'igpu' => 0, 'varian' => $chip,
            '_gd' => min(100, $perf), '_kd' => min(100, $kRaw),
            'ready' => (bool)$row && $vram > 0,
            'spek' => [
                'chipset' => $chip, 'vram' => $vram ? self::f1($vram) . ' GB' : '–',
                'clock' => $base ? (int)$base . ($boost && $boost != $base ? ' – ' . (int)$boost : '') . ' MHz' : '–',
                'length' => $len ? (int)$len . ' mm' : '–', 'tdp' => $row ? '±' . $tdp . ' W' : '–', 'maker' => $maker,
            ],
        ];
    }

    public static function motherboard(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        if ($name === '') { return null; }
        $socket = strtoupper(str_replace([' ', '-'], '', self::str($r['socket'] ?? '')));
        $socket = preg_match('/^(LGA\d{4}|AM[345])$/', $socket) ? $socket : ($socket ?: null);
        $ffRaw = strtolower(self::str($r['form_factor'] ?? ''));
        $ff = strpos($ffRaw, 'micro') !== false || strpos($ffRaw, 'matx') !== false ? 'mATX'
            : (strpos($ffRaw, 'mini') !== false || strpos($ffRaw, 'itx') !== false ? 'ITX'
            : (strpos($ffRaw, 'eatx') !== false || strpos($ffRaw, 'e-atx') !== false || strpos($ffRaw, 'extended') !== false ? 'EATX'
            : (strpos($ffRaw, 'atx') !== false ? 'ATX' : null)));
        $chipset = null; $cs = 50;
        if (preg_match('/(?<![A-Za-z0-9])([ZBHXA]\d{3}E?)(?!\d)/i', $name, $m)) {
            $k = strtolower($m[1]); $chipset = strtoupper($m[1]);
            $cs = self::CHIPSET_MB[$k] ?? 50;
        }
        $ram = null;
        if (preg_match('/DDR\s*5|\bD5\b/i', $name)) { $ram = 'DDR5'; }
        elseif (preg_match('/DDR\s*4|\bD4\b/i', $name)) { $ram = 'DDR4'; }
        elseif (in_array($socket, ['AM5', 'LGA1851'], true)) { $ram = 'DDR5'; }
        elseif (in_array($socket, ['AM4', 'LGA1200', 'LGA1151'], true)) { $ram = 'DDR4'; }
        elseif ($socket === 'LGA1700' && in_array($chipset, ['Z790', 'H770'], true) && (self::num($r['max_memory'] ?? null) ?: 0) >= 192) { $ram = 'DDR5'; }
        $maxm = self::num($r['max_memory'] ?? null); $slots = (int)self::num($r['memory_slots'] ?? null);
        $spec = array_filter([$socket ? 'Socket ' . $socket : null, $chipset ? 'Chipset ' . $chipset : null, $ff, $ram,
            $slots ? $slots . ' slot RAM' : null, $maxm ? 'maks ' . (int)$maxm . 'GB' : null]);
        $maker = self::maker($name);
        return [
            'kategori' => 'Motherboard', 'brand' => $maker, 'produsen' => $maker, 'nama' => $name, 'grup' => $name,
            'spesifikasi' => implode(', ', $spec), 'socket' => $socket, 'tipe_ram' => $ram, 'watt_tdp' => 50,
            'kapasitas' => (int)$maxm, 'form_factor' => $ff, 'igpu' => 0, 'varian' => $chipset,
            '_gd' => $cs, '_kd' => $cs,
            'ready' => (bool)$socket && (bool)$ram && in_array($ff, ['ATX', 'mATX', 'ITX'], true),
            'spek' => ['socket' => $socket ?: '–', 'chipset' => $chipset ?: '–', 'ff' => $ff ?: '–', 'ram' => $ram ?: '–',
                'slots' => $slots ?: '–', 'maxmem' => $maxm ? (int)$maxm . ' GB' : '–'],
        ];
    }

    public static function ram(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        if ($name === '') { return null; }
        $sp = $r['speed'] ?? null; $md = $r['modules'] ?? null;
        $gen = null; $mhz = null; $count = null; $size = null;
        if (is_array($sp)) { $gen = (int)self::num($sp[0] ?? null); $mhz = self::num($sp[1] ?? null); }
        else { $mhz = self::num($sp); if (preg_match('/DDR\s*(\d)/i', $name, $m)) { $gen = (int)$m[1]; } }
        if ($gen && $mhz && $mhz < 100 && $gen > 5) { $t = $gen; $gen = (int)$mhz; $mhz = $t; }
        if (is_array($md)) { $count = (int)self::num($md[0] ?? null); $size = self::num($md[1] ?? null); }
        elseif (preg_match('/(\d+)\s*x\s*(\d+)\s*GB/i', $name, $m)) { $count = (int)$m[1]; $size = (float)$m[2]; }
        $cap = ($count ?: 1) * ($size ?: 0);
        $cl = self::num($r['cas_latency'] ?? null); $fwl = self::num($r['first_word_latency'] ?? null);
        $type = $gen ? 'DDR' . $gen : null;
        $laptop = (bool)preg_match('/so-?dimm|laptop|notebook/i', $name);
        $maker = self::maker($name);
        $spec = array_filter([$type && $mhz ? $type . '-' . (int)$mhz : $type, $count && $size ? $count . ' × ' . (int)$size . ' GB' : null,
            $cap ? 'total ' . (int)$cap . ' GB' : null, $cl ? 'CL' . (int)$cl : null]);
        $lat = $fwl ?: ($cl && $mhz ? $cl * 2000 / $mhz : 12);
        return [
            'kategori' => 'RAM', 'brand' => $maker, 'produsen' => $maker, 'nama' => $name,
            'grup' => $type . '|' . (int)$mhz . '|' . (int)$cap . '|' . (int)$cl,
            'spesifikasi' => implode(', ', $spec), 'socket' => null, 'tipe_ram' => $type, 'watt_tdp' => 5 * max(1, (int)$count),
            'kapasitas' => (int)$cap, 'form_factor' => null, 'igpu' => 0, 'varian' => $type,
            '_g' => ($mhz ?: 2400) * ($gen === 5 ? 1.18 : 1) * (10 / max(6, $lat)) * (0.85 + 0.15 * min(1, $cap / 16)),
            '_k' => (min($cap, 128) * 1.0 + ($mhz ?: 2400) / 400) * ($gen === 5 ? 1.12 : 1),
            'ready' => in_array($gen, [4, 5], true) && $cap >= 8 && !$laptop,
            'spek' => ['type' => $type ?: '–', 'speed' => $type && $mhz ? $type . '-' . (int)$mhz : '–',
                'kit' => $count && $size ? $count . ' × ' . (int)$size . ' GB' : '–', 'cap' => $cap ? (int)$cap . ' GB' : '–',
                'cl' => $cl ? 'CL' . (int)$cl : '–'],
        ];
    }

    public static function storage(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        if ($name === '') { return null; }
        $cap = self::num($r['capacity'] ?? null);
        if ($cap && $cap < 20) { $cap *= 1000; }
        $typeRaw = strtolower(self::str($r['type'] ?? ''));
        $iface = self::str($r['interface'] ?? '');
        $ffs = self::str($r['form_factor'] ?? '');
        $ssd = $typeRaw === 'ssd' || stripos($name, 'ssd') !== false || stripos($ffs, 'm.2') !== false || stripos($iface, 'm.2') !== false || stripos($iface, 'nvme') !== false;
        if (preg_match('/^\d+$/', $typeRaw) || preg_match('/rpm/i', $typeRaw)) { $ssd = false; }
        $nvme = $ssd && (stripos($iface, 'pcie') !== false || stripos($iface, 'nvme') !== false || stripos($iface, 'm.2') !== false);
        $gen = 3; if (preg_match('/PCIe\s*(?:Gen\s*)?(\d)/i', $iface . ' ' . $name, $m)) { $gen = (int)$m[1]; }
        $kind = $ssd ? ($nvme ? 'NVMe SSD' : 'SATA SSD') : 'HDD';
        $speed = $ssd ? ($nvme ? [3 => 62, 4 => 80, 5 => 96][$gen] ?? 70 : 40) : 15;
        $cache = self::num($r['cache'] ?? null);
        $maker = self::maker($name);
        $spec = array_filter([$cap ? ($cap >= 1000 ? self::f1($cap / 1000) . ' TB' : (int)$cap . ' GB') : null, $kind,
            $nvme ? 'PCIe Gen' . $gen : ($ssd ? 'SATA III' : (is_numeric($typeRaw) ? $typeRaw . ' RPM' : null)), $ffs ?: null]);
        return [
            'kategori' => 'Storage', 'brand' => $maker, 'produsen' => $maker, 'nama' => $name,
            'grup' => $kind . '|' . (int)$cap . '|' . $gen, 'spesifikasi' => implode(', ', $spec), 'socket' => null, 'tipe_ram' => null,
            'watt_tdp' => $ssd ? 8 : 10, 'kapasitas' => (int)$cap, 'form_factor' => null, 'igpu' => 0, 'varian' => $kind,
            '_gd' => $speed, '_kd' => $speed + min(10, ($cap ?: 0) / 400),
            'ready' => $ssd && $cap >= 240, 'fixed' => true,
            'spek' => ['kind' => $kind, 'cap' => $cap ? ($cap >= 1000 ? self::f1($cap / 1000) . ' TB' : (int)$cap . ' GB') : '–',
                'ff' => $ffs ?: '–', 'iface' => $iface ?: '–', 'cache' => $cache ? (int)$cache . ' MB' : '–'],
        ];
    }

    public static function psu(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        if ($name === '') { return null; }
        $w = (int)self::num($r['wattage'] ?? null);
        if (!$w && preg_match('/(\d{3,4})\s*W/i', $name, $m)) { $w = (int)$m[1]; }
        $effRaw = strtolower(self::str($r['efficiency'] ?? ''));
        $tiers = ['titanium' => [95, '80+ Titanium'], 'platinum' => [90, '80+ Platinum'], 'gold' => [80, '80+ Gold'],
                  'silver' => [62, '80+ Silver'], 'bronze' => [50, '80+ Bronze'], 'white' => [40, '80+ White'], '80' => [40, '80+']];
        $sc = 30; $eff = 'Tanpa sertifikasi';
        foreach ($tiers as $k => $v) { if (strpos($effRaw, $k) !== false) { [$sc, $eff] = $v; break; } }
        $mod = $r['modular'] ?? false;
        $modS = is_string($mod) ? ((stripos($mod, 'full') !== false) ? 'Full' : ((stripos($mod, 'semi') !== false) ? 'Semi' : 'Tidak')) : ($mod ? 'Ya' : 'Tidak');
        $type = self::str($r['type'] ?? 'ATX') ?: 'ATX';
        $maker = self::maker($name);
        return [
            'kategori' => 'PSU', 'brand' => $maker, 'produsen' => $maker, 'nama' => $name, 'grup' => $w . '|' . $eff . '|' . $modS,
            'spesifikasi' => implode(', ', array_filter([$w ? $w . 'W' : null, $eff, 'Modular: ' . $modS, $type])),
            'socket' => null, 'tipe_ram' => null, 'watt_tdp' => $w, 'kapasitas' => 0, 'form_factor' => null, 'igpu' => 0, 'varian' => $eff,
            '_gd' => $sc + ($modS === 'Full' ? 6 : ($modS === 'Semi' ? 3 : 0)) + min(12, $w / 100), '_kd' => $sc + ($modS === 'Full' ? 6 : 0) + min(12, $w / 100),
            'ready' => $w >= 300 && stripos($type, 'SFX') === false && stripos($type, 'TFX') === false && stripos($type, 'Flex') === false, 'fixed' => true,
            'spek' => ['watt' => $w ? $w . ' W' : '–', 'eff' => $eff, 'modular' => $modS, 'type' => $type],
        ];
    }

    public static function cooler(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        if ($name === '') { return null; }
        $size = self::num($r['size'] ?? null);
        $aio = $size && $size >= 100 || (bool)preg_match('/\b(aio|liquid|kraken|galahad|h\d{2,3}i|ml\d{3}|iCUE|freezer|\b(?:120|140|240|280|360|420)\s*mm.*(?:rad|liquid))/i', $name);
        if (!$size && preg_match('/\b(120|140|240|280|360|420)\b/', $name, $m) && $aio) { $size = (float)$m[1]; }
        $cap = 130; $kind = 'Air Cooler';
        if ($aio) {
            $kind = 'AIO ' . ($size ? (int)$size . ' mm' : 'Liquid');
            $map = [120 => 150, 140 => 170, 240 => 250, 280 => 280, 360 => 320, 420 => 350];
            $cap = $map[(int)$size] ?? 220;
        } elseif (preg_match('/d15|d14|dark rock pro|phantom spirit|assassin|peerless|fuma|frost commander|nh-u14|ak620|ak500|dual|dark rock 4|le\d{3}|pure rock 2|hyper 612|cnps/i', $name)) { $cap = 220; }
        elseif (preg_match('/hyper 212|ak400|ak 400|cps|stock|wraith|master air ma/i', $name)) { $cap = 150; }
        $rpm = $r['rpm'] ?? null; $noise = $r['noise_level'] ?? null;
        $fmt = function ($v, $u) { if ($v === null || $v === '') { return '–'; } if (is_array($v)) { $a = array_filter(array_map([self::class, 'num'], $v), 'is_numeric'); return $a ? (count($a) > 1 && min($a) != max($a) ? (int)min($a) . ' – ' . (int)max($a) . ' ' . $u : (int)max($a) . ' ' . $u) : '–'; } $n = self::num($v); return $n !== null ? (int)$n . ' ' . $u : '–'; };
        $noiseS = is_array($noise) ? (function () use ($noise) { $a = array_filter(array_map([self::class, 'num'], $noise), 'is_numeric'); return $a ? self::f1(min($a)) . ' – ' . self::f1(max($a)) . ' dB' : '–'; })() : ($noise !== null && $noise !== '' ? self::f1(self::num($noise)) . ' dB' : '–');
        $maker = self::maker($name);
        return [
            'kategori' => 'Cooler', 'brand' => $maker, 'produsen' => $maker, 'nama' => $name, 'grup' => $name,
            'spesifikasi' => implode(', ', array_filter([$kind, 'pendinginan ±' . $cap . 'W', $fmt($rpm, 'RPM') !== '–' ? $fmt($rpm, 'RPM') : null])),
            'socket' => null, 'tipe_ram' => null, 'watt_tdp' => 5, 'kapasitas' => $cap, 'form_factor' => null, 'igpu' => 0, 'varian' => $aio ? 'AIO Liquid' : 'Air Cooler',
            '_gd' => $cap / 4, '_kd' => $cap / 4, 'ready' => true, 'fixed' => true,
            'spek' => ['kind' => $kind, 'rpm' => $fmt($rpm, 'RPM'), 'noise' => $noiseS, 'cap' => '±' . $cap . ' W', 'size' => $size ? (int)$size . ' mm' : '–'],
        ];
    }

    public static function casing(array $r, array $cfg): ?array
    {
        $name = self::str($r['name'] ?? '');
        if ($name === '') { return null; }
        $type = self::str($r['type'] ?? '');
        $t = strtolower($type . ' ' . $name);
        $ff = (strpos($t, 'mini itx') !== false || strpos($t, 'itx') !== false || strpos($t, 'htpc') !== false) ? 'ITX'
            : (strpos($t, 'micro') !== false || strpos($t, 'matx') !== false || strpos($t, 'm-atx') !== false ? 'mATX'
            : (strpos($t, 'atx') !== false ? 'ATX' : null));
        $psu = self::num($r['psu'] ?? null);
        $side = self::str($r['side_panel'] ?? '');
        $vol = self::num($r['external_volume'] ?? null); $bays = self::num($r['internal_35_bays'] ?? null);
        $air = (bool)preg_match('/mesh|airflow|\bair\b|flow|vent/i', $name);
        $sc = 48 + ($air ? 14 : 0) + (stripos($side, 'tempered') !== false ? 6 : 0) + (stripos($name, 'argb') !== false || stripos($name, 'rgb') !== false ? 4 : 0) + ($ff === 'ATX' ? 6 : 0);
        $maker = self::maker($name);
        return [
            'kategori' => 'Casing', 'brand' => $maker, 'produsen' => $maker, 'nama' => $name, 'grup' => $name,
            'spesifikasi' => implode(', ', array_filter([$type ?: null, $side ?: null, $vol ? self::f1($vol) . ' L' : null, $psu ? 'PSU bawaan ' . (int)$psu . 'W' : null])),
            'socket' => null, 'tipe_ram' => null, 'watt_tdp' => 20, 'kapasitas' => 0, 'form_factor' => $ff, 'igpu' => 0, 'varian' => $type ?: null,
            '_gd' => $sc, '_kd' => $sc, 'ready' => in_array($ff, ['ATX', 'mATX'], true) && !$psu, 'fixed' => true,
            'spek' => ['type' => $type ?: '–', 'ff' => $ff ?: '–', 'side' => $side ?: '–', 'vol' => $vol ? self::f1($vol) . ' L' : '–',
                'bays' => $bays !== null ? (int)$bays : '–', 'psu' => $psu ? (int)$psu . ' W' : 'Tidak ada'],
        ];
    }

    /**
     * Normalisasi satu kategori. Mengembalikan baris siap simpan lengkap dengan skor 0-100,
     * harga rupiah, dan penanda `utama` (varian termurah per model yang siap dipakai mesin).
     */
    public static function category(string $kat, array $records, array $cfg): array
    {
        $fn = ['CPU' => 'cpu', 'GPU' => 'gpu', 'Motherboard' => 'motherboard', 'RAM' => 'ram', 'Storage' => 'storage',
               'PSU' => 'psu', 'Cooler' => 'cooler', 'Casing' => 'casing'][$kat];
        $rows = []; $seen = [];
        foreach ($records as $rec) {
            if (!is_array($rec)) { continue; }
            $row = self::$fn($rec, $cfg);
            if (!$row) { continue; }
            $row['harga'] = self::price($rec['price'] ?? null, $cfg);
            // gambar bila API menyediakan (docyx tidak, tetapi sumber lain umumnya punya)
            $img = $rec['image_url'] ?? $rec['image'] ?? $rec['img'] ?? ($rec['images'][0] ?? null);
            $row['image_url'] = is_string($img) && preg_match('#^https?://#', $img) ? mb_substr($img, 0, 300) : null;
            // nama sama = produk sama: simpan yang berharga terendah (harga > 0 diutamakan)
            $dup = strtolower($row['nama']);
            if (isset($seen[$dup])) {
                $old = $rows[$seen[$dup]]['harga'];
                if ($row['harga'] > 0 && ($old <= 0 || $row['harga'] < $old)) { $rows[$seen[$dup]] = $row; }
                continue;
            }
            $seen[$dup] = count($rows);
            $rows[] = $row;
        }
        // skor 0-100
        if (isset($rows[0]['_g'])) {
            $exp = $kat === 'CPU' ? 0.62 : 0.5;
            $g = self::scale(array_column($rows, '_g'), 12, 98, $exp); $k = self::scale(array_column($rows, '_k'), 12, 98, $exp);
            foreach ($rows as $i => &$r) { $r['skor_gaming'] = $g[$i]; $r['skor_kreator'] = $k[$i]; } unset($r);
        } else {
            foreach ($rows as &$r) {
                $r['skor_gaming'] = (int)max(10, min(98, round($r['_gd']))); $r['skor_kreator'] = (int)max(10, min(98, round($r['_kd'])));
            } unset($r);
        }
        // varian termurah per model yang siap dipakai mesin
        $best = [];
        foreach ($rows as $i => $r) {
            if (!$r['ready'] || $r['harga'] <= 0) { continue; }
            $g = $r['grup'];
            if (!isset($best[$g]) || $r['harga'] < $rows[$best[$g]]['harga']) { $best[$g] = $i; }
        }
        $win = array_flip($best);
        foreach ($rows as $i => &$r) {
            $r['utama'] = isset($win[$i]) ? 1 : 0;
            $r['popularitas'] = (int)max(1, min(10, round(($r['skor_gaming'] + $r['skor_kreator']) / 20)));
            foreach (['_g', '_k', '_gd', '_kd', 'ready', 'fixed'] as $x) { unset($r[$x]); }
            $r['kode'] = strtoupper(substr($kat, 0, 3)) . '-' . substr(sha1($kat . '|' . $r['nama']), 0, 9);
        } unset($r);
        return $rows;
    }
}

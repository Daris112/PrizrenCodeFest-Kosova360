<?php

namespace Database\Seeders;

use App\Models\Municipality;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MunicipalitySeeder extends Seeder
{
    public function run(): void
    {
        $municipalities = $this->municipalities();
        $codes = array_column($municipalities, 'code');
        $slugs = array_column($municipalities, 'slug');

        if (count($codes) !== count(array_unique($codes)) || count($slugs) !== count(array_unique($slugs))) {
            throw new RuntimeException('Municipality seed data contains duplicate codes or slugs.');
        }

        DB::transaction(function () use ($municipalities): void {
            foreach ($municipalities as $attributes) {
                $municipality = Municipality::query()->where('code', $attributes['code'])->first();

                if ($municipality instanceof Municipality) {
                    if (! is_string($municipality->slug) || $municipality->slug === '') {
                        throw new RuntimeException("Municipality {$attributes['code']} has no slug; refusing to replace its identity fields.");
                    }

                    if ($municipality->created_at === null) {
                        $municipality->created_at = now();
                    }

                    $municipality->fill([
                        'name_sq' => $attributes['name_sq'],
                        'name_sr' => $attributes['name_sr'],
                        'name_en' => $attributes['name_en'],
                        'description' => $attributes['description'],
                        'is_active' => true,
                    ])->save();

                    continue;
                }

                if (Municipality::query()->where('slug', $attributes['slug'])->exists()) {
                    throw new RuntimeException("Municipality slug {$attributes['slug']} is already assigned to another code.");
                }

                Municipality::query()->create($attributes + ['is_active' => true]);
            }
        });
    }

    /** @return array<int, array{code: string, slug: string, name_sq: string, name_sr: string, name_en: string, description: string}> */
    private function municipalities(): array
    {
        $names = [
            ['decan', 'Deçan', 'Dečane', 'Deçan'],
            ['gjakovë', 'Gjakovë', 'Đakovica', 'Gjakova'],
            ['drenas', 'Gllogoc (Drenas)', 'Glogovac', 'Gllogoc (Drenas)'],
            ['gjilan', 'Gjilan', 'Gnjilane', 'Gjilan'],
            ['dragash', 'Dragash', 'Dragaš', 'Dragash'],
            ['istog', 'Istog', 'Istok', 'Istog'],
            ['kaçanik', 'Kaçanik', 'Kačanik', 'Kaçanik'],
            ['klinë', 'Klinë', 'Klina', 'Klina'],
            ['fushë-kosovë', 'Fushë Kosovë', 'Kosovo Polje', 'Kosovo Polje'],
            ['kamenicë', 'Kamenicë', 'Kosovska Kamenica', 'Kamenica'],
            ['mitrovicë-jugut', 'Mitrovicë e Jugut', 'Južna Mitrovica', 'South Mitrovica'],
            ['leposaviq', 'Leposaviq', 'Leposavić', 'Leposavić'],
            ['lipjan', 'Lipjan', 'Lipljan', 'Lipjan'],
            ['novobërdë', 'Novobërdë', 'Novo Brdo', 'Novo Brdo'],
            ['obiliq', 'Obiliq', 'Obilić', 'Obiliq'],
            ['rahovec', 'Rahovec', 'Orahovac', 'Orahovac'],
            ['pejë', 'Pejë', 'Peć', 'Peja'],
            ['podujevë', 'Podujevë', 'Podujevo', 'Podujevo'],
            ['prishtinë', 'Prishtinë', 'Priština', 'Pristina'],
            ['prizren', 'Prizren', 'Prizren', 'Prizren'],
            ['skenderaj', 'Skenderaj', 'Srbica', 'Skenderaj'],
            ['shtime', 'Shtime', 'Štimlje', 'Shtime'],
            ['shtërpcë', 'Shtërpcë', 'Štrpce', 'Štrpce'],
            ['suharekë', 'Suharekë', 'Suva Reka', 'Suva Reka'],
            ['ferizaj', 'Ferizaj', 'Uroševac', 'Ferizaj'],
            ['viti', 'Viti', 'Vitina', 'Vitina'],
            ['vushtrri', 'Vushtrri', 'Vučitrn', 'Vushtrri'],
            ['zubin-potok', 'Zubin Potok', 'Zubin Potok', 'Zubin Potok'],
            ['zveçan', 'Zveçan', 'Zvečan', 'Zvečan'],
            ['malishevë', 'Malishevë', 'Mališevo', 'Mališevo'],
            ['junik', 'Junik', 'Junik', 'Junik'],
            ['mamushë', 'Mamushë', 'Mamuša', 'Mamuša'],
            ['hani-i-elezit', 'Hani i Elezit', 'Elez Han', 'Elez Han'],
            ['graçanicë', 'Graçanicë', 'Gračanica', 'Gračanica'],
            ['ranillug', 'Ranillug', 'Ranilug', 'Ranillug'],
            ['partesh', 'Partesh', 'Parteš', 'Parteš'],
            ['kllokot', 'Kllokot', 'Klokot', 'Klokot'],
            ['mitrovicë-veriut', 'Mitrovicë e Veriut', 'Severna Mitrovica', 'North Mitrovica'],
        ];

        return array_map(static function (array $name): array {
            [$code, $nameSq, $nameSr, $nameEn] = $name;

            return [
                'code' => $code,
                'slug' => Str::slug($nameSq),
                'name_sq' => $nameSq,
                'name_sr' => $nameSr,
                'name_en' => $nameEn,
                'description' => "Municipality of {$nameEn}, Kosovo.",
            ];
        }, $names);
    }
}

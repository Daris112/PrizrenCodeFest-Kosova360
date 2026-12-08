<?php

namespace Database\Seeders;

use App\Models\CommunityCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CommunityCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = $this->categories();
        $localizedNames = $this->additionalLocalizedNames();
        $availableColumns = Schema::getColumnListing('community_categories');
        $slugs = array_map(static fn (array $category): string => $category[0], $categories);

        if (count($slugs) !== count(array_unique($slugs))) {
            throw new RuntimeException('Community category seed data contains duplicate slugs.');
        }

        DB::transaction(function () use ($categories, $localizedNames, $availableColumns): void {
            foreach ($categories as $sortOrder => [$slug, $nameSq, $nameSr, $nameEn, $description]) {
                $category = CommunityCategory::query()->firstOrNew(['slug' => $slug]);
                $attributes = [
                    'name_sq' => $nameSq,
                    'name_sr' => $nameSr,
                    'name_en' => $nameEn,
                    'description' => $description,
                    'is_active' => true,
                    'sort_order' => $sortOrder + 1,
                ];
                foreach (['bs', 'tr'] as $locale) {
                    $column = 'name_'.$locale;
                    if (in_array($column, $availableColumns, true)) {
                        $attributes[$column] = $localizedNames[$slug][$locale];
                    }
                }
                $category->fill($attributes)->save();
            }
        });
    }

    /** @return array<string, array{bs: string, tr: string}> */
    private function additionalLocalizedNames(): array
    {
        return [
            'roads-transportation' => ['bs' => 'Ceste i saobraćaj', 'tr' => 'Yollar ve ulaşım'],
            'street-lighting-electricity' => ['bs' => 'Ulična rasvjeta i električna energija', 'tr' => 'Sokak aydınlatması ve elektrik'],
            'waste-cleanliness' => ['bs' => 'Otpad i čistoća', 'tr' => 'Atık ve temizlik'],
            'water-sewage' => ['bs' => 'Voda i kanalizacija', 'tr' => 'Su ve kanalizasyon'],
            'parks-public-spaces' => ['bs' => 'Parkovi i javni prostori', 'tr' => 'Parklar ve kamusal alanlar'],
            'buildings-infrastructure' => ['bs' => 'Zgrade i javna infrastruktura', 'tr' => 'Binalar ve kamu altyapısı'],
            'environment-nature' => ['bs' => 'Okoliš i priroda', 'tr' => 'Çevre ve doğa'],
            'public-services' => ['bs' => 'Javne usluge', 'tr' => 'Kamu hizmetleri'],
            'animals-welfare' => ['bs' => 'Životinje i dobrobit životinja', 'tr' => 'Hayvanlar ve hayvan refahı'],
            'other-community' => ['bs' => 'Ostali problemi zajednice', 'tr' => 'Diğer topluluk sorunları'],
            'damaged-roads' => ['bs' => 'Oštećene ceste', 'tr' => 'Hasarlı yollar'],
            'broken-streetlights' => ['bs' => 'Neispravna ulična rasvjeta', 'tr' => 'Bozuk sokak lambaları'],
            'waste-dumping' => ['bs' => 'Otpad i nezakonito odlaganje', 'tr' => 'Atık ve yasa dışı döküm'],
            'water-supply' => ['bs' => 'Problemi s vodosnabdijevanjem', 'tr' => 'Su temini sorunları'],
            'sewage-drainage' => ['bs' => 'Kanalizacija i odvodnja', 'tr' => 'Kanalizasyon ve drenaj sorunları'],
            'parks-playgrounds' => ['bs' => 'Oštećeni parkovi i igrališta', 'tr' => 'Hasarlı parklar ve oyun alanları'],
            'public-infrastructure' => ['bs' => 'Oštećena javna infrastruktura', 'tr' => 'Hasarlı kamu altyapısı'],
            'environmental' => ['bs' => 'Problemi u okolišu', 'tr' => 'Çevresel sorunlar'],
            'public-space' => ['bs' => 'Održavanje javnih površina', 'tr' => 'Kamusal alanların bakımı'],
            'other-municipal' => ['bs' => 'Ostala komunalna pitanja', 'tr' => 'Diğer belediye sorunları'],
        ];
    }

    /** @return list<array{string, string, string, string, string}> */
    private function categories(): array
    {
        return [
            ['roads-transportation', 'Rrugë dhe transport', 'Putevi i prevoz', 'Roads and transportation', 'Road and transportation infrastructure problems.'],
            ['street-lighting-electricity', 'Ndriçimi publik dhe energjia elektrike', 'Ulična rasveta i električna energija', 'Street lighting and electricity', 'Street lighting and electricity infrastructure problems.'],
            ['waste-cleanliness', 'Mbeturinat dhe pastërtia', 'Otpad i čistoća', 'Waste and cleanliness', 'Waste management and public cleanliness problems.'],
            ['water-sewage', 'Uji dhe kanalizimi', 'Voda i kanalizacija', 'Water and sewage', 'Water supply, sewage, drainage, and flooding problems.'],
            ['parks-public-spaces', 'Parqet dhe hapësirat publike', 'Parkovi i javni prostori', 'Parks and public spaces', 'Parks, playgrounds, and public recreation spaces.'],
            ['buildings-infrastructure', 'Ndërtesat dhe infrastruktura publike', 'Zgrade i javna infrastruktura', 'Buildings and public infrastructure', 'Public buildings, structures, and infrastructure.'],
            ['environment-nature', 'Mjedisi dhe natyra', 'Životna sredina i priroda', 'Environment and nature', 'Environmental and nature concerns.'],
            ['public-services', 'Shërbimet publike', 'Javne usluge', 'Public services', 'Problems with local public services.'],
            ['animals-welfare', 'Kafshët dhe mirëqenia e tyre', 'Životinje i dobrobit životinja', 'Animals and animal welfare', 'Animal welfare and safety concerns.'],
            ['other-community', 'Probleme të tjera komunitare', 'Drugi problemi zajednice', 'Other community problems', 'Other community problems that do not fit another category.'],
            ['damaged-roads', 'Rrugë të dëmtuara', 'Oštećeni putevi', 'Damaged roads', 'Road surface or public road damage.'],
            ['broken-streetlights', 'Ndriçim publik i dëmtuar', 'Neispravna javna rasveta', 'Broken streetlights', 'Damaged or non-working public streetlights.'],
            ['waste-dumping', 'Mbeturina dhe hedhje ilegale', 'Otpad i nelegalno odlaganje', 'Waste and illegal dumping', 'Waste collection or suspected illegal dumping.'],
            ['water-supply', 'Probleme me furnizimin me ujë', 'Problemi sa vodosnabdevanjem', 'Water supply problems', 'Water supply concerns; responsibility may rest with a utility.'],
            ['sewage-drainage', 'Kanalizim dhe drenazh', 'Kanalizacija i odvodnjavanje', 'Sewage and drainage problems', 'Drainage or sewage infrastructure concerns.'],
            ['parks-playgrounds', 'Parqe dhe kënde lojërash të dëmtuara', 'Oštećeni parkovi i igrališta', 'Damaged parks and playgrounds', 'Damage to public parks, playgrounds, or recreation areas.'],
            ['public-infrastructure', 'Infrastrukturë publike e dëmtuar', 'Oštećena javna infrastruktura', 'Damaged public infrastructure', 'Other damage to public infrastructure.'],
            ['environmental', 'Shqetësime mjedisore', 'Ekološki problemi', 'Environmental concerns', 'Environmental issues that may require referral to another institution.'],
            ['public-space', 'Mirëmbajtja e hapësirave publike', 'Održavanje javnih površina', 'Public-space maintenance', 'Maintenance of public spaces and facilities.'],
            ['other-municipal', 'Çështje të tjera komunale', 'Drugi opštinski problemi', 'Other municipal issues', 'Other local concern requiring municipal or external review.'],
        ];
    }
}

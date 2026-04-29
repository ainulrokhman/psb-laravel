<?php

namespace Tests\Feature;

use App\Models\BayaItem;
use App\Models\BayaJenis;
use App\Models\Jenjang;
use App\Models\Kategori;
use App\Models\User;
use App\Services\BiayaService;
use Tests\TestCase;

class BiayaServiceTest extends TestCase
{
    protected BiayaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BiayaService();
    }

    /** @test */
    public function it_prioritizes_exact_gender_and_kategori_match()
    {
        // 1. Setup Biaya variations using BayaJenis instances (unsaved to DB)
        $item1 = new BayaJenis([
            'biaya_item_id' => 101,
            'category' => 'DU',
            'group' => 'Semua',
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'nominal' => 1000,
            'gender' => null,
            'student_kategori_id' => null,
        ]);
        $item1->id = 1;

        $item2 = new BayaJenis([
            'biaya_item_id' => 101,
            'category' => 'DU',
            'group' => 'Laki-laki',
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'nominal' => 2000,
            'gender' => 'Laki-laki',
            'student_kategori_id' => null,
        ]);
        $item2->id = 2;

        $exactMatch = new BayaJenis([
            'biaya_item_id' => 101,
            'category' => 'DU',
            'group' => 'Beasiswa Laki-laki',
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'nominal' => 500,
            'gender' => 'Laki-laki',
            'student_kategori_id' => 10, // Beasiswa ID
        ]);
        $exactMatch->id = 3;

        $itemGroup = collect([$item1, $item2, $exactMatch]);

        // 2. Setup criteria
        $userJenjang = 1;
        $userGender = 'Laki-laki';
        $userKategoriId = 10;
        $userKategoriName = 'Beasiswa';

        // 3. Test findBestItem logic directly
        $result = $this->service->findBestItem($itemGroup, $userJenjang, $userGender, $userKategoriId, $userKategoriName);
        
        $this->assertEquals(500, $result->nominal);
        $this->assertEquals(3, $result->id);
    }

    /** @test */
    public function it_falls_back_to_gender_only_match_successfully()
    {
        $item1 = new BayaJenis([
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'group' => 'Semua',
            'nominal' => 1000,
            'gender' => null,
            'student_kategori_id' => null,
        ]);
        $item1->id = 1;

        $genderMatch = new BayaJenis([
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'group' => 'Perempuan',
            'nominal' => 1500,
            'gender' => 'Perempuan',
            'student_kategori_id' => null,
        ]);
        $genderMatch->id = 2;

        $itemGroup = collect([$item1, $genderMatch]);

        $result = $this->service->findBestItem($itemGroup, 1, 'Perempuan', 11, 'Reguler');
        
        $this->assertEquals(1500, $result->nominal);
        $this->assertEquals(2, $result->id);
    }

    /** @test */
    public function it_falls_back_to_legacy_group_column_successfully()
    {
        $legacyMatch = new BayaJenis([
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'group' => 'Beasiswa', // Old style
            'nominal' => 800,
            'gender' => null,
            'student_kategori_id' => null,
        ]);
        $legacyMatch->id = 1;

        $itemGroup = collect([$legacyMatch]);

        $result = $this->service->findBestItem($itemGroup, 1, 'Perempuan', 10, 'Beasiswa');
        
        $this->assertEquals(800, $result->nominal);
        $this->assertEquals(1, $result->id);
    }

    /** @test */
    public function it_returns_multiple_items_for_spp_category()
    {
        $item1 = new BayaJenis([
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'group' => 'Semua',
            'nominal' => 1000,
            'gender' => null,
            'student_kategori_id' => null,
        ]);
        $item1->id = 1;

        $item2 = new BayaJenis([
            'jenjang_id' => 1,
            'age_group_config_id' => null,
            'group' => 'Semua',
            'nominal' => 1500,
            'gender' => null,
            'student_kategori_id' => null,
        ]);
        $item2->id = 2;

        $itemGroup = collect([$item1, $item2]);

        $itemGroup = collect([$item1, $item2]);

        $matches = $this->service->findAllMatchingItems($itemGroup, 1, 'Laki-laki', 11, 'Reguler');
        
        $this->assertCount(2, $matches);
        $this->assertEquals(2500, $matches->sum('nominal'));
    }
}

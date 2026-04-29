<?php

namespace App\Services;

use App\Models\BayaJenis;
use App\Models\User;
use Illuminate\Support\Collection;

class BiayaService
{
    /**
     * Get costs for a user based on their profile and category (e.g. DU, SPP).
     *
     * @param User $user
     * @param string $category
     * @return array
     */
    /**
     * Get costs for a user based on their profile and category (e.g. DU, SPP).
     *
     * @param User $user
     * @param string $category
     * @param string $mode 'single' (best item per type) or 'multiple' (all matching items)
     * @return array
     */
    public function getCostsForUser(User $user, string $category = 'DU', string $mode = 'single'): array
    {
        $userJenjang = $user->jenjang_id;
        $userGender = $user->jenis_kelamin;
        $userKategoriId = $user->kategori_id;
        $userAgeGroupConfigId = $user->userAgeGroup?->age_group_config_id ?? null;
        $userKategoriName = $user->kategori?->kategori;

        // Get items grouped by biaya_item_id
        $items = BayaJenis::with(['biayaItem', 'jenjang', 'ageGroupConfig'])
            ->where('category', $category)
            ->get()
            ->groupBy('biaya_item_id');

        $filteredItems = [];
        $total = 0;

        foreach ($items as $itemGroup) {
            if ($mode === 'multiple') {
                $matches = $this->findAllMatchingItems($itemGroup, $userJenjang, $userGender, $userKategoriId, $userKategoriName, $userAgeGroupConfigId);
                foreach ($matches as $match) {
                    $filteredItems[] = $match;
                    $total += $match->nominal;
                }
            } else {
                $bestItem = $this->findBestItem($itemGroup, $userJenjang, $userGender, $userKategoriId, $userKategoriName, $userAgeGroupConfigId);
                if ($bestItem) {
                    $filteredItems[] = $bestItem;
                    $total += $bestItem->nominal;
                }
            }
        }

        return [
            'total' => $total,
            'breakdown' => $filteredItems
        ];
    }

    /**
     * Finds all items that match the user's criteria (used for multiple selection like SPP plans).
     */
    public function findAllMatchingItems(
        Collection $itemGroup,
        ?int $userJenjang,
        ?string $userGender,
        ?int $userKategoriId,
        ?string $userKategoriName,
        ?int $userAgeGroupConfigId = null
    ): Collection {
        return $itemGroup->filter(function($item) use ($userJenjang, $userGender, $userKategoriId, $userKategoriName, $userAgeGroupConfigId) {
            // Jenjang and Age Group check
            if ($item->jenjang_id != $userJenjang && !is_null($item->jenjang_id)) return false;
            if ($item->age_group_config_id != $userAgeGroupConfigId && !is_null($item->age_group_config_id)) return false;

            // NEW Column match priority (if set, they MUST match)
            if (!is_null($item->gender) || !is_null($item->student_kategori_id)) {
                $genderMatch = is_null($item->gender) || $item->gender === $userGender;
                $kategoriMatch = is_null($item->student_kategori_id) || $item->student_kategori_id === $userKategoriId;
                return $genderMatch && $kategoriMatch;
            }

            // Legacy match
            if ($item->group === $userGender) return true;
            if ($userKategoriName && $item->group === $userKategoriName) return true;
            if (in_array($item->group, ['Semua', 'Semua Gender'])) return true;

            return false;
        });
    }

    /**
     * Logic to find the best match for a specific cost item based on priority.
     */
    public function findBestItem(
        Collection $itemGroup, 
        ?int $userJenjang, 
        ?string $userGender, 
        ?int $userKategoriId, 
        ?string $userKategoriName, 
        ?int $userAgeGroupConfigId = null
    ): ?BayaJenis
    {
        $matches = $this->findAllMatchingItems($itemGroup, $userJenjang, $userGender, $userKategoriId, $userKategoriName, $userAgeGroupConfigId);

        if ($matches->isEmpty()) {
            return null;
        }

        // Return the one with highest priority among matches
        // 1. New Columns Both set
        $p1 = $matches->first(fn($i) => !is_null($i->gender) && !is_null($i->student_kategori_id));
        if ($p1) return $p1;

        // 2. New Column Gender set
        $p2 = $matches->first(fn($i) => !is_null($i->gender));
        if ($p2) return $p2;

        // 3. New Column Kategori set
        $p3 = $matches->first(fn($i) => !is_null($i->student_kategori_id));
        if ($p3) return $p3;

        // 4. Legacy Gender
        $p4 = $matches->first(fn($i) => $i->group === $userGender);
        if ($p4) return $p4;

        // 5. Legacy Kategori
        $p5 = $matches->first(fn($i) => $i->group === $userKategoriName);
        if ($p5) return $p5;

        // 6. First catch-all or just first available
        return $matches->first();
    }
}

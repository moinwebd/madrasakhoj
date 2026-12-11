<?php

namespace Database\Seeders;

use App\Models\Union;
use App\Models\Village;
use Illuminate\Database\Seeder;

/**
 * Seeds villages from database/seeders/data/villages.csv.
 *
 * STATUS 11 Dec 2026: NO verified village list could be sourced,
 * so villages.csv holds only the header and this seeder seeds 0
 * rows. The table, model, on-demand endpoint, cascade level,
 * validation and display are all built and ready for data.
 *
 * What was checked (11 Dec 2026):
 *  - Official total: 90,049 villages (BBS Population and Housing
 *    Census 2022, final report).
 *  - @address-bd/villages (90,049 canonical BBS village identities,
 *    BBS PHC 2022 Community Series) — NOT obtainable: npm 404 and
 *    the GitHub repo (montasim/address-bd) 404s; it cannot be
 *    downloaded from any reachable source.
 *  - bd-geo-info (npm) — only ~47,800 places, Bangla names are
 *    machine-transliterated ("may differ from local spelling"):
 *    fails the accuracy bar.
 *  - BBS Census 2022 Community Reports (district PDFs) — English
 *    only (no Bengali names), 64 district PDFs of ~1,000 pages
 *    each; extracting + verifying 90,049 rows is beyond scope.
 *  - Wikipedia "List of villages in Bangladesh" — flat list, no
 *    parent (union) mapping: unusable for union linkage.
 *
 * Source that would complete this: the BBS Census 2022 Community
 * Reports (with Bengali names added from the union parishad lists),
 * or a future republication of @address-bd/villages. When a
 * verified villages.csv exists (columns: union_slug, name_en,
 * name_bn, slug, bbs_code), this seeder reads it in chunks exactly
 * like UnionSeeder and fails closed on an unknown union_slug.
 */
class VillageSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/villages.csv');

        if (! file_exists($path)) {
            $this->command->info('villages.csv not found — no villages seeded (see VillageSeeder docblock).');
            return;
        }

        $unions = Union::pluck('id', 'slug');

        $rows = [];
        $inserted = 0;
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);
            $unionId = $unions->get($data['union_slug']);

            // Fail closed: a village must link to an existing union.
            // Never guess a parent.
            if ($unionId === null) {
                fclose($handle);
                throw new \RuntimeException(
                    "VillageSeeder: unknown union_slug '{$data['union_slug']}' ".
                    "for village '{$data['name_en']}' — aborting, no villages seeded."
                );
            }

            $rows[] = [
                'union_id' => $unionId,
                'name_en' => $data['name_en'],
                'name_bn' => $data['name_bn'],
                'slug' => $data['slug'],
                'bbs_code' => $data['bbs_code'] !== '' ? $data['bbs_code'] : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($rows) >= 500) {
                $inserted += $this->insertChunk($rows);
                $rows = [];
            }
        }

        fclose($handle);

        if ($rows !== []) {
            $inserted += $this->insertChunk($rows);
        }

        if ($inserted === 0) {
            $this->command->info('villages.csv has no data rows — 0 villages seeded (no verified village list exists yet; see VillageSeeder docblock).');
        } else {
            $this->command->info("Seeded {$inserted} villages.");
        }
    }

    private function insertChunk(array $rows): int
    {
        // Upsert by slug keeps re-runs idempotent without wiping
        // data a rep or admin may have linked to, and stays fast
        // (one query per 500-row chunk, not one per village).
        Village::upsert($rows, ['slug']);

        return count($rows);
    }
}

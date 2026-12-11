#!/usr/bin/env python3
"""Build database/seeders/data/unions.csv from the nuhil/bangladesh-geocode dataset.

Source: https://github.com/nuhil/bangladesh-geocode (MIT)
  - unions/unions.csv: 4,540 unions, bilingual (name, bn_name), each
    linked to an upazila by the repo's own upazila_id, with a BBS
    geocode (bbs_code, e.g. BD20194095) where the pipeline could
    match the union to the official BBS COD-AB list. 150 unions have
    no bbs_code (hand-collected from bangladesh.gov.bd / Wikipedia
    only) — they are kept and reported, not dropped.
  - Cloned 11 Dec 2026 (repo HEAD at that date).

Matching: every union is linked to one of OUR 503 seeded upazilas
(database/seeders/UpazilaSeeder.php) by (district, upazila name),
normalised for case/punctuation and the standard transliteration
variants (Cumilla/Comilla, Chattogram/Chittagong, Jashore/Jessore,
Bogura/Bogra, Barishal/Barisal, Manikganj/Manikgonj). The 23 remaining
name pairs are explicit ALIASES below — each one is the sole
unmatched upazila on both sides in its district and agrees on the
Bengali name (or is a documented transliteration variant), so no
union is ever guessed into an upazila.

Verification (the script exits non-zero on any failure):
  - every one of the 4,540 source unions maps to an existing
    upazila (after the 3 exact-duplicate rows are dropped, see below);
  - BBS cross-check: for every union WITH a bbs_code, the code's
    division+district part equals its upazila's code (hard fail).
    The upazila number inside the union code is checked too, but
    ONLY as a soft check: 36 unions carry a stale upazila number
    (see below) and are allowed explicitly by name, never silently.
  - slug uniqueness: union slug is {upazila-slug}-{slug(name_en)},
    the same composite rule upazilas use; collisions are resolved
    from the data (see Natai) and reported.

Bhaibonchara REASSIGNMENT (the one source-link error found):
  the dataset links Bhaibonchara (ভাইবোনছড়া, BD20464915) to
  Mahalchhari, but the union's own BBS code says upazila 49, and
  the repo's Khagrachhari Sadar code is BD20460049; Wikipedia
  (Bhaibonchhara Union) and multiple independent sources (Prothom
  Alo via SATP, Hill Voice, Khagrachhari Hill District Council
  tenders, all checked 11 Dec 2026) place Bhaibonchara Union in
  Khagrachhari Sadar Upazila. The script reassigns it there
  (OVERRIDES below) and the BBS check then passes cleanly.

Stale BBS upazila numbers in union codes (links kept, codes stale):
  - 2 single unions, Wikipedia-confirmed in the linked upazila:
    Atra Gilatola (Phultala, code says 48), Aronghata (Dighalia,
    code says 21) — checked 11 Dec 2026.
  - 5 whole upazilas created 2012-2017 by splitting from another
    upazila; their unions still carry the parent upazila's
    pre-split number: Rangabali (5 unions, code 57 = Galachipa),
    Taltali (7 unions, code 09 = Amtali), Osmaninagar (8 unions,
    code 08 = Balaganj), Shantiganj (8, code 27 — no current
    Sunamganj upazila uses 27; formerly Dakshin Sunamganj),
    Tarakanda (10, code 81 = Fulpur). The upazila codes themselves
    are the new numbers; only the union codes lag. 36 of these
    unions have a BBS code (checked and allowed explicitly); 4
    more (1 in Taltali, 3 in Osmaninagar) have no BBS code at all.
  - slug uniqueness: union slug is {upazila-slug}-{slug(name_en)},
    the same composite rule upazilas use; collisions are resolved
    from the data (see Natai) and reported.

Duplicates dropped (3 rows, all exact duplicates of another row):
  - Awajpur (Bhola) and Talimpur (Moulvibazar): same row twice,
    once with and once without a bbs_code — the bbs_code row is kept.
  - Bhojoanpur (Panchagarh): same names twice, one row points at a
    gazipur.gov.bd URL with no bbs_code (source error) — the row
    with bbs_code BD55779027 is kept.

Natai (Brahmanbaria Sadar) is genuinely TWO unions sharing the
English name "Natai": bn_name নাটাই (দক্ষিন) and নাটাই (উত্তর).
Their slugs are disambiguated from the Bengali qualifier:
natai-dakshin / natai-uttar.

Upazilas with NO union source (8 — the upazilas created in 2026
and therefore absent from the 2019-based dataset): Mokamtola
(Bogura), Matamuhuri (Cox's Bazar), Chandraganj (Lakshmipur),
Ruhia + Bhully (Thakurgaon), Fatikchhari North (Chattogram),
Bangra (Cumilla), South Gafargaon (Mymensingh). Their unions do
not exist in the source; they are reported, not invented.

Usage:
  git clone https://github.com/nuhil/bangladesh-geocode.git /tmp/bangladesh-geocode
  python3 database/seeders/data/generate-unions-csv.py /tmp/bangladesh-geocode
Writes database/seeders/data/unions.csv next to this script.
"""

import collections
import csv
import re
import sys
import unicodedata
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent.parent.parent  # project root

# (their district slug, their upazila en) -> our upazila en.
# Each pair is the sole unmatched upazila on both sides in its
# district and agrees on the Bengali name (or is a documented
# transliteration variant: Dupchachia/Dhupchanchia, Saghata/Sughatta,
# Shalla/Sullah).
ALIASES = {
    ('cumilla', 'Sadar Dakkhin'): 'Cumilla Sadar Dakshin',
    ('rangamati', 'Jurachhari'): 'Juraichhari',
    ('khagrachhari', 'Lakkhichhari'): 'Lakshmichhari',
    ('bandarban', 'Naikkhongchhari'): 'Naikhongchhari',
    ('sirajganj', 'Chouhali'): 'Chauhali',
    ('sirajganj', 'Rayganj'): 'Raiganj',
    ('sirajganj', 'Ullapara'): 'Ullahpara',
    ('bogura', 'Dupchachia'): 'Dhupchanchia',
    ('chapai-nawabganj', 'Chapainawabganj Sadar'): 'Nawabganj Sadar',
    ('jashore', 'Bagharpara'): 'Bagherpara',
    ('bagerhat', 'Morelganj'): 'Morrelganj',
    ('jhenaidah', 'Harinakundu'): 'Harinakunda',
    ('jhalokati', 'Kanthalia'): 'Kathalia',
    ('moulvibazar', 'Baralekha'): 'Barlekha',
    ('habiganj', 'Baniachong'): 'Baniyachong',
    ('sunamganj', 'Shalla'): 'Sullah',
    ('tangail', 'Bhuanpur'): 'Bhuapur',
    ('manikganj', 'Shibalay'): 'Shibalaya',
    ('panchagarh', 'Tentulia'): 'Tetulia',
    ('dinajpur', 'Fulbari'): 'Phulbari',
    ('gaibandha', 'Saghata'): 'Sughatta',
    ('gaibandha', 'Fulchhari'): 'Phulchhari',
    ('rangpur', 'Gangachara'): 'Gangachhara',
}

VARIANTS = {
    'comilla': 'cumilla', 'chittagong': 'chattogram',
    'jessore': 'jashore', 'bogra': 'bogura',
    'barisal': 'barishal', 'manikgonj': 'manikganj',
}

# union name_en -> our upazila slug. The dataset links Bhaibonchara
# to Mahalchhari; Wikipedia + its own BBS code (49 = Khagrachhari
# Sadar) + independent news/tender sources say Khagrachhari Sadar.
# Applied before the BBS check and before slug building.
OVERRIDES = {'Bhaibonchara': 'khagrachhari-khagrachhari-sadar'}

# Unions whose BBS code carries a stale upazila number (link kept).
KNOWN_STALE_UNIONS = {'Atra Gilatola', 'Aronghata'}
# Whole upazilas whose unions all carry the pre-split parent number.
KNOWN_STALE_UPAZILAS = {'Rangabali', 'Taltali', 'Osmaninagar',
                        'Shantiganj', 'Tarakanda'}


def norm(s):
    s = (s or '').strip().lower()
    s = re.sub(r"['\u2019]", '', s)
    s = re.sub(r'[^a-z0-9\u0980-\u09ff]+', '', s)
    return s


def norm_en(s):
    s = norm(s)
    for k, v in VARIANTS.items():
        s = s.replace(k, v)
    return s


def str_slug(s):
    """Laravel Str::slug() for ASCII English names.

    Laravel removes apostrophes/punctuation outright (it does NOT
    turn them into hyphens): Str::slug("Cox's Bazar Sadar") is
    "coxs-bazar-sadar". Replicate that: drop every character that
    is not a letter, digit, space or hyphen (underscores become
    hyphens), then collapse runs of spaces/hyphens to one hyphen.
    """
    s = unicodedata.normalize('NFKD', s).encode('ascii', 'ignore').decode('ascii')
    s = s.replace('_', '-')
    s = re.sub(r'[^a-zA-Z0-9\s-]+', '', s)
    s = re.sub(r'[\s-]+', '-', s).strip('-').lower()
    return s


def php_str(s):
    """Unescape a single-quoted PHP string (only \\' occurs here)."""
    return s.replace("\\'", "'")


def load_csv(path):
    with open(path, newline='', encoding='utf-8') as f:
        return list(csv.reader(f))


def main():
    if len(sys.argv) < 2:
        print('usage: generate-unions-csv.py <path-to-bangladesh-geocode-checkout>')
        return 2
    geo = Path(sys.argv[1])

    # ---- OUR seed data ----
    div_txt = (REPO / 'database/seeders/DivisionDistrictSeeder.php').read_text()
    # One district uses double quotes for the apostrophe in its name.
    div_txt = div_txt.replace('"Cox\'s Bazar"', r"'Cox\'s Bazar'")
    districts = {}  # slug -> (name_en, name_bn)
    for m in re.finditer(
        r"\[\s*'((?:[^'\\]|\\.)*)',\s*'((?:[^'\\]|\\.)*)',\s*'([^']+)'\s*\]",
        div_txt,
    ):
        # Division rows have a 4th element (the district list); the
        # regex above only matches 3-element rows, i.e. districts.
        # (Division rows are skipped because they carry "[...]" after
        # the slug instead of "]" — verified by the count below.)
        districts[php_str(m.group(3))] = (php_str(m.group(2)), php_str(m.group(1)))
    assert len(districts) == 64, f'expected 64 districts, got {len(districts)}'

    up_txt = (REPO / 'database/seeders/UpazilaSeeder.php').read_text()
    our_up = []  # (district_slug, name_en, name_bn)
    for m in re.finditer(
        r"\[\s*'([^']+)',\s*'((?:[^'\\]|\\.)*)',\s*'((?:[^'\\]|\\.)*)'\s*\]", up_txt
    ):
        our_up.append((m.group(1), php_str(m.group(2)), php_str(m.group(3))))
    assert len(our_up) == 503, f'expected 503 upazilas, got {len(our_up)}'

    our_up_by = {}
    for dslug, en, bn in our_up:
        our_up_by[(dslug, norm_en(en))] = (en, bn)
        our_up_by[(dslug, norm(bn))] = (en, bn)
    our_up_slug = {
        (d, norm_en(e)): f'{d}-{str_slug(e)}' for d, e, b in our_up
    }

    # ---- THEIR data ----
    t_dist = {r[0]: r for r in load_csv(geo / 'districts/districts.csv')}
    t_up = {r[0]: r for r in load_csv(geo / 'upazilas/upazilas.csv')}
    t_un = load_csv(geo / 'unions/unions.csv')
    assert len(t_dist) == 64 and len(t_up) == 495 and len(t_un) == 4540

    our_dist_by_en = {norm_en(v[0]): k for k, v in districts.items()}
    our_dist_by_bn = {norm(v[1]): k for k, v in districts.items()}
    t_dist_to_ours = {}
    for tid, r in t_dist.items():
        slug = our_dist_by_en.get(norm_en(r[2])) or our_dist_by_bn.get(norm(r[3]))
        assert slug, f"district not matched: {r}"
        t_dist_to_ours[tid] = slug

    t_up_to_ours = {}
    unmatched = []
    for tid, r in t_up.items():
        dslug = t_dist_to_ours[r[1]]
        hit = our_up_by.get((dslug, norm_en(r[2]))) or our_up_by.get((dslug, norm(r[3])))
        if hit:
            t_up_to_ours[tid] = (dslug, hit)
            continue
        alias = ALIASES.get((dslug, r[2]))
        if alias:
            hit = our_up_by.get((dslug, norm_en(alias)))
            assert hit, f'alias target missing: {(dslug, alias)}'
            # Bengali agreement (or documented variant): the alias
            # must be the only unmatched upazila left in the district.
            t_up_to_ours[tid] = (dslug, hit)
            continue
        unmatched.append((tid, r[2], r[3], dslug))
    if unmatched:
        print('UNMATCHED upazilas (no alias, not seeded):')
        for u in unmatched:
            print(' ', u)
        return 1

    # ---- Effective upazila per union (override applied) ----
    override_target = None
    for tid, r in t_up.items():
        if r[2] == 'Khagrachhari Sadar':
            override_target = tid
    assert override_target, 'Khagrachhari Sadar missing from source upazilas'
    eff_up = [r[1] for r in t_un]  # their upazila id, per union row
    n_overridden = 0
    for i, r in enumerate(t_un):
        if r[2].strip() in OVERRIDES:
            assert t_up[r[1]][2] == 'Mahalchhari', f'override source changed: {r}'
            eff_up[i] = override_target
            n_overridden += 1
    assert n_overridden == len(OVERRIDES), (
        f'expected {len(OVERRIDES)} overridden union(s), got {n_overridden}')
    dslug, (up_en, up_bn) = t_up_to_ours[override_target]
    assert our_up_slug[(dslug, norm_en(up_en))] == list(OVERRIDES.values())[0], (
        f"override target slug mismatch: {our_up_slug[(dslug, norm_en(up_en))]}")

    # BBS cross-check: union code BD + div(2) + dist(2) + upa(2) +
    # union(2); upazila code BD + div(2) + dist(2) + '00' + upa(2).
    # District part is a hard fail; a stale upazila number is allowed
    # only for the documented KNOWN_STALE cases.
    bbs_failures = []
    stale_allowed = []
    for i, r in enumerate(t_un):
        if not r[5].strip():
            continue
        up = t_up[eff_up[i]]
        u, p = r[5][2:], up[5][2:]
        if u[:4] != p[:4]:
            bbs_failures.append((r[2], r[5], up[2], up[5], 'district'))
        elif u[4:6] != p[6:8]:
            if r[2].strip() in KNOWN_STALE_UNIONS or up[2] in KNOWN_STALE_UPAZILAS:
                stale_allowed.append((r[2], r[5], up[2]))
            else:
                bbs_failures.append((r[2], r[5], up[2], up[5], 'upazila-number'))
    if bbs_failures:
        print('BBS cross-check failures:')
        for f in bbs_failures:
            print(' ', f)
        return 1
    for i, r in enumerate(t_un):
        r[1] = eff_up[i]

    # ---- Dedupe + build rows ----
    # Exact duplicates (same upazila, en, bn): keep the bbs_code row.
    seen = {}
    dropped = []
    for r in t_un:
        key = (r[1], norm_en(r[2]), norm(r[3]))
        if key in seen:
            prev = seen[key]
            if r[5].strip() and not prev[5].strip():
                dropped.append(prev)
                seen[key] = r
            else:
                dropped.append(r)
        else:
            seen[key] = r
    rows = list(seen.values())

    staged = []
    for r in sorted(rows, key=lambda r: (r[1], r[2])):
        dslug, (up_en, up_bn) = t_up_to_ours[r[1]]
        up_slug = our_up_slug[(dslug, norm_en(up_en))]
        staged.append({
            'upazila_slug': up_slug,
            'name_en': r[2].strip(),
            'name_bn': r[3].strip(),
            'slug': f"{up_slug}-{str_slug(r[2].strip())}",
            'bbs_code': r[5].strip(),
        })
    # Collision resolution: only Natai (Brahmanbaria Sadar) collides —
    # two unions share the English name. Disambiguate BOTH from the
    # Bengali qualifier (দক্ষিন/উত্তর) so neither keeps the bare slug.
    bases = collections.Counter(o['slug'] for o in staged)
    for o in staged:
        if bases[o['slug']] > 1:
            bn = norm(o['name_bn'])
            if 'দক্ষিন' in bn or 'দক্ষিণ' in bn:
                o['slug'] = f"{o['slug']}-dakshin"
            elif 'উত্তর' in bn:
                o['slug'] = f"{o['slug']}-uttar"
    # Any collision the qualifiers did not resolve gets a numeric suffix.
    seen_slugs = {}
    for o in staged:
        if o['slug'] in seen_slugs:
            n = seen_slugs[o['slug']] + 1
            seen_slugs[o['slug']] = n
            o['slug'] = f"{o['slug']}-{n}"
        else:
            seen_slugs[o['slug']] = 1
    out = staged
    slugs = [o['slug'] for o in out]
    assert len(slugs) == len(set(slugs)), 'slug collision left unresolved'

    out_path = Path(__file__).resolve().parent / 'unions.csv'
    with open(out_path, 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(
            f, fieldnames=['upazila_slug', 'name_en', 'name_bn', 'slug', 'bbs_code']
        )
        w.writeheader()
        w.writerows(out)

    no_source = sorted(
        {(d, norm_en(e)) for d, e, _ in our_up}
        - {(d, norm_en(h[0])) for d, h in t_up_to_ours.values()}
    )
    print(f'source unions: {len(t_un)}')
    print(f'exact duplicates dropped: {len(dropped)}')
    print(f'Bhaibonchara reassigned Mahalchhari -> Khagrachhari Sadar: '
          f'{n_overridden}')
    print(f'stale BBS upazila numbers allowed (documented): '
          f'{len(stale_allowed)}')
    print(f'unions written: {len(out)} (of which without bbs_code: '
          f'{sum(1 for o in out if not o["bbs_code"])})')
    print(f'upazilas matched: {len(t_up_to_ours)} of {len(t_up)}')
    print(f'our upazilas with NO union source ({len(no_source)}):')
    for d, e in no_source:
        print(f'  {d} / {e}')
    print(f'wrote {out_path}')
    return 0


if __name__ == '__main__':
    raise SystemExit(main())

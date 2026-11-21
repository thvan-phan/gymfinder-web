<?php
declare(strict_types=1);

/**
 * Integration tests: xóa cứng / tạm ẩn (gym, HLV, danh mục).
 * Chạy trên bản sao SQLite — không đụng DB thật.
 *
 * Usage: php source/scripts/test_delete_hide_logic.php
 */

$root = dirname(__DIR__);
$liveDb = $root . '/database/gymfinder.sqlite';
$testDb = $root . '/database/gymfinder.delete_test.sqlite';

if (!is_file($liveDb)) {
    fwrite(STDERR, "Missing {$liveDb}\n");
    exit(1);
}
@unlink($testDb);
if (!copy($liveDb, $testDb)) {
    fwrite(STDERR, "Cannot copy SQLite to test DB\n");
    exit(1);
}

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/scripts/test_delete_hide_logic.php';
$_SERVER['HTTPS'] = 'off';

require_once $root . '/backend/internationalization.php';
$config = require $root . '/backend/config.php';
$config['driver'] = 'sqlite';
$config['sqlite_path'] = $testDb;
$GLOBALS['GF_CONFIG'] = $config;

require_once $root . '/backend/db.php';
require_once $root . '/backend/helpers.php';
require_once $root . '/backend/repositories/common_repository.php';
require_once $root . '/backend/repositories/gym_repository.php';
require_once $root . '/backend/repositories/trainer_repository.php';
require_once $root . '/backend/resources/common.php';
require_once $root . '/backend/resources/admin_resource.php';

gf_db_init($config);
$pdo = gf_pdo();
$pdo->exec('PRAGMA foreign_keys = ON');

$pass = 0;
$fail = 0;
$notes = [];

function assert_true(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  {$name}\n";
        return;
    }
    $fail++;
    echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

function count_where(string $sql, array $params = []): int
{
    $st = gf_pdo()->prepare($sql);
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function fetch_one(string $sql, array $params = []): ?array
{
    $st = gf_pdo()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

echo "=== GYMFINDER delete/hide logic tests ===\n";
echo "DB: {$testDb}\n\n";

// ---------------------------------------------------------------------------
// Seed helpers: create isolated fixtures with unique names
// ---------------------------------------------------------------------------
$suffix = 'T' . substr((string) time(), -6);

$districtId = (int) $pdo->query('SELECT id FROM districts ORDER BY id LIMIT 1')->fetchColumn();
assert_true('fixture: has district', $districtId > 0);

$pdo->prepare('INSERT INTO categories (name, slug, description, is_active) VALUES (?,?,?,1)')
    ->execute(["Cat {$suffix}", "cat-{$suffix}", 'test cat']);
$catId = (int) $pdo->lastInsertId();

$pdo->prepare('INSERT INTO amenities (name, slug) VALUES (?,?)')->execute(["Amen {$suffix}", "amen-{$suffix}"]);
$amenityId = (int) $pdo->lastInsertId();

$pdo->prepare('INSERT INTO features (name, slug) VALUES (?,?)')->execute(["Feat {$suffix}", "feat-{$suffix}"]);
$featureId = (int) $pdo->lastInsertId();

$pdo->prepare('INSERT INTO specialties (name, slug) VALUES (?,?)')->execute(["Spec {$suffix}", "spec-{$suffix}"]);
$specId = (int) $pdo->lastInsertId();

$pdo->prepare(
    "INSERT INTO gyms (name, slug, address, district_id, price_min, price_max, status, avg_rating, review_count, is_featured)
     VALUES (?,?,?,?,?,?, 'active', 0, 0, 0)"
)->execute(["GymA {$suffix}", "gyma-{$suffix}", 'Addr A', $districtId, 100000, 200000]);
$gymA = (int) $pdo->lastInsertId();

$pdo->prepare(
    "INSERT INTO gyms (name, slug, address, district_id, price_min, price_max, status, avg_rating, review_count, is_featured)
     VALUES (?,?,?,?,?,?, 'active', 0, 0, 0)"
)->execute(["GymB {$suffix}", "gymb-{$suffix}", 'Addr B', $districtId, 100000, 200000]);
$gymB = (int) $pdo->lastInsertId();

$pdo->prepare(
    "INSERT INTO gyms (name, slug, address, district_id, price_min, price_max, status, avg_rating, review_count, is_featured)
     VALUES (?,?,?,?,?,?, 'active', 0, 0, 0)"
)->execute(["GymEmpty {$suffix}", "gymempty-{$suffix}", 'Addr E', $districtId, 100000, 200000]);
$gymEmpty = (int) $pdo->lastInsertId();

$pdo->prepare(
    "INSERT INTO trainers (full_name, slug, specialty_id, years_experience, bio, phone, district_id, status, avg_rating, review_count, is_featured)
     VALUES (?,?,?,1,'bio','0900000001',?,'active',0,0,0)"
)->execute(["PT OnlyA {$suffix}", "pt-onlya-{$suffix}", $specId, $districtId]);
$ptOnlyA = (int) $pdo->lastInsertId();

$pdo->prepare(
    "INSERT INTO trainers (full_name, slug, specialty_id, years_experience, bio, phone, district_id, status, avg_rating, review_count, is_featured)
     VALUES (?,?,?,1,'bio','0900000002',?,'active',0,0,0)"
)->execute(["PT Multi {$suffix}", "pt-multi-{$suffix}", $specId, $districtId]);
$ptMulti = (int) $pdo->lastInsertId();

$pdo->prepare(
    "INSERT INTO trainers (full_name, slug, specialty_id, years_experience, bio, phone, district_id, status, avg_rating, review_count, is_featured)
     VALUES (?,?,?,1,'bio','0900000003',?,'active',0,0,0)"
)->execute(["PT Solo {$suffix}", "pt-solo-{$suffix}", $specId, $districtId]);
$ptSolo = (int) $pdo->lastInsertId();

$pdo->prepare('INSERT INTO trainer_specialties (trainer_id, specialty_id) VALUES (?,?)')->execute([$ptOnlyA, $specId]);
$pdo->prepare('INSERT INTO trainer_specialties (trainer_id, specialty_id) VALUES (?,?)')->execute([$ptMulti, $specId]);
$pdo->prepare('INSERT INTO trainer_specialties (trainer_id, specialty_id) VALUES (?,?)')->execute([$ptSolo, $specId]);

$pdo->prepare('INSERT INTO gym_trainers (gym_id, trainer_id) VALUES (?,?)')->execute([$gymA, $ptOnlyA]);
$pdo->prepare('INSERT INTO gym_trainers (gym_id, trainer_id) VALUES (?,?)')->execute([$gymA, $ptMulti]);
$pdo->prepare('INSERT INTO gym_trainers (gym_id, trainer_id) VALUES (?,?)')->execute([$gymB, $ptMulti]);
$pdo->prepare('INSERT INTO gym_trainers (gym_id, trainer_id) VALUES (?,?)')->execute([$gymB, $ptSolo]);

$pdo->prepare('INSERT INTO gym_categories (gym_id, category_id) VALUES (?,?)')->execute([$gymA, $catId]);
$pdo->prepare('INSERT INTO gym_categories (gym_id, category_id) VALUES (?,?)')->execute([$gymB, $catId]);
$pdo->prepare('INSERT INTO gym_amenities (gym_id, amenity_id) VALUES (?,?)')->execute([$gymA, $amenityId]);
$pdo->prepare('INSERT INTO gym_features (gym_id, feature_id) VALUES (?,?)')->execute([$gymA, $featureId]);

assert_true('fixture: seeded', $gymA > 0 && $ptOnlyA > 0 && $catId > 0);

echo "\n--- UC: Gym tạm ẩn / kích hoạt ---\n";
gf_set_entity_status('gyms', $gymA, 'hidden');
assert_true(
    'G1 hide gym → status=hidden',
    fetch_one('SELECT status FROM gyms WHERE id=?', [$gymA])['status'] === 'hidden'
);
// Public trainers require an active linked gym
$ptOnlyAPublic = count_where(
    "SELECT COUNT(*) FROM trainers t
     WHERE t.id=? AND t.status='active'
       AND EXISTS (SELECT 1 FROM gym_trainers gt JOIN gyms g ON g.id=gt.gym_id WHERE gt.trainer_id=t.id AND g.status='active')",
    [$ptOnlyA]
);
assert_true('G2 hide GymA → PT only-A biến mất khỏi listing public', $ptOnlyAPublic === 0);
$ptMultiPublic = count_where(
    "SELECT COUNT(*) FROM trainers t
     WHERE t.id=? AND t.status='active'
       AND EXISTS (SELECT 1 FROM gym_trainers gt JOIN gyms g ON g.id=gt.gym_id WHERE gt.trainer_id=t.id AND g.status='active')",
    [$ptMulti]
);
assert_true('G3 hide GymA → PT multi vẫn hiện qua GymB', $ptMultiPublic === 1);
gf_set_entity_status('gyms', $gymA, 'active');
assert_true(
    'G4 unhide gym → status=active',
    fetch_one('SELECT status FROM gyms WHERE id=?', [$gymA])['status'] === 'active'
);

echo "\n--- UC: Gym xóa cứng (ràng buộc HLV) ---\n";
$resBlock = gf_admin_delete_gym($gymA);
assert_true(
    'G5 xóa GymA còn HLV → BLOCK',
    ($resBlock['ok'] ?? false) === false && ($resBlock['code'] ?? '') === 'BUSINESS_RULE',
    json_encode($resBlock, JSON_UNESCAPED_UNICODE)
);
assert_true('G6 GymA vẫn tồn tại sau block', count_where('SELECT COUNT(*) FROM gyms WHERE id=?', [$gymA]) === 1);
assert_true(
    'G7 liên kết gym_trainers GymA còn nguyên',
    count_where('SELECT COUNT(*) FROM gym_trainers WHERE gym_id=?', [$gymA]) === 2
);

$resEmpty = gf_admin_delete_gym($gymEmpty);
assert_true('G8 xóa gym không HLV → OK', ($resEmpty['ok'] ?? false) === true, json_encode($resEmpty));
assert_true('G9 gym empty đã biến mất', count_where('SELECT COUNT(*) FROM gyms WHERE id=?', [$gymEmpty]) === 0);

echo "\n--- UC: HLV tạm ẩn / kích hoạt ---\n";
gf_set_entity_status('trainers', $ptSolo, 'hidden');
assert_true(
    'T1 hide PT → status=hidden',
    fetch_one('SELECT status FROM trainers WHERE id=?', [$ptSolo])['status'] === 'hidden'
);
assert_true(
    'T2 hide PT → gym_trainers vẫn giữ (không gỡ link)',
    count_where('SELECT COUNT(*) FROM gym_trainers WHERE trainer_id=?', [$ptSolo]) === 1
);
$activePtOnB = count_where(
    "SELECT COUNT(*) FROM trainers t JOIN gym_trainers gt ON gt.trainer_id=t.id
     WHERE gt.gym_id=? AND t.status='active'",
    [$gymB]
);
assert_true('T3 hide PT solo → GymB chỉ còn PT multi active', $activePtOnB === 1);
gf_set_entity_status('trainers', $ptSolo, 'active');

echo "\n--- UC: HLV xóa cứng (cascade gỡ link) ---\n";
$linksBefore = count_where('SELECT COUNT(*) FROM gym_trainers WHERE trainer_id=?', [$ptMulti]);
assert_true('T4 PT multi có ≥2 link trước xóa', $linksBefore >= 2);
$resDelPt = gf_admin_delete_trainer($ptMulti);
assert_true('T5 xóa PT multi dù còn link → OK', ($resDelPt['ok'] ?? false) === true, json_encode($resDelPt));
assert_true('T6 trainer row đã xóa', count_where('SELECT COUNT(*) FROM trainers WHERE id=?', [$ptMulti]) === 0);
assert_true('T7 gym_trainers của PT đã gỡ', count_where('SELECT COUNT(*) FROM gym_trainers WHERE trainer_id=?', [$ptMulti]) === 0);
assert_true('T8 trainer_specialties của PT đã gỡ', count_where('SELECT COUNT(*) FROM trainer_specialties WHERE trainer_id=?', [$ptMulti]) === 0);
assert_true('T9 GymA/GymB vẫn tồn tại', count_where('SELECT COUNT(*) FROM gyms WHERE id IN (?,?)', [$gymA, $gymB]) === 2);
assert_true(
    'T10 PT only-A không bị xóa nhầm',
    count_where('SELECT COUNT(*) FROM trainers WHERE id=?', [$ptOnlyA]) === 1
);

// After deleting multi, GymA still has ptOnlyA → still blocked
$resBlock2 = gf_admin_delete_gym($gymA);
assert_true(
    'T11 GymA vẫn BLOCK vì còn PT only-A',
    ($resBlock2['ok'] ?? false) === false && ($resBlock2['code'] ?? '') === 'BUSINESS_RULE'
);

// Delete remaining PT on GymA then gym delete should succeed
$resDelOnly = gf_admin_delete_trainer($ptOnlyA);
assert_true('T12 xóa PT only-A → OK', ($resDelOnly['ok'] ?? false) === true);
$resGymA = gf_admin_delete_gym($gymA);
assert_true('T13 sau khi hết HLV → xóa GymA OK', ($resGymA['ok'] ?? false) === true, json_encode($resGymA));
assert_true('T14 GymA đã xóa', count_where('SELECT COUNT(*) FROM gyms WHERE id=?', [$gymA]) === 0);
assert_true('T15 gym_categories GymA đã theo gym (CASCADE/manual)', count_where('SELECT COUNT(*) FROM gym_categories WHERE gym_id=?', [$gymA]) === 0);

echo "\n--- UC: Danh mục tạm ẩn (categories) ---\n";
gf_set_entity_status('categories', $catId, 'hidden');
assert_true(
    'C1 ẩn category → is_active=0',
    (int) fetch_one('SELECT is_active FROM categories WHERE id=?', [$catId])['is_active'] === 0
);
assert_true(
    'C2 ẩn category → gym_categories vẫn giữ',
    count_where('SELECT COUNT(*) FROM gym_categories WHERE category_id=?', [$catId]) >= 1
);
gf_set_entity_status('categories', $catId, 'active');

echo "\n--- UC: Danh mục xóa cứng (cascade gỡ link) ---\n";
$linkedGyms = count_where('SELECT COUNT(*) FROM gym_categories WHERE category_id=?', [$catId]);
assert_true('C3 category đang gắn gym', $linkedGyms >= 1);
try {
    gf_admin_delete_category($catId);
    $catDeleted = true;
    $catErr = '';
} catch (Throwable $e) {
    $catDeleted = false;
    $catErr = $e->getMessage();
}
assert_true('C4 xóa category đang dùng → OK (cascade)', $catDeleted, $catErr);
assert_true('C5 category row đã xóa', count_where('SELECT COUNT(*) FROM categories WHERE id=?', [$catId]) === 0);
assert_true('C6 gym_categories đã gỡ', count_where('SELECT COUNT(*) FROM gym_categories WHERE category_id=?', [$catId]) === 0);
assert_true('C7 GymB vẫn tồn tại sau xóa category', count_where('SELECT COUNT(*) FROM gyms WHERE id=?', [$gymB]) === 1);

// Amenity cascade — link GymA đã mất khi xóa gym (CASCADE); catalog amenity vẫn còn.
assert_true(
    'C8 sau xóa GymA: amenity catalog còn, link GymA đã mất',
    count_where('SELECT COUNT(*) FROM amenities WHERE id=?', [$amenityId]) === 1
    && count_where('SELECT COUNT(*) FROM gym_amenities WHERE amenity_id=? AND gym_id=?', [$amenityId, $gymA]) === 0
);
$pdo->prepare('INSERT OR IGNORE INTO gym_amenities (gym_id, amenity_id) VALUES (?,?)')->execute([$gymB, $amenityId]);
assert_true('C8b gắn lại amenity vào GymB', count_where('SELECT COUNT(*) FROM gym_amenities WHERE amenity_id=?', [$amenityId]) === 1);
$pdo->prepare('DELETE FROM gym_amenities WHERE amenity_id=?')->execute([$amenityId]);
$pdo->prepare('DELETE FROM amenities WHERE id=?')->execute([$amenityId]);
assert_true('C9 xóa amenity + gỡ link → OK', count_where('SELECT COUNT(*) FROM amenities WHERE id=?', [$amenityId]) === 0);
assert_true('C10 gym_amenities đã gỡ', count_where('SELECT COUNT(*) FROM gym_amenities WHERE amenity_id=?', [$amenityId]) === 0);

// Feature cascade
$pdo->prepare('INSERT OR IGNORE INTO gym_features (gym_id, feature_id) VALUES (?,?)')->execute([$gymB, $featureId]);
$pdo->prepare('DELETE FROM gym_features WHERE feature_id=?')->execute([$featureId]);
$pdo->prepare('DELETE FROM features WHERE id=?')->execute([$featureId]);
assert_true('C11 xóa feature + gỡ link → OK', count_where('SELECT COUNT(*) FROM features WHERE id=?', [$featureId]) === 0);

// Specialty cascade — recreate PT with only this specialty
$pdo->prepare(
    "INSERT INTO trainers (full_name, slug, specialty_id, years_experience, bio, phone, district_id, status, avg_rating, review_count, is_featured)
     VALUES (?,?,?,1,'bio','0900000009',?,'active',0,0,0)"
)->execute(["PT Spec {$suffix}", "pt-spec-{$suffix}", $specId, $districtId]);
$ptSpec = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO trainer_specialties (trainer_id, specialty_id) VALUES (?,?)')->execute([$ptSpec, $specId]);
$pdo->prepare('INSERT INTO gym_trainers (gym_id, trainer_id) VALUES (?,?)')->execute([$gymB, $ptSpec]);

$pdo->prepare('DELETE FROM trainer_specialties WHERE specialty_id=?')->execute([$specId]);
$pdo->prepare('UPDATE trainers SET specialty_id=NULL WHERE specialty_id=?')->execute([$specId]);
$pdo->prepare('DELETE FROM specialties WHERE id=?')->execute([$specId]);
assert_true('C12 xóa specialty đang dùng → OK', count_where('SELECT COUNT(*) FROM specialties WHERE id=?', [$specId]) === 0);
assert_true('C13 trainer_specialties đã gỡ', count_where('SELECT COUNT(*) FROM trainer_specialties WHERE specialty_id=?', [$specId]) === 0);
$ptSpecRow = fetch_one('SELECT specialty_id FROM trainers WHERE id=?', [$ptSpec]);
assert_true('C14 trainers.specialty_id → NULL', $ptSpecRow !== null && $ptSpecRow['specialty_id'] === null);
// Side-effect: trainer không còn specialty → biến mất khỏi filter “có PT chuyên môn”
$hasSpecLink = count_where('SELECT COUNT(*) FROM trainer_specialties WHERE trainer_id=?', [$ptSpec]);
assert_true('C15 side-effect: PT mất specialty (expected)', $hasSpecLink === 0);
$notes[] = 'Xóa chuyên môn cascade: HLV mất specialty → có thể không còn hiện trong filter cần EXISTS trainer_specialties (hợp lý nếu admin chủ ý xóa).';

echo "\n--- UC: District vẫn chặn ---\n";
$usedDistrict = (int) $pdo->query('SELECT district_id FROM gyms LIMIT 1')->fetchColumn();
$gymsInDist = count_where('SELECT COUNT(*) FROM gyms WHERE district_id=?', [$usedDistrict]);
assert_true('D1 district đang được gym dùng', $gymsInDist > 0);
$blockedDistrict = false;
$districtErr = '';
try {
    // Mirror categories.php rule
    $st = $pdo->prepare('SELECT COUNT(*) FROM gyms WHERE district_id=?');
    $st->execute([$usedDistrict]);
    if ((int) $st->fetchColumn() > 0) {
        throw new RuntimeException('blocked by gyms');
    }
    $pdo->prepare('DELETE FROM districts WHERE id=?')->execute([$usedDistrict]);
} catch (Throwable $e) {
    $blockedDistrict = true;
    $districtErr = $e->getMessage();
}
assert_true('D2 xóa district đang dùng → BLOCK', $blockedDistrict, $districtErr);
assert_true('D3 district vẫn tồn tại', count_where('SELECT COUNT(*) FROM districts WHERE id=?', [$usedDistrict]) === 1);

// Unused district can delete
$pdo->prepare('INSERT INTO districts (name, slug) VALUES (?,?)')->execute(["DistUnused {$suffix}", "dist-unused-{$suffix}"]);
$unusedDist = (int) $pdo->lastInsertId();
$pdo->prepare('DELETE FROM districts WHERE id=?')->execute([$unusedDist]);
assert_true('D4 xóa district trống → OK', count_where('SELECT COUNT(*) FROM districts WHERE id=?', [$unusedDist]) === 0);

echo "\n--- UC: Conflict / FK sanity ---\n";
// Direct delete specialty without clearing junction should fail under RESTRICT
$pdo->prepare('INSERT INTO specialties (name, slug) VALUES (?,?)')->execute(["Spec2 {$suffix}", "spec2-{$suffix}"]);
$spec2 = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO trainer_specialties (trainer_id, specialty_id) VALUES (?,?)')->execute([$ptSpec, $spec2]);
$fkBlocked = false;
try {
    $pdo->prepare('DELETE FROM specialties WHERE id=?')->execute([$spec2]);
} catch (Throwable $e) {
    $fkBlocked = true;
}
assert_true('F1 FK RESTRICT: xóa specialty khi còn junction (không gỡ trước) → fail', $fkBlocked);
// Our cascade path works
$pdo->prepare('DELETE FROM trainer_specialties WHERE specialty_id=?')->execute([$spec2]);
$pdo->prepare('DELETE FROM specialties WHERE id=?')->execute([$spec2]);
assert_true('F2 cascade path (gỡ rồi xóa) → OK', count_where('SELECT COUNT(*) FROM specialties WHERE id=?', [$spec2]) === 0);

// Category FK without unlink
$pdo->prepare('INSERT INTO categories (name, slug, description, is_active) VALUES (?,?,?,1)')
    ->execute(["Cat2 {$suffix}", "cat2-{$suffix}", 'x']);
$cat2 = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO gym_categories (gym_id, category_id) VALUES (?,?)')->execute([$gymB, $cat2]);
$fkCat = false;
try {
    $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$cat2]);
} catch (Throwable $e) {
    $fkCat = true;
}
assert_true('F3 FK RESTRICT: xóa category khi còn gym_categories → fail', $fkCat);
gf_admin_delete_category($cat2);
assert_true('F4 gf_admin_delete_category cascade → OK', count_where('SELECT COUNT(*) FROM categories WHERE id=?', [$cat2]) === 0);

// Orphan risk check after gym hide vs delete
assert_true(
    'F5 PT solo vẫn còn (không bị xóa khi hide gym trước đó)',
    count_where('SELECT COUNT(*) FROM trainers WHERE id=?', [$ptSolo]) === 1
);

echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
if ($notes !== []) {
    echo "\nNotes:\n";
    foreach ($notes as $n) {
        echo "- {$n}\n";
    }
}

@unlink($testDb);
exit($fail > 0 ? 1 : 0);

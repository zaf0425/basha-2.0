<?php
// Isolated tests: never point TEST_DSN at the real hostel database.
require_once __DIR__ . '/../models/stafftask.php';
require_once __DIR__ . '/../models/notice.php';
require_once __DIR__ . '/../models/lostfound.php';
$db = new PDO(getenv('TEST_DSN') ?: 'sqlite::memory:', getenv('TEST_DB_USER') ?: '', getenv('TEST_DB_PASSWORD') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);
$driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
if (!in_array($driver, ['sqlite', 'mysql'], true)) throw new RuntimeException('Use SQLite or MySQL.');
if (queryRows($db, $driver === 'mysql' ? 'SHOW TABLES' : "SELECT name FROM sqlite_master WHERE type='table'")) {
    throw new RuntimeException('Tests require an EMPTY disposable database.');
}
if ($driver === 'sqlite') $db->exec('PRAGMA foreign_keys=ON');
if ($driver === 'mysql') $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$db->exec('CREATE TABLE users(user_id INTEGER PRIMARY KEY,name VARCHAR(100),role VARCHAR(30),room_number VARCHAR(20) NULL)');
foreach ([
    [1,'Alice','student','2A'], [2,'Bob','student','3B'], [3,'Manager','authority',null],
    [4,'Cleaner','maintenance',null], [5,'Electrician','maintenance',null],
    [6,'Warden Two','warden',null], [7,'Cara','student','2C'],
    [8,'Warden Three','warden',null], [9,'Kitchen worker','kitchen',null]
] as $user) executeSql($db, 'INSERT INTO users VALUES(?,?,?,?)', $user);
$before = queryRows($db, 'SELECT * FROM users ORDER BY user_id');
foreach (['007_008.sql','009.sql','016.sql','017.sql'] as $file) {
    $sql = file_get_contents(__DIR__ . '/../database/' . $file);
    if ($driver === 'sqlite') $sql = str_replace(['INTEGER PRIMARY KEY AUTO_INCREMENT',' ENGINE=InnoDB'], ['INTEGER PRIMARY KEY AUTOINCREMENT',''], $sql);
    $db->exec($sql);
    $db->exec($sql);
}

$count = 0;
function check($ok, string $label): void {
    global $count;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    $count++; echo 'PASS ' . $label . PHP_EOL;
}
function rejects(callable $fn, string $label): void {
    try { $fn(); }
    catch (InvalidArgumentException $e) { check(true, $label); return; }
    throw new RuntimeException('FAIL expected rejection: ' . $label);
}
function ids(array $rows): array { return array_map('intval', array_column($rows, 'id')); }
check($before === queryRows($db, 'SELECT * FROM users ORDER BY user_id'), 'all migrations are repeatable and preserve existing user rows');
$alice = userWithRole($db, 1, ['student']);
$bob = userWithRole($db, 2, ['student']);
$admin = userWithRole($db, 3, ['authority']);
$cleaner = userWithRole($db, 4, ['maintenance']);
$electrician = userWithRole($db, 5, ['maintenance']);
$warden = userWithRole($db, 6, ['warden']);
$cara = userWithRole($db, 7, ['student']);
$warden3 = userWithRole($db, 8, ['warden']);
$kitchen = userWithRole($db, 9, ['kitchen']);
$png = hostelValidateImage(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2ZkAAAAASUVORK5CYII='));
check($png['mime'] === 'image/png', 'valid image receives server-detected MIME');
rejects(fn() => hostelValidateImage('<svg onload="alert(1)"></svg>'), 'non-image uploads rejected');
rejects(fn() => hostelValidateImage(str_repeat('x', 2 * 1024 * 1024 + 1)), 'oversized uploads rejected');
rejects(fn() => hostelDateTime('2026-02-30T10:00'), 'invalid scheduled calendar date rejected');

// FEATURE 9
$t = new StaffTask($db);
$input = ['title'=>'Corridor cleaning','category'=>'cleaning','location'=>'Floor 2','description'=>'Wash and dry the corridor.',
    'starts_at'=>'2027-01-15T09:00','ends_at'=>'2027-01-15T10:00','assigned_to'=>''];
rejects(fn() => $t->create($input, $alice), 'students cannot create staff tasks');
rejects(fn() => $t->create(array_merge($input, ['ends_at'=>'2027-01-15T08:00']), $admin), 'reversed schedule rejected');
rejects(fn() => $t->create(array_merge($input, ['assigned_to'=>1]), $admin), 'cannot assign a student as staff');
$task = $t->create($input, $admin);
check($t->get($task, $admin)['status'] === 'pending', 'unassigned task begins pending');
check(!$t->listing($cleaner), 'staff listing excludes unassigned tasks');
rejects(fn() => $t->get($task, $alice), 'student cannot access staff task');
$assign = array_merge($input, ['assigned_to'=>4,'version'=>1,'note'=>'Scheduled cleaner']);
$t->reschedule($task, $assign, $admin);
check($t->get($task, $cleaner)['status'] === 'assigned', 'authority assigns scheduled work');
check(ids($t->listing($cleaner)) === [$task], 'assigned staff sees task');
rejects(fn() => $t->reschedule($task, $assign, $admin), 'stale task revision rejected');
rejects(fn() => $t->get($task, $electrician), 'unassigned staff cannot read task');
rejects(fn() => $t->progress($task, ['version'=>2,'status'=>'resolved','note'=>'Done'], $cleaner, $png), 'cannot resolve before starting');
rejects(fn() => $t->progress($task, ['version'=>2,'status'=>'in_progress','note'=>'Started'], $electrician), 'another worker cannot update task');
$t->progress($task, ['version'=>2,'status'=>'in_progress','note'=>'Started'], $cleaner);
rejects(fn() => $t->progress($task, ['version'=>3,'status'=>'resolved','note'=>'Done'], $cleaner), 'resolution requires photo proof');
rejects(fn() => $t->progress($task, ['version'=>3,'status'=>'resolved','note'=>'Done'], $cleaner, ['bytes'=>'invalid']), 'invalid photo rolls back resolution');
check($t->get($task, $admin)['status'] === 'in_progress', 'failed proof leaves status unchanged');
$t->progress($task, ['version'=>3,'status'=>'resolved','note'=>'Corridor cleaned'], $cleaner, $png);
check($t->get($task, $warden)['status'] === 'resolved', 'warden can track completed work');
$proof = $t->proof($task, $admin);
check((is_resource($proof['image_data']) ? stream_get_contents($proof['image_data']) : $proof['image_data']) === $png['bytes'], 'completion photo stored byte-for-byte');
rejects(fn() => $t->proof($task, $electrician), 'completion proof requires task access');
check(count($t->history($task, $admin)) === 4, 'task retains creation, assignment, start and resolution history');

// FEATURE 16
$n = new Notice($db);
rejects(fn() => $n->publish(['title'=>'x','body'=>'y'], $alice), 'student cannot publish notices');
rejects(fn() => $n->publish(['title'=>'x','body'=>'y'], $warden), 'warden without assigned floor cannot publish');
rejects(fn() => $n->saveProfile(['user_id'=>6,'warden_floor'=>2], $warden), 'warden cannot self-assign floor');
$n->saveProfile(['user_id'=>6,'warden_floor'=>2,'block_code'=>'a'], $admin);
$n->saveProfile(['user_id'=>8,'warden_floor'=>3,'block_code'=>'a'], $admin);
$n->saveProfile(['user_id'=>1,'study_year'=>2,'block_code'=>'a'], $admin);
$n->saveProfile(['user_id'=>2,'study_year'=>2,'block_code'=>'a'], $admin);
$n->saveProfile(['user_id'=>7,'study_year'=>3,'block_code'=>'b'], $admin);
$global = $n->publish(['title'=>'Global','body'=>'Everyone reads this'], $admin);
$floorNotice = $n->publish(['title'=>'Scoped floor','body'=>'Floor 2 block A','target_floor'=>'3','target_block'=>'B','target_year'=>'6'], $warden);
$yearNotice = $n->publish(['title'=>'Year two','body'=>'Year 2 only','target_year'=>'2'], $admin);
$blockNotice = $n->publish(['title'=>'Block B','body'=>'Block B only','target_block'=>'B'], $admin);
$combined = $n->publish(['title'=>'Combined','body'=>'All conditions','target_floor'=>'2','target_year'=>'2','target_block'=>'A'], $admin);
$aliceIds = ids($n->listing($alice)); $bobIds = ids($n->listing($bob)); $caraIds = ids($n->listing($cara));
check(in_array($global, $aliceIds, true) && in_array($global, $bobIds, true) && in_array($global, ids($n->listing($kitchen)), true), 'global notices visible across roles');
check(in_array($floorNotice, $aliceIds, true) && !in_array($floorNotice, $bobIds, true) && !in_array($floorNotice, $caraIds, true), 'warden floor and block enforced despite tampered submitted targets');
check(in_array($yearNotice, $bobIds, true) && !in_array($yearNotice, $caraIds, true), 'year targeting restricts visibility');
check(in_array($blockNotice, $caraIds, true) && !in_array($blockNotice, $aliceIds, true), 'block targeting restricts visibility');
check(in_array($combined, $aliceIds, true) && !in_array($combined, $bobIds, true) && !in_array($combined, $caraIds, true), 'combined targeting requires every field to match');
check(count($n->listing($admin)) === 5, 'authority can view all targeted notices');
check(!in_array($floorNotice, ids($n->listing($warden3)), true), 'other floor warden cannot see scoped notice');
check(ids($n->listing($cleaner)) === [$global], 'staff receive only global notices');
rejects(fn() => $n->archive($global, $warden), 'warden cannot archive another author notice');
executeSql($db, 'UPDATE users SET room_number=? WHERE user_id=?', ['3A',1]);
check(!in_array($floorNotice, ids($n->listing($alice)), true), 'student floor follows current room assignment');
$n->archive($floorNotice, $warden);
check(!in_array($floorNotice, ids($n->listing($admin)), true), 'archived notices disappear from active board');

// FEATURE 17
$l = new LostFound($db); $today = date('Y-m-d');
$report = $l->reportLost(['title'=>'Wallet','description'=>'SECRET green stripe inside','lost_on'=>$today], $alice);
check(!array_key_exists('private_description', $l->publicLost($bob)[0]), 'public lost reports omit private description');
check(!$l->privateLost($bob) && !$l->privateLost($warden), 'other student and warden cannot read private lost descriptions');
check($l->privateLost($alice)[0]['private_description'] === 'SECRET green stripe inside', 'reporter sees own private details');
check($l->privateLost($admin)[0]['private_description'] === 'SECRET green stripe inside', 'authority can review private lost descriptions');
rejects(fn() => $l->closeLost($report, $bob), 'another student cannot close lost report');
$found = ['title'=>'Wallet','recovery_location'=>'Common room','found_on'=>$today,
    'private_details'=>'Expected proof: green stripe and blue token','question_one'=>'What is inside?','question_two'=>'What mark is hidden inside?'];
rejects(fn() => $l->reportFound($found, $admin, $png), 'only students can post found items');
rejects(fn() => $l->reportFound(array_merge($found,['question_two'=>$found['question_one']]), $cara, $png), 'duplicate ownership questions rejected');
$item = $l->reportFound($found, $cara, $png);
check(!isset($l->item($item, $bob)['private_details']), 'private finder clues excluded from unrelated students');
check(isset($l->item($item, $cara)['private_details']) && isset($l->item($item, $admin)['private_details']), 'finder and authority can see verification details');
check($l->photo($item, $alice)['mime'] === 'image/png', 'authenticated student can view found photo');
rejects(fn() => $l->photo($item, $cleaner), 'unauthorized role cannot view found photo');
rejects(fn() => $l->claim($item, ['answer_one'=>'x','answer_two'=>'y'], $cara), 'finder cannot claim own item');
rejects(fn() => $l->markReturned($item, $admin), 'return is blocked before ownership verification');
$c1 = $l->claim($item, ['answer_one'=>'Blue token','answer_two'=>'Green stripe'], $alice);
$c2 = $l->claim($item, ['answer_one'=>'Coin','answer_two'=>'Red stripe'], $bob);
rejects(fn() => $l->claim($item, ['answer_one'=>'again','answer_two'=>'again'], $alice), 'duplicate claim rejected');
check(count($l->claims($item, $alice)) === 1 && $l->claims($item, $alice)[0]['answer_one'] === 'Blue token', 'claimant sees only own questionnaire answers');
check(!$l->claims($item, $cara) && !$l->claims($item, $warden), 'finder and warden cannot read another claimant answers');
check(count($l->claims($item, $admin)) === 2, 'authority sees both questionnaires');
check((int)$l->listing($admin)[0]['pending_claims'] === 2, 'authority sees pending claim count');
rejects(fn() => $l->review($item, $c1, ['decision'=>'approved','review_note'=>'Self approve'], $alice), 'student cannot verify own claim');
$l->review($item, $c1, ['decision'=>'approved','review_note'=>'Details match.'], $admin);
check($l->item($item, $admin)['status'] === 'claimed', 'verified claim changes item status');
check($l->claims($item, $alice)[0]['status'] === 'approved' && $l->claims($item, $bob)[0]['status'] === 'rejected', 'approval rejects competing pending claims');
rejects(fn() => $l->review($item, $c2, ['decision'=>'approved','review_note'=>'Second approval'], $admin), 'second owner cannot be approved');
rejects(fn() => $l->markReturned($item, $bob), 'only authority can record return');
$l->markReturned($item, $admin);
check($l->item($item, $alice)['status'] === 'returned', 'verified item marked returned');
$l->closeLost($report, $alice);
check(!$l->publicLost($bob) && $l->privateLost($alice)[0]['status'] === 'recovered', 'recovered report leaves public board and retains private history');
echo "\n$count assertions passed on $driver.\n";

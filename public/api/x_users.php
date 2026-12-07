<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../public/functions.php';
require_once __DIR__ . '/../app/services/XUserService.php';

header('Content-Type: application/json');

$token = isset($_GET['token']) ? $_GET['token'] : '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$ngen = max(10, intval($_GET['ngen'] ?? 0));
$limit = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : 10;
$offset = isset($_GET['offset']) ? max(0, intval($_GET['offset'])) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// REQUEST_METHOD EDIT ------------------------------
$id = 0;
$name = '';
$description = '';

// Prioritaskan POST untuk edit, fallback ke GET untuk detail
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
  $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
  $name = isset($_POST['name']) ? trim($_POST['name']) : '';
  $description = isset($_POST['description']) ? trim($_POST['description']) : '';
} else {
  $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
}
// end : REQUEST_METHOD EDIT ------------------------------

if ($token !== API_TOKEN) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or missing token']);
    error_log("API accessed with token: $token, action: $action - Invalid or missing token");
    exit;
}

try {
    $dbPath = DB_PATH_USERS;
    $createDb = !file_exists($dbPath);

    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $service = new XUserService($pdo);

    if ($createDb) {
        $service->initializeDatabase();
    }

    if ($action === 'getAll') {
        $result = $service->getAll($limit, $offset, $search);
        echo json_encode($result);
    } elseif ($action === 'generate') {
        generateProfile();
    } elseif ($action === 'detail') {
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid user ID']);
            error_log(__FILE__.":".__LINE__." - Error 400 - Invalid user ID");
            exit;
        }
        $user = $service->getById($id);
        if ($user) {
            echo json_encode($user);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
        }
    } elseif ($action === 'edit') {
        if ($id <= 0 || empty($name)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid user ID or name']);
            error_log(__FILE__.":".__LINE__." - Error 400 - Invalid user ID or name");
            exit;
        }
        $success = $service->update($id, $name, $description);
        if ($success) {
            echo json_encode(['success' => 'User updated successfully']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'User not found or no changes made']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        error_log(__FILE__.":".__LINE__." - Error 400 - Invalid action");
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    error_log(__FILE__.":".__LINE__." - Error 500 - Database error");
}

// === FUNGSI generateProfile (sama seperti yang Anda berikan) ===
function generateProfile() {
	global $action, $firstNames, $lastNames, $positions, $companies, $cities, $hobbies;
    $first = $firstNames[array_rand($firstNames)];
    $last = $lastNames[array_rand($lastNames)];
    $name = "$first $last";

    $position = $positions[array_rand($positions)];
    $company = $companies[array_rand($companies)];
    $city = $cities[array_rand($cities)];
    $hobby = $hobbies[array_rand($hobbies)];

    $templates = ["$name adalah seorang $position di $company, berbasis di $city. Ia menikmati $hobby di waktu luang.", "$name bekerja sebagai $position untuk $company di $city. Hobi utamanya adalah $hobby.", "Sebagai $position di $company ($city), $name aktif dalam $hobby setiap akhir pekan.", "$name, $position berpengalaman di $company, tinggal di $city dan gemar $hobby.", "$name menjabat sebagai $position di $company. Berdomisili di $city, ia sering $hobby untuk relaksasi."];

    $description = $templates[array_rand($templates)];
    return compact('name', 'description');
}
?>
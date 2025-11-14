<?php
require_once 'autoload.php';
header("Content-Type: application/json; charset=UTF-8");

// Включаем вывод ошибок для отладки
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Устанавливаем базовый путь
define('BASE_PATH', __DIR__);

// Функция для безопасного подключения файлов
function requireSafe($file) {
    $file_path = BASE_PATH . '/' . $file;
    if (!file_exists($file_path)) {
        throw new Exception("File not found: " . $file);
    }
    require_once $file_path;
}

try {
    // Подключаем файлы с абсолютными путями
    requireSafe('config/Database.php');
    requireSafe('config/Auth.php');
    requireSafe('models/ProjectModel.php');
    
    error_log("All files loaded successfully");
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "message" => "Configuration error",
        "error" => $e->getMessage(),
        "debug" => [
            "base_path" => BASE_PATH,
            "files" => [
                'Database' => file_exists(BASE_PATH . '/config/Database.php'),
                'Auth' => file_exists(BASE_PATH . '/config/Auth.php'),
                'ProjectModel' => file_exists(BASE_PATH . '/models/ProjectModel.php')
            ]
        ]
    ]);
    exit();
}

// Обработка CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: X-API-Key, Content-Type, Access-Control-Allow-Headers, Authorization");

// Обработка preflight OPTIONS запроса
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Инициализация базы данных и аутентификации
    $database = new Database();
    $db = $database->getConnection();
    $auth = new Auth($db);
    
    error_log("Database and Auth initialized successfully");
    
} catch (Exception $e) {
    http_response_code(503);
    echo json_encode([
        "message" => "Service unavailable", 
        "error" => $e->getMessage()
    ]);
    exit();
}

// Проверка аутентификации для всех endpoints кроме OPTIONS
if ($_SERVER['REQUEST_METHOD'] !== 'OPTIONS') {
    $api_key = $auth->getApiKeyFromHeader();
    
    if (!$auth->validateApiKey($api_key)) {
        http_response_code(401);
        echo json_encode([
            "message" => "Доступ запрещен. Неверный или отсутствующий API ключ.",
            "debug" => "Provided API key: " . ($api_key ?: 'null')
        ]);
        exit();
    }
}

// Парсинг URL для определения маршрута
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_segments = explode('/', $path);

// Определение сущности и ID из URL
$entity = null;
$id = null;

// Убираем начальный слэш если есть
$clean_path = ltrim($path, '/');
$clean_segments = explode('/', $clean_path);

if (isset($clean_segments[0]) && $clean_segments[0] == 'api') {
    $entity = isset($clean_segments[1]) ? $clean_segments[1] : null;
    $id = isset($clean_segments[2]) ? $clean_segments[2] : null;
}

// Если сущность не projects, возвращаем ошибку
if ($entity !== 'projects') {
    http_response_code(404);
    echo json_encode([
        "message" => "Endpoint не найден. Используйте /api/projects",
        "debug" => [
            "request_uri" => $request_uri,
            "path" => $path,
            "entity" => $entity,
            "id" => $id
        ]
    ]);
    exit();
}

// Инициализация модели проекта
$project = new ProjectModel($db);

// Обработка различных HTTP методов
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if ($id) {
            // GET /api/projects/{id} - получить один проект
            $project->id = $id;
            if ($project->readOne()) {
                $project_arr = array(
                    "id" => $id,
                    "name" => $project->name,
                    "description" => $project->description,
                    "start_date" => $project->start_date,
                    "end_date" => $project->end_date,
                    "created_at" => $project->created_at,
                    "updated_at" => $project->updated_at
                );
                http_response_code(200);
                echo json_encode($project_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Проект не найден."));
            }
        } else {
            // GET /api/projects - получить все проекты
            $stmt = $project->read();
            $num = $stmt->rowCount();
            
            if ($num > 0) {
                $projects_arr = array();
                $projects_arr["items"] = array();
                
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $project_item = array(
                        "id" => $row['id'],
                        "name" => $row['name'],
                        "description" => $row['description'],
                        "start_date" => $row['start_date'],
                        "end_date" => $row['end_date'],
                        "created_at" => $row['created_at'],
                        "updated_at" => $row['updated_at']
                    );
                    array_push($projects_arr["items"], $project_item);
                }
                
                http_response_code(200);
                echo json_encode($projects_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Проекты не найдены."));
            }
        }
        break;
        
    case 'POST':
        // POST /api/projects - создать новый проект
        $data = json_decode(file_get_contents("php://input"));
        
        if ($data === null) {
            http_response_code(400);
            echo json_encode(array("message" => "Неверный формат JSON."));
            break;
        }
        
        // Валидация обязательных полей
        if (!empty($data->name)) {
            $project->name = $data->name;
            $project->description = $data->description ?? null;
            $project->start_date = $data->start_date ?? null;
            $project->end_date = $data->end_date ?? null;
            
            if ($project->create()) {
                http_response_code(201);
                echo json_encode(array("message" => "Проект успешно создан."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Невозможно создать проект."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Невозможно создать проект. Поле 'name' обязательно."));
        }
        break;
        
    case 'PUT':
        // PUT /api/projects/{id} - обновить проект
        if ($id) {
            $data = json_decode(file_get_contents("php://input"));
            
            if ($data === null) {
                http_response_code(400);
                echo json_encode(array("message" => "Неверный формат JSON."));
                break;
            }
            
            $project->id = $id;
            $project->name = $data->name ?? null;
            $project->description = $data->description ?? null;
            $project->start_date = $data->start_date ?? null;
            $project->end_date = $data->end_date ?? null;
            
            if ($project->update()) {
                http_response_code(200);
                echo json_encode(array("message" => "Проект успешно обновлен."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Невозможно обновить проект."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Не указан ID проекта."));
        }
        break;
        
    case 'DELETE':
        // DELETE /api/projects/{id} - удалить проект
        if ($id) {
            $project->id = $id;
            
            if ($project->delete()) {
                http_response_code(200);
                echo json_encode(array("message" => "Проект успешно удален."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Невозможно удалить проект."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Не указан ID проекта."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Метод не поддерживается."));
        break;
}
?>
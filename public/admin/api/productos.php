<?php
// public/api/productos.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../src/auth_check.php';
require_once __DIR__ . '/../src/conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

// Soporte para FormData con archivos simulando PUT
if ($method === 'POST' && isset($_POST['_method']) && strtoupper($_POST['_method']) === 'PUT') {
    $method = 'PUT_FORM_DATA';
}

try {
    switch ($method) {

        case 'PUT_FORM_DATA':
        // Petición multipart/form-data proveniente del formulario de edición con archivos
        $id = $_POST['id'] ?? null;
        $nombre = $_POST['nombre'] ?? '';
        $descripcion = $_POST['descripcion'] ?? '';
        $precio = $_POST['precio'] ?? 0;
        $tag = $_POST['tag'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo json_encode(["error" => "ID de producto requerido"]);
            exit;
        }

        // 1. Actualizar datos base de la prenda
        $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, tag = ? WHERE id = ?");
        $stmt->execute([$nombre, $descripcion, $precio, $tag, $id]);

        // 2. Guardar nuevas imágenes si fueron enviadas
        if (isset($_FILES['imagenes']) && !empty($_FILES['imagenes']['name'][0])) {
            $totalArchivos = count($_FILES['imagenes']['name']);
            
            // Obtener el orden actual más alto
            $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(orden), -1) as max_orden FROM imagenes_producto WHERE producto_id = ?");
            $stmtMax->execute([$id]);
            $maxOrden = (int) $stmtMax->fetchColumn();

            for ($i = 0; $i < $totalArchivos; $i++) {
                if ($_FILES['imagenes']['error'][$i] === UPLOAD_ERR_OK) {
                    $tmpName = $_FILES['imagenes']['tmp_name'][$i];
                    $name = basename($_FILES['imagenes']['name'][$i]);
                    $ext = pathinfo($name, PATHINFO_EXTENSION);
                    
                    $filename = "prod_" . $id . "_" . uniqid() . "." . $ext;
                    $uploadPath = __DIR__ . '/../uploads/' . $filename;

                    if (move_uploaded_file($tmpName, $uploadPath)) {
                        $maxOrden++;
                        $urlRelativa = "uploads/" . $filename;
                        $stmtImg = $pdo->prepare("INSERT INTO imagenes_producto (producto_id, imagen, orden) VALUES (?, ?, ?)");
                        $stmtImg->execute([$id, $urlRelativa, $maxOrden]);
                    }
                }
            }
        }

        echo json_encode(["success" => true, "message" => "Producto e imágenes actualizados con éxito"]);
        break;

        case 'GET':
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("SELECT id, nombre, descripcion, precio, imagen, tag FROM productos WHERE id = ?");
                $stmt->execute([(int)$_GET['id']]);
                $producto = $stmt->fetch();

                if (!$producto) {
                    http_response_code(404);
                    echo json_encode(["error" => "Producto no encontrado"]);
                    exit;
                }
                
                // Traer la galería de imágenes del producto
                $stmtImg = $pdo->prepare("SELECT id, imagen, orden FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC");
                $stmtImg->execute([$producto['id']]);
                $producto['imagenes'] = $stmtImg->fetchAll();

                // Traer talles
                $stmtTalles = $pdo->prepare("SELECT t.id AS talle_id, t.nombre AS talle, COALESCE(pv.stock, 0) AS stock 
                                             FROM talles t 
                                             LEFT JOIN producto_variantes pv ON t.id = pv.talle_id AND pv.producto_id = ?");
                $stmtTalles->execute([$producto['id']]);
                $producto['talles'] = $stmtTalles->fetchAll();
                
                echo json_encode($producto);
            } else {
                $stmt = $pdo->query("SELECT id, nombre, precio, imagen, tag FROM productos ORDER BY id DESC");
                $productos = $stmt->fetchAll();

                $stmt = $pdo->query("SELECT pv.producto_id, t.nombre AS talle, pv.stock FROM producto_variantes pv INNER JOIN talles t ON t.id = pv.talle_id");
                $variantes = $stmt->fetchAll();

                $variantes_por_producto = [];
                foreach ($variantes as $v) {
                    $variantes_por_producto[$v['producto_id']][] = ['talle' => $v['talle'], 'stock' => (int)$v['stock']];
                }

                foreach ($productos as &$p) {
                    $p['talles'] = $variantes_por_producto[$p['id']] ?? [];
                    $p['stock_total'] = array_sum(array_column($p['talles'], 'stock'));
                }
                unset($p);

                echo json_encode($productos);
            }
            break;

        case 'POST':
            $action = $_GET['action'] ?? null;

            // --- REORDENAR IMÁGENES DE GALERÍA ---
            if ($action === 'reorder_images') {
                $input = json_decode(file_get_contents('php://input'), true);
                $productoId = $input['producto_id'] ?? null;
                $ordenIds = $input['orden_ids'] ?? []; // Array de IDs de producto_imagenes en nuevo orden

                if (!$productoId || empty($ordenIds)) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "error" => "Datos inválidos para reordenar."]);
                    exit;
                }

                $pdo->beginTransaction();

                $stmtUpdate = $pdo->prepare("UPDATE producto_imagenes SET orden = ? WHERE id = ? AND producto_id = ?");
                foreach ($ordenIds as $posicion => $imageId) {
                    $stmtUpdate->execute([$posicion, (int)$imageId, (int)$productoId]);
                }

                // La primera imagen del nuevo orden pasa a ser la portada del producto
                $primeraImgId = (int)$ordenIds[0];
                $stmtGetPath = $pdo->prepare("SELECT imagen FROM producto_imagenes WHERE id = ?");
                $stmtGetPath->execute([$primeraImgId]);
                $nuevaPortada = $stmtGetPath->fetchColumn();

                if ($nuevaPortada) {
                    $stmtPortada = $pdo->prepare("UPDATE productos SET imagen = ? WHERE id = ?");
                    $stmtPortada->execute([$nuevaPortada, $productoId]);
                }

                $pdo->commit();
                echo json_encode(["success" => true, "message" => "Orden de imágenes actualizado"]);
                exit;
            }

            // --- EDICIÓN CON FORMDATA (_method = PUT) ---
            $isPutRequest = (isset($_POST['_method']) && strtoupper($_POST['_method']) === 'PUT');

            if ($isPutRequest) {
                $id = $_POST['id'] ?? null;
                $nombre = $_POST['nombre'] ?? '';
                $descripcion = $_POST['descripcion'] ?? '';
                $precio = $_POST['precio'] ?? 0;
                $tag = !empty($_POST['tag']) ? $_POST['tag'] : null;

                if (!$id) {
                    http_response_code(400);
                    echo json_encode(["error" => "ID de producto requerido"]);
                    exit;
                }

                $pdo->beginTransaction();

                // 1. Actualizar datos básicos
                $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, tag = ? WHERE id = ?");
                $stmt->execute([$nombre, $descripcion, $precio, $tag, $id]);

                // 2. Procesar imágenes adicionales si se adjuntaron
                if (isset($_FILES['imagenes']) && is_array($_FILES['imagenes']['name'])) {
                    $dirAdmin  = __DIR__ . '/../img/';
                    $dirPublic = __DIR__ . '/../../img/';

                    if (!is_dir($dirAdmin)) mkdir($dirAdmin, 0777, true);
                    if (!is_dir($dirPublic)) mkdir($dirPublic, 0777, true);

                    // Obtener el mayor orden actual para continuar desde allí
                    $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(orden), -1) FROM producto_imagenes WHERE producto_id = ?");
                    $stmtMax->execute([$id]);
                    $maxOrden = (int)$stmtMax->fetchColumn();

                    $stmtImg = $pdo->prepare("INSERT INTO producto_imagenes (producto_id, imagen, orden) VALUES (?, ?, ?)");

                    $totalArchivos = count($_FILES['imagenes']['name']);
                    for ($i = 0; $i < $totalArchivos; $i++) {
                        if ($_FILES['imagenes']['error'][$i] === UPLOAD_ERR_OK) {
                            $ext = strtolower(pathinfo($_FILES['imagenes']['name'][$i], PATHINFO_EXTENSION));
                            $nombreArchivo = uniqid('remera_', true) . '.' . $ext;

                            $rutaDestinoAdmin  = $dirAdmin . $nombreArchivo;
                            $rutaDestinoPublic = $dirPublic . $nombreArchivo;

                            if (move_uploaded_file($_FILES['imagenes']['tmp_name'][$i], $rutaDestinoAdmin)) {
                                copy($rutaDestinoAdmin, $rutaDestinoPublic);
                                $rutaBD = 'img/' . $nombreArchivo;
                                $maxOrden++;
                                $stmtImg->execute([$id, $rutaBD, $maxOrden]);
                            }
                        }
                    }

                    // Actualizar portada con la primera imagen según orden
                    $stmtFirstImg = $pdo->prepare("SELECT imagen FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC LIMIT 1");
                    $stmtFirstImg->execute([$id]);
                    $primera = $stmtFirstImg->fetchColumn();

                    if ($primera) {
                        $stmtUpdatePortada = $pdo->prepare("UPDATE productos SET imagen = ? WHERE id = ?");
                        $stmtUpdatePortada->execute([$primera, $id]);
                    }
                }

                $pdo->commit();

                echo json_encode(["success" => true, "message" => "Producto actualizado con éxito"]);
                exit;
            }

            // CREACIÓN DE PRODUCTO (NUEVO)
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $precio = $_POST['precio'] ?? 0;
            $tag = !empty($_POST['tag']) ? $_POST['tag'] : null;

            if (empty($nombre) || empty($precio)) {
                http_response_code(400);
                echo json_encode(["success" => false, "error" => "Faltan datos obligatorios"]);
                exit;
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, imagen, tag) VALUES (?, ?, ?, 'img/default.jpg', ?)");
            $stmt->execute([$nombre, $descripcion, $precio, $tag]);
            $productoId = $pdo->lastInsertId();

            $talles = $pdo->query("SELECT id FROM talles")->fetchAll();
            $stmtVar = $pdo->prepare("INSERT INTO producto_variantes (producto_id, talle_id, stock) VALUES (?, ?, 0)");
            foreach ($talles as $talle) {
                $stmtVar->execute([$productoId, $talle['id']]);
            }

            if (isset($_FILES['imagenes']) && is_array($_FILES['imagenes']['name'])) {
                $dirAdmin  = __DIR__ . '/../img/';
                $dirPublic = __DIR__ . '/../../img/';

                if (!is_dir($dirAdmin)) mkdir($dirAdmin, 0777, true);
                if (!is_dir($dirPublic)) mkdir($dirPublic, 0777, true);

                $stmtImg = $pdo->prepare("INSERT INTO producto_imagenes (producto_id, imagen, orden) VALUES (?, ?, ?)");
                $primeraImagen = null;

                $totalArchivos = count($_FILES['imagenes']['name']);
                for ($i = 0; $i < $totalArchivos; $i++) {
                    if ($_FILES['imagenes']['error'][$i] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['imagenes']['name'][$i], PATHINFO_EXTENSION));
                        $nombreArchivo = uniqid('remera_', true) . '.' . $ext;

                        $rutaDestinoAdmin  = $dirAdmin . $nombreArchivo;
                        $rutaDestinoPublic = $dirPublic . $nombreArchivo;

                        if (move_uploaded_file($_FILES['imagenes']['tmp_name'][$i], $rutaDestinoAdmin)) {
                            copy($rutaDestinoAdmin, $rutaDestinoPublic);
                            $rutaBD = 'img/' . $nombreArchivo;
                            $stmtImg->execute([$productoId, $rutaBD, $i]);

                            if ($i === 0) $primeraImagen = $rutaBD;
                        }
                    }
                }

                if ($primeraImagen) {
                    $stmtUpdatePortada = $pdo->prepare("UPDATE productos SET imagen = ? WHERE id = ?");
                    $stmtUpdatePortada->execute([$primeraImagen, $productoId]);
                }
            }

            $pdo->commit();

            http_response_code(201);
            echo json_encode(["success" => true, "message" => "Producto creado con éxito", "id" => $productoId]);
            break;

        case 'PUT':
            // Soporte para JSON simple (sin archivos)
            $data = json_decode(file_get_contents("php://input"), true);
            
            if (!$data || !isset($data['id'])) {
                http_response_code(400);
                echo json_encode(["error" => "ID de producto requerido para actualizar"]);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, tag = ? WHERE id = ?");
            $stmt->execute([$data['nombre'], $data['descripcion'], $data['precio'], $data['tag'], $data['id']]);

            echo json_encode(["success" => true, "message" => "Producto actualizado con éxito"]);
            break;

        case 'DELETE':
            $action = $_GET['action'] ?? null;

            // Eliminar UNA sola imagen por su ID
            if ($action === 'delete_image' && isset($_GET['id'])) {
                $imageId = (int)$_GET['id'];

                $stmt = $pdo->prepare("SELECT producto_id, imagen FROM producto_imagenes WHERE id = ?");
                $stmt->execute([$imageId]);
                $img = $stmt->fetch();

                if ($img) {
                    $stmtDel = $pdo->prepare("DELETE FROM producto_imagenes WHERE id = ?");
                    $stmtDel->execute([$imageId]);

                    // Borrar archivos del disco
                    $nombreArchivo = basename($img['imagen']);
                    @unlink(__DIR__ . '/../img/' . $nombreArchivo);
                    @unlink(__DIR__ . '/../../img/' . $nombreArchivo);

                    // Si la imagen eliminada era la portada del producto, reasignar otra
                    $stmtCheck = $pdo->prepare("SELECT imagen FROM productos WHERE id = ?");
                    $stmtCheck->execute([$img['producto_id']]);
                    $portadaActual = $stmtCheck->fetchColumn();

                    if ($portadaActual === $img['imagen']) {
                        $stmtNext = $pdo->prepare("SELECT imagen FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC LIMIT 1");
                        $stmtNext->execute([$img['producto_id']]);
                        $siguienteImg = $stmtNext->fetchColumn() ?: 'img/default.jpg';

                        $stmtUpdate = $pdo->prepare("UPDATE productos SET imagen = ? WHERE id = ?");
                        $stmtUpdate->execute([$siguienteImg, $img['producto_id']]);
                    }
                }

                echo json_encode(["success" => true, "message" => "Imagen eliminada"]);
                exit;
            }

            // Eliminar producto completo
            if (!isset($_GET['id'])) {
                http_response_code(400);
                echo json_encode(["success" => false, "error" => "ID de producto requerido"]);
                exit;
            }

            $id = (int)$_GET['id'];

            $stmtImagenes = $pdo->prepare("SELECT imagen FROM producto_imagenes WHERE producto_id = ?");
            $stmtImagenes->execute([$id]);
            $imagenes = $stmtImagenes->fetchAll(PDO::FETCH_COLUMN);

            $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
            $stmt->execute([$id]);

            foreach ($imagenes as $rutaImagenBD) {
                if (!empty($rutaImagenBD) && $rutaImagenBD !== 'img/default.jpg') {
                    $nombreArchivo = basename($rutaImagenBD);
                    @unlink(__DIR__ . '/../img/' . $nombreArchivo);
                    @unlink(__DIR__ . '/../../img/' . $nombreArchivo);
                }
            }

            echo json_encode(["success" => true, "message" => "Producto e imágenes eliminados correctamente"]);
            break;
    }
} catch (\Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["error" => "Error interno del servidor", "detalle" => $e->getMessage()]);
}
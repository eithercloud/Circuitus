<?php
session_name("session_usuario");
session_start();

// Conexión a base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// SDK MercadoPago
require __DIR__.'/vendor/autoload.php';
MercadoPago\SDK::setAccessToken("APP_USR-7876800349920507-041414-c37b2685284d2d7e06ad6eecf9a6b309-2383574881");

// Captura del webhook
$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Log inicial
file_put_contents(__DIR__ . '/webhook_logs.txt', "[" . date("Y-m-d H:i:s") . "] Webhook recibido:\n" . print_r($data, true) . "\n", FILE_APPEND);

// Procesamiento si es de tipo pago
if (isset($data["type"]) && $data["type"] === "payment") {
    $paymentId = $data["data"]["id"];

    try {
        $payment = MercadoPago\Payment::find_by_id($paymentId);

        if ($payment && $payment->status === "approved") {
            // Obtener ID de publicación desde metadata
            $itemId = $payment->metadata->id_publicacion ?? null;

            if ($itemId) {
                // Consulta info detallada de la publicación
                $sql = "SELECT 
                            c.id_propietario,
                            c.nombre AS nombre_componente,
                            c.tipo,
                            u.nombre AS nombre_usuario,
                            u.correo,
                            a.fecha_inicio,
                            a.fecha_fin
                        FROM componente c
                        LEFT JOIN usuario u ON c.id_propietario = u.id
                        LEFT JOIN alquiler a ON c.id = a.id_componente
                        WHERE c.id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $itemId);
                $stmt->execute();
                $result = $stmt->get_result();
                $publicacion = $result->fetch_assoc();

                $amount = $payment->transaction_amount;
                $date = $payment->date_approved;
                $payerEmail = $payment->payer->email;
                $paymentStatus = $payment->status;
                $id_usuario = $publicacion['id_propietario'] ?? null;

                // Guardar en logs
                $log = "[" . date("Y-m-d H:i:s") . "] PAGO APROBADO\n";
                $log .= "→ ID Publicación: $itemId\n";
                $log .= "→ Nombre Publicación: " . ($publicacion['nombre_componente'] ?? 'N/D') . "\n";
                $log .= "→ Tipo: " . ($publicacion['tipo'] ?? 'N/D') . "\n";
                $log .= "→ Publicado por: " . ($publicacion['nombre_usuario'] ?? 'N/D') . " (" . ($publicacion['correo'] ?? 'N/D') . ")\n";
                $log .= "→ Fechas: " . ($publicacion['fecha_inicio'] ?? 'N/D') . " a " . ($publicacion['fecha_fin'] ?? 'N/D') . "\n";
                $log .= "→ Email del comprador: {$payerEmail}\n";
                $log .= "→ Monto: {$amount}\n";
                $log .= "→ Fecha de pago: {$date}\n";
                $log .= "→ Estado: {$paymentStatus}\n\n";
                file_put_contents(__DIR__ . '/webhook_logs.txt', $log, FILE_APPEND);

                // Verificar si el pago ya existe
                $checkSql = "SELECT id FROM pagos WHERE id_pago_mp = ?";
                $checkStmt = $conn->prepare($checkSql);
                $checkStmt->bind_param("i", $payment->id);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();

                if ($checkResult->num_rows === 0) {
                    // Insertar nuevo pago
                    $insertSql = "INSERT INTO pagos (
                        id_pago_mp, id_publicacion, id_usuario,
                        email_comprador, monto, fecha_pago, estado
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    
                    $insertStmt = $conn->prepare($insertSql);
                    $insertStmt->bind_param(
                        "iiissss",
                        $payment->id,
                        $itemId,
                        $id_usuario,
                        $payerEmail,
                        $amount,
                        $date,
                        $paymentStatus
                    );
                    $insertStmt->execute();

                    if ($insertStmt->affected_rows > 0) {
                        file_put_contents(__DIR__ . '/webhook_logs.txt', "[" . date("Y-m-d H:i:s") . "] ✅ Pago guardado en base de datos\n", FILE_APPEND);
                    } else {
                        file_put_contents(__DIR__ . '/webhook_logs.txt', "[" . date("Y-m-d H:i:s") . "] ❌ ERROR al guardar en base de datos\n", FILE_APPEND);
                    }
                }

                // ACTUALIZAR DISPONIBILIDAD A 0 (NO DISPONIBLE)
                $updateSql = "UPDATE componente SET disponibilidad = 0 WHERE id = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param("i", $itemId);
                $updateStmt->execute();
                if ($updateStmt->affected_rows > 0) {
                    file_put_contents(__DIR__ . '/webhook_logs.txt', "[" . date("Y-m-d H:i:s") . "] ✅ Disponibilidad actualizada a NO DISPONIBLE\n", FILE_APPEND);
                } else {
                    file_put_contents(__DIR__ . '/webhook_logs.txt', "[" . date("Y-m-d H:i:s") . "] ⚠️ No se pudo actualizar la disponibilidad\n", FILE_APPEND);
                }

            } else {
                file_put_contents(__DIR__ . '/webhook_logs.txt', "[" . date("Y-m-d H:i:s") . "] ⚠️ ERROR: No se encontró ID de publicación en metadata.\n", FILE_APPEND);
            }
        }
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/webhook_logs.txt', "[" . date("Y-m-d H:i:s") . "] ❌ ERROR al obtener pago: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

http_response_code(200);
echo "OK";
?>
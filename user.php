<?php
// user.php - Perfil de usuario
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header('Location: login.php');
    exit;
}

$conn = connectDB();
$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Mostrar deudas (simplificado: suma de montos debidos no pagados)
$sql_debts = "SELECT SUM(monto_debido - monto_pagado) AS deuda_total FROM bills WHERE user_id = ?";
$stmt_debts = $conn->prepare($sql_debts);
$stmt_debts->bind_param("i", $user_id);
$stmt_debts->execute();
$deuda = $stmt_debts->get_result()->fetch_assoc()['deuda_total'] ?? 0;

// Pago en línea (mock: solo registra pago digital)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pago_digital'])) {
    $monto = $_POST['monto'];
    // Asumir una factura abierta
    $sql_bill = "SELECT id FROM bills WHERE user_id = ? AND monto_pagado < monto_debido LIMIT 1";
    $stmt_bill = $conn->prepare($sql_bill);
    $stmt_bill->bind_param("i", $user_id);
    $stmt_bill->execute();
    $bill = $stmt_bill->get_result()->fetch_assoc();
    
    if ($bill) {
        $bill_id = $bill['id'];
        $sql_pay = "INSERT INTO payments (bill_id, monto, metodo) VALUES (?, ?, 'digital')";
        $stmt_pay = $conn->prepare($sql_pay);
        $stmt_pay->bind_param("id", $bill_id, $monto);
        $stmt_pay->execute();
        
        // Actualizar bill
        $sql_update = "UPDATE bills SET monto_pagado = monto_pagado + ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("di", $monto, $bill_id);
        $stmt_update->execute();
        
        echo "Pago digital registrado.";
    }
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Perfil de Usuario</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h2>Perfil de <?php echo $user['nombre'] . ' ' . $user['apellido']; ?></h2>
    <p>ID: <?php echo $user['id']; ?></p>
    <p>Email: <?php echo $user['email']; ?></p>
    <p>Folio Único de Pagos: <?php echo $user['folio_unico_pagos']; ?></p>
    <p>Teléfono: <?php echo $user['telefono']; ?></p>
    <p>Número de Residentes: <?php echo $user['num_residentes']; ?></p>
    <p>Calle: <?php echo $user['calle']; ?></p>
    <p>Entre calle: <?php echo $user['entre_calle']; ?></p>
    <p>Tomas de agua: <?php echo $user['tomas_agua']; ?></p>
    <p>Código postal: <?php echo $user['codigo_postal']; ?></p>
    <p>Código único: <?php echo $user['codigo_unico']; ?></p>
    <p>Deuda total: $<?php echo $deuda; ?></p>
    
    <h3>Pago en Línea</h3>
    <form method="POST">
        <label>Monto: <input type="number" step="0.01" name="monto" required></label><br>
        <button type="submit" name="pago_digital">Pagar Digital</button>
    </form>
    
    <a href="logout.php">Cerrar Sesión</a>
</body>
</html>
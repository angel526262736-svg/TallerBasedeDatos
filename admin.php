<?php
// admin.php - Panel de administrador
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = connectDB();

// Total usuarios
$sql_total = "SELECT COUNT(*) AS total FROM users WHERE role = 'user'";
$total_users = $conn->query($sql_total)->fetch_assoc()['total'];

// Personas con deudas antiguas (asumir deudas > 1 año)
$sql_old_debts = "SELECT COUNT(DISTINCT user_id) AS count FROM bills WHERE monto_pagado < monto_debido AND fecha_vencimiento < DATE_SUB(NOW(), INTERVAL 1 YEAR)";
$old_debts = $conn->query($sql_old_debts)->fetch_assoc()['count'];

// Deudas pequeñas (< $100)
$sql_small_debts = "SELECT COUNT(DISTINCT user_id) AS count FROM bills WHERE (monto_debido - monto_pagado) > 0 AND (monto_debido - monto_pagado) < 100";
$small_debts = $conn->query($sql_small_debts)->fetch_assoc()['count'];

// Al corriente (sin deudas)
$sql_current = "SELECT COUNT(DISTINCT u.id) AS count FROM users u LEFT JOIN bills b ON u.id = b.user_id WHERE u.role = 'user' GROUP BY u.id HAVING SUM(IFNULL(b.monto_debido - b.monto_pagado, 0)) = 0";
$result_current = $conn->query($sql_current);
$current = $result_current ? $result_current->num_rows : 0;

// Entradas de dinero
$sql_income = "SELECT SUM(monto) AS total, metodo FROM payments GROUP BY metodo";
$result_income = $conn->query($sql_income);

// Modificar usuario (ejemplo: actualizar domicilio y tomas)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = $_POST['user_id'];
    $calle = $_POST['calle'];
    $entre_calle = $_POST['entre_calle'];
    $codigo_postal = $_POST['codigo_postal'];
    $tomas_agua = $_POST['tomas_agua'];
    
    $sql_update = "UPDATE users SET calle = ?, entre_calle = ?, codigo_postal = ?, tomas_agua = ? WHERE id = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("sssii", $calle, $entre_calle, $codigo_postal, $tomas_agua, $user_id);
    $stmt->execute();
    echo "Usuario actualizado.";
}

// Registrar pago físico
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pago_fisico'])) {
    $user_id = $_POST['user_id'];
    $monto = $_POST['monto'];
    
    $sql_bill = "SELECT id FROM bills WHERE user_id = ? AND monto_pagado < monto_debido LIMIT 1";
    $stmt_bill = $conn->prepare($sql_bill);
    $stmt_bill->bind_param("i", $user_id);
    $stmt_bill->execute();
    $bill = $stmt_bill->get_result()->fetch_assoc();
    
    if ($bill) {
        $bill_id = $bill['id'];
        $sql_pay = "INSERT INTO payments (bill_id, monto, metodo) VALUES (?, ?, 'fisico')";
        $stmt_pay = $conn->prepare($sql_pay);
        $stmt_pay->bind_param("id", $bill_id, $monto);
        $stmt_pay->execute();
        
        $sql_update = "UPDATE bills SET monto_pagado = monto_pagado + ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("di", $monto, $bill_id);
        $stmt_update->execute();
        
        echo "Pago físico registrado.";
    }
}

// Listar usuarios para modificación
$sql_users = "SELECT * FROM users WHERE role = 'user'";
$result_users = $conn->query($sql_users);

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administrador</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h2>Panel de Admin</h2>
    <p>Total usuarios: <?php echo $total_users; ?></p>
    <p>Personas con deudas antiguas: <?php echo $old_debts; ?></p>
    <p>Deudas pequeñas: <?php echo $small_debts; ?></p>
    <p>Personas al corriente: <?php echo $current; ?></p>
    
    <h3>Entradas de Dinero</h3>
    <?php while ($row = $result_income->fetch_assoc()) { ?>
        <p><?php echo ucfirst($row['metodo']); ?>: $<?php echo $row['total'] ?? 0; ?></p>
    <?php } ?>
    
    <h3>Modificar Usuario</h3>
    <?php while ($user = $result_users->fetch_assoc()) { ?>
        <form method="POST">
            <h4><?php echo $user['nombre'] . ' ' . $user['apellido']; ?> (ID: <?php echo $user['id']; ?>)</h4>
            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
            <label>Calle: <input type="text" name="calle" value="<?php echo $user['calle']; ?>"></label><br>
            <label>Entre calle: <input type="text" name="entre_calle" value="<?php echo $user['entre_calle']; ?>"></label><br>
            <label>Código postal: <input type="text" name="codigo_postal" value="<?php echo $user['codigo_postal']; ?>"></label><br>
            <label>Tomas de agua: <input type="number" name="tomas_agua" value="<?php echo $user['tomas_agua']; ?>"></label><br>
            <button type="submit" name="update_user">Actualizar</button>
        </form>
    <?php } ?>
    
    <h3>Registrar Pago Físico</h3>
    <form method="POST">
        <label>ID Usuario: <input type="number" name="user_id" required></label><br>
        <label>Monto: <input type="number" step="0.01" name="monto" required></label><br>
        <button type="submit" name="pago_fisico">Registrar Pago Físico</button>
    </form>
    
    <a href="logout.php">Cerrar Sesión</a>
</body>
</html>
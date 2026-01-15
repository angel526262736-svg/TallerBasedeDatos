<?php
// register.php - Registro de nuevo usuario
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = connectDB();
    
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    $num_residentes = $_POST['num_residentes'];
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $calle = $_POST['calle'];
    $entre_calle = $_POST['entre_calle'];
    $tomas_agua = $_POST['tomas_agua'];
    $codigo_postal = $_POST['codigo_postal'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $folio_unico_pagos = generateUniqueCode();
    $codigo_unico = generateUniqueCode();
    
    $sql = "INSERT INTO users (email, folio_unico_pagos, telefono, num_residentes, nombre, apellido, calle, entre_calle, tomas_agua, codigo_postal, codigo_unico, password)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssisssissss", $email, $folio_unico_pagos, $telefono, $num_residentes, $nombre, $apellido, $calle, $entre_calle, $tomas_agua, $codigo_postal, $codigo_unico, $password);
    
    if ($stmt->execute()) {
        echo "Registro exitoso. Tu folio único de pagos es: " . $folio_unico_pagos . "<br>Tu código único es: " . $codigo_unico;
    } else {
        echo "Error: " . $stmt->error;
    }
    
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h2>Registro de Nuevo Usuario</h2>
    <form method="POST">
        <label>Correo Electrónico: <input type="email" name="email" required></label><br>
        <label>Número Telefónico: <input type="text" name="telefono" required></label><br>
        <label>Número de Residentes: <input type="number" name="num_residentes" required></label><br>
        <label>Nombre: <input type="text" name="nombre" required></label><br>
        <label>Apellido: <input type="text" name="apellido" required></label><br>
        <label>Calle: <input type="text" name="calle" required></label><br>
        <label>Entre calle: <input type="text" name="entre_calle" required></label><br>
        <label>Tomas de agua: <input type="number" name="tomas_agua" required></label><br>
        <label>Código postal: <input type="text" name="codigo_postal" required></label><br>
        <label>Contraseña: <input type="password" name="password" required></label><br>
        <button type="submit">Registrar</button>
        <li><a href="inicio.html">Inicio</a></li>
    </form>
</body>
</html>
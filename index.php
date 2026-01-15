<?php
// index.php - página principal que pide login inmediatamente
session_start();
include 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Debes ingresar email y contraseña';
    } else {
        $conn = connectDB();
        $stmt = $conn->prepare("SELECT id, role, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role']    = $row['role'];

                if ($row['role'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: user.php");
                }
                exit();
            } else {
                $error = 'Contraseña incorrecta';
            }
        } else {
            $error = 'Usuario no encontrado';
        }
        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Agua Potable - Iniciar Sesión</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .login-container {
            max-width: 420px;
            margin: 60px auto;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .error { color: #d32f2f; text-align: center; margin-bottom: 15px; }
    </style>
</head>
<body>

    <header style="text-align:center; padding:20px; background:#007bff; color:white;">
        <h1>Sistema de Pagos de Agua Potable</h1>
    </header>

    <div class="login-container">
        <h2>Iniciar Sesión</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <label>Correo electrónico:</label><br>
            <input type="email" name="email" required autofocus><br><br>

            <label>Contraseña:</label><br>
            <input type="password" name="password" required><br><br>

            <button type="submit" style="width:100%; padding:12px; font-size:1.1em;">
                Ingresar
            </button>
        </form>

        <p style="text-align:center; margin-top:20px;">
            ¿Aún no tienes cuenta? <a href="register.php">Regístrate aquí</a>
            <a href="inicio.html">vuelve a Inicio</a>
        </p>
    </div>

</body>
</html>
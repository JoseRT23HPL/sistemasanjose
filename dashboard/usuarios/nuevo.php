<?php
// file: /dashboard/usuarios/nuevo.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'super_admin') {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $rol = $_POST['rol'] ?? 'cajero';
    
    // Validaciones
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Todos los campos son obligatorios';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Verificar si el usuario ya existe
        $check = $conn->query("SELECT id FROM usuarios WHERE username = '$username' OR email = '$email'");
        if ($check->num_rows > 0) {
            $error = 'El nombre de usuario o email ya está registrado';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("
                INSERT INTO usuarios (username, nombre_completo, email, password, rol) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssss", $username, $nombre_completo, $email, $password_hash, $rol);
            
            if ($stmt->execute()) {
                $success = 'Usuario creado correctamente';
            } else {
                $error = 'Error al crear usuario: ' . $conn->error;
            }
        }
    }
}

include '../header.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-user-plus"></i> Nuevo Usuario</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
                <br>
                <a href="nuevo.php" class="btn btn-primary" style="margin-top: 10px;">Crear otro usuario</a>
                <a href="index.php" class="btn btn-secondary" style="margin-top: 10px;">Ver listado</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Nombre de usuario <span class="required">*</span></label>
                    <input type="text" name="username" required autofocus>
                </div>
                
                <div class="form-group">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre_completo" placeholder="Opcional">
                </div>
                
                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Contraseña <span class="required">*</span></label>
                    <input type="password" name="password" id="password" required minlength="6">
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Confirmar contraseña <span class="required">*</span></label>
                    <input type="password" name="confirm_password" id="confirm" required>
                    <div id="matchMessage" class="form-text"></div>
                </div>
                
                <div class="form-group">
                    <label>Rol <span class="required">*</span></label>
                    <select name="rol" required>
                        <option value="cajero">Cajero</option>
                        <option value="admin">Administrador</option>
                        <?php if ($_SESSION['rol'] == 'super_admin'): ?>
                            <option value="super_admin">Super Administrador</option>
                        <?php endif; ?>
                    </select>
                    <small class="form-text">
                        <strong>Cajero:</strong> Solo puede hacer ventas y ver su corte<br>
                        <strong>Administrador:</strong> Puede gestionar productos, usuarios y reportes<br>
                        <strong>Super Admin:</strong> Acceso total al sistema
                    </small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-large">
                        <i class="fas fa-save"></i> Crear Usuario
                    </button>
                    <a href="index.php" class="btn btn-secondary btn-large">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<style>
.password-strength {
    height: 5px;
    background: #e2e8f0;
    border-radius: 5px;
    margin-top: 5px;
    overflow: hidden;
}

.strength-bar {
    height: 100%;
    width: 0;
    transition: all 0.3s;
}

#matchMessage {
    margin-top: 5px;
    font-size: 0.85rem;
}
</style>

<script>
// Medidor de fortaleza de contraseña
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const bar = document.getElementById('strengthBar');
    let strength = 0;
    
    if (password.length >= 6) strength += 25;
    if (password.match(/[a-z]+/)) strength += 25;
    if (password.match(/[A-Z]+/)) strength += 25;
    if (password.match(/[0-9]+/)) strength += 25;
    
    bar.style.width = strength + '%';
    
    if (strength < 50) {
        bar.style.background = '#f56565';
    } else if (strength < 75) {
        bar.style.background = '#ecc94b';
    } else {
        bar.style.background = '#48bb78';
    }
});

// Verificar que las contraseñas coincidan
document.getElementById('confirm').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirm = this.value;
    const message = document.getElementById('matchMessage');
    
    if (password === confirm) {
        message.innerHTML = '✅ Las contraseñas coinciden';
        message.style.color = '#48bb78';
    } else {
        message.innerHTML = '❌ Las contraseñas no coinciden';
        message.style.color = '#f56565';
    }
});
</script>

<?php include '../footer.php'; ?>
<?php
// file: /dashboard/categorias/editar.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

// Obtener datos actuales
$categoria = $conn->query("SELECT * FROM categorias WHERE id = $id")->fetch_assoc();
if (!$categoria) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    if (empty($nombre)) {
        $error = 'El nombre de la categoría es obligatorio';
    } else {
        // Verificar si ya existe otro con ese nombre
        $check = $conn->query("SELECT id FROM categorias WHERE nombre = '$nombre' AND id != $id");
        if ($check->num_rows > 0) {
            $error = 'Ya existe otra categoría con ese nombre';
        } else {
            $conn->query("UPDATE categorias SET nombre = '$nombre', descripcion = '$descripcion', activo = $activo WHERE id = $id");
            $success = 'Categoría actualizada correctamente';
            // Recargar datos
            $categoria = $conn->query("SELECT * FROM categorias WHERE id = $id")->fetch_assoc();
        }
    }
}

include '../header.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-edit"></i> Editar Categoría</h1>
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
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Nombre de la categoría <span class="required">*</span></label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($categoria['nombre']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Descripción</label>
                <textarea name="descripcion" rows="3"><?php echo htmlspecialchars($categoria['descripcion']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="checkbox">
                    <input type="checkbox" name="activo" <?php echo $categoria['activo'] ? 'checked' : ''; ?>>
                    Categoría activa
                </label>
                <small class="form-text">Si está inactiva, no aparecerá al crear productos</small>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<style>
.checkbox {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.checkbox input {
    width: auto;
    width: 18px;
    height: 18px;
}
</style>

<?php include '../footer.php'; ?>
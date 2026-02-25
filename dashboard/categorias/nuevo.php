<?php
// file: /dashboard/categorias/nuevo.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    
    if (empty($nombre)) {
        $error = 'El nombre de la categoría es obligatorio';
    } else {
        // Verificar si ya existe
        $check = $conn->query("SELECT id FROM categorias WHERE nombre = '$nombre'");
        if ($check->num_rows > 0) {
            $error = 'Ya existe una categoría con ese nombre';
        } else {
            $conn->query("INSERT INTO categorias (nombre, descripcion) VALUES ('$nombre', '$descripcion')");
            $success = 'Categoría creada correctamente';
        }
    }
}

include '../header.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-plus-circle"></i> Nueva Categoría</h1>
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
                <a href="index.php" style="margin-top: 10px; display: inline-block;">← Volver a categorías</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Nombre de la categoría <span class="required">*</span></label>
                    <input type="text" name="nombre" required autofocus>
                </div>
                
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="descripcion" rows="3"></textarea>
                    <small class="form-text">Opcional, describe brevemente la categoría</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Categoría
                    </button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<style>
.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: var(--dark);
    font-weight: 500;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
}

.required {
    color: var(--danger);
}

.form-text {
    display: block;
    margin-top: 0.25rem;
    color: var(--gray);
    font-size: 0.85rem;
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.btn-secondary {
    background: #e2e8f0;
    color: var(--dark);
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s;
}

.btn-secondary:hover {
    background: #cbd5e0;
}
</style>

<?php include '../footer.php'; ?>
<?php
// file: /dashboard/configuracion/sistema.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'super_admin') {
    header('Location: ../index.php');
    exit;
}

// Obtener configuración actual (podrías tener una tabla 'configuracion')
$config = [
    'impuesto' => 16,
    'moneda' => 'MXN',
    'simbolo' => '$',
    'formato_fecha' => 'd/m/Y',
    'decimales' => 2,
    'ticket_ancho' => 80,
    'notificaciones' => 1
];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Guardar configuración
    $success = 'Configuración guardada correctamente';
}

include '../header.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-server"></i> Configuración del Sistema</h1>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>Configuración General</h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group half">
                    <label>Impuesto (%)</label>
                    <input type="number" name="impuesto" value="<?php echo $config['impuesto']; ?>" step="0.01" min="0" max="100">
                </div>
                
                <div class="form-group half">
                    <label>Moneda</label>
                    <select name="moneda">
                        <option value="MXN" <?php echo $config['moneda'] == 'MXN' ? 'selected' : ''; ?>>Peso Mexicano (MXN)</option>
                        <option value="USD" <?php echo $config['moneda'] == 'USD' ? 'selected' : ''; ?>>Dólar (USD)</option>
                        <option value="EUR" <?php echo $config['moneda'] == 'EUR' ? 'selected' : ''; ?>>Euro (EUR)</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group half">
                    <label>Símbolo de moneda</label>
                    <input type="text" name="simbolo" value="<?php echo $config['simbolo']; ?>" maxlength="2">
                </div>
                
                <div class="form-group half">
                    <label>Decimales</label>
                    <select name="decimales">
                        <option value="0" <?php echo $config['decimales'] == 0 ? 'selected' : ''; ?>>0 decimales</option>
                        <option value="1" <?php echo $config['decimales'] == 1 ? 'selected' : ''; ?>>1 decimal</option>
                        <option value="2" <?php echo $config['decimales'] == 2 ? 'selected' : ''; ?>>2 decimales</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group half">
                    <label>Formato de fecha</label>
                    <select name="formato_fecha">
                        <option value="d/m/Y" <?php echo $config['formato_fecha'] == 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/AAAA</option>
                        <option value="m/d/Y" <?php echo $config['formato_fecha'] == 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/AAAA</option>
                        <option value="Y-m-d" <?php echo $config['formato_fecha'] == 'Y-m-d' ? 'selected' : ''; ?>>AAAA-MM-DD</option>
                    </select>
                </div>
                
                <div class="form-group half">
                    <label>Ancho del ticket (mm)</label>
                    <input type="number" name="ticket_ancho" value="<?php echo $config['ticket_ancho']; ?>" min="40" max="120">
                </div>
            </div>
            
            <div class="form-group">
                <label class="checkbox">
                    <input type="checkbox" name="notificaciones" <?php echo $config['notificaciones'] ? 'checked' : ''; ?>>
                    Activar notificaciones de stock bajo
                </label>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Guardar Configuración
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../footer.php'; ?>
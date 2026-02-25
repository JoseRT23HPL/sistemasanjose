<?php
// file: /dashboard/configuracion/facturama.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/FacturamaAPI.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'super_admin') {
    header('Location: ../index.php');
    exit;
}

// Obtener configuración actual
$config = $conn->query("SELECT * FROM facturama_config WHERE id = 1")->fetch_assoc();
if (!$config) {
    $conn->query("INSERT INTO facturama_config (id) VALUES (1)");
    $config = $conn->query("SELECT * FROM facturama_config WHERE id = 1")->fetch_assoc();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $api_url = trim($_POST['api_url'] ?? 'https://api.facturama.mx');
    $api_key = trim($_POST['api_key'] ?? '');
    $api_secret = trim($_POST['api_secret'] ?? '');
    $serie_factura = trim($_POST['serie_factura'] ?? 'F');
    $folio_inicial = (int)($_POST['folio_inicial'] ?? 1);
    $regimen_fiscal = $_POST['regimen_fiscal'] ?? '601';
    $envio_correo = isset($_POST['envio_correo']) ? 1 : 0;
    $ambiente = $_POST['ambiente'] ?? 'sandbox';
    
    // Probar conexión
    if (!empty($api_key) && !empty($api_secret)) {
        $facturama = new FacturamaAPI([
            'api_key' => $api_key,
            'api_secret' => $api_secret,
            'sandbox' => $ambiente === 'sandbox'
        ]);
        
        // Prueba simple (obtener clientes)
        $prueba = $facturama->peticion('GET', $api_url . '/2/clients');
        
        if (isset($prueba['Error'])) {
            $error = 'Error de conexión: ' . ($prueba['Message'] ?? 'Credenciales inválidas');
        } else {
            $success = 'Conexión exitosa con Facturama';
            
            // Guardar configuración
            $stmt = $conn->prepare("
                UPDATE facturama_config SET 
                    api_url = ?,
                    api_key = ?,
                    api_secret = ?,
                    serie_factura = ?,
                    folio_inicial = ?,
                    regimen_fiscal = ?,
                    envio_correo = ?,
                    ambiente = ?
                WHERE id = 1
            ");
            
            $stmt->bind_param("ssssisss", 
                $api_url, $api_key, $api_secret, $serie_factura, 
                $folio_inicial, $regimen_fiscal, $envio_correo, $ambiente
            );
            $stmt->execute();
            
            // Recargar config
            $config = $conn->query("SELECT * FROM facturama_config WHERE id = 1")->fetch_assoc();
        }
    } else {
        $error = 'API Key y API Secret son obligatorios';
    }
}

include '../header.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-file-invoice"></i> Configuración Facturama</h1>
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
        <h3>Credenciales API</h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="form-group">
                <label>Ambiente</label>
                <select name="ambiente" class="form-control">
                    <option value="sandbox" <?php echo ($config['ambiente'] ?? 'sandbox') == 'sandbox' ? 'selected' : ''; ?>>Sandbox (Pruebas)</option>
                    <option value="produccion" <?php echo ($config['ambiente'] ?? '') == 'produccion' ? 'selected' : ''; ?>>Producción</option>
                </select>
                <small class="form-text">Usa Sandbox para pruebas antes de pasar a producción</small>
            </div>
            
            <div class="form-group">
                <label>API URL</label>
                <input type="text" name="api_url" class="form-control" 
                       value="<?php echo htmlspecialchars($config['api_url'] ?? 'https://api.facturama.mx'); ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group half">
                    <label>API Key <span class="required">*</span></label>
                    <input type="text" name="api_key" class="form-control" required
                           value="<?php echo htmlspecialchars($config['api_key'] ?? ''); ?>">
                </div>
                
                <div class="form-group half">
                    <label>API Secret <span class="required">*</span></label>
                    <input type="password" name="api_secret" class="form-control" required
                           value="<?php echo htmlspecialchars($config['api_secret'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <div>
                    <strong>¿Dónde obtener tus credenciales?</strong>
                    <ol style="margin-top: 5px; padding-left: 20px;">
                        <li>Inicia sesión en <a href="https://facturama.mx" target="_blank">Facturama</a></li>
                        <li>Ve a Configuración → API / Webservice</li>
                        <li>Copia tu API Key y Secret</li>
                    </ol>
                </div>
            </div>
            
            <hr>
            
            <h4>Configuración de Facturación</h4>
            
            <div class="form-row">
                <div class="form-group half">
                    <label>Serie de facturas</label>
                    <input type="text" name="serie_factura" class="form-control" 
                           value="<?php echo htmlspecialchars($config['serie_factura'] ?? 'F'); ?>" maxlength="10">
                </div>
                
                <div class="form-group half">
                    <label>Folio inicial</label>
                    <input type="number" name="folio_inicial" class="form-control" 
                           value="<?php echo htmlspecialchars($config['folio_inicial'] ?? 1); ?>" min="1">
                </div>
            </div>
            
            <div class="form-group">
                <label>Régimen fiscal</label>
                <select name="regimen_fiscal" class="form-control">
                    <option value="601" <?php echo ($config['regimen_fiscal'] ?? '601') == '601' ? 'selected' : ''; ?>>General de Ley Personas Morales</option>
                    <option value="603" <?php echo ($config['regimen_fiscal'] ?? '') == '603' ? 'selected' : ''; ?>>Personas Morales con Fines no Lucrativos</option>
                    <option value="605" <?php echo ($config['regimen_fiscal'] ?? '') == '605' ? 'selected' : ''; ?>>Sueldos y Salarios e Ingresos Asimilados</option>
                    <option value="606" <?php echo ($config['regimen_fiscal'] ?? '') == '606' ? 'selected' : ''; ?>>Arrendamiento</option>
                    <option value="608" <?php echo ($config['regimen_fiscal'] ?? '') == '608' ? 'selected' : ''; ?>>Demás ingresos</option>
                    <option value="610" <?php echo ($config['regimen_fiscal'] ?? '') == '610' ? 'selected' : ''; ?>>Residentes en el Extranjero</option>
                    <option value="611" <?php echo ($config['regimen_fiscal'] ?? '') == '611' ? 'selected' : ''; ?>>Ingresos por Dividendos</option>
                    <option value="612" <?php echo ($config['regimen_fiscal'] ?? '') == '612' ? 'selected' : ''; ?>>Personas Físicas con Actividades Empresariales</option>
                    <option value="614" <?php echo ($config['regimen_fiscal'] ?? '') == '614' ? 'selected' : ''; ?>>Fisicas con Actividades Profesionales</option>
                    <option value="615" <?php echo ($config['regimen_fiscal'] ?? '') == '615' ? 'selected' : ''; ?>>Régimen de Incorporación Fiscal</option>
                    <option value="616" <?php echo ($config['regimen_fiscal'] ?? '') == '616' ? 'selected' : ''; ?>>Otros regímenes</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="checkbox">
                    <input type="checkbox" name="envio_correo" <?php echo ($config['envio_correo'] ?? 1) ? 'checked' : ''; ?>>
                    Enviar factura por correo automáticamente al cliente
                </label>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-large">
                    <i class="fas fa-save"></i> Guardar y Probar Conexión
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Guía de Integración</h3>
    </div>
    <div class="card-body">
        <div class="guide-steps">
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h4>Regístrate en Facturama</h4>
                    <p>Crea tu cuenta en <a href="https://facturama.mx" target="_blank">facturama.mx</a>. Puedes empezar con el ambiente de pruebas (sandbox) sin costo.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h4>Configura tus datos fiscales</h4>
                    <p>En Facturama, agrega tu RFC, régimen fiscal, domicilio y logo de la empresa.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h4>Obtén tus credenciales API</h4>
                    <p>Ve a Configuración → API / Webservice y copia tu API Key y Secret.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h4>Prueba en sandbox</h4>
                    <p>Configura el ambiente en "Sandbox" y prueba timbrando facturas de prueba.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">5</div>
                <div class="step-content">
                    <h4>Compra folios</h4>
                    <p>Cuando pases a producción, adquiere tus folios en Facturama. Precios desde $0.40 MXN por folio [citation:1].</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.guide-steps {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.step {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
}

.step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.2rem;
    flex-shrink: 0;
}

.step-content {
    flex: 1;
}

.step-content h4 {
    margin: 0 0 0.5rem 0;
    color: var(--dark);
}

.step-content p {
    margin: 0;
    color: var(--gray);
}
</style>

<?php include '../footer.php'; ?>
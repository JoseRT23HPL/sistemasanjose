// Después de guardar la factura en tu BD
if ($factura_guardada && $config_facturama['api_key']) {
    $facturama = new FacturamaAPI([
        'api_key' => $config_facturama['api_key'],
        'api_secret' => $config_facturama['api_secret'],
        'sandbox' => $config_facturama['ambiente'] === 'sandbox'
    ]);
    
    // Construir CFDI
    $cfdi_data = $facturama->construirCFDI(
        $factura,
        $cliente,
        $productos,
        $empresa
    );
    
    // Timbrar
    $resultado = $facturama->timbrarFactura($cfdi_data);
    
    if ($resultado['success']) {
        // Guardar UUID y XML en tu BD
        $uuid = $resultado['uuid'];
        $xml = $resultado['xml'];
        
        // Actualizar factura con datos del timbrado
        $conn->query("
            UPDATE facturas SET 
                uuid = '$uuid',
                fecha_timbrado = NOW()
            WHERE id = $factura_id
        ");
        
        // Enviar por email si está configurado
        if ($config_facturama['envio_correo'] && $cliente['email']) {
            $facturama->enviarPorEmail($uuid, $cliente['email'], 'Gracias por tu compra');
        }
    }
}
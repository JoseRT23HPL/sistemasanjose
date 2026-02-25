<?php
// file: /includes/FacturamaAPI.php

class FacturamaAPI {
    private $api_url;
    private $api_key;
    private $api_secret;
    private $sandbox;
    
    public function __construct($config = []) {
        $this->api_url = $config['api_url'] ?? 'https://api.facturama.mx';
        $this->api_key = $config['api_key'] ?? '';
        $this->api_secret = $config['api_secret'] ?? '';
        $this->sandbox = $config['sandbox'] ?? true;
        
        if ($this->sandbox) {
            $this->api_url = 'https://apisandbox.facturama.mx';
        }
    }
    
    /**
     * Timbrar una factura (CFDI 4.0)
     */
    public function timbrarFactura($datos) {
        $url = $this->api_url . '/2/cfdis';
        
        $response = $this->peticion('POST', $url, $datos);
        
        if (isset($response['Id'])) {
            return [
                'success' => true,
                'uuid' => $response['Id'],
                'xml' => $response['Cfdi'] ?? null,
                'pdf' => $response['PdfUrl'] ?? null,
                'data' => $response
            ];
        }
        
        return [
            'success' => false,
            'error' => $response['Message'] ?? 'Error al timbrar'
        ];
    }
    
    /**
     * Cancelar una factura
     */
    public function cancelarFactura($uuid, $motivo, $folio_sustitucion = null) {
        $url = $this->api_url . '/2/cfdis/' . $uuid;
        
        $datos = [
            'Motivo' => $motivo,
            'FolioSustitucion' => $folio_sustitucion
        ];
        
        $response = $this->peticion('DELETE', $url, $datos);
        
        return [
            'success' => true,
            'data' => $response
        ];
    }
    
    /**
     * Descargar XML
     */
    public function descargarXML($uuid) {
        $url = $this->api_url . '/2/cfdis/' . $uuid . '/xml';
        return $this->peticion('GET', $url);
    }
    
    /**
     * Descargar PDF
     */
    public function descargarPDF($uuid) {
        $url = $this->api_url . '/2/cfdis/' . $uuid . '/pdf';
        return $this->peticion('GET', $url);
    }
    
    /**
     * Enviar factura por email
     */
    public function enviarPorEmail($uuid, $email, $mensaje = '') {
        $url = $this->api_url . '/2/cfdis/' . $uuid . '/email';
        
        $datos = [
            'Email' => $email,
            'Mensaje' => $mensaje
        ];
        
        $response = $this->peticion('POST', $url, $datos);
        
        return [
            'success' => true,
            'data' => $response
        ];
    }
    
    /**
     * Crear un cliente en Facturama
     */
    public function crearCliente($datos) {
        $url = $this->api_url . '/2/clients';
        $response = $this->peticion('POST', $url, $datos);
        
        if (isset($response['Id'])) {
            return [
                'success' => true,
                'id' => $response['Id'],
                'data' => $response
            ];
        }
        
        return [
            'success' => false,
            'error' => $response['Message'] ?? 'Error al crear cliente'
        ];
    }
    
    /**
     * Construir el JSON para CFDI 4.0
     */
    public function construirCFDI($factura, $cliente, $productos, $empresa) {
        // Datos del emisor
        $emisor = [
            'Rfc' => $empresa['rfc'],
            'Nombre' => $empresa['nombre'],
            'RegimenFiscal' => $empresa['regimen_fiscal'] ?? '601' // General de Ley
        ];
        
        // Datos del receptor
        $receptor = [
            'Rfc' => $cliente['rfc'] ?? 'XAXX010101000', // Público en general
            'Nombre' => $cliente['nombre'] . ' ' . ($cliente['apellidos'] ?? ''),
            'UsoCFDI' => $cliente['uso_cfdi'] ?? 'G03' // Gastos en general
        ];
        
        // Construir conceptos
        $conceptos = [];
        foreach ($productos as $item) {
            $conceptos[] = [
                'ClaveProdServ' => $item['clave_sat'] ?? '01010101', // Clave SAT del producto
                'NoIdentificacion' => $item['codigo_barras'] ?? '',
                'Cantidad' => $item['cantidad'],
                'ClaveUnidad' => $item['clave_unidad'] ?? 'H87', // Pieza
                'Unidad' => $item['unidad'] ?? 'Pieza',
                'Descripcion' => $item['nombre'],
                'ValorUnitario' => $item['precio_unitario'],
                'Importe' => $item['subtotal'],
                'ObjetoImp' => '02', // Sí objeto de impuesto
                'Impuestos' => [
                    'Traslados' => [
                        [
                            'Base' => $item['subtotal'],
                            'Impuesto' => '002', // IVA
                            'TipoFactor' => 'Tasa',
                            'TasaOCuota' => '0.160000',
                            'Importe' => $item['subtotal'] * 0.16
                        ]
                    ]
                ]
            ];
        }
        
        // Calcular totales
        $subtotal = array_sum(array_column($productos, 'subtotal'));
        $iva = $subtotal * 0.16;
        $total = $subtotal + $iva;
        
        // CFDI completo
        $cfdi = [
            'NameId' => '1',
            'Serie' => $factura['serie'] ?? 'F',
            'Folio' => $factura['folio'],
            'Fecha' => date('c'), // ISO 8601
            'Emisor' => $emisor,
            'Receptor' => $receptor,
            'Conceptos' => $conceptos,
            'Impuestos' => [
                'TotalImpuestosTrasladados' => $iva,
                'Traslados' => [
                    [
                        'Base' => $subtotal,
                        'Impuesto' => '002',
                        'TipoFactor' => 'Tasa',
                        'TasaOCuota' => '0.160000',
                        'Importe' => $iva
                    ]
                ]
            ],
            'SubTotal' => $subtotal,
            'Total' => $total,
            'MetodoPago' => $factura['metodo_pago'] ?? 'PUE', // Pago en una sola exhibición
            'FormaPago' => $this->getFormaPago($factura['metodo_pago'] ?? 'efectivo'),
            'Moneda' => 'MXN',
            'TipoDeComprobante' => 'I', // Ingreso
            'Exportacion' => '01', // No aplica
            'LugarExpedicion' => $empresa['codigo_postal'] ?? '00000'
        ];
        
        return $cfdi;
    }
    
    /**
     * Obtener clave de forma de pago
     */
    private function getFormaPago($metodo) {
        $formas = [
            'efectivo' => '01',
            'tarjeta' => '04',
            'transferencia' => '03',
            'cheque' => '02'
        ];
        
        return $formas[$metodo] ?? '99'; // 99 = Por definir
    }
    
    /**
     * Realizar petición a la API
     */
    private function peticion($metodo, $url, $datos = null) {
        $ch = curl_init();
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->api_key . ':' . $this->api_secret)
        ];
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
        
        if ($datos && in_array($metodo, ['POST', 'PUT'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos));
        }
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        curl_close($ch);
        
        if ($http_code >= 200 && $http_code < 300) {
            return json_decode($response, true);
        }
        
        return [
            'Error' => true,
            'Code' => $http_code,
            'Message' => $response
        ];
    }
}
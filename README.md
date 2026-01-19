# Calculadora SOAP (PHP)

Calculadora web en **PHP** con interfaz tipo calculadora real (botones `0-9`, `+`, `−`, `×`, `÷`, `C`, `⌫`, `=`).

El cálculo se realiza en backend llamando al servicio SOAP 1.1:

- WSDL: `http://www.dneonline.com/calculator.asmx?WSDL`
- Endpoint: `http://www.dneonline.com/calculator.asmx`

## Requisitos

- PHP 8.x
- Extensión PHP `soap` habilitada

## Estructura

- `index.php`
  - Interfaz (HTML/CSS/JS) + lógica del comportamiento de la calculadora.
  - Al pulsar `=` llama a `api.php`.
- `api.php`
  - Endpoint JSON (POST) que valida entrada y llama al SOAP.
- `CalculatorSoapClient.php`
  - Cliente SOAP 1.1 con métodos `add/subtract/multiply/divide`.

## Ejecutar en navegador (recomendado)

Desde la carpeta del proyecto:

```bash
php -S localhost:8000
```

Abrir en el navegador:

- `http://localhost:8000/index.php`

## Probar el backend (sin interfaz)

Con PowerShell:

```powershell
$body = '{"op":"add","a":10,"b":5}'
Invoke-RestMethod -Method Post -Uri http://localhost:8000/api.php -ContentType 'application/json' -Body $body
```

Respuesta esperada:

```json
{"ok":true,"result":15}
```

## Notas

- Este servicio SOAP trabaja con **enteros** (`int`).
- La operación `divide` devuelve división **entera**.
- Si hay error del servicio (por ejemplo, división por 0), `api.php` responderá con error (HTTP 502) y la UI mostrará el mensaje.

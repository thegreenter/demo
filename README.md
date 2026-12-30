# ![Greenter](https://cdn.giansalex.dev/images/github/greenter-ico.png) Greenter Demo
![CI](https://github.com/thegreenter/demo/workflows/CI/badge.svg)
[![GitHub repo size in bytes](https://img.shields.io/github/repo-size/thegreenter/demo.svg?style=flat-square)](https://github.com/thegreenter/demo)
[![GitHub issues](https://img.shields.io/github/issues/thegreenter/demo.svg?style=flat-square)](https://github.com/thegreenter/demo/issues)   
Ejemplos de comprobantes electrónicos empleando [Greenter](https://github.com/thegreenter/greenter).

:speech_balloon: Tienes preguntas, únete al [forum](https://community.greenter.dev/).

### Topics
- Generación de XML en el estándar UBL 2.1 (resúmenes, retención y percepción en UBL 2.0)
- Guia de Remisión Remitente (2022).
- Generación comprobantes de contingencia.
- Firma digital de XML
- Envío a servicio de SUNAT
- Procesamiento del CDR (Comprobante de Recepción)
- Extracción del Hash o Valor Resumen
- Representación Impresa, PDF, QR

> Los ejemplos usan [Greenter 6.0](https://github.com/thegreenter/greenter/blob/master/UPGRADE-6.0.md), actualmente en beta, con el paquete [`greenter/cpe`](https://github.com/thegreenter/greenter/tree/master/packages/cpe).

### Pasos

**Requerimientos**
- `PHP 8.1` o superior
- Activar extensiones: `openssl`, `soap`, `curl`, `dom`, `mbstring`, `gd`

Clonar el repositorio e instalar las dependencias.

```bash
git clone https://github.com/thegreenter/demo.git
cd demo
composer install --no-dev -o
```

### Ejecutar

Abrir la consola y ejecutar el siguiente comando.

```bash
php -S 0.0.0.0:8080
```

Finalmente navegar a http://localhost:8080/
> Los xml, pdf y cdr (archivos zip) seran guardados en la carptea `files`.


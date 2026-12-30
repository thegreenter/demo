<?php

declare(strict_types=1);

use Data\DocumentGeneratorInterface;
use Data\SharedStore;
use Dompdf\Dompdf;
use Greenter\Cpe\Certificate;
use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\GreCredentials;
use Greenter\Cpe\Result;
use Greenter\Cpe\Sunat;
use Greenter\Cpe\XmlGenerator;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Report\HtmlReport;
use Greenter\Report\Resolver\DefaultTemplateResolver;

final class Util
{
    /**
     * @var Util
     */
    private static $current;
    /**
     * @var SharedStore
     */
    public $shared;

    private function __construct()
    {
        $this->shared = new SharedStore();
    }

    public static function getInstance(): Util
    {
        if (!self::$current instanceof self) {
            self::$current = new self();
        }

        return self::$current;
    }

    /**
     * Entorno de pruebas de SUNAT, para todos los comprobantes excepto las guías de remisión.
     */
    public function getSunat(): Sunat
    {
        /**
         * Clave SOL
         * Ruc     = 20123456789
         * Usuario = MODDATOS
         * Clave   = moddatos
         */
        return Sunat::beta(
            $this->getCertificate(),
            new ClaveSol('20123456789', 'MODDATOS', 'moddatos'),
            $this->getXmlGenerator()
        );
    }

    /**
     * Guías de remisión. SUNAT no tiene un API de pruebas para guías, se usa el de Nubefact.
     */
    public function getSunatGuia(): Sunat
    {
        return Sunat::beta(
            $this->getCertificate(),
            new ClaveSol('20161515648', 'MODDATOS', 'MODDATOS'),
            $this->getXmlGenerator(),
            gre: new GreCredentials(
                'test-85e5b0ae-255c-4891-a595-0b98c65c9854',
                'test-Hty/M6QshYvPgItX2P0+Kw==',
                url: 'https://gre-test.nubefact.com/v1'
            )
        );
    }

    /**
     * Operador de servicios electrónicos (OSE).
     */
    public function getSunatOse(string $url, string $user, string $password): Sunat
    {
        return Sunat::ose($this->getCertificate(), $url, $user, $password, $this->getXmlGenerator());
    }

    private function getCertificate(): Certificate
    {
        $certificate = file_get_contents(__DIR__ . '/../resources/cert.pem');
        if ($certificate === false) {
            throw new Exception('No se pudo cargar el certificado');
        }

        return Certificate::fromPem($certificate);
    }

    private function getXmlGenerator(): XmlGenerator
    {
        return new XmlGenerator(__DIR__ . '/../cache');
    }

    public function getGRECompany(): \Greenter\Model\Company\Company
    {
        return (new \Greenter\Model\Company\Company())
            ->setRuc('20161515648')
            ->setRazonSocial('GREENTER S.A.C.');
    }

    public function showResponse(DocumentInterface $document, Result $result): void
    {
        $filename = $document->getName();

        require __DIR__.'/../views/response.php';
    }

    public function getErrorResponse(Result $result): string
    {
        $error = $result->error;
        if ($error === null) {
            return "<br>SUNAT aún está procesando el comprobante, consulte el ticket {$result->ticket} después.";
        }

        return <<<HTML
        <h2 class="text-danger">Error:</h2><br>
        <b>Código:</b>{$error->code}<br>
        <b>Descripción:</b>{$error->message}<br>
HTML;
    }

    public function writeXml(DocumentInterface $document, ?string $xml): void
    {
        $this->writeFile($document->getName().'.xml', $xml);
    }

    public function writeCdr(DocumentInterface $document, ?string $zip): void
    {
        if ($zip === null) {
            return;
        }

        $this->writeFile('R-'.$document->getName().'.zip', $zip);
    }

    public function writeFile(?string $filename, ?string $content): void
    {
        if (getenv('GREENTER_NO_FILES')) {
            return;
        }

        $fileDir = __DIR__.'/../files';

        if (!file_exists($fileDir)) {
            mkdir($fileDir, 0777, true);
        }

        file_put_contents($fileDir.DIRECTORY_SEPARATOR.$filename, $content);
    }

    public function getPdf(DocumentInterface $document): string
    {
        $html = new HtmlReport('', [
            'cache' => __DIR__ . '/../cache',
            'strict_variables' => true,
        ]);
        $resolver = new DefaultTemplateResolver();
        $template = $resolver->getTemplate($document);
        $html->setTemplate($template);

        $hash = $this->getSunat()->sign($document)->hash;
        $params = self::getParametersPdf();
        $params['system']['hash'] = $hash;
        $params['user']['footer'] = '<div>consulte en <a href="https://github.com/giansalex/sufel">sufel.com</a></div>';

        $content = $html->render($document, $params);

        // Write html
        $this->writeFile($document->getName().'.html', $content);

        return $this->htmlToPdf($content);
    }

    private function htmlToPdf(?string $html): string
    {
        // Las plantillas ya incluyen su propio espaciado, se reducen el margen y la escala por defecto de Dompdf.
        $html = str_replace('</head>', '<style>@page{margin:5px 5px 35px}</style></head>', (string)$html);

        $dompdf = new Dompdf(['dpi' => 110]);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml($html);
        $dompdf->render();

        // Pie de página
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica');
        $canvas->page_text(
            $canvas->get_width() - 190,
            $canvas->get_height() - 25,
            'Document generated by Greenter. {PAGE_NUM}/{PAGE_COUNT}',
            $font,
            7,
            [0.47, 0.47, 0.47]
        );

        return $dompdf->output();
    }

    /**
     * @param class-string<DocumentGeneratorInterface> $type
     */
    public function getGenerator(string $type): DocumentGeneratorInterface
    {
        return new $type($this->shared);
    }

    /**
     * @param SaleDetail $item
     * @param int $count
     * @return array<SaleDetail>
     */
    public function generator(SaleDetail $item, int $count): array
    {
        $items = [];

        for ($i = 0; $i < $count; $i++) {
            $items[] = $item;
        }

        return $items;
    }

    public function showPdf(?string $content, ?string $filename): void
    {
        $this->writeFile($filename, $content);
        header('Content-type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Content-Length: ' . strlen($content));

        echo $content;
    }

    /**
     * @return array<string, array<string, array<int, array<string, string>>|bool|string>>
     */
    private static function getParametersPdf(): array
    {
        $logo = file_get_contents(__DIR__.'/../resources/logo.jpg');

        return [
            'system' => [
                'logo' => $logo,
                'hash' => ''
            ],
            'user' => [
                'resolucion' => '212321',
                'header' => 'Telf: <b>(056) 123375</b>',
                'extras' => [
                    ['name' => 'FORMA DE PAGO', 'value' => 'Contado'],
                    ['name' => 'VENDEDOR', 'value' => 'GITHUB SELLER'],
                ],
            ]
        ];
    }
}

<?php

namespace controller\api;

use DOMDocument;
use Dompdf\Dompdf;
use Dompdf\Options;
use Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpWord\Settings;
use plugins\DomPdfWriter;
use pukoframework\middleware\Service;
use ZipArchive;

/**
 * Public, unauthenticated file-to-PDF conversion. Every input is untrusted:
 * uploads are size-capped, rendered with remote resources disabled, and
 * documents that make the server fetch external resources are rejected.
 *
 * #Template html false
 */
class convert extends Service
{

    const MAX_UPLOAD_BYTES = 20971520; // 20 MB
    const MAX_IMAGE_PIXELS = 25000000; // ~5000 x 5000, keeps GD memory bounded
    const MAX_XML_PART_BYTES = 52428800; // 50 MB uncompressed, per docx part

    const NS_VML = 'urn:schemas-microsoft-com:vml';
    const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * @var Dompdf
     */
    private $dompdf;

    private $head = "<!DOCTYPE html><html><body><style type='text/css'>@page{margin: 0px;}body{margin: 0px;}</style>";
    private $headNormal = "<!DOCTYPE html><html><body><style type='text/css'>body{font-family: 'Helvetica';}</style>";
    private $tail = "</body></html>";

    /**
     * convert constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $options = new Options();
        //content is uploaded by anonymous callers: never fetch remote or local resources for it
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $this->dompdf = new Dompdf($options);
    }

    /**
     * @param string $from
     * @throws Exception
     */
    public function topdf($from = '')
    {
        if (!isset($_FILES['filedata']) || !is_array($_FILES['filedata'])) {
            throw new Exception('File must uploaded!');
        }

        $files = $_FILES['filedata'];
        //array uploads (filedata[]) are not supported
        if (!is_int($files['error']) || !is_string($files['tmp_name'])) {
            throw new Exception('Only one file can be uploaded!');
        }
        if ($files['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Failed! File protected or to large.");
        }

        $source = $files['tmp_name'];
        if (!is_uploaded_file($source)) {
            throw new Exception('File must uploaded!');
        }

        $size = filesize($source);
        if ($size === false || $size === 0) {
            throw new Exception('Uploaded file is empty!');
        }
        if ($size > self::MAX_UPLOAD_BYTES) {
            throw new Exception('Failed! File protected or to large.');
        }

        $name = $this->SafeFileName($files['name']);

        //pictures, word, excel
        switch ($from) {
            case 'jpeg':
            case 'jpg':
                $info = @getimagesize($source);
                if ($info === false || !isset($info['mime'], $info[0], $info[1])) {
                    throw new Exception('Unknown image file format!');
                }
                if ($info[0] < 1 || $info[1] < 1 || ($info[0] * $info[1]) > self::MAX_IMAGE_PIXELS) {
                    throw new Exception('Image dimension too large!');
                }

                if ($info['mime'] === 'image/jpeg') {
                    $img = @imagecreatefromjpeg($source);
                } else if ($info['mime'] === 'image/gif') {
                    $img = @imagecreatefromgif($source);
                } else if ($info['mime'] === 'image/png') {
                    $img = @imagecreatefrompng($source);
                } else {
                    throw new Exception('Unknown image file format!');
                }
                if ($img === false) {
                    throw new Exception('Unknown image file format!');
                }

                $width = imagesx($img);
                $height = imagesy($img);

                ob_start();
                imagejpeg($img, null, 80);
                $compress = ob_get_clean();
                imagedestroy($img);
                $compress = base64_encode($compress);

                //the image is re-encoded as JPEG above, whatever the upload was
                $imgTag = '<img src="data:image/jpeg;base64,' . $compress . '" width="100%" alt="embedded images">';
                $htmlFactory = $this->head . $imgTag . $this->tail;

                $this->dompdf->setPaper([0, 0, $height, $width], 'landscape');
                $this->dompdf->loadHtml($htmlFactory);
                $this->dompdf->render();

                header("Cache-Control: no-cache");
                header("Pragma: no-cache");
                header("Author: Anywhere 0.1");
                header('Content-Type: application/pdf');

                $this->dompdf->stream("{$name}.pdf", [
                    "Attachment" => 0
                ]);
                exit();
                break;
            case 'spreadsheet':
                //binary/zip office formats and CSV only: no Html, Xml, Slk or Gnumeric readers
                $objPHPExcel = IOFactory::load($source, 0, [
                    IOFactory::READER_XLSX,
                    IOFactory::READER_XLS,
                    IOFactory::READER_ODS,
                    IOFactory::READER_CSV,
                ]);
                $writer = new DomPdfWriter($objPHPExcel);
                $writer->writeAllSheets();

                header("Cache-Control: no-cache");
                header("Pragma: no-cache");
                header("Author: Anywhere 0.1");
                header(sprintf('Content-Disposition: attachment; filename="%s.pdf"', $name));
                header('Content-Type: application/pdf');

                $writer->save("php://output");
                exit();
                break;
            case 'word':
                $this->AssertNoExternalImages($source);

                Settings::setPdfRendererName(Settings::PDF_RENDERER_DOMPDF);
                Settings::setPdfRendererPath('.');
                $phpWord = \PhpOffice\PhpWord\IOFactory::load($source, 'Word2007');

                echo $phpWord->save("{$name}.pdf", 'PDF', true);

                exit();
                break;
            case 'text':
                $texts = file_get_contents($source);
                //plain text: render it literally, never as markup
                $texts = htmlspecialchars($texts, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
                $texts = "<div style='white-space:pre-wrap;'>{$texts}</div>";
                $htmlFactory = $this->headNormal . $texts . $this->tail;

                $this->dompdf->setPaper('A4', 'portrait');
                $this->dompdf->loadHtml($htmlFactory);
                $this->dompdf->render();

                header("Cache-Control: no-cache");
                header("Pragma: no-cache");
                header("Author: Anywhere 0.1");
                header('Content-Type: application/pdf');

                $this->dompdf->stream("{$name}.pdf", [
                    "Attachment" => 0
                ]);
                exit();
                break;
            default:
                throw new Exception('file type not supported');
                break;
        }
    }

    /**
     * Client supplied file name, reduced to something safe for headers and
     * download names (no quotes, separators or control characters).
     *
     * @param mixed $name
     * @return string
     */
    private function SafeFileName($name)
    {
        if (!is_string($name)) {
            return 'document';
        }
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name);
        $name = trim(substr($name, 0, 100), ' .');
        return $name === '' ? 'document' : $name;
    }

    /**
     * PhpWord loads VML images (<v:imagedata r:id>) whose relationship has
     * TargetMode="External" straight from the target with getimagesize() /
     * file_get_contents() while reading the document: that is SSRF and local
     * file read (file://, phar://, /etc/...) for anyone who uploads a .docx.
     * Reject such documents before PhpWord touches them.
     *
     * @param string $source
     * @throws Exception
     */
    private function AssertNoExternalImages($source)
    {
        $zip = new ZipArchive();
        if ($zip->open($source) !== true) {
            throw new Exception('Invalid word document!');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $relsFile = $zip->getNameIndex($i);
                if (!preg_match('#^(.*/)?_rels/([^/]+)\.rels$#', $relsFile, $match)) {
                    continue;
                }

                $external = [];
                $rels = $this->LoadZipXml($zip, $relsFile);
                foreach ($rels->getElementsByTagName('Relationship') as $rel) {
                    if (strcasecmp($rel->getAttribute('TargetMode'), 'External') === 0) {
                        $external[$rel->getAttribute('Id')] = true;
                    }
                }
                if (count($external) === 0) {
                    continue;
                }

                $part = $match[1] . $match[2];
                if ($zip->locateName($part) === false) {
                    continue;
                }
                $doc = $this->LoadZipXml($zip, $part);
                foreach ($doc->getElementsByTagNameNS(self::NS_VML, 'imagedata') as $image) {
                    $rId = $image->getAttributeNS(self::NS_REL, 'id');
                    if ($rId !== '' && isset($external[$rId])) {
                        throw new Exception('Linked (external) images are not supported, embed the images in the document.');
                    }
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param ZipArchive $zip
     * @param string $entry
     * @return DOMDocument
     * @throws Exception
     */
    private function LoadZipXml(ZipArchive $zip, $entry)
    {
        $stat = $zip->statName($entry);
        if ($stat === false || $stat['size'] > self::MAX_XML_PART_BYTES) {
            throw new Exception('Invalid word document!');
        }
        $xml = $zip->getFromName($entry);
        if ($xml === false) {
            throw new Exception('Invalid word document!');
        }

        $dom = new DOMDocument();
        //no network, no entity expansion, no huge-tree override
        if (@$dom->loadXML($xml, LIBXML_NONET) === false) {
            throw new Exception('Invalid word document!');
        }
        return $dom;
    }
}

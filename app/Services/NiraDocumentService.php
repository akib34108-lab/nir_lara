<?php

namespace App\Services;

use DOMDocument;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser;
use ZipArchive;

class NiraDocumentService
{
    public function extract(UploadedFile $file): string
    {
        $text = match (strtolower($file->getClientOriginalExtension())) {
            'txt' => file_get_contents($file->getRealPath()),
            'pdf' => $this->extractPdf($file->getRealPath()),
            'docx' => $this->extractDocx($file->getRealPath()),
            default => throw new \InvalidArgumentException('Upload a PDF, DOCX, or TXT document. Legacy DOC files are not supported.'),
        };

        if (! is_string($text)) {
            throw new \InvalidArgumentException('The document could not be read.');
        }

        $text = trim(preg_replace('/[ \t]+/u', ' ', $text) ?? '');
        if ($text === '') {
            throw new \InvalidArgumentException('No readable text was found in the document.');
        }

        return mb_substr($text, 0, 16000);
    }

    private function extractPdf(string $path): string
    {
        try {
            return (new Parser)->parseFile($path)->getText();
        } catch (\Exception $exception) {
            throw new \InvalidArgumentException('The PDF is unreadable or encrypted.', 0, $exception);
        }
    }

    private function extractDocx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('The DOCX file is invalid or could not be opened.');
        }

        $documentEntry = $zip->statName('word/document.xml');
        if (! is_array($documentEntry) || ($documentEntry['size'] ?? 0) > 2000000) {
            $zip->close();
            throw new \InvalidArgumentException('The DOCX document content is missing or too large to process.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! is_string($xml)) {
            throw new \InvalidArgumentException('The DOCX file does not contain readable document text.');
        }

        $document = new DOMDocument;
        $previousErrorMode = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        if (! $loaded) {
            throw new \InvalidArgumentException('The DOCX document contains invalid XML.');
        }

        $paragraphs = [];
        foreach ($document->getElementsByTagNameNS(
            'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
            'p'
        ) as $paragraph) {
            $parts = [];
            foreach ($paragraph->getElementsByTagNameNS(
                'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
                't'
            ) as $textNode) {
                $parts[] = $textNode->textContent;
            }

            $paragraphText = trim(implode('', $parts));
            if ($paragraphText !== '') {
                $paragraphs[] = $paragraphText;
            }
        }

        return implode("\n", $paragraphs);
    }
}

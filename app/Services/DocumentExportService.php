<?php

namespace App\Services;

use App\Models\Document;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use PhpOffice\PhpWord\Style\Table;

class DocumentExportService
{
    public function filename(Document $document, string $extension): string
    {
        $safeBase = preg_replace('/[^A-Za-z0-9.\-_]/', '_', $document->full_number) ?: 'document';

        return "{$safeBase}.{$extension}";
    }

    public function generatePdf(Document $document): DomPdfInstance
    {
        $document->loadMissing(['customer', 'items', 'creator', 'voider']);

        $company = config('company');
        $logoDataUri = $this->logoDataUri($company['logo_path'] ?? null);

        return Pdf::loadView('documents.pdf', [
            'document' => $document,
            'company' => $company,
            'currency' => config('documents.currency', 'RM'),
            'logoDataUri' => $logoDataUri,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false);
    }

    public function generateDocxPath(Document $document): string
    {
        $document->loadMissing(['customer', 'items', 'creator', 'voider']);

        $company = config('company');
        $currency = (string) config('documents.currency', 'RM');
        $hasPricing = $document->hasPricing();

        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(10);

        $section = $phpWord->addSection([
            'marginTop' => 720,
            'marginBottom' => 720,
            'marginLeft' => 720,
            'marginRight' => 720,
        ]);

        // Status stamp banner for VOID or SUPERSEDED
        if ($document->isVoid()) {
            $section->addText(
                '*** VOID ***'.($document->void_reason ? ' — '.$document->void_reason : ''),
                ['bold' => true, 'size' => 14, 'color' => 'B91C1C'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 120]
            );
        } elseif ($document->isSuperseded()) {
            $section->addText(
                '*** SUPERSEDED (VERSI TERDAHULU) ***',
                ['bold' => true, 'size' => 12, 'color' => 'B45309'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 120]
            );
        }

        // Header table: Company info (left) + Document Title & Meta (right)
        $headerTable = $section->addTable(['width' => 100 * 50, 'unit' => TblWidth::PERCENT]);
        $headerTable->addRow();

        $leftCell = $headerTable->addCell(5500);
        $logoPath = $company['logo_path'] ?? null;
        if (is_string($logoPath) && is_file($logoPath)) {
            $leftCell->addImage($logoPath, ['width' => 150, 'alignment' => Jc::LEFT]);
            $leftCell->addTextBreak(1);
        }
        $leftCell->addText((string) ($company['name'] ?? ''), ['bold' => true, 'size' => 11]);
        if (! empty($company['reg_no'])) {
            $leftCell->addText('No. Pendaftaran: '.$company['reg_no'], ['size' => 8.5, 'color' => '555555']);
        }
        foreach (preg_split('/\r\n|\r|\n/', (string) ($company['address'] ?? '')) ?: [] as $line) {
            if (trim($line) !== '') {
                $leftCell->addText(trim($line), ['size' => 9, 'color' => '444444']);
            }
        }
        $contactLine = trim(implode(' | ', array_filter([
            ! empty($company['phone']) ? 'Tel: '.$company['phone'] : null,
            ! empty($company['email']) ? 'Emel: '.$company['email'] : null,
        ])));
        if ($contactLine !== '') {
            $leftCell->addText($contactLine, ['size' => 8.5, 'color' => '444444']);
        }

        $rightCell = $headerTable->addCell(4500);
        $rightCell->addText(
            $document->documentTitle(),
            ['bold' => true, 'size' => 18, 'color' => 'CC2C4C'],
            ['alignment' => Jc::END]
        );
        $rightCell->addText(
            'No.: '.$document->full_number,
            ['bold' => true, 'size' => 10.5],
            ['alignment' => Jc::END]
        );
        $rightCell->addText(
            'Tarikh / Date: '.$document->doc_date->format('d/m/Y'),
            ['size' => 9.5],
            ['alignment' => Jc::END]
        );
        if ($document->doc_type === Document::TYPE_INV && $document->due_date) {
            $rightCell->addText(
                'Tarikh Akhir / Due Date: '.$document->due_date->format('d/m/Y'),
                ['size' => 9.5],
                ['alignment' => Jc::END]
            );
        }
        if ($document->doc_type === Document::TYPE_QUO && $document->valid_until) {
            $rightCell->addText(
                'Sah Sehingga / Valid Until: '.$document->valid_until->format('d/m/Y'),
                ['size' => 9.5],
                ['alignment' => Jc::END]
            );
        }
        if ($document->reference_no) {
            $rightCell->addText(
                'Rujukan / Ref: '.$document->reference_no,
                ['size' => 9.5],
                ['alignment' => Jc::END]
            );
        }

        $section->addTextBreak(1);

        // Customer details
        $customerLabel = $document->doc_type === Document::TYPE_DO ? 'Hantar Kepada / Deliver To:' : 'Kepada / Bill To:';
        $section->addText($customerLabel, ['bold' => true, 'size' => 9.5, 'color' => '666666']);
        $section->addText($document->customer->name, ['bold' => true, 'size' => 10.5]);
        if ($document->customer->reg_no) {
            $section->addText('No. Pendaftaran: '.$document->customer->reg_no, ['size' => 9, 'color' => '555555']);
        }
        foreach (preg_split('/\r\n|\r|\n/', (string) ($document->customer->address ?? '')) ?: [] as $line) {
            if (trim($line) !== '') {
                $section->addText(trim($line), ['size' => 9.5]);
            }
        }
        if ($document->customer->contact_person) {
            $section->addText('Attn: '.$document->customer->contact_person, ['size' => 9.5]);
        }
        $custContact = trim(implode(' | ', array_filter([
            $document->customer->phone ? 'Tel: '.$document->customer->phone : null,
            $document->customer->email ? 'Emel: '.$document->customer->email : null,
        ])));
        if ($custContact !== '') {
            $section->addText($custContact, ['size' => 9, 'color' => '444444']);
        }

        if ($document->subject) {
            $section->addTextBreak(1);
            $section->addText('Perkara / Subject: '.$document->subject, ['bold' => true, 'size' => 10]);
        }

        $section->addTextBreak(1);

        // Items Table
        $tableStyle = [
            'borderSize' => 6,
            'borderColor' => 'D1D5DB',
            'cellMargin' => 80,
            'layout' => Table::LAYOUT_FIXED,
        ];
        $phpWord->addTableStyle('ItemsTable', $tableStyle);
        $itemsTable = $section->addTable('ItemsTable');

        $headerCellStyle = ['bgColor' => 'F3F4F6'];
        $headerFont = ['bold' => true, 'size' => 9.5];

        $itemsTable->addRow();
        $itemsTable->addCell(700, $headerCellStyle)->addText('#', $headerFont, ['alignment' => Jc::CENTER]);
        if ($hasPricing) {
            $itemsTable->addCell(4500, $headerCellStyle)->addText('Perihalan / Description', $headerFont);
            $itemsTable->addCell(1000, $headerCellStyle)->addText('Kuantiti', $headerFont, ['alignment' => Jc::END]);
            $itemsTable->addCell(1000, $headerCellStyle)->addText('Unit', $headerFont, ['alignment' => Jc::CENTER]);
            $itemsTable->addCell(1400, $headerCellStyle)->addText("Harga Unit ({$currency})", $headerFont, ['alignment' => Jc::END]);
            $itemsTable->addCell(1400, $headerCellStyle)->addText("Jumlah ({$currency})", $headerFont, ['alignment' => Jc::END]);
        } else {
            $itemsTable->addCell(6900, $headerCellStyle)->addText('Perihalan / Description', $headerFont);
            $itemsTable->addCell(1200, $headerCellStyle)->addText('Kuantiti', $headerFont, ['alignment' => Jc::END]);
            $itemsTable->addCell(1200, $headerCellStyle)->addText('Unit', $headerFont, ['alignment' => Jc::CENTER]);
        }

        foreach ($document->items as $index => $item) {
            $itemsTable->addRow();
            $itemsTable->addCell(700)->addText((string) ($index + 1), ['size' => 9.5], ['alignment' => Jc::CENTER]);
            if ($hasPricing) {
                $itemsTable->addCell(4500)->addText($item->description, ['size' => 9.5]);
                $itemsTable->addCell(1000)->addText(number_format((float) $item->quantity, 2), ['size' => 9.5], ['alignment' => Jc::END]);
                $itemsTable->addCell(1000)->addText((string) ($item->unit ?? '-'), ['size' => 9.5], ['alignment' => Jc::CENTER]);
                $itemsTable->addCell(1400)->addText(number_format((float) $item->unit_price, 2), ['size' => 9.5], ['alignment' => Jc::END]);
                $itemsTable->addCell(1400)->addText(number_format((float) $item->amount, 2), ['size' => 9.5], ['alignment' => Jc::END]);
            } else {
                $itemsTable->addCell(6900)->addText($item->description, ['size' => 9.5]);
                $itemsTable->addCell(1200)->addText(number_format((float) $item->quantity, 2), ['size' => 9.5], ['alignment' => Jc::END]);
                $itemsTable->addCell(1200)->addText((string) ($item->unit ?? '-'), ['size' => 9.5], ['alignment' => Jc::CENTER]);
            }
        }

        // Totals section (only for priced documents)
        if ($hasPricing) {
            $section->addTextBreak(1);
            $totalsTable = $section->addTable(['width' => 100 * 50, 'unit' => TblWidth::PERCENT]);

            $this->addTotalRow($totalsTable, 'Subjumlah / Subtotal', "{$currency} ".number_format((float) $document->subtotal, 2));

            if ((float) $document->discount > 0) {
                $this->addTotalRow($totalsTable, 'Diskaun / Discount', "- {$currency} ".number_format((float) $document->discount, 2));
            }

            if ((float) $document->tax_rate > 0 || (float) $document->tax_amount > 0) {
                $this->addTotalRow(
                    $totalsTable,
                    'Cukai / Tax ('.number_format((float) $document->tax_rate, 2).'%)',
                    "{$currency} ".number_format((float) $document->tax_amount, 2)
                );
            }

            $this->addTotalRow($totalsTable, 'JUMLAH BESAR / TOTAL', "{$currency} ".number_format((float) $document->total, 2), true);
        }

        // Bank details for priced documents
        if ($hasPricing && ! empty($company['bank']['account_no'])) {
            $section->addTextBreak(1);
            $section->addText('Maklumat Bank / Bank Details:', ['bold' => true, 'size' => 9.5]);
            $section->addText(
                trim(implode(' | ', array_filter([
                    $company['bank']['name'] ?? null,
                    $company['bank']['account_name'] ?? null,
                    'No. Akaun: '.($company['bank']['account_no'] ?? ''),
                ]))),
                ['size' => 9]
            );
        }

        if ($document->notes) {
            $section->addTextBreak(1);
            $section->addText('Nota / Notes:', ['bold' => true, 'size' => 9.5]);
            foreach (preg_split('/\r\n|\r|\n/', $document->notes) ?: [] as $line) {
                $section->addText($line, ['size' => 9]);
            }
        }

        if ($document->terms) {
            $section->addTextBreak(1);
            $section->addText('Terma & Syarat / Terms & Conditions:', ['bold' => true, 'size' => 9.5]);
            foreach (preg_split('/\r\n|\r|\n/', $document->terms) ?: [] as $line) {
                $section->addText($line, ['size' => 9]);
            }
        }

        // Signature block
        $section->addTextBreak(2);
        $sigTable = $section->addTable(['width' => 100 * 50, 'unit' => TblWidth::PERCENT]);
        $sigTable->addRow();
        $sigLeft = $sigTable->addCell(5000);
        $sigLeft->addText('Disediakan oleh / Issued by:', ['bold' => true, 'size' => 9]);
        $sigLeft->addTextBreak(2);
        $sigLeft->addText('______________________________', ['size' => 9]);
        $sigLeft->addText((string) ($company['name'] ?? ''), ['size' => 9]);

        $sigRight = $sigTable->addCell(5000);
        if ($document->doc_type === Document::TYPE_DO) {
            $sigRight->addText('Diterima oleh / Received by (Tandatangan & Cop Syarikat):', ['bold' => true, 'size' => 9]);
            $sigRight->addTextBreak(2);
            $sigRight->addText('______________________________', ['size' => 9]);
            $sigRight->addText('Nama / Tarikh: _______________________', ['size' => 9]);
        } else {
            $sigRight->addText('Pengesahan Pelanggan / Customer Acknowledgement:', ['bold' => true, 'size' => 9]);
            $sigRight->addTextBreak(2);
            $sigRight->addText('______________________________', ['size' => 9]);
            $sigRight->addText('Nama / Cop & Tarikh', ['size' => 9]);
        }

        $tempBase = tempnam(sys_get_temp_dir(), 'lysm_doc_');
        $docxPath = $tempBase.'.docx';
        @unlink($tempBase);

        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($docxPath);

        return $docxPath;
    }

    private function addTotalRow(\PhpOffice\PhpWord\Element\Table $table, string $label, string $value, bool $bold = false): void
    {
        $font = $bold ? ['bold' => true, 'size' => 10.5] : ['size' => 9.5];
        $table->addRow();
        $table->addCell(6200)->addText('');
        $table->addCell(2000)->addText($label, $font, ['alignment' => Jc::END]);
        $table->addCell(1800)->addText($value, $font, ['alignment' => Jc::END]);
    }

    private function logoDataUri(?string $path): ?string
    {
        if (! is_string($path) || ! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';
        $data = base64_encode((string) file_get_contents($path));

        return "data:{$mime};base64,{$data}";
    }
}

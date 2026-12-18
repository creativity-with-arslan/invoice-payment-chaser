<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class InvoicePdfService
{
    /**
     * Generate an invoice PDF and save it on private storage.
     */
    public function generate(Invoice $invoice): string
    {
        $invoice->loadMissing([
            'workspace',
            'client',
            'items',
        ]);

        $workspace = $invoice->workspace;

        if ($workspace === null) {
            throw new RuntimeException(
                'The invoice workspace could not be found.'
            );
        }

        // Use the workspace logo if it exists on the public disk.
        $logoPath = null;

        if (
            $workspace->logo_path &&
            Storage::disk('public')->exists($workspace->logo_path)
        ) {
            $logoPath = Storage::disk('public')
                ->path($workspace->logo_path);
        }

        // Accept only a valid hexadecimal brand color.
        $brandColor = '#334155';

        if (
            $workspace->brand_color &&
            preg_match('/^#[0-9A-Fa-f]{6}$/', $workspace->brand_color)
        ) {
            $brandColor = $workspace->brand_color;
        }

        $pdf = Pdf::loadView('pdf.invoices.show', [
            'invoice' => $invoice,
            'workspace' => $workspace,
            'client' => $invoice->client,
            'items' => $invoice->items,
            'logoPath' => $logoPath,
            'brandColor' => $brandColor,
        ])->setPaper('a4');

        $path = sprintf(
            'invoices/%d/%d.pdf',
            $invoice->workspace_id,
            $invoice->id
        );

        $saved = Storage::disk('local')->put(
            $path,
            $pdf->output()
        );

        if (! $saved) {
            throw new RuntimeException(
                'The invoice PDF could not be saved.'
            );
        }

        $invoice->update([
            'pdf_path' => $path,
        ]);

        return $path;
    }
}

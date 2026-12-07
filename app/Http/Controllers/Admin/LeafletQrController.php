<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leaflets\ReasonRequest;
use App\Models\Leaflet;
use App\Services\AuditLogger;
use App\Services\LeafletWorkflowService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LeafletQrController extends Controller
{
    public function __construct(private QrCodeService $qr) {}

    /** Inline PNG preview (used by <img> tags in the admin UI). */
    public function image(Request $request, Leaflet $leaflet): Response
    {
        $this->authorize('viewQr', $leaflet);
        $code = $leaflet->currentQrCode()->firstOrFail();

        return response($this->qr->png($code, 360, false), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function download(Request $request, Leaflet $leaflet, AuditLogger $audit): Response
    {
        $this->authorize('viewQr', $leaflet);
        $code = $leaflet->currentQrCode()->firstOrFail();
        $audit->log('leaflet.qr_downloaded', "Downloaded QR code for {$leaflet->reference_number}", $leaflet);

        $filename = 'QR-'.str_replace('/', '-', $leaflet->reference_number).'.png';

        return response($this->qr->png($code, 600, true), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Printable sheet of QR labels to stick on physical leaflets. */
    public function labels(Request $request, Leaflet $leaflet): View
    {
        $this->authorize('viewQr', $leaflet);
        $code = $leaflet->currentQrCode()->firstOrFail();
        $count = max(1, min(48, (int) $request->query('count', 12)));
        $size = in_array($request->query('size'), ['small', 'medium', 'large'], true) ? $request->query('size') : 'medium';

        return view('admin.leaflets.qr-labels', [
            'leaflet' => $leaflet,
            'qrDataUri' => $this->qr->dataUri($code, 300),
            'verifyUrl' => $this->qr->verificationUrl($code),
            'count' => $count,
            'size' => $size,
        ]);
    }

    /** PDF verification certificate for an approved leaflet. */
    public function certificate(Request $request, Leaflet $leaflet, AuditLogger $audit): Response
    {
        $this->authorize('viewQr', $leaflet);
        $code = $leaflet->currentQrCode()->firstOrFail();
        $leaflet->load(['category', 'approver', 'creator']);
        $audit->log('leaflet.certificate_downloaded', "Downloaded verification certificate for {$leaflet->reference_number}", $leaflet);

        $pdf = Pdf::loadView('pdf.certificate', [
            'leaflet' => $leaflet,
            'qr' => $code,
            'qrDataUri' => $this->qr->dataUri($code, 320),
            'verifyUrl' => $this->qr->verificationUrl($code),
        ])->setPaper('a4');

        return $pdf->download('Certificate-'.str_replace('/', '-', $leaflet->reference_number).'.pdf');
    }

    public function generate(Request $request, Leaflet $leaflet, LeafletWorkflowService $workflow): RedirectResponse
    {
        $this->authorize('generateQr', $leaflet);
        $workflow->generateMissingQr($leaflet, $request->user());

        return back()->with('success', 'QR code generated.');
    }

    public function regenerate(ReasonRequest $request, Leaflet $leaflet, LeafletWorkflowService $workflow): RedirectResponse
    {
        $this->authorize('regenerateQr', $leaflet);
        $workflow->regenerateQr($leaflet, $request->user(), $request->validated('reason'));

        return back()->with('success', 'A new QR code was generated. All previously printed QR codes for this leaflet are now invalid.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\LeafletStatus;
use App\Http\Requests\VerifyReferenceRequest;
use App\Models\LeafletQrCode;
use App\Services\LeafletService;
use App\Services\QrCodeService;
use App\Services\Verification\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Public, unauthenticated verification portal. */
class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home');
    }

    /** METHOD A: manual verification by reference number. */
    public function verifyReference(VerifyReferenceRequest $request, VerificationService $verifier): View
    {
        $outcome = $verifier->verifyReference($request->validated('reference'), $request);

        return view('public.result', compact('outcome'));
    }

    /** METHOD B: QR verification — the QR code encodes this URL. */
    public function verifyToken(Request $request, string $token, VerificationService $verifier): View
    {
        $outcome = $verifier->verifyToken($token, $request);

        return view('public.result', ['outcome' => $outcome, 'token' => $outcome->isValid() ? $token : null]);
    }

    /**
     * Download a document only when it is flagged public AND the credential
     * currently verifies as valid. Uses the QR token, never a database id.
     */
    public function document(string $token): StreamedResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9_-]{32,64}$/', $token), 404);

        $qr = LeafletQrCode::query()->where('token_hash', QrCodeService::hashToken($token))->where('is_current', true)->first();
        $leaflet = $qr?->leaflet;

        abort_unless(
            $leaflet && ! $leaflet->trashed()
            && $leaflet->document_is_public
            && $leaflet->status === LeafletStatus::Active
            && ! $leaflet->hasExpiredOn()
            && hash_equals($qr->document_hash, $leaflet->document_hash),
            404
        );

        $name = str_replace('/', '-', $leaflet->reference_number).'.'.pathinfo($leaflet->document_path, PATHINFO_EXTENSION);

        return Storage::disk(LeafletService::DISK)->download($leaflet->document_path, $name, [
            'Content-Type' => $leaflet->document_mime,
        ]);
    }
}
